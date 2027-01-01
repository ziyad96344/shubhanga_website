<?php

namespace App\Support;

use App\Models\BookRedirect;
use App\Models\Coupon;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Session cart. Stores only slug => quantity; names and prices always come
 * from the catalogue, so a visitor can never change what they pay.
 *
 * For a signed-in customer the same array is also saved on the user row,
 * so the cart follows them to another device and survives logging out.
 */
class Cart
{
    public const MAX_QTY = 50;

    private const KEY = 'cart';

    public static function raw(): array
    {
        return session(self::KEY, []);
    }

    public static function add(string $slug, int $qty = 1): void
    {
        $cart = static::raw();
        $cart[$slug] = min(self::MAX_QTY, ($cart[$slug] ?? 0) + max(1, $qty));
        static::put($cart);
    }

    public static function set(string $slug, int $qty): void
    {
        $cart = static::raw();
        if ($qty <= 0) {
            unset($cart[$slug]);
        } else {
            $cart[$slug] = min(self::MAX_QTY, $qty);
        }
        static::put($cart);
    }

    public static function clear(): void
    {
        static::put([]);
    }

    private static function put(array $cart): void
    {
        session([self::KEY => $cart]);

        $user = auth()->user();
        if ($user && ! $user->isStaff()) {
            $user->forceFill(['cart' => $cart ?: null, 'cart_updated_at' => $cart ? now() : null])->saveQuietly();
        }
    }

    /**
     * On sign-in, combine the cart built as a guest with the one saved on
     * the account (higher quantity wins), and keep both copies in step.
     */
    public static function mergeForUser(User $user): void
    {
        if ($user->isStaff()) {
            return;
        }

        $merged = (array) ($user->cart ?? []);
        foreach (static::raw() as $slug => $qty) {
            $merged[$slug] = min(self::MAX_QTY, max((int) $qty, (int) ($merged[$slug] ?? 0)));
        }

        static::put($merged);
    }

    public static function freeFrom(): int
    {
        return (int) config('site.shipping.free_from', 499);
    }

    /** Cash on delivery can be switched off in Admin > Settings, but only while online payment works: one way to pay always stays open. */
    public static function codEnabled(): bool
    {
        return (bool) config('site.cod_enabled', true) || ! Razorpay::enabled();
    }

    /** Books renamed while in the cart move to their new address. */
    private static function followRenames(Collection $books): void
    {
        $cart = static::raw();
        $changed = false;
        foreach ($cart as $slug => $qty) {
            if (! $books->has($slug) && $new = BookRedirect::currentSlug((string) $slug)) {
                unset($cart[$slug]);
                $cart[$new] = min(self::MAX_QTY, ($cart[$new] ?? 0) + $qty);
                $changed = true;
            }
        }
        if ($changed) {
            static::put($cart);
        }
    }

    /**
     * Everything the drawer, cart page and checkout need.
     */
    public static function summary(): array
    {
        $books = Catalog::books()->keyBy('slug');
        if (isset(static::raw()[PaymentTest::SLUG]) && $test = PaymentTest::row()) {
            $books->put(PaymentTest::SLUG, $test);
        }
        static::followRenames($books);
        $items = [];

        foreach (static::raw() as $slug => $qty) {
            $book = $books->get($slug);
            if (! $book || $book['stock'] <= 0) {
                continue; // book removed from the catalogue or sold out
            }
            $qty = min($qty, $book['stock']);
            $items[] = [
                'id' => $slug,
                'name' => $book['name'],
                'meta' => $book['class_label'].', '.$book['board_label'],
                'image' => $book['image'] ?: asset('images/books/placeholder.webp'),
                'url' => route('books.show', $slug),
                'price' => $book['price'],
                'qty' => $qty,
                'weight' => (int) ($book['weight'] ?? 0) * $qty,
                'line_total' => $book['price'] * $qty,
            ];
        }

        $subtotal = array_sum(array_column($items, 'line_total'));

        // A coupon applied at checkout stays in the session and is
        // re-checked here, so an expired or used-up code drops off.
        // Without one, the best automatic offer applies.
        $user = auth()->user();
        $who = $user ? ['email' => $user->email, 'phone' => $user->phone, 'user_id' => $user->id] : null;
        [$coupon] = Coupon::check(session('coupon'), $subtotal, $items, $who);
        if (! $coupon && ! session('no_offers')) {
            $coupon = Coupon::bestAutomatic($subtotal, $items, $who);
        }
        $discount = $coupon ? $coupon->discountFor($coupon->eligible($subtotal, $items)) : 0;
        $weight = array_sum(array_column($items, 'weight'));
        $freeShipping = $coupon?->free_shipping || array_column($items, 'id') === [PaymentTest::SLUG];

        return [
            'items' => $items,
            'count' => array_sum(array_column($items, 'qty')),
            'subtotal' => $subtotal,
            'discount' => $discount,
            'coupon' => $coupon ? ['code' => $coupon->code, 'label' => $coupon->label(), 'automatic' => $coupon->automatic] : null,
            'weight' => $weight,
            'free_shipping' => $freeShipping,
            'shipping' => Shipping::quote($subtotal, 'online', $weight, free: $freeShipping)['fee'],
            'free_from' => static::freeFrom(),
        ];
    }
}
