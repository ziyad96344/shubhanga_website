<?php

namespace App\Support;

use App\Models\Book;
use App\Models\Content;
use App\Models\Coupon;
use App\Models\Order;

/** What delivery costs, and whether it and cash on delivery are possible, for an address. */
class Shipping
{
    /**
     * @return array{ok: bool, fee: int, message: ?string}
     */
    public static function quote(int $subtotal, string $method, int $weight = 0, ?string $state = null, ?string $pincode = null, bool $free = false): array
    {
        $zone = static::zone($state, $pincode);
        $pick = fn (string $key) => ($zone[$key] ?? null) === null || $zone[$key] === '' ? (int) config('site.shipping.'.$key) : (int) $zone[$key];

        if (! empty($zone['no_delivery'])) {
            return ['ok' => false, 'fee' => 0, 'message' => 'Sorry, we do not deliver to this address yet. Please contact us and we will try to help.'];
        }
        if ($method === 'cod' && $why = static::codProblem($subtotal, $zone)) {
            return ['ok' => false, 'fee' => 0, 'message' => $why];
        }
        if ($subtotal === 0) {
            return ['ok' => true, 'fee' => 0, 'message' => null];
        }

        // Free shipping is for prepaid orders; cash on delivery always pays the fee.
        $fee = ($method !== 'cod' && $subtotal >= $pick('free_from')) || $free
            ? 0
            : $pick('fee') + (int) ceil(max(0, $weight - 1000) / 1000) * $pick('per_kg');

        return ['ok' => true, 'fee' => $fee + ($method === 'cod' ? (int) config('site.shipping.cod_fee') : 0), 'message' => null];
    }

    /** The same for an order already placed. */
    public static function forOrder(Order $order, string $method): array
    {
        $weights = Book::whereIn('slug', $order->items->pluck('slug'))->pluck('weight', 'slug');

        return static::quote(
            $order->subtotal, $method,
            (int) $order->items->sum(fn ($item) => (int) ($weights[$item->slug] ?? 0) * $item->qty),
            $order->state, $order->pincode,
            $order->coupon_code && Coupon::where('code', $order->coupon_code)->where('free_shipping', true)->exists(),
        );
    }

    /** State for the first digits of a PIN code, where one prefix belongs to one state. Null when it could be several. */
    public static function stateOf(string $pincode): ?string
    {
        $prefix = (int) substr($pincode, 0, 2);

        return match (true) {
            str_starts_with($pincode, '403') => 'Goa',
            $prefix === 11 => 'Delhi',
            in_array($prefix, [12, 13], true) => 'Haryana',
            in_array($prefix, [14, 15], true) => 'Punjab',
            $prefix === 17 => 'Himachal Pradesh',
            in_array($prefix, [20, 21, 22, 23, 27, 28], true) => 'Uttar Pradesh',
            $prefix >= 30 && $prefix <= 34 => 'Rajasthan',
            in_array($prefix, [36, 37, 38], true) => 'Gujarat',
            $prefix >= 40 && $prefix <= 44 => 'Maharashtra',
            $prefix >= 45 && $prefix <= 48 => 'Madhya Pradesh',
            $prefix === 49 => 'Chhattisgarh',
            $prefix === 50 => 'Telangana',
            $prefix >= 51 && $prefix <= 53 => 'Andhra Pradesh',
            $prefix >= 56 && $prefix <= 59 => 'Karnataka',
            in_array($prefix, [61, 62, 63, 64], true) => 'Tamil Nadu',
            in_array($prefix, [70, 71, 72], true) => 'West Bengal',
            $prefix >= 75 && $prefix <= 77 => 'Odisha',
            $prefix === 78 => 'Assam',
            default => null,
        };
    }

    private static function codProblem(int $subtotal, ?array $zone): ?string
    {
        $min = (int) config('site.shipping.cod_min');
        $max = (int) config('site.shipping.cod_max');

        return match (true) {
            ! Cart::codEnabled() => 'Cash on delivery is not available right now. Please pay online.',
            ! empty($zone['no_cod']) => 'Cash on delivery is not available at this address.',
            $min > 0 && $subtotal < $min => 'Cash on delivery is for orders of ₹'.number_format($min).' or more.',
            $max > 0 && $subtotal > $max => 'Cash on delivery is for orders up to ₹'.number_format($max).'.',
            default => null,
        };
    }

    /** The zone an address falls in. A PIN code match wins over a state. */
    private static function zone(?string $state, ?string $pincode): ?array
    {
        if (! $state && ! $pincode) {
            return null;
        }
        $zones = Content::list('zone');
        $byPin = $pincode ? $zones->first(fn ($zone) => collect(preg_split('/[\s,]+/', (string) ($zone['pincodes'] ?? ''), -1, PREG_SPLIT_NO_EMPTY))
            ->contains(fn ($start) => str_starts_with($pincode, $start))) : null;

        return $byPin ?? ($state ? $zones->first(fn ($zone) => in_array($state, $zone['states'] ?? [], true)) : null);
    }
}
