<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Orders;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $query = Order::withCount('items');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('payment')) {
            $query->where('payment_method', $request->payment);
        }
        if ($request->filled('search')) {
            $term = '%'.$request->search.'%';
            $query->where(fn ($q) => $q->where('number', 'like', $term)->orWhere('name', 'like', $term)
                ->orWhere('phone', 'like', $term)->orWhere('email', 'like', $term));
        }

        return view('admin.orders.index', [
            'orders' => $query->latest()->paginate(20)->withQueryString(),
            'counts' => Order::selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(Order $order)
    {
        $order->load('items', 'user');

        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(Order::STATUS_LABELS))],
            'payment_status' => ['nullable', Rule::in(['pending', 'paid', 'failed', 'refunded'])],
            'tracking_number' => ['nullable', 'string', 'max:100'],
            'admin_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $order->load('items');
        $was = $order->status;

        // A refunded order has had its money sent back: reopening it would ship books nobody paid for.
        if ($was === 'cancelled' && $data['status'] !== 'cancelled' && ($order->payment_status === 'refunded' || $order->razorpay_refund_id)) {
            return back()->with('error', 'This order was refunded, so it cannot be reopened. Ask the customer to place a new order.');
        }

        $updates = [
            'tracking_number' => $data['tracking_number'] ?? null,
            'admin_notes' => $data['admin_notes'] ?? null,
        ];
        if (! empty($data['payment_status'])) {
            $updates['payment_status'] = $data['payment_status'];
        }
        $order->update($updates);

        // Cancelling restocks, releases the coupon, refunds online payments and emails the customer.
        if ($data['status'] === 'cancelled' && $was !== 'cancelled') {
            Orders::cancel($order, 'Cancelled by the store');

            return back()->with('success', 'Order '.$order->number.' cancelled.'.($order->payment_status === 'refunded' ? ' Refund started on Razorpay.' : ''));
        }

        $updates = ['status' => $data['status']];
        if ($data['status'] === 'shipped' && ! $order->shipped_at) {
            $updates['shipped_at'] = now();
        }
        if ($data['status'] === 'delivered') {
            $updates['delivered_at'] = now();
            if ($order->payment_method === 'cod') {
                $updates['payment_status'] = 'paid';
                $updates['paid_at'] = now();
            }
        }
        if ($was === 'cancelled' && $data['status'] !== 'cancelled') {
            $updates['cancelled_at'] = null;
            Orders::moveStock($order, -1);
        }

        $order->update($updates);

        if ($was !== $order->status) {
            Orders::notifyStatus($order);
        }

        return back()->with('success', 'Order '.$order->number.' updated: '.$order->statusLabel().'.');
    }

    /** Full refund of an online payment through Razorpay. */
    public function refund(Order $order)
    {
        if (! $order->isPaid() || $order->payment_method !== 'online') {
            return back()->with('error', 'Only paid online orders can be refunded here.');
        }

        return Orders::refund($order)
            ? back()->with('success', 'Refund of ₹'.number_format($order->total).' started on Razorpay.')
            : back()->with('error', 'Razorpay did not accept the refund. Check the Razorpay dashboard; a note was added to the order.');
    }
}
