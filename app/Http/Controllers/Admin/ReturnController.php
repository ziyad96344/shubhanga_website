<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\Notice;
use App\Models\OrderReturn;
use App\Support\Orders;
use App\Support\Stock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Return and replacement requests made from the customer's order page. */
class ReturnController extends Controller
{
    public function index(Request $request)
    {
        return view('admin.returns.index', [
            'returns' => OrderReturn::with('order.items')->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))->latest()->paginate(20)->withQueryString(),
            'counts' => OrderReturn::selectRaw('status, COUNT(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function update(Request $request, OrderReturn $return)
    {
        $return->load('order.items');
        $order = $return->order;
        $next = ['requested' => ['approved', 'rejected'], 'approved' => ['received', 'rejected']][$return->status] ?? [];
        $data = $request->validate([
            'status' => ['required', Rule::in($next)],
            'note' => ['nullable', 'string', 'max:500'],
            'restock' => ['nullable', 'boolean'],
            'refund' => ['nullable', 'integer', 'min:0', 'max:'.$order->refundable()],
        ], ['status.in' => 'This return has already been dealt with.', 'refund.max' => 'At most ₹'.number_format($order->refundable()).' is left to refund on this order.']);
        $refund = $data['status'] === 'received' ? (int) ($data['refund'] ?? 0) : 0;

        // The money goes first: if Razorpay refuses, nothing else is marked as done.
        if ($refund > 0 && $order->payment_method === 'online' && ! Orders::refund($order, $refund)) {
            return back()->with('error', 'Razorpay did not accept the refund, so the return is still open. Check the Razorpay dashboard.');
        }

        DB::transaction(function () use ($return, $order, $data, $refund, $request) {
            if ($refund > 0 && $order->payment_method !== 'online') {
                Orders::recordRefund($order, $refund);
            }
            if ($data['status'] === 'received' && $request->boolean('restock')) {
                foreach ($return->lines() as [$item, $qty]) {
                    Stock::giveBack($item, $qty, 'Return on order '.$order->number);
                }
            }
            $return->update(['status' => $data['status'], 'note' => $data['note'] ?? $return->note, 'refunded' => $refund]);
            $order->log('Return '.strtolower(OrderReturn::STATUSES[$data['status']]));
        });

        $lines = ['Hello '.strtok($order->name, ' ').',', match ($data['status']) {
            'approved' => 'Your return request is approved. We will contact you about the pickup.',
            'rejected' => 'We could not accept this return request.',
            default => 'We have received the books you sent back.'.($refund ? ' ₹'.number_format($refund).' has been refunded.' : ($return->wants === 'replacement' ? ' Your replacement will be sent soon.' : '')),
        }];
        if ($return->note) {
            $lines[] = $return->note;
        }
        Orders::notify($order, new Notice('Return for order '.$order->number, $lines));

        return back()->with('success', 'Return for '.$order->number.': '.strtolower(OrderReturn::STATUSES[$data['status']]).'.');
    }
}
