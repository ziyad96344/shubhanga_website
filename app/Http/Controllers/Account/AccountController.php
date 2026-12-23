<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\Controller;
use App\Mail\Notice;
use App\Models\Address;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Support\Cart;
use App\Support\Catalog;
use App\Support\Invoice;
use App\Support\Orders;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;

/** Everything under /account for a signed-in customer. */
class AccountController extends Controller
{
    public function dashboard(Request $request)
    {
        $user = $request->user();

        return view('account.dashboard', [
            'user' => $user,
            'recent' => $user->orders()->with('items')->latest()->take(3)->get(),
            'counts' => [
                'orders' => $user->orders()->count(),
                'active' => $user->orders()->whereIn('status', ['placed', 'packed', 'shipped', 'out_for_delivery'])->count(),
                'addresses' => $user->addresses()->count(),
                'wishlist' => $user->wishlist()->count(),
            ],
            'defaultAddress' => $user->defaultAddress,
        ]);
    }

    /* ---------------- Orders ---------------- */

    public function orders(Request $request)
    {
        $query = $request->user()->orders()->with('items')->latest();

        $filter = $request->query('filter');
        match ($filter) {
            'active' => $query->whereIn('status', ['awaiting_payment', 'placed', 'packed', 'shipped', 'out_for_delivery']),
            'delivered' => $query->where('status', 'delivered'),
            'cancelled' => $query->where('status', 'cancelled'),
            default => null,
        };

        return view('account.orders.index', [
            'orders' => $query->paginate(10)->withQueryString(),
            'filter' => $filter,
        ]);
    }

    public function order(Request $request, string $number)
    {
        $order = $this->findOrder($request, $number);

        return view('account.orders.show', [
            'order' => $order->load('items', 'returns'),
            // The thank-you banner only for an order that is still live (a cancel redirects back to this URL).
            'justPlaced' => $request->boolean('placed') && $order->status !== 'cancelled',
        ]);
    }

    public function cancel(Request $request, string $number)
    {
        $order = $this->findOrder($request, $number);

        if (! $order->canBeCancelled()) {
            return back()->with('error', 'This order is already packed, so it cannot be cancelled here. Please call us and we will help.');
        }

        $data = $request->validate(['reason' => ['required', 'string', 'max:200']], ['required' => 'Tell us why you are cancelling.']);

        Orders::cancel($order->load('items'), 'Customer: '.$data['reason']);

        $refunded = $order->fresh()->payment_status === 'refunded';

        return back()->with('status', 'Order '.$order->number.' cancelled.'.($refunded ? ' Your refund has been started.' : ''));
    }

