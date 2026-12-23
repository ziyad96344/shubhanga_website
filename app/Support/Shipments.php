<?php

namespace App\Support;

use App\Models\Book;
use App\Models\Order;
use App\Support\Couriers\Courier;
use App\Support\Couriers\Delhivery;
use App\Support\Couriers\Shiprocket;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

/**
 * Parcels booked with a courier partner from the order page. The partner's tracking then
 * moves the order (shipped, out for delivery, delivered) and the customer gets the usual
 * emails. Without a partner, staff type the courier details by hand as before.
 */
class Shipments
{
    public const PARTNERS = ['shiprocket' => Shiprocket::class, 'delhivery' => Delhivery::class];

    /** Minutes between two looks at the same parcel. */
    private const FRESH = 30;

    public static function partner(string $key): Courier
    {
        return app(self::PARTNERS[$key] ?? throw new InvalidArgumentException("Unknown courier partner {$key}"));
    }

    /** @return array<string, string> the partners that are set up, the one chosen in Settings first */
    public static function available(): array
    {
        $chosen = config('services.courier.provider');
        if (! isset(self::PARTNERS[$chosen])) {
            return []; // "None" in Settings switches it off, whatever keys are saved.
        }

        $names = [];
        foreach (array_unique([$chosen, ...array_keys(self::PARTNERS)]) as $key) {
            $partner = static::partner($key);
            if ($partner->configured()) {
                $names[$key] = $partner->name();
            }
        }

        return $names;
    }

    /** Grams on the order with the packing. Null when a book has no weight filled in: staff must weigh the parcel. */
    public static function weight(Order $order): ?int
    {
        $grams = Book::whereIn('slug', $order->items->pluck('slug'))->pluck('weight', 'slug');
        if ($order->items->contains(fn ($item) => (int) ($grams[$item->slug] ?? 0) <= 0)) {
            return null;
        }

        return (int) $order->items->sum(fn ($item) => $grams[$item->slug] * $item->qty) + (int) config('services.courier.packing_grams');
    }

    /** Today when there is still time, otherwise the next day; never a Sunday. */
    public static function nextPickup(): string
    {
        $day = now()->hour < 12 ? now() : now()->addDay();

        return ($day->isSunday() ? $day->addDay() : $day)->toDateString();
    }

    /** What the partners send back in the x-api-key header. Made from APP_KEY, so there is nothing to store. */
    public static function webhookToken(): string
    {
        return substr(hash_hmac('sha256', 'courier-webhook', (string) config('app.key')), 0, 40);
    }

    /**
     * @param  array{weight: int, length: float, breadth: float, height: float}  $parcel  grams and centimetres
     * @return ?string a warning when the parcel is booked but the pickup is not
     *
     * @throws RuntimeException when it was not booked
     */
    public static function create(Order $order, string $key, array $parcel, ?string $pickupDate): ?string
    {
        return static::alone($order, function () use ($order, $key, $parcel, $pickupDate) {
            $order->refresh()->load('items');

            if (! $order->canBeShipped()) {
                throw new RuntimeException('This order cannot be booked: it is '.strtolower($order->statusLabel()).($order->hasParcel() ? ' and already has a parcel.' : '.'));
            }
            // Half booked with this partner earlier: go on with that one.
            if ($order->courier_provider && $order->courier_provider !== $key) {
                throw new RuntimeException('This order was started with '.static::partner($order->courier_provider)->name().'. Finish it there, or cancel that parcel first.');
            }

            $partner = static::partner($key);
            $before = $order->only(['courier', 'tracking_number', 'tracking_url']);
            if (! $order->courier_provider) {
                $order->update(['courier_provider' => $key, 'courier_status' => null, 'tracking_number' => null, 'tracking_url' => null]);
            }

            try {
                $partner->book($order, $parcel);
            } catch (Throwable $e) {
                // Nothing exists at the partner, so the order is as it was.
                if (blank($order->courier_shipment_id) && blank($order->tracking_number)) {
                    $order->update(['courier_provider' => null] + $before);
                }

                throw $e;
            }

            $order->update(['courier_status' => 'Booked', 'courier_synced_at' => now()]);
            $order->log("Parcel booked: {$order->courier}, AWB {$order->tracking_number}, through {$partner->name()}");

            // The customer hears that it is packed; "shipped" follows when the courier scans it.
            Orders::setStatus($order, 'packed');

            // The customer cancelled while the partner was answering: nothing may be collected.
            if ($order->refresh()->status === 'cancelled') {
                static::drop($order);

                throw new RuntimeException('The order was cancelled while the parcel was being booked, so the parcel was cancelled too.');
            }

            return $pickupDate ? static::askPickup($order, $partner, $pickupDate) : null;
        });
    }

