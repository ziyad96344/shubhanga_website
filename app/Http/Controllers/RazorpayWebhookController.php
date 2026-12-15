<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\Orders;
use App\Support\Razorpay;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Razorpay calls this server to server, so a payment is recorded even if
 * the customer closes the tab before Checkout posts back.
 * Razorpay Dashboard > Webhooks: payment.captured, payment.failed, order.paid, refund.processed.
 */
class RazorpayWebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        $body = $request->getContent();

        if (! Razorpay::checkWebhookSignature($body, $request->header('X-Razorpay-Signature'))) {
            Log::warning('Razorpay webhook with a bad signature', ['ip' => $request->ip()]);

            return response()->json(['ok' => false], 400);
        }

        $event = $request->input('event');
        $payment = $request->input('payload.payment.entity', []);
        $rzpOrderId = $payment['order_id'] ?? $request->input('payload.order.entity.id');

        $order = $rzpOrderId ? Order::with('items')->where('razorpay_order_id', $rzpOrderId)->first() : null;
        if (! $order) {
            return response()->json(['ok' => true, 'ignored' => 'unknown order']);
        }

        switch ($event) {
            case 'payment.captured':
            case 'order.paid':
                if (! empty($payment['id']) && ($payment['amount'] ?? 0) >= $order->total * 100) {
                    Orders::markPaid($order, $payment['id']);
                }
                break;

            case 'payment.failed':
                if (! $order->isPaid()) {
                    $order->update(['payment_status' => 'failed']);
                }
                break;

            case 'refund.processed':
                $refund = $request->input('payload.refund.entity', []);
                // Razorpay sends the sum of all refunds on the payment; the order counts as refunded once that is the full amount.
                $back = max((int) $order->refunded_amount, (int) round(($payment['amount_refunded'] ?? $refund['amount'] ?? $order->total * 100) / 100));
                $order->update([
                    'payment_status' => $back >= $order->total ? 'refunded' : $order->payment_status,
                    'razorpay_refund_id' => $refund['id'] ?? $order->razorpay_refund_id,
                    'refunded_amount' => $back,
                ]);
                break;
        }

        return response()->json(['ok' => true]);
    }
}
