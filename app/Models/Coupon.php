<?php

namespace App\Models;

use App\Support\Catalog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    /** What a coupon can be limited to: a kind of category, or chosen books. */
    public const LIMITS = ['section' => 'Sections', 'board' => 'Boards', 'class' => 'Grades', 'subject' => 'Subjects', 'type' => 'Book types', 'books' => 'Chosen books'];

    protected $fillable = [
        'code', 'type', 'value', 'min_cart_value', 'max_uses', 'used_count', 'expires_at', 'is_active',
        'starts_at', 'max_discount', 'per_customer', 'first_order', 'free_shipping', 'automatic', 'applies_kind', 'applies_to',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
            'first_order' => 'boolean',
            'free_shipping' => 'boolean',
            'automatic' => 'boolean',
            'applies_to' => 'array',
        ];
    }

    /**
     * Looks up a code and checks it can be used on these cart lines.
     * `$who` (email, phone, user_id) is known once the customer signs in or
     * fills in checkout; the per-customer rules wait until then.
     * Returns [coupon|null, error|null].
     */
    public static function check(?string $code, int $subtotal, array $items = [], ?array $who = null): array
    {
        $code = strtoupper(trim((string) $code));
        if ($code === '') {
            return [null, null];
        }

        $coupon = static::where('code', $code)->first();
        $error = $coupon && $coupon->is_active ? $coupon->problem($subtotal, $items, $who) : 'This coupon code is not valid.';

        return $error ? [null, $error] : [$coupon, null];
    }

    /** The offer that applies by itself and takes the most off this cart. */
    public static function bestAutomatic(int $subtotal, array $items, ?array $who): ?self
    {
        if ($subtotal <= 0) {
            return null;
        }

        return static::where('automatic', true)->where('is_active', true)->get()
            // An offer tied to the customer only shows once we know who they are.
            ->filter(fn (self $c) => ($who || ! ($c->per_customer || $c->first_order)) && ! $c->problem($subtotal, $items, $who))
            ->sortByDesc(fn (self $c) => $c->discountFor($c->eligible($subtotal, $items)) * 10 + ($c->free_shipping ? 1 : 0))
            ->first();
    }

    /** Why the coupon cannot be used right now, or null when it can. */
    public function problem(int $subtotal, array $items = [], ?array $who = null): ?string
    {
        return match (true) {
            // The CBSE page's own offer (Admin > Settings) is not accepted anywhere else on the website.
            $this->onlyOnCbsePage() && ! request()->routeIs('cbse.*') => 'This coupon code is not valid.',
            $this->starts_at && $this->starts_at->isFuture() => 'This coupon starts on '.$this->starts_at->format('j F').'.',
            // "Expires on" is a date: the coupon works until the end of that day.
            $this->expires_at && $this->expires_at->copy()->endOfDay()->isPast() => 'This coupon has expired.',
            $this->max_uses && $this->used_count >= $this->max_uses => 'This coupon has been fully used.',
            $this->min_cart_value && $subtotal < $this->min_cart_value => 'Add books worth ₹'.number_format($this->min_cart_value).' or more to use this coupon.',
            $this->applies_kind && $this->eligible($subtotal, $items) <= 0 => 'This coupon is not for the books in your cart.',
            $who && $this->first_order && $this->ordersBy($who)->exists() => 'This coupon is for a first order only.',
            $who && $this->per_customer && $this->ordersBy($who)->where('coupon_code', $this->code)->count() >= $this->per_customer => 'You have already used this coupon.',
            default => null,
        };
    }

    /** The coupon picked for the CBSE landing page in Admin > Settings. */
    public function onlyOnCbsePage(): bool
    {
        $code = strtoupper(trim((string) config('site.cbse.coupon')));

        return $code !== '' && $this->code === $code;
    }

    private function ordersBy(array $who): Builder
    {
        $who = array_filter(array_intersect_key($who, ['email' => 1, 'phone' => 1, 'user_id' => 1]));

        return Order::where('status', '!=', 'cancelled')->where(function ($query) use ($who) {
            $query->whereRaw('1 = 0');
            foreach ($who as $column => $value) {
                $query->orWhere($column, $value);
            }
        });
    }

    /** The part of the cart this coupon counts. */
    public function eligible(int $subtotal, array $items): int
    {
        if (! $this->applies_kind) {
            return $subtotal;
        }
        $books = Catalog::books()->keyBy('slug');
        $allowed = array_map('strval', $this->applies_to ?? []);

        return (int) collect($items)->filter(function ($item) use ($books, $allowed) {
            $book = $books->get($item['id']);

            return $book && match ($this->applies_kind) {
                'board' => (bool) array_intersect($book['boards'], $allowed),
                'books' => in_array((string) ($book['id'] ?? ''), $allowed, true),
                default => in_array((string) $book[$this->applies_kind], $allowed, true),
            };
        })->sum('line_total');
    }

    /** Rupees off, given the part of the cart that counts. */
    public function discountFor(int $eligible): int
    {
        $discount = $this->type === 'percent' ? (int) floor($eligible * $this->value / 100) : (int) $this->value;
        if ($this->max_discount) {
            $discount = min($discount, $this->max_discount);
        }

        return min($discount, $eligible);
    }

    public function label(): string
    {
        $parts = [];
        if ($this->value > 0) {
            $parts[] = $this->type === 'percent'
                ? $this->value.'% off'.($this->max_discount ? ' up to ₹'.number_format($this->max_discount) : '')
                : '₹'.number_format($this->value).' off';
        }
        if ($this->free_shipping) {
            $parts[] = 'free shipping';
        }

        return ucfirst(implode(' and ', $parts));
    }
}
