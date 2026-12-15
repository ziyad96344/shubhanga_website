<?php

namespace App\Support;

use App\Models\Book;
use App\Models\OrderItem;
use App\Models\StockMovement;

/**
 * Every stock change goes through the Book model, which writes the history
 * line. A combo has no stock of its own: selling one takes a copy of each
 * book in it.
 */
class Stock
{
    private static string $reason = '';

    /** Runs a change with the reason written in the stock history. */
    public static function because(string $reason, callable $change): mixed
    {
        $before = self::$reason;
        self::$reason = $reason;
        try {
            return $change();
        } finally {
            self::$reason = $before;
        }
    }

    /** Called by the Book model after its stock changed. */
    public static function record(Book $book, int $change): void
    {
        if ($change !== 0) {
            StockMovement::create([
                'book_id' => $book->id, 'change' => $change, 'balance' => $book->stock,
                'reason' => mb_substr(self::$reason ?: 'Changed in the admin', 0, 160),
                'user_id' => auth()->user()?->isStaff() ? auth()->id() : null,
            ]);
        }
    }

    /**
     * Takes copies for an order, inside the caller's transaction.
     * Returns the ids of the books taken when this is a combo.
     *
     * @throws OutOfStock
     */
    public static function take(Book $book, int $qty, string $orderNumber): ?array
    {
        $parts = $book->bundle ? Book::whereIn('id', $book->bundle)->orderBy('id')->lockForUpdate()->get() : collect([$book]);
        $left = $book->is_active ? (int) ($parts->count() < count($book->bundle ?: [1]) ? 0 : $parts->min('stock')) : 0;
        if ($left < $qty) {
            throw new OutOfStock($left, $book->displayName());
        }

        static::because('Order '.$orderNumber, fn () => $parts->each(fn (Book $part) => $part->update(['stock' => $part->stock - $qty])));
        $book->increment('sold_count', $qty);

        return $book->bundle ?: null;
    }

    /** Puts copies of an order line back on the shelf. */
    public static function giveBack(OrderItem $item, int $qty, string $reason): void
    {
        $sold = Book::where('slug', $item->slug)->first();
        $parts = $item->bundle ? Book::whereIn('id', $item->bundle)->lockForUpdate()->get() : Book::where('slug', $item->slug)->lockForUpdate()->get();

        static::because($reason, fn () => $parts->each(fn (Book $part) => $part->update(['stock' => $part->stock + $qty])));
        $sold?->decrement('sold_count', min($qty, $sold->sold_count));
    }
}
