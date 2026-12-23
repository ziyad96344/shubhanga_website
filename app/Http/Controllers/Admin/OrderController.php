<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\Controller;
use App\Mail\Notice;
use App\Mail\OrderInvoice;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use App\Support\Catalog;
use App\Support\Csv;
use App\Support\Invoice;
use App\Support\Orders;
use App\Support\OutOfStock;
use App\Support\Shipments;
use App\Support\Shipping;
use App\Support\Stock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    /** Courier names offered while typing; any other name works too. */
    public const COURIERS = ['Delhivery', 'DTDC', 'Blue Dart', 'India Post', 'Ecom Express', 'Xpressbees', 'Professional Couriers', 'Own delivery'];

    private const PRINTS = ['invoice', 'slip', 'label'];

    public function index(Request $request)
    {
        Shipments::refreshSome();

        return view('admin.orders.index', [
            'orders' => $this->filtered($request)->withCount('items')->latest()->paginate(20)->withQueryString(),
            'counts' => Order::selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    private function filtered(Request $request): Builder
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);

        return Order::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('payment'), fn ($q) => $q->where('payment_method', $request->payment))
            ->when($request->filled('paid'), fn ($q) => $q->where('payment_status', $request->paid))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->to))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->search.'%';
                $q->where(fn ($q) => $q->where('number', 'like', $term)->orWhere('name', 'like', $term)->orWhere('phone', 'like', $term)
                    ->orWhere('email', 'like', $term)->orWhere('tracking_number', 'like', $term));
            });
    }

    public function export(Request $request)
    {
        $query = $this->filtered($request)->with('items')->oldest();

        return Csv::download('orders', ['Order', 'Date', 'Status', 'Name', 'Phone', 'Email', 'Address', 'City', 'State', 'PIN code', 'Books', 'Copies', 'Subtotal', 'Discount', 'Coupon', 'Shipping', 'Total', 'Refunded', 'Payment', 'Payment status', 'Courier', 'Tracking number'], (function () use ($query) {
            foreach ($query->lazy() as $o) {
                yield [$o->number, $o->created_at->format('Y-m-d H:i'), $o->statusLabel(), $o->name, $o->phone, $o->email, trim($o->address_line1.', '.$o->address_line2, ', '), $o->city, $o->state, $o->pincode,
                    $o->items->map(fn ($i) => $i->qty.' x '.$i->name.' ('.$i->meta.')')->implode('; '), $o->items->sum('qty'), $o->subtotal, $o->discount, $o->coupon_code, $o->shipping, $o->total, $o->refunded_amount, $o->payment_method, $o->payment_status, $o->courier, $o->tracking_number];
            }
        })());
    }

    public function show(Order $order)
    {
        $order->load('items', 'user', 'events.user', 'returns');
        $order->returns->each->setRelation('order', $order);

        return view('admin.orders.show', [
            'order' => $order,
            'partners' => Shipments::available(),
            'weight' => $order->canBeShipped() ? Shipments::weight($order) : null,
        ]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::STATUS_LABELS))],
            'payment_status' => ['nullable', Rule::in(['pending', 'paid', 'failed', 'refunded'])],
            'courier' => ['nullable', 'string', 'max:60'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'tracking_url' => ['nullable', 'url:http,https', 'max:255'],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ], ['tracking_url.url' => 'Paste the full link, starting with https://.']);

        $order->load('items');
        $was = $order->status;

        // Reopening a refunded order is refused before anything else is saved.
        if ($was === 'cancelled' && $data['status'] !== 'cancelled' && ($order->payment_status === 'refunded' || $order->razorpay_refund_id)) {
            return back()->with('error', 'This order was refunded, so it cannot be reopened. Ask the customer to place a new order.');
        }

        // Checked before anything is saved, so a refused move changes nothing.
        if ($data['status'] !== $was && ! $order->canMoveTo($data['status'])) {
            return back()->with('error', 'An order that is '.strtolower($order->statusLabel()).' cannot be moved to '.strtolower(Order::STATUS_LABELS[$data['status']]).'.');
        }

        // The courier partner fills these in for a parcel booked with it.
        if ($order->courier_provider) {
            unset($data['courier'], $data['tracking_number'], $data['tracking_url']);
        }
        $updates = array_intersect_key($data, ['courier' => 1, 'tracking_number' => 1, 'tracking_url' => 1, 'admin_notes' => 1]);
        if (! empty($data['payment_status']) && $data['payment_status'] !== $order->payment_status) {
            $updates['payment_status'] = $data['payment_status'];
            if ($data['payment_status'] === 'paid' && ! $order->paid_at) {
                $updates['paid_at'] = now();
            }
            if ($data['payment_status'] === 'refunded') {
                $updates['refunded_amount'] = $order->total;
            }
        }
        $order->update($updates);

        if ($error = Orders::setStatus($order, $data['status'])) {
            return back()->with('error', $error);
        }

        // Cancelling restocks, releases the coupon, refunds online payments and emails the customer.
        if ($order->status === 'cancelled' && $was !== 'cancelled') {
            return back()->with('success', 'Order '.$order->number.' cancelled.'.($order->payment_status === 'refunded' ? ' Refund started on Razorpay.' : ''));
        }

        return back()->with('success', 'Order '.$order->number.' updated: '.$order->statusLabel().'.');
    }

    /** Status or printing for every ticked order. */
    public function bulk(Request $request)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:100'],
            'ids.*' => ['integer'],
            'action' => ['required', Rule::in(['packed', 'shipped', 'out_for_delivery', 'delivered', ...self::PRINTS])],
        ], ['ids.required' => 'Tick at least one order.']);

        if (in_array($data['action'], self::PRINTS, true)) {
            return redirect()->route('admin.orders.print', ['type' => $data['action'], 'ids' => implode(',', $data['ids'])]);
        }

        $done = 0;
        $skipped = [];
        foreach (Order::with('items')->whereIn('id', $data['ids'])->get() as $order) {
            // Orders that are unpaid, cancelled or already further along are left alone.
            if (! $order->canMoveTo($data['action']) || Orders::setStatus($order, $data['action'])) {
                $skipped[] = $order->number;

                continue;
            }
            $done++;
        }

        $label = strtolower(Order::STATUS_LABELS[$data['action']]);

        return back()->with($done ? 'success' : 'error', "{$done} ".str('order')->plural($done)." marked {$label}.".($skipped ? ' Not changed (unpaid, cancelled or already past this step): '.implode(', ', $skipped).'.' : ''));
    }

    public function print(Request $request, string $type)
    {
        abort_unless(in_array($type, self::PRINTS, true), 404);
        $ids = array_filter(array_map('intval', explode(',', (string) $request->query('ids'))));
        $orders = Order::with('items')->whereIn('id', array_slice($ids, 0, 100))->oldest()->get();
        abort_if($orders->isEmpty(), 404);

        return $type === 'invoice'
            ? Invoice::pdf($orders)->stream($orders->count() === 1 ? Invoice::filename($orders[0]) : 'Invoices-'.now()->format('Y-m-d').'.pdf')
            : view('admin.orders.print', compact('orders', 'type'));
    }

    /** Sends the customer the invoice as it is now, for example after an order was changed. */
    public function emailInvoice(Order $order)
    {
        if (! $order->email) {
            return back()->with('error', 'This order has no email address.');
        }

        try {
            Mail::to($order->email, $order->name)->send(new OrderInvoice($order));
        } catch (\Throwable $e) {
            return back()->with('error', 'The email could not be sent: '.str($e->getMessage())->limit(220));
        }
        $order->log('Invoice emailed to '.$order->email);

        return back()->with('success', 'Invoice emailed to '.$order->email.'.');
    }

    public function create()
    {
        return view('admin.orders.form', ['order' => new Order(['payment_method' => 'cod', 'payment_status' => 'pending', 'state' => 'Telangana']), 'books' => collect(), 'quantities' => []]);
    }

    /** An order taken by phone, WhatsApp or at the counter. */
    public function store(Request $request)
    {
        $data = $this->validated($request, withItems: true);

        try {
            $order = DB::transaction(function () use ($data, $request) {
                $order = Order::create([
                    ...$data['order'],
                    'number' => Order::newNumber(), 'by_staff' => true, 'status' => 'placed',
                    'user_id' => $data['order']['email'] ? User::where('email', $data['order']['email'])->where('role', 'customer')->value('id') : null,
                    'payment_method' => $data['pay'] === 'cod' ? 'cod' : 'manual',
                    'payment_status' => $data['pay'] === 'paid' ? 'paid' : 'pending',
                    'paid_at' => $data['pay'] === 'paid' ? now() : null,
                    'subtotal' => 0, 'shipping' => 0, 'total' => 0, 'ip' => $request->ip(),
                ]);
                $this->saveItems($order, $data);

                return $order;
            });
        } catch (OutOfStock $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if ($request->boolean('notify') && $order->email) {
            Orders::notifyPlaced($order);
        }

        return redirect()->route('admin.orders.show', $order)->with('success', 'Order '.$order->number.' added.');
    }

    public function edit(Order $order)
    {
        $this->editable($order);
        $order->load('items');
        $quantities = $order->items->pluck('qty', 'slug');

        return view('admin.orders.form', [
            'order' => $order,
            'books' => Book::whereIn('slug', $quantities->keys())->get(),
            'quantities' => $quantities->all(),
        ]);
    }

    public function update(Request $request, Order $order)
    {
        $this->editable($order);
        $order->load('items');
        $data = $this->validated($request, $order->canChangeItems());

        try {
            DB::transaction(function () use ($order, $data) {
                $order->update($data['order']);
                if ($order->canChangeItems()) {
                    $this->saveItems($order, $data);
                }
                $order->log('Order details changed');
            });
        } catch (OutOfStock $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.orders.show', $order)->with('success', 'Order '.$order->number.' changed.');
    }

    private function editable(Order $order): void
    {
        abort_unless($order->canBeEdited(), 403, 'This order has already left or its parcel is booked, so it cannot be changed.');
    }

    private function validated(Request $request, bool $withItems): array
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'email' => ['nullable', 'email', 'max:160'],
            'address_line1' => ['required', 'string', 'max:200'],
            'address_line2' => ['nullable', 'string', 'max:200'],
            'city' => ['required', 'string', 'max:80'],
            'state' => ['required', Rule::in(CheckoutController::STATES)],
            'pincode' => ['required', 'digits:6'],
            'notes' => ['nullable', 'string', 'max:500'],
        ] + ($withItems ? [
            'books' => ['required', 'array', 'max:100'],
            'books.*' => ['required', 'integer', 'min:1', 'max:10000'],
            'discount' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'shipping' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'pay' => ['nullable', Rule::in(['cod', 'paid', 'later'])],
        ] : []), ['phone.regex' => 'Enter a 10-digit mobile number.', 'books.required' => 'Add at least one book.', 'pincode.digits' => 'Enter a 6-digit PIN code.']);

        return [
            'order' => array_merge(collect($data)->except(['books', 'discount', 'shipping', 'pay'])->all(), ['email' => (string) ($data['email'] ?? '')]),
            'books' => $data['books'] ?? [], 'discount' => (int) ($data['discount'] ?? 0), 'shipping' => $data['shipping'] ?? null, 'pay' => $data['pay'] ?? 'cod',
        ];
    }

    /** Makes the order's books match the form. Only the difference leaves or goes back to stock; books already on it keep their price. */
    private function saveItems(Order $order, array $data): void
    {
        $old = $order->items()->get()->keyBy('slug');
        $books = Book::whereIn('id', array_keys($data['books']))->lockForUpdate()->get();

        foreach ($books as $book) {
            $qty = (int) $data['books'][$book->id];
            $line = $old->pull($book->slug);
            $more = $qty - ($line->qty ?? 0);
            $bundle = $more > 0 ? Stock::take($book, $more, $order->number) : null;
            if ($line) {
                if ($more < 0) {
                    Stock::giveBack($line, -$more, 'Order '.$order->number.' changed');
                }
                $line->update(['qty' => $qty, 'line_total' => $line->price * $qty]);

                continue;
            }
            $order->items()->create([
                'slug' => $book->slug, 'name' => $book->displayName(),
                'meta' => Catalog::classLabel($book->class).', '.implode(', ', array_slice($book->boards ?: [], 0, 3)),
                'image' => $book->image ?: '/images/books/placeholder.webp',
                'price' => $book->currentPrice(), 'qty' => $qty, 'line_total' => $book->currentPrice() * $qty, 'bundle' => $bundle,
            ]);
        }
        foreach ($old as $line) {
            // A book deleted from the catalogue cannot be picked on the form, so its line stays.
            if (Book::where('slug', $line->slug)->exists()) {
                Stock::giveBack($line, $line->qty, 'Order '.$order->number.' changed');
                $line->delete();
            }
        }

        $order->load('items');
        $subtotal = (int) $order->items->sum('line_total');
        $discount = min($data['discount'], $subtotal);
        $order->subtotal = $subtotal;
        $shipping = $data['shipping'] !== null ? (int) $data['shipping'] : Shipping::forOrder($order, $order->payment_method)['fee'];
        $order->update(['subtotal' => $subtotal, 'discount' => $discount, 'shipping' => $shipping, 'total' => $subtotal - $discount + $shipping]);
    }

    /** Refund of an online payment through Razorpay: all of it, or the amount typed. */
    public function refund(Request $request, Order $order)
    {
        if (! $order->isPaid() || $order->payment_method !== 'online') {
            return back()->with('error', 'Only paid online orders can be refunded here.');
        }
        $amount = $request->validate(['amount' => ['nullable', 'integer', 'min:1', 'max:'.$order->refundable()]], ['amount.max' => 'At most ₹'.number_format($order->refundable()).' is left to refund.'])['amount'] ?? null;
        $amount = (int) ($amount ?? $order->refundable());

        if (! Orders::refund($order, $amount)) {
            return back()->with('error', 'Razorpay did not accept the refund. Check the Razorpay dashboard; a note was added to the order.');
        }
        Orders::notify($order, new Notice('Refund for order '.$order->number, ['Hello '.strtok($order->name, ' ').',', 'We have refunded ₹'.number_format($amount).' for your order. It reaches the account you paid from in 5 to 7 working days.']));

        return back()->with('success', 'Refund of ₹'.number_format($amount).' started on Razorpay.');
    }
}
