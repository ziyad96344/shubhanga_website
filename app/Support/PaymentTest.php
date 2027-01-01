<?php

namespace App\Support;

use App\Models\Book;

/**
 * TEMPORARY: a Rs 2 item for checking a real payment from start to finish.
 *
 * It is bought only from its own link, /cbse/checkout/{SLUG}, and is delivered
 * free. Book::active() leaves it out, so no shop page, search or sitemap shows
 * it. The link stops working at UNTIL. To remove it, delete this class and the
 * places that use it, then delete the book in the admin.
 */
class PaymentTest
{
    public const SLUG = 'payment-test-7k2m9q';

    private const UNTIL = '2027-01-08';

    public static function open(): bool
    {
        return now()->lt(self::UNTIL);
    }

    /** The item in the shape the cart and the checkout read, or null once it is closed or used up. */
    public static function row(): ?array
    {
        if (! self::open()) {
            return null;
        }

        // Made on first use, so a deploy without migrations is enough.
        $book = Book::firstOrCreate(['slug' => self::SLUG], [
            'title' => 'Payment test', 'subject' => 'do not ship', 'subject_filter' => 'Mathematics', 'series' => 'Payment test',
            'class' => '10', 'section' => 'CBSE High School', 'boards' => ['CBSE'], 'type' => 'Guides',
            'mrp' => 2, 'price' => 2, 'stock' => 20, 'is_active' => true, 'sort_order' => 9999,
        ]);
        $row = $book->toCatalogArray();

        return $row['stock'] < 1 ? null : array_replace($row, [
            'name' => 'Payment test (do not ship)',
            'class_label' => 'Test',
            'board_label' => 'Test',
        ]);
    }
}
