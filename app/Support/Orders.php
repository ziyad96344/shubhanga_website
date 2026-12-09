<?php

namespace App\Support;

use App\Mail\NewOrderAlert;
use App\Mail\OrderPlaced;
use App\Mail\OrderStatusUpdated;
use App\Models\Book;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Order state changes shared by checkout, the customer account, the
 * Razorpay webhook and the admin panel, so each path behaves the same.
 */
class Orders
{
    /**
     * Marks an online order as paid. Safe to call twice (Checkout callback
     * and webhook both arrive): only the first call sends the emails.
     */
    public static function markPaid(Order $order, string $paymentId): bool
    {
        $changed = DB::transaction(function () use ($order, $paymentId) {
            $fresh = Order::lockForUpdate()->find($order->id);
            if ($fresh->payment_status === 'paid') {
                return false;
            }

            $fresh->update([
                'payment_status' => 'paid',
                'status' => $fresh->status === 'awaiting_payment' ? 'placed' : $fresh->status,
                'razorpay_payment_id' => $paymentId,
                'paid_at' => now(),
            ]);

            return true;
        });

        $order->refresh();

        if ($changed) {
            static::notifyPlaced($order);

            // Paid after the customer cancelled (late webhook): give it back.
            if ($order->status === 'cancelled') {
                static::refund($order);
            }
        }

        return $changed;
    }

    /**
     * Cancels an order: stock goes back, coupon use is released, an online
     * payment is refunded through Razorpay, and the customer is told.
     */
    public static function cancel(Order $order, string $reason, bool $notify = true, ?\Closure $onlyIf = null): void
    {
        if ($order->status === 'cancelled') {
            return;
        }

        // Re-read the row under a lock so a payment (webhook or verify) landing
        // at the same moment is seen here and the refund decision below uses
        // the fresh state. $onlyIf lets a caller (the unpaid-order expiry)
        // re-check its own condition on that locked row.
        $cancelled = DB::transaction(function () use ($order, $reason, $onlyIf) {
            $fresh = Order::whereKey($order->getKey())->lockForUpdate()->first();
            if (! $fresh || $fresh->status === 'cancelled' || ($onlyIf && ! $onlyIf($fresh))) {
                return false;
            }
            $order->setRawAttributes($fresh->getAttributes(), true);

            $order->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);
            static::moveStock($order, +1);
            if ($order->coupon_code) {
                \App\Models\Coupon::where('code', $order->coupon_code)->where('used_count', '>', 0)->decrement('used_count');
            }

            return true;
        });

        if (! $cancelled) {
            $order->refresh();

            return;
        }

        if ($order->isPaid() && $order->payment_method === 'online') {
            static::refund($order);
        }

        if ($notify) {
            static::notifyStatus($order);
        }
    }

    /** Full refund of an online payment; records the refund on the order. */
    public static function refund(Order $order): bool
    {
        if ($order->payment_status === 'refunded' || ! $order->razorpay_payment_id) {
            return false;
        }

        $refundId = Razorpay::refund($order);
        if (! $refundId) {
            $order->update(['admin_notes' => trim($order->admin_notes."\nAutomatic refund failed on ".now()->format('j M Y H:i').'. Refund from the Razorpay dashboard.')]);

            return false;
        }

        $order->update([
            'payment_status' => 'refunded',
            'razorpay_refund_id' => $refundId,
            'refunded_amount' => $order->total,
        ]);

        return true;
    }

    /** +1 puts the order's books back on the shelf, -1 takes them again. */
    public static function moveStock(Order $order, int $direction): void
    {
        foreach ($order->items as $item) {
            $book = Book::where('slug', $item->slug)->first();
            if (! $book) {
                continue;
            }
            if ($direction > 0) {
                $book->increment('stock', $item->qty);
                $book->decrement('sold_count', min($item->qty, $book->sold_count));
            } else {
                $book->decrement('stock', min($item->qty, $book->stock));
                $book->increment('sold_count', $item->qty);
            }
        }
    }

    /** Confirmation to the customer and an alert to the store. Each is tried on its own, so one failure does not stop the other. */
    public static function notifyPlaced(Order $order): void
    {
        $order->loadMissing('items');

        static::send(fn () => Mail::to($order->email, $order->name)->send(new OrderPlaced($order)), $order);
        static::send(fn () => Mail::to(config('site.notify_email') ?: config('site.contact.email'))->send(new NewOrderAlert($order)), $order);
    }

    public static function notifyStatus(Order $order): void
    {
        $lines = [
            'packed' => 'Your order is packed and will be handed to the courier soon.',
            'shipped' => 'Your order is on its way.'.($order->tracking_number ? ' Tracking number: '.$order->tracking_number.'.' : ''),
            'delivered' => 'Your order has been delivered. Thank you for choosing Shubhanga.',
            'cancelled' => 'Your order has been cancelled.'.match ($order->payment_status) {
                'refunded' => ' A refund of ₹'.number_format($order->refunded_amount).' has been started and reaches your account in 5 to 7 working days.',
                'paid' => ' Your refund will reach you in 5 to 7 working days.',
                default => '',
            },
        ];
        if (! isset($lines[$order->status])) {
            return;
        }

        static::send(fn () => Mail::to($order->email, $order->name)->send(new OrderStatusUpdated($order, $lines[$order->status])), $order);
    }

    private static function send(callable $mail, Order $order): void
    {
        try {
            $mail();
        } catch (\Throwable $e) {
            Log::warning('Order mail failed', ['order' => $order->number, 'error' => $e->getMessage()]);
        }
    }
}
