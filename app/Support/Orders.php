<?php

namespace App\Support;

use App\Mail\NewOrderAlert;
use App\Mail\OrderPlaced;
use App\Mail\OrderStatusUpdated;
use App\Models\Book;
use App\Models\Coupon;
use App\Models\Order;
use Illuminate\Mail\Mailable;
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
            // A refunded order was paid once already; a late webhook must not open it again.
            if (in_array($fresh->payment_status, ['paid', 'refunded'], true)) {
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
            foreach ($order->items as $item) {
                Stock::giveBack($item, $item->qty, 'Order '.$order->number.' cancelled');
            }
            if ($order->coupon_code) {
                Coupon::where('code', $order->coupon_code)->where('used_count', '>', 0)->decrement('used_count');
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

        Shipments::cancelWithOrder($order);

        if ($notify) {
            static::notifyStatus($order);
        }
    }

    /**
     * Moves an order to a new status from the admin panel, with everything
     * that follows from it. Returns why it could not, or null.
     */
    public static function setStatus(Order $order, string $status): ?string
    {
        $was = $order->status;
        if ($status === $was) {
            return null;
        }
        if (! $order->canMoveTo($status)) {
            return static::cannotMove($order, $status);
        }

        if ($status === 'cancelled') {
            // Books that came back through a return are already in stock.
            if ($order->returns()->where('status', 'received')->exists()) {
                return 'Books from order '.$order->number.' were already returned, so it cannot be cancelled.';
            }
            static::cancel($order, 'Cancelled by the store');

            return null;
        }

        // Judged on the locked row: the customer may have cancelled since this order was read.
        $problem = DB::transaction(function () use ($order, $status) {
            $order->setRawAttributes(Order::whereKey($order->getKey())->lockForUpdate()->firstOrFail()->getAttributes(), true);
            $was = $order->status;
            if (! $order->canMoveTo($status)) {
                return static::cannotMove($order, $status);
            }

            $updates = ['status' => $status];
            if (in_array($status, ['shipped', 'out_for_delivery', 'delivered'], true) && ! $order->shipped_at) {
                $updates['shipped_at'] = now();
            }
            if ($status === 'delivered') {
                $updates['delivered_at'] = now();
                if ($order->payment_method === 'cod' && $order->payment_status !== 'refunded') {
                    $updates['payment_status'] = 'paid';
                    $updates['paid_at'] = now();
                }
            }

            if ($was === 'cancelled') {
                // A refunded order has had its money sent back: reopening it would ship books nobody paid for.
                if ($order->payment_status === 'refunded' || $order->razorpay_refund_id) {
                    return 'Order '.$order->number.' was refunded, so it cannot be reopened. Ask the customer to place a new order.';
                }
                try {
                    DB::transaction(function () use ($order) {
                        foreach ($order->items as $item) {
                            if ($book = Book::where('slug', $item->slug)->lockForUpdate()->first()) {
                                Stock::take($book, $item->qty, $order->number);
                            }
                        }
                    });
                } catch (OutOfStock $e) {
                    return 'Order '.$order->number.' cannot be reopened: '.$e->getMessage();
                }
                $updates['cancelled_at'] = null;
                $updates['cancel_reason'] = null;
            }

            $order->update($updates);

            return null;
        });

        if (! $problem) {
            static::notifyStatus($order);
        }

        return $problem;
    }

    private static function cannotMove(Order $order, string $status): string
    {
        return 'Order '.$order->number.' is '.strtolower($order->statusLabel()).', so it cannot be moved to '.strtolower(Order::STATUS_LABELS[$status] ?? $status).'.';
    }

    /** Refund of an online payment through Razorpay, in full or for some rupees. Records it on the order. */
    public static function refund(Order $order, ?int $amount = null): bool
    {
        $left = $order->refundable();
        $amount = min($amount ?? $left, $left);
        if ($order->payment_status === 'refunded' || ! $order->razorpay_payment_id || $amount <= 0) {
            return false;
        }

        $refundId = Razorpay::refund($order, $amount);
        if (! $refundId) {
            $order->update(['admin_notes' => trim($order->admin_notes."\nAutomatic refund failed on ".now()->format('j M Y H:i').'. Refund from the Razorpay dashboard.')]);

            return false;
        }

        static::recordRefund($order, $amount, $refundId);

        return true;
    }

    /** Adds money given back to the order. It counts as refunded once all of it is back. */
    public static function recordRefund(Order $order, int $amount, ?string $refundId = null): void
    {
        $total = min($order->total, (int) $order->refunded_amount + $amount);
        $order->update(array_filter(['razorpay_refund_id' => $refundId]) + [
            'refunded_amount' => $total,
            'payment_status' => $total >= $order->total ? 'refunded' : $order->payment_status,
        ]);
        $order->log('₹'.number_format($amount).' refunded'.($refundId ? ' through Razorpay' : ' by hand'));
    }

    /** Confirmation to the customer and an alert to the store. Each is tried on its own, so one failure does not stop the other. */
    public static function notifyPlaced(Order $order): void
    {
        $order->loadMissing('items');

        static::notify($order, new OrderPlaced($order));
        static::send(fn () => Mail::to(config('site.notify_email') ?: config('site.contact.email'))->send(new NewOrderAlert($order)), $order);
    }

    public static function notifyStatus(Order $order): void
    {
        $lines = [
            'packed' => 'Your order is packed and will be handed to the courier soon.',
            'shipped' => 'Your order is on its way'.($order->courier ? ' with '.$order->courier : '').'.'
                .($order->tracking_number ? ' Tracking number: '.$order->tracking_number.'.' : '')
                .($order->tracking_url ? ' Follow it here: '.$order->tracking_url : ''),
            'out_for_delivery' => 'Your order is out for delivery and should reach you today.'
                .($order->payment_method === 'cod' && ! $order->isPaid() ? ' Please keep ₹'.number_format($order->total).' ready to pay on delivery.' : ''),
            'delivered' => 'Your order has been delivered. Thank you for choosing Shubhanga. Your invoice is attached.',
            'cancelled' => 'Your order has been cancelled.'.match ($order->payment_status) {
                'refunded' => ' A refund of ₹'.number_format($order->refunded_amount).' has been started and reaches your account in 5 to 7 working days.',
                'paid' => ' Your refund will reach you in 5 to 7 working days.',
                default => '',
            },
        ];
        if (! isset($lines[$order->status])) {
            return;
        }

        static::notify($order, new OrderStatusUpdated($order, $lines[$order->status]));
    }

    /** Any email to the customer of an order. A mail problem never breaks the change itself. */
    public static function notify(Order $order, Mailable $mail): void
    {
        // Orders entered by the store may have no email.
        if ($order->email) {
            static::send(fn () => Mail::to($order->email, $order->name)->send($mail), $order);
        }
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
