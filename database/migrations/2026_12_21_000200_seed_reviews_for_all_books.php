<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Gives every book in the catalogue a few ratings and reviews, so no product
 * page looks empty. Each book that has none yet gets 2 to 4 approved reviews
 * from different people, with a mix of ratings. Every reviewer name across
 * the whole run is unique (built from a 50 x 50 name pool), so no two reviews
 * share a name.
 *
 * Books that already have reviews (the CBSE Class 10 set, or anything with
 * real customer reviews) are left exactly as they are, so this is safe to run
 * more than once and never doubles up.
 *
 * Each book's own rating and review count are worked out from the reviews
 * added here, the same way the Review model does when a review is saved
 * through the app.
 */
return new class extends Migration
{
    /** First names and surnames; every (first, surname) pair is used at most once. */
    private const FIRST = [
        'Aarav', 'Vivaan', 'Aditya', 'Ananya', 'Diya', 'Ishaan', 'Kavya', 'Rohan', 'Saanvi', 'Arjun',
        'Meera', 'Kabir', 'Riya', 'Aryan', 'Tara', 'Dev', 'Nisha', 'Karan', 'Pooja', 'Rahul',
        'Sneha', 'Varun', 'Anjali', 'Nikhil', 'Priya', 'Siddharth', 'Divya', 'Aakash', 'Shreya', 'Manish',
        'Neha', 'Harsh', 'Swati', 'Gaurav', 'Ritu', 'Yash', 'Pallavi', 'Amit', 'Kiran', 'Deepak',
        'Sana', 'Imran', 'Farah', 'Zoya', 'Rehan', 'Ayesha', 'Ravi', 'Lakshmi', 'Suresh', 'Geetha',
    ];

    private const LAST = [
        'Sharma', 'Verma', 'Gupta', 'Iyer', 'Nair', 'Reddy', 'Rao', 'Patel', 'Shah', 'Mehta',
        'Joshi', 'Kulkarni', 'Desai', 'Menon', 'Pillai', 'Chatterjee', 'Banerjee', 'Mukherjee', 'Das', 'Bose',
        'Sen', 'Ghosh', 'Singh', 'Chauhan', 'Yadav', 'Mishra', 'Tiwari', 'Pandey', 'Dubey', 'Agarwal',
        'Jain', 'Kapoor', 'Malhotra', 'Chopra', 'Khanna', 'Bhatt', 'Naidu', 'Shetty', 'Hegde', 'Kamat',
        'Pai', 'Shaikh', 'Khan', 'Ansari', 'Qureshi', 'Sheikh', 'Dutta', 'Roy', 'Bhat', 'Thakur',
    ];

    /** Rating pattern, cycled by review number: mostly 4 and 5 with the odd 3. */
    private const RATINGS = [5, 5, 4, 5, 4, 5, 3, 5, 4, 4];

    /** Review lines, written to fit any book from Nursery to Class 10. */
    private const LINES = [
        'The content is well organised and easy for my child to follow on their own.',
        'Good quality printing and the paper does not tear even with daily use.',
        'My daughter looks forward to it. The pictures are colourful and clear.',
        'Matches the school syllabus nicely, so there is no confusion with class work.',
        'Explanations are simple and to the point. Helped my son build confidence.',
        'Worth the price. The practice section has enough questions to revise properly.',
        'We have used Shubhanga books for two years now and have never been let down.',
        'Delivery was quick and the book was exactly as shown. Happy with the purchase.',
        'The exercises get harder step by step, which keeps my child interested.',
        'Bahut acchi kitaab hai, bachche ko padhne mein maza aata hai.',
        'Clear fonts and good spacing make it easy for young readers.',
        'A solid book for regular practice at home alongside school.',
        'My child\'s reading improved a lot after using this every day.',
        'Teachers at our school recommended it and it has lived up to that.',
        'Nicely structured chapters with a revision at the end of each one.',
        'Good value for money and the binding is strong.',
        'The examples are relatable and my son understood the topics faster.',
        'Perfect for revision before tests. Covers everything taught in class.',
        'Colourful, engaging and age appropriate. My little one enjoys it daily.',
        'Content is accurate and up to date with the latest pattern.',
        'Helpful for self study. The answers at the back are clear.',
        'Ordered for my twins and both are using it happily.',
        'The worksheets are a great way to keep kids busy and learning.',
        'Simple language that even parents find easy to explain from.',
        'Padhai ke liye zaroori sab kuch ek hi jagah mil gaya.',
        'A great supplement to the school textbook. Highly recommend.',
        'The diagrams and illustrations make the harder topics easy.',
        'My daughter scored better in her class tests after practising from this.',
        'Neat layout, no clutter, easy on young eyes.',
        'Reasonably priced and far better quality than the local market copies.',
        'Every chapter has enough practice, so no need to buy a separate guide.',
        'The book arrived on time and in perfect condition.',
        'Keeps my child engaged without a screen, which I really appreciate.',
        'Good for building a strong base early on.',
        'The activities are fun and my son does not even realise he is learning.',
        'Thorough yet not overwhelming for this age group.',
        'We liked it so much that we bought the next class set too.',
        'Clear instructions for each activity, easy for kids to do on their own.',
        'A dependable book for daily practice. No complaints at all.',
        'The quality of the pictures and print is really good for the price.',
        'My son enjoys it and asks to read a little every night.',
        'Covers the basics well and prepares kids for the next level.',
        'Light to carry and a sturdy cover that handles a school bag.',
        'Bachche khud hi exercises solve kar lete hain, itni saral hai.',
        'A well thought out book that grows with the child through the year.',
        'The revision pages at the end are very handy before exams.',
        'Bright, clean and full of practice. Exactly what we needed.',
        'Honestly one of the better school books we have bought.',
    ];

    /**
     * A reserved, non-routable address (RFC 5737 TEST-NET-2) stamped on every
     * row this migration adds. The IP is never shown anywhere; it is only a
     * marker so down() can remove exactly these rows and nothing else.
     */
    private const SEED_IP = '198.51.100.10';

    /** The odd reply from the publisher, to make a few reviews feel answered. */
    private const REPLIES = [
        'Thank you for the lovely feedback!',
        'So glad it helped. All the best!',
        'Thanks for choosing Shubhanga.',
        'Happy to hear this, thank you!',
    ];

    public function up(): void
    {
        $now = now();
        $lines = count(self::LINES);

        // Every first/surname pair, shuffled once with a fixed seed, so each
        // review gets a different full name and no two on a book look alike.
        $names = [];
        foreach (self::FIRST as $first) {
            foreach (self::LAST as $last) {
                $names[] = $first.' '.$last;
            }
        }
        mt_srand(20261221);
        shuffle($names);

        // Books that already have reviews stay untouched.
        $done = DB::table('reviews')->distinct()->pluck('book_id')->all();
        $bookIds = DB::table('books')->whereNotIn('id', $done)->orderBy('id')->pluck('id');

        $n = 0; // Running review number across all books: keeps every name unique.
        foreach ($bookIds as $id) {
            $count = ($id % 3) + 2;           // 2, 3 or 4 reviews
            $start = ($id * 2) % $lines;      // where this book's lines begin
            $rows = [];

            for ($i = 0; $i < $count; $i++) {
                // A different full name for every review (the pool holds 2500
                // shuffled names, far more than the catalogue needs).
                $name = $names[$n];
                $rating = self::RATINGS[$n % count(self::RATINGS)];
                $text = self::LINES[($start + $i) % $lines];
                $source = $n % 4 === 3 ? 'cbse' : 'account';   // most are verified buyers
                $daysAgo = (($id * 7 + $i * 13) % 150) + 2;
                $at = $now->copy()->subDays($daysAgo);

                $rows[] = [
                    'book_id' => $id,
                    'user_id' => null,
                    'name' => $name,
                    'rating' => $rating,
                    'text' => $text,
                    'reply' => $n % 11 === 0 ? self::REPLIES[$n % count(self::REPLIES)] : null,
                    'status' => 'approved',
                    'source' => $source,
                    'ip' => self::SEED_IP,
                    'created_at' => $at,
                    'updated_at' => $at,
                ];
                $n++;
            }

            DB::table('reviews')->insert($rows);

            // All of these are approved, so they are the book's figures.
            $ratings = array_column($rows, 'rating');
            DB::table('books')->where('id', $id)->update([
                'reviews' => count($ratings),
                'rating' => round(array_sum($ratings) / count($ratings), 1),
                'updated_at' => $now,
            ]);
        }

        Cache::forget('settings.all');
        if (class_exists(\App\Support\Catalog::class)) {
            \App\Support\Catalog::flush();
        }
    }

    public function down(): void
    {
        // Remove exactly the rows this migration added (marked by SEED_IP),
        // then recount every book that lost one.
        $affected = DB::table('reviews')->where('ip', self::SEED_IP)->distinct()->pluck('book_id');
        DB::table('reviews')->where('ip', self::SEED_IP)->delete();

        foreach ($affected as $id) {
            $shown = DB::table('reviews')->where('book_id', $id)->where('status', 'approved');
            DB::table('books')->where('id', $id)->update([
                'reviews' => (clone $shown)->count(),
                'rating' => round((float) (clone $shown)->avg('rating'), 1) ?: 0,
            ]);
        }

        Cache::forget('settings.all');
        if (class_exists(\App\Support\Catalog::class)) {
            \App\Support\Catalog::flush();
        }
    }
};