    private static function askPickup(Order $order, Courier $partner, string $date): ?string
    {
        try {
            $partner->pickup($order, $date);
        } catch (RuntimeException $e) {
            $order->log('Pickup not booked. '.$e->getMessage());

            return 'The parcel is booked, but not its pickup. '.$e->getMessage();
        }
        $order->update(['courier_pickup_at' => $date]);

        return null;
    }

    /** @throws RuntimeException when the partner did not cancel it */
    public static function cancel(Order $order): void
    {
        static::alone($order, function () use ($order) {
            if ($order->refresh()->courier_provider) {
                static::drop($order);
            }
        });
    }

    /** Cancels at the partner and forgets its numbers. Only inside alone(). */
    private static function drop(Order $order): void
    {
        $partner = static::partner($order->courier_provider);
        $partner->cancel($order);
        $order->log(trim("Parcel cancelled: {$partner->name()} {$order->tracking_number}"));
        $order->update([
            'courier_provider' => null, 'courier_order_id' => null, 'courier_shipment_id' => null, 'courier_status' => null,
            'courier_pickup_at' => null, 'courier_synced_at' => null, 'expected_delivery_at' => null,
            'courier' => null, 'tracking_number' => null, 'tracking_url' => null,
            'courier_attempt' => $order->courier_attempt + 1,
        ]);
    }

    /** The order was cancelled: its parcel goes too. If the partner refuses, staff see it on the order. */
    public static function cancelWithOrder(Order $order): void
    {
        if (! $order->courier_provider) {
            return;
        }

        try {
            static::cancel($order);
        } catch (RuntimeException $e) {
            $order->log('Parcel NOT cancelled, cancel it in the courier panel. '.$e->getMessage());
        }
    }

    /**
     * Reads the tracking and moves the order along. Never backwards, and never to cancelled:
     * a parcel that is lost or coming back is for staff to decide.
     *
     * @throws RuntimeException when the partner cannot be read
     */
    public static function sync(Order $order): void
    {
        static::alone($order, function () use ($order) {
            $order->refresh();
            if (! $order->isTravelling()) {
                return;
            }

            $order->update(['courier_synced_at' => now()]);
            $partner = static::partner($order->courier_provider);
            if (! $news = $partner->track($order)) {
                return;
            }

            $changed = $news['label'] !== $order->courier_status;
            $updates = ['courier_status' => mb_substr($news['label'], 0, 120)];
            $expected = filled($news['expected']) ? rescue(fn () => Carbon::parse($news['expected']), null, report: false) : null;
            if ($expected?->isFuture()) {
                $updates['expected_delivery_at'] = $expected;
            }
            $order->update($updates);

            if ($news['trouble'] && $changed) {
                $order->log('Courier: '.$news['label'].'. Look at this parcel in the '.$partner->name().' panel.');
            }
            if ($news['stage'] && $order->stageIndex($news['stage']) > $order->stageIndex()) {
                Orders::setStatus($order, $news['stage']);
            }
        });
    }

    /** Looks at the parcels on their way that were not checked for a while. A partner that is down is tried again later. */
    public static function syncDue(int $limit): int
    {
        $orders = Order::whereNotNull('courier_provider')->whereNotNull('tracking_number')
            ->whereNotIn('status', ['delivered', 'cancelled'])
            ->where(fn ($q) => $q->whereNull('courier_synced_at')->orWhere('courier_synced_at', '<', now()->subMinutes(self::FRESH)))
            ->orderBy('courier_synced_at')->limit($limit)->get();
        $orders->each(fn (Order $order) => rescue(fn () => static::sync($order), report: false));

        return $orders->count();
    }

    /** In case the server's cron is not running: the admin's order list calls this, after the page is sent. */
    public static function refreshSome(): void
    {
        if (static::available() !== [] && Cache::add('shipments:refresh', 1, 300)) {
            \Illuminate\Support\defer(fn () => static::syncDue(5));
        }
    }

    /** One thing at a time per order: a double click must not book two parcels. */
    private static function alone(Order $order, callable $work): mixed
    {
        $lock = Cache::lock('shipment:'.$order->id, 120);
        if (! $lock->get()) {
            throw new RuntimeException('This parcel is being worked on right now. Wait a moment and reload the page.');
        }

        try {
            return $work();
        } finally {
            $lock->release();
        }
    }
}
