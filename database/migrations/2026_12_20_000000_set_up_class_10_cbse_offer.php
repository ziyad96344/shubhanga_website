<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * The CBSE page now sells only the Smart Scores Class 10 books, at the
 * prices in the ad copy kit: the MRP below, 10% off it as the selling
 * price, and 2000 copies of each in stock.
 *
 * The page's old 20% coupon (CBSE20) is taken off the page so it does not
 * stack on the 10% price. The coupon itself stays as the owner set it.
 */
return new class extends Migration
{
    /** Word in the book's subject => MRP from the ad copy kit. */
    private const MRP = [
        'English' => 1319,
        'Math' => 1119,
        'Physics' => 669,
        'Biology' => 569,
        'Social' => 1309,
        'Hindi' => 749,
    ];

    public function up(): void
    {
        $now = now();
        $books = DB::table('books')->where('series', 'Smart Scores')->where('class', '10')->get();

        foreach ($books as $book) {
            $mrp = null;
            foreach (self::MRP as $word => $price) {
                if (stripos((string) $book->subject.' '.$book->listed_as, $word) !== false) {
                    $mrp = $price;
                    break;
                }
            }
            if (! $mrp) {
                continue;
            }

            $stock = 2000;
            DB::table('books')->where('id', $book->id)->update([
                'mrp' => $mrp,
                'price' => (int) round($mrp * 0.9),
                'sale_price' => null,
                'stock' => $stock,
                'is_active' => true,
                'updated_at' => $now,
            ]);

            // Keep the stock history in step, as the admin does.
            if (DB::getSchemaBuilder()->hasTable('stock_movements') && $stock !== (int) $book->stock) {
                DB::table('stock_movements')->insert([
                    'book_id' => $book->id,
                    'change' => $stock - (int) $book->stock,
                    'balance' => $stock,
                    'reason' => 'Class 10 CBSE offer: stock set to 2000',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        DB::table('settings')->where('key', 'cbse_coupon')->where('value', 'CBSE20')->update(['value' => '', 'updated_at' => $now]);

        Cache::forget('settings.all');
    }

    public function down(): void
    {
        // Prices and stock are not put back: orders may have been placed at them.
    }
};
