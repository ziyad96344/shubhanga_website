<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * New pricing for the CBSE Class 10 page:
 *
 *  - Single books are 15% off their MRP (was 10%).
 *  - The complete set is 20% off the total MRP, so buying the set saves
 *    more than buying the six books one by one.
 *
 * The set is a real combo (a `bundle` book): it carries its own price and
 * is charged at exactly that price through the normal checkout, so the
 * price shown on the page is the price the customer pays.
 */
return new class extends Migration
{
    /** The six books the CBSE page sells, one of each makes the set. */
    private function parts()
    {
        return DB::table('books')
            ->where('is_active', true)
            ->where('series', 'Smart Scores')
            ->where('class', '10')
            ->whereNull('bundle')
            ->whereJsonContains('boards', 'CBSE')
            ->orderBy('sort_order')->orderBy('id')
            ->get();
    }

    public function up(): void
    {
        $now = now();
        $parts = $this->parts();
        if ($parts->isEmpty()) {
            return;
        }

        // Single books: 15% off MRP.
        foreach ($parts as $book) {
            DB::table('books')->where('id', $book->id)->update([
                'price' => (int) round($book->mrp * 0.85),
                'updated_at' => $now,
            ]);
        }

        // The set: 20% off the total MRP, charged as its own bundle line.
        $mrp = (int) $parts->sum('mrp');
        $ids = $parts->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
        $price = (int) round($mrp * 0.80);

        $existing = DB::table('books')->where('slug', 'class-10-full-set')->first();
        $data = [
            'title' => 'Smart Scores',
            'subject' => 'Complete CBSE Class 10 Set',
            'subject_filter' => 'Sets',
            'series' => 'Smart Scores',
            'class' => '10',
            'section' => 'CBSE High School',
            'boards' => json_encode(['CBSE']),
            'type' => 'Practice books',
            'image' => '/images/cbse/class10/full-set.webp',
            'description' => "The complete Smart Scores CBSE Class 10 set: every subject in one order \u2014 English, Mathematics, Science (Parts 1 and 2), Social Science and Hindi \u2014 each strictly updated as per the latest CBSE syllabus, with the last 10 years' solved board papers. Buy the set and save more than buying the books one by one.",
            'mrp' => $mrp,
            'price' => $price,
            'bundle' => json_encode($ids),
            'is_active' => true,
            'cover_pending' => false,
            'updated_at' => $now,
        ];

        if ($existing) {
            DB::table('books')->where('id', $existing->id)->update($data);
        } else {
            DB::table('books')->insert($data + [
                'slug' => 'class-10-full-set',
                'stock' => 0,
                'sort_order' => (int) DB::table('books')->max('sort_order') + 1,
                'created_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        // Prices are not put back: orders may have been placed at them.
        // The set bundle stays, as orders may reference it.
    }
};
