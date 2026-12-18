<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\User;
use App\Support\Cart;
use App\Support\CustomerAccounts;
use App\Support\FieldRules;
use App\Support\Orders;
use App\Support\OutOfStock;
use App\Support\Razorpay;
use App\Support\Shipping;
use App\Support\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public const STATES = ['Andhra Pradesh', 'Arunachal Pradesh', 'Assam', 'Bihar', 'Chandigarh', 'Chhattisgarh', 'Delhi', 'Goa', 'Gujarat', 'Haryana', 'Himachal Pradesh', 'Jammu and Kashmir', 'Jharkhand', 'Karnataka', 'Kerala', 'Ladakh', 'Madhya Pradesh', 'Maharashtra', 'Manipur', 'Meghalaya', 'Mizoram', 'Nagaland', 'Odisha', 'Puducherry', 'Punjab', 'Rajasthan', 'Sikkim', 'Tamil Nadu', 'Telangana', 'Tripura', 'Uttar Pradesh', 'Uttarakhand', 'West Bengal'];

    private const ADDRESS_FIELDS = ['name', 'phone', 'address_line1', 'address_line2', 'city', 'state', 'pincode'];

    public function show(Request $request)
    {
        $cart = Cart::summary();
        if (! $cart['items']) {
            return redirect()->route('cart.show');
        }

        $user = $request->user();
        $addresses = $user ? $user->addresses()->get() : collect();
        $default = $addresses->first();

        return view('checkout.show', [
            'cart' => $cart,
            'states' => self::STATES,
            'onlineEnabled' => Razorpay::enabled(),
            'codEnabled' => Cart::codEnabled(),
            'quotes' => $this->quotes($cart, $default?->state, $default?->pincode),
            'user' => $user,
            'addresses' => $addresses,
            // Form prefill: the account's default address, else the account itself.
            'prefill' => array_filter([
                'name' => $default?->name ?? $user?->name,
                'email' => $user?->email,
                'phone' => $default?->phone ?? $user?->phone,
            ]),
        ]);
    }

    /** Delivery charge for the address typed so far, for both ways to pay. Checkout asks as the customer types. */
    public function quote(Request $request)
    {
        $address = $this->quoteAddress($request);

        return response()->json($this->quotes(Cart::summary(), ...$address));
    }

    private function quoteAddress(Request $request): array
    {
        $saved = $request->filled('address_id') && $request->user() ? $request->user()->addresses()->find($request->input('address_id')) : null;

        return $saved ? [$saved->state, $saved->pincode] : [
            in_array($request->input('state'), self::STATES, true) ? $request->input('state') : null,
            preg_match('/^\d{6}$/', (string) $request->input('pincode')) ? $request->input('pincode') : null,
        ];
    }

    private function quotes(array $cart, ?string $state, ?string $pincode): array
    {
        return collect(['online' => Razorpay::enabled(), 'cod' => Cart::codEnabled()])->filter()->map(function ($on, $method) use ($cart, $state, $pincode) {
            $quote = Shipping::quote($cart['subtotal'], $method, $cart['weight'], $state, $pincode, $cart['free_shipping']);

            return $quote + ['text' => $quote['message'] ?? ($quote['fee'] ? '₹'.number_format($quote['fee']).' delivery charge.' : 'Free delivery.')];
        })->all();
    }

    /** Applies a coupon code to this visit's cart (checked again when the order is placed). */
    public function applyCoupon(Request $request)
    {
        $code = strtoupper(trim((string) $request->input('coupon_code')));
        $cart = Cart::summary();
        $user = $request->user();
        [$coupon, $error] = Coupon::check($code, $cart['subtotal'], $cart['items'], $user ? ['email' => $user->email, 'phone' => $user->phone, 'user_id' => $user->id] : null);

        if (! $coupon) {
            return back()->withInput()->withErrors(['coupon_code' => $error ?? 'Enter a coupon code.']);
        }

        session(['coupon' => $coupon->code]);
        session()->forget('no_offers');

        return back()->withInput()->with('coupon_applied', $coupon->code.' applied: '.$coupon->label().'.');
    }

    public function removeCoupon()
    {
        session()->forget('coupon');
        session(['no_offers' => true]);

        return back()->withInput();
    }

    public function store(Request $request)
    {
        $cart = Cart::summary();
        if (! $cart['items']) {
            return redirect()->route('cart.show');
        }

        $methods = array_keys(array_filter(['cod' => Cart::codEnabled(), 'online' => Razorpay::enabled()]));
        $user = $request->user()?->isStaff() ? null : $request->user();

        // A saved address fills the delivery fields.
        $savedAddress = null;
        if ($user && $request->filled('address_id') && $request->input('address_id') !== 'new') {
            $savedAddress = $user->addresses()->find($request->input('address_id'));
            if ($savedAddress) {
                $request->merge($savedAddress->forOrder());
            }
        }

        // One spelling of each email, so orders, accounts and emails all match.
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);

        // Typed details are tidied and checked strictly. A saved address was
        // checked when it was saved, so only its basic shape is checked here.
        $kinds = ['name' => 'name', 'email' => 'email', 'phone' => 'phone', 'address_line1' => 'address', 'city' => 'city', 'pincode' => 'pincode'];
        if ($savedAddress) {
            $kinds = array_intersect_key($kinds, ['email' => 1, 'phone' => 1, 'pincode' => 1]);
        }
        FieldRules::tidy($request, $kinds);
        $strict = fn (string $field) => isset($kinds[$field]) ? FieldRules::for($kinds[$field]) : [];

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', ...$strict('name')],
            'email' => ['required', 'email', 'max:160', ...$strict('email')],
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/', ...$strict('phone')],
            'address_line1' => ['required', 'string', 'max:200', ...$strict('address_line1')],
            'address_line2' => ['nullable', 'string', 'max:200'],
            'city' => ['required', 'string', 'max:80', ...$strict('city')],
            'state' => ['required', 'in:'.implode(',', self::STATES)],
            'pincode' => ['required', 'digits:6', ...$strict('pincode')],
            'notes' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', 'in:'.implode(',', $methods)],
        ], FieldRules::messages(array_replace($kinds, ['address_line1' => 'address'])) + [
            'required' => 'Please fill in this field.',
            'email' => 'Enter a valid email address.',
            'phone.regex' => 'Enter a 10-digit Indian mobile number.',
            'pincode.digits' => 'Enter a 6-digit PIN code.',
            'in' => 'Choose one of the options.',
        ]);

        if (User::where('email', $data['email'])->whereNotNull('blocked_at')->exists()) {
            return back()->withInput()->with('payment_error', 'We cannot accept this order online. Please contact us.');
        }

        $online = $data['payment_method'] === 'online';
        $quote = Shipping::quote($cart['subtotal'], $data['payment_method'], $cart['weight'], $data['state'], $data['pincode'], $cart['free_shipping']);
        if (! $quote['ok']) {
            $field = Shipping::quote($cart['subtotal'], 'online', $cart['weight'], $data['state'], $data['pincode'])['ok'] ? 'payment_method' : 'pincode';

            return back()->withInput()->withErrors([$field => $quote['message']]);
        }
        $shipping = $quote['fee'];
        $discount = $cart['discount'];
        $couponCode = $cart['coupon']['code'] ?? null;
        $total = max(0, $cart['subtotal'] - $discount) + $shipping;

        // The page shows the total it knew; if the address or a price changed it since, the customer agrees to the new one first.
        if ($request->filled('seen_total') && (int) $request->input('seen_total') !== $total) {
            return back()->withInput()->with('payment_error', 'The total is now ₹'.number_format($total).', with ₹'.number_format($shipping).' delivery to this address. Place the order again to confirm.')
                ->with('quoted', [$data['state'], $data['pincode']]);
        }

        if ($user && ! $savedAddress && $request->boolean('save_address')) {
            $user->addresses()->create(collect($data)->only(self::ADDRESS_FIELDS)->all() + [
                'label' => 'Home',
                'is_default' => ! $user->addresses()->exists(),
            ]);
        }

        $accountCreated = false;
        try {
            $order = DB::transaction(function () use ($data, $cart, $shipping, $total, $online, $request, $discount, $couponCode, &$user, &$accountCreated) {
                // A guest's order joins the account with that email, or a new account made from these details.
                if (! $user && ! $request->user()) {
                    [$user, $accountCreated] = CustomerAccounts::forCheckout($data);
                }

                if ($couponCode) {
                    // Re-checked under a lock so two orders at once cannot go past the use limit,
                    // now with the email and phone of the person ordering.
                    $coupon = Coupon::where('code', $couponCode)->lockForUpdate()->first();
                    $problem = $coupon ? $coupon->problem($cart['subtotal'], $cart['items'], ['email' => $data['email'], 'phone' => $data['phone'], 'user_id' => $user?->id]) : 'This coupon is not valid any more.';
                    if ($problem) {
                        throw ValidationException::withMessages(['coupon_code' => $problem.' It has been removed: check the new total and place the order again.']);
                    }
                    $coupon->increment('used_count');
                }

                $order = Order::create($data + [
                    'user_id' => $user?->id,
                    'number' => Order::newNumber(),
                    'subtotal' => $cart['subtotal'],
                    'shipping' => $shipping,
                    'discount' => $discount,
                    'coupon_code' => $couponCode,
                    'total' => $total,
                    'status' => $online ? 'awaiting_payment' : 'placed',
                    'ip' => $request->ip(),
                ]);


                foreach ($cart['items'] as $item) {
                    // The last copies can sell between opening checkout and placing the order, so stock is read again under a lock.
                    $book = Book::where('slug', $item['id'])->lockForUpdate()->first();
                    // Stock goes down when the order is placed; cancelling puts it back.
                    $bundle = $book ? Stock::take($book, $item['qty'], $order->number) : null;

                    $order->items()->create([
                        'slug' => $item['id'],
                        'name' => $item['name'],
                        'meta' => $item['meta'],
                        'image' => $item['image'],
                        'price' => $item['price'],
                        'qty' => $item['qty'],
                        'line_total' => $item['line_total'],
                        'bundle' => $bundle,
                    ]);
                }

                return $order;
            });
        } catch (OutOfStock $e) {
            \App\Support\Catalog::flush();

            return redirect()->route('cart.show')->with('error', $e->getMessage());
        } catch (ValidationException $e) {
            session()->forget('coupon');
            session(['no_offers' => true]);

            throw $e;
        }

        $this->remember($order);

        session()->forget(['coupon', 'no_offers']);

        if ($accountCreated) {
            // Not signed in here: nothing proves this person owns the email. The emailed link to choose a password is that proof.
            CustomerAccounts::sendWelcome($user, madeAtCheckout: true);
        }
        if (! $request->user()) {
            // The same words whether the account is new, already existed or is not linked, so this page does not reveal which emails have accounts.
            session()->flash('status', 'Order details are on their way to '.$data['email'].'. To see all your orders, sign in with that email. First order with us? Check your inbox to choose a password.');
        }

        if (! $online) {
            Cart::clear();
            Orders::notifyPlaced($order);

            return redirect()->to($this->orderUrl($order, true));
        }

        return redirect()->route('checkout.pay', $order->number);
    }

    /** Opens Razorpay Checkout for an order awaiting payment. */
    public function pay(Request $request, string $number)
    {
        $order = $this->ownOrder($request, $number);
        if (! $order->canBePaid()) {
            return redirect()->to($this->orderUrl($order));
        }
        abort_unless(Razorpay::enabled(), 404);

        if (! $order->razorpay_order_id) {
            $id = Razorpay::createOrder($order);
            if (! $id) {
                return back()->with('payment_error', 'Online payment is not available right now. Try again in a minute'.(Cart::codEnabled() ? ' or pay cash on delivery.' : '.'));
            }
            $order->update(['razorpay_order_id' => $id]);
        }

        return view('checkout.pay', ['order' => $order->load('items'), 'key' => Razorpay::key(), 'cod' => Shipping::forOrder($order, 'cod')]);
    }

    /** Razorpay posts back here; the signature proves the payment is genuine. */
    public function verify(Request $request, string $number)
    {
        $order = $this->ownOrder($request, $number);

        $data = $request->validate([
            'razorpay_payment_id' => ['required', 'string'],
            'razorpay_order_id' => ['required', 'string'],
            'razorpay_signature' => ['required', 'string'],
        ]);

        if ($data['razorpay_order_id'] !== $order->razorpay_order_id
            || ! Razorpay::checkPaymentSignature($order->razorpay_order_id, $data['razorpay_payment_id'], $data['razorpay_signature'])) {
            if (! $order->isPaid()) {
                $order->update(['payment_status' => 'failed']);
            }

            return redirect()->route('checkout.pay', $order->number)
                ->with('payment_error', 'We could not confirm that payment. If money was taken, it will be refunded; please try again.');
        }

        // The signature proves Razorpay sent this; the lookup double-checks the amount and that the money is captured.
        $check = Razorpay::confirmPayment($order, $data['razorpay_payment_id']);
        if ($check === 'mismatch') {
            if (! $order->isPaid()) {
                $order->update(['payment_status' => 'failed']);
            }

            return redirect()->route('checkout.pay', $order->number)
                ->with('payment_error', 'We could not confirm that payment. If money was taken, it will be refunded; please try again.');
        }
        if ($check === 'unreachable') {
            // Razorpay will tell us through the webhook; the order stays saved until then.
            Cart::clear();

            return redirect()->to($this->orderUrl($order))
                ->with('status', 'Payment received. We are confirming it with the bank and will email you as soon as it is done.');
        }

        Orders::markPaid($order, $data['razorpay_payment_id']);
        Cart::clear();

        return redirect()->to($this->orderUrl($order, true));
    }

    /** Checkout reports a failed attempt; the order stays open for another try. */
    public function failed(Request $request, string $number)
    {
        $order = $this->ownOrder($request, $number);
        if (! $order->isPaid()) {
            $order->update(['payment_status' => 'failed']);
        }

        $reason = Str::limit(strip_tags((string) $request->input('reason', 'The payment did not go through.')), 160);

        return redirect()->route('checkout.pay', $order->number)
            ->with('payment_error', $reason.' You can try again'.(Cart::codEnabled() ? ', or pay cash on delivery instead.' : '.'));
    }

    /** Gives up on online payment and turns the order into cash on delivery. */
    public function switchToCod(Request $request, string $number)
    {
        $order = $this->ownOrder($request, $number);
        if (! $order->canBePaid()) {
            return redirect()->to($this->orderUrl($order));
        }
        $quote = Shipping::forOrder($order, 'cod');
        if (! $quote['ok']) {
            return redirect()->route('checkout.pay', $order->number)->with('payment_error', $quote['message']);
        }

        $shipping = $quote['fee'];
        $order->update([
            'payment_method' => 'cod',
            'payment_status' => 'pending',
            'status' => 'placed',
            'shipping' => $shipping,
            'total' => max(0, $order->subtotal - $order->discount) + $shipping,
        ]);
        Cart::clear();
        Orders::notifyPlaced($order);

        return redirect()->to($this->orderUrl($order, true));
    }

    /** Orders placed in this browser session can be viewed without a lookup. */
    private function remember(Order $order): void
    {
        session()->push('my_orders', $order->number);
    }

    /** An order from this browser session or from the signed-in account. */
    private function ownOrder(Request $request, string $number): Order
    {
        $order = Order::where('number', $number)->firstOrFail();

        $mine = in_array($number, session('my_orders', []), true)
            || ($order->user_id && $order->user_id === $request->user()?->id);
        abort_unless($mine, 404);

        return $order;
    }

    private function orderUrl(Order $order, bool $justPlaced = false): string
    {
        if ($order->user_id && auth()->id() === $order->user_id) {
            return route('account.orders.show', ['number' => $order->number] + ($justPlaced ? ['placed' => 1] : []));
        }

        return route('orders.show', $order->number);
    }
}