    /** Asks to send back some books of a delivered order. The store decides in Admin > Returns. */
    public function requestReturn(Request $request, string $number)
    {
        $order = $this->findOrder($request, $number)->load('items');
        if (! $order->canBeReturned()) {
            return back()->with('error', 'This order can no longer be returned here. Please contact us.');
        }

        $data = $request->validate([
            'wants' => ['required', Rule::in(['refund', 'replacement'])],
            'return_reason' => ['required', Rule::in(OrderReturn::REASONS)],
            'details' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array'],
            'items.*' => ['nullable', 'integer', 'min:0'],
        ], ['required' => 'Please fill in this field.']);

        $items = $order->items->mapWithKeys(fn ($item) => [$item->id => min($item->qty, (int) ($data['items'][$item->id] ?? 0))])->filter()->all();
        if (! $items) {
            return back()->withInput()->withErrors(['items' => 'Choose at least one book.']);
        }

        $order->returns()->create(['wants' => $data['wants'], 'reason' => $data['return_reason'], 'details' => $data['details'] ?? null, 'items' => $items]);
        $order->log('Return requested: '.$data['return_reason']);
        try {
            Mail::to(config('site.notify_email') ?: config('site.contact.email'))->send(new Notice('Return request for order '.$order->number, [$order->name.' asks for a '.$data['wants'].'. Reason: '.$data['return_reason'].'.'], button: 'Open returns', link: route('admin.returns.index')));
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with('status', 'We have your return request and will reply by email.');
    }

    /** Puts every in-stock book from a past order back in the cart. */
    public function reorder(Request $request, string $number)
    {
        $order = $this->findOrder($request, $number);
        $books = Catalog::books()->keyBy('slug');
        $added = 0;

        foreach ($order->items as $item) {
            if (($books->get($item->slug)['stock'] ?? 0) > 0) {
                Cart::add($item->slug, $item->qty);
                $added++;
            }
        }

        return $added
            ? redirect()->route('cart.show')->with('status', $added.' '.str('book')->plural($added).' added to your cart.')
            : back()->with('error', 'None of these books are in stock right now.');
    }

    public function invoice(Request $request, string $number)
    {
        $order = $this->findOrder($request, $number);
        abort_if($order->status === 'awaiting_payment', 404);

        return Invoice::pdf($order)->stream(Invoice::filename($order));
    }

    private function findOrder(Request $request, string $number): Order
    {
        return $request->user()->orders()->where('number', $number)->firstOrFail();
    }

    /* ---------------- Addresses ---------------- */

    public function addresses(Request $request)
    {
        return view('account.addresses.index', ['addresses' => $request->user()->addresses()->get()]);
    }

    public function createAddress()
    {
        return view('account.addresses.form', ['address' => new Address(['label' => 'Home']), 'states' => CheckoutController::STATES]);
    }

    public function storeAddress(Request $request)
    {
        $user = $request->user();
        $data = $this->validateAddress($request);
        $first = ! $user->addresses()->exists();

        $address = $user->addresses()->create($data + ['is_default' => $first || $request->boolean('is_default')]);
        $this->makeOnlyDefault($address);

        return redirect()->to($request->input('return') === 'checkout' ? route('checkout.show') : route('account.addresses'))
            ->with('status', 'Address saved.');
    }

    public function editAddress(Request $request, Address $address)
    {
        abort_unless($address->user_id === $request->user()->id, 404);

        return view('account.addresses.form', ['address' => $address, 'states' => CheckoutController::STATES]);
    }

    public function updateAddress(Request $request, Address $address)
    {
        abort_unless($address->user_id === $request->user()->id, 404);

        $address->update($this->validateAddress($request) + ($request->boolean('is_default') ? ['is_default' => true] : []));
        $this->makeOnlyDefault($address);

        return redirect()->route('account.addresses')->with('status', 'Address updated.');
    }

    public function defaultAddress(Request $request, Address $address)
    {
        abort_unless($address->user_id === $request->user()->id, 404);

        $address->update(['is_default' => true]);
        $this->makeOnlyDefault($address);

        return back()->with('status', 'Default address changed.');
    }

    public function destroyAddress(Request $request, Address $address)
    {
        abort_unless($address->user_id === $request->user()->id, 404);

        $wasDefault = $address->is_default;
        $address->delete();

        if ($wasDefault) {
            Address::where('user_id', $request->user()->id)->latest()->first()?->update(['is_default' => true]);
        }

        return back()->with('status', 'Address removed.');
    }

    private function validateAddress(Request $request): array
    {
        return $request->validate([
            'label' => ['required', Rule::in(Address::LABELS)],
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'address_line1' => ['required', 'string', 'max:200'],
            'address_line2' => ['nullable', 'string', 'max:200'],
            'city' => ['required', 'string', 'max:80'],
            'state' => ['required', Rule::in(CheckoutController::STATES)],
            'pincode' => ['required', 'digits:6'],
        ], [
            'required' => 'Please fill in this field.',
            'phone.regex' => 'Enter a 10-digit Indian mobile number.',
            'pincode.digits' => 'Enter a 6-digit PIN code.',
        ]);
    }

    private function makeOnlyDefault(Address $address): void
    {
        if ($address->is_default) {
            Address::where('user_id', $address->user_id)->whereKeyNot($address->id)->update(['is_default' => false]);
        }
    }

    /* ---------------- Profile ---------------- */

    public function profile(Request $request)
    {
        return view('account.profile', ['user' => $request->user()]);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $request->merge(['email' => strtolower(trim((string) $request->email))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/', Rule::unique('users', 'phone')->ignore($user->id)],
        ], [
            'required' => 'Please fill in this field.',
            'email.unique' => 'Another account already uses this email.',
            'phone.unique' => 'Another account already uses this mobile number.',
            'phone.regex' => 'Enter a 10-digit Indian mobile number.',
        ]);

        $user->update($data);

        return back()->with('status', 'Profile updated.');
    }

    public function updatePassword(Request $request)
    {
        $request->validateWithBag('password', [
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)],
        ], [
            'required' => 'Please fill in this field.',
            'current_password.current_password' => 'Your current password is not right.',
            'password.confirmed' => 'The two passwords do not match.',
        ]);

        $user = $request->user();
        $user->forceFill([
            'password' => Hash::make($request->password),
            'remember_token' => Str::random(60),
        ])->save();

        // Sign out every other device: drop their sessions and keep this one on a new id.
        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        }
        Auth::login($user);
        $request->session()->regenerate();

        return back()->with('status', 'Password changed. You have been signed out on other devices.');
    }

    /* ---------------- Wishlist ---------------- */

    public function wishlist(Request $request)
    {
        $slugs = $request->user()->wishlist()->latest()->pluck('slug');
        $books = Catalog::books()->keyBy('slug');

        return view('account.wishlist', [
            'books' => $slugs->map(fn ($s) => $books->get($s))->filter()->values(),
        ]);
    }

    /** Adds or removes a book; JSON for the heart button, redirect without JS. */
    public function toggleWishlist(Request $request, string $slug)
    {
        abort_unless(Catalog::books()->firstWhere('slug', $slug), 404);

        $user = $request->user();
        $item = $user->wishlist()->where('slug', $slug)->first();

        if ($item) {
            $item->delete();
            $saved = false;
        } else {
            $user->wishlist()->create(['slug' => $slug]);
            $saved = true;
        }

        if ($request->expectsJson()) {
            return response()->json(['saved' => $saved, 'count' => $user->wishlist()->count()]);
        }

        return back()->with('status', $saved ? 'Saved to your wishlist.' : 'Removed from your wishlist.');
    }
}
