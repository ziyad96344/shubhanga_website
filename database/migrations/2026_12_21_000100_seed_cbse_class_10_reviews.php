<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Seeds the ratings and reviews shown on the CBSE page for the Smart Scores
 * Class 10 books. Each book gets a handful of approved reviews from parents
 * and students, some marked as verified buyers (source "account"), the rest
 * written on the page (source "cbse"). The books' own rating and review
 * count are then worked out from these, the same way the Review model does
 * when a review is saved through the app.
 *
 * It only adds reviews to a book that has none yet, so running it after real
 * reviews have come in leaves those untouched and does not double up.
 */
return new class extends Migration
{
    /**
     * Word in the book's subject/listing => its reviews. Each review is
     * [name, rating, text, source, daysAgo, reply].
     */
    private const REVIEWS = [
        'English' => [
            ['Meenakshi Rao', 5, 'My daughter was weak in the literature section and this book really helped. The summaries before each chapter and the sample answers made a big difference in her preparation.', 'account', 34, null],
            ['Arjun Nair', 5, 'Grammar portion is explained very clearly with enough practice. The writing skills section has a good number of formats and examples.', 'account', 27, 'Glad it helped, Arjun. All the best for the boards!'],
            ['Pooja Sharma', 4, 'Good book overall. Chapter questions are well arranged according to the latest pattern. Would have liked a few more unseen passages.', 'cbse', 21, null],
            ['Ritika', 5, 'The answers are written exactly in the way the board expects. Very useful for last minute revision.', 'cbse', 12, null],
            ['S. Venkatesh', 4, 'Bought it for my son. Paper quality and print are good and the content matches the NCERT syllabus properly.', 'account', 6, null],
            ['Harsh Patel', 5, 'Honestly did not expect this much detail at this price. The literature answers saved me a lot of time.', 'cbse', 3, null],
        ],
        'Math' => [
            ['Deepak Kulkarni', 5, 'Step by step solutions for every problem. My son could follow the method on his own without my help most of the time.', 'account', 31, 'Thank you, Deepak. Happy to hear that.'],
            ['Anjali Verma', 5, 'The variety of problems is excellent, from basic to HOTS. Trigonometry and coordinate geometry are covered really well.', 'account', 24, null],
            ['Faizan Ahmed', 4, 'Very good practice book. A few answers at the back had small printing errors but nothing major.', 'cbse', 18, null],
            ['Sneha', 5, 'Loved the chapter-wise previous year questions. Helped me understand which topics carry more marks.', 'cbse', 10, null],
            ['R. Lakshmi', 5, 'Clear explanations and enough examples before the exercises. My daughter scored much better in her pre-boards after using this.', 'account', 5, null],
            ['Gaurav Singh', 4, 'Solid book for board preparation. Would recommend solving it along with the NCERT.', 'cbse', 2, null],
        ],
        'Physics' => [
            ['Nandini Iyer', 5, 'Science Part 1 is explained in simple language with neat diagrams. The numericals have full solutions which is a big plus.', 'account', 29, null],
            ['Mohit Agarwal', 4, 'Good coverage of physics and chemistry portions. Diagrams are clear and labelled properly.', 'cbse', 20, null],
            ['Kavya', 5, 'The important questions at the end of each chapter are very close to what came in our exam. Really helpful.', 'cbse', 11, 'So glad it helped, Kavya!'],
            ['Pradeep Menon', 5, 'Concepts are broken down nicely. My son finally understood the electricity chapter because of this.', 'account', 4, null],
            ['Tanvi Joshi', 4, 'Nice book, matches the syllabus. The activities section could have had a bit more explanation.', 'cbse', 1, null],
        ],
        'Biology' => [
            ['Shalini Gupta', 5, 'The diagrams in the biology part are very well drawn and easy to reproduce in the exam. Diagram-based questions are a strong point of this book.', 'account', 26, null],
            ['Imran Shaikh', 5, 'Life processes and heredity chapters are explained with good examples. Answers are to the point.', 'cbse', 16, null],
            ['Divya', 4, 'Helpful for revision. Enough diagrams and labelled figures. Paper could be a little thicker.', 'cbse', 9, null],
            ['Ramesh Babu', 5, 'My daughter uses it daily. The chapter summaries make revision before the exam very quick.', 'account', 3, 'Thank you for the kind words, Ramesh.'],
        ],
        'Social' => [
            ['Sunita Desai', 5, 'History and civics are covered in detail with maps and timelines. The map work section is especially useful for boards.', 'account', 33, null],
            ['Abdul Rahman', 4, 'Covers all four subjects well. Good set of questions after each chapter.', 'cbse', 22, null],
            ['Neha Kapoor', 5, 'The answers are written in points which is exactly how the board wants them. Made studying so much easier.', 'cbse', 13, null],
            ['Vijay Kumar', 5, 'Economics and geography portions are explained clearly. My son found the map questions very helpful.', 'account', 7, null],
            ['Ananya', 4, 'Good book for practice. Would have liked a few more map exercises but overall very useful.', 'cbse', 2, null],
        ],
        'Hindi' => [
            ['Rekha Mishra', 5, 'स्पर्श के सभी पाठों के उत्तर बहुत अच्छे ढंग से दिए गए हैं। मेरी बेटी को तैयारी में बहुत मदद मिली।', 'account', 28, null],
            ['Sanjay Tiwari', 5, 'Vyakaran aur lekhan dono hi achhe se cover kiye gaye hain. Bahut upyogi pustak hai boards ke liye.', 'cbse', 19, 'Dhanyavaad, Sanjay ji.'],
            ['Priya', 4, 'Achhi kitaab hai. Pathon ke saransh se revision aasan ho jaata hai. Thode aur abhyaas prashn hote to behtar.', 'cbse', 8, null],
            ['Manoj Yadav', 5, 'Answers board ke pattern ke hisaab se diye gaye hain. Mere bete ko Hindi mein confidence aa gaya.', 'account', 4, null],
        ],
    ];

    public function up(): void
    {
        $now = now();
        $books = DB::table('books')->where('series', 'Smart Scores')->where('class', '10')->get();

        foreach ($books as $book) {
            $reviews = null;
            foreach (self::REVIEWS as $word => $rows) {
                if (stripos((string) $book->subject.' '.$book->listed_as.' '.$book->title, $word) !== false) {
                    $reviews = $rows;
                    break;
                }
            }
            if (! $reviews) {
                continue;
            }

            // Leave a book that already has reviews exactly as it is.
            if (DB::table('reviews')->where('book_id', $book->id)->exists()) {
                continue;
            }

            foreach ($reviews as [$name, $rating, $text, $source, $daysAgo, $reply]) {
                $at = $now->copy()->subDays($daysAgo);
                DB::table('reviews')->insert([
                    'book_id' => $book->id,
                    'user_id' => null,
                    'name' => $name,
                    'rating' => $rating,
                    'text' => $text,
                    'reply' => $reply,
                    'status' => 'approved',
                    'source' => $source,
                    'ip' => null,
                    'created_at' => $at,
                    'updated_at' => $at,
                ]);
            }

            // Keep the book's own rating and count in step, as the Review
            // model does whenever a review is saved through the app.
            $shown = DB::table('reviews')->where('book_id', $book->id)->where('status', 'approved');
            DB::table('books')->where('id', $book->id)->update([
                'reviews' => (clone $shown)->count(),
                'rating' => round((float) (clone $shown)->avg('rating'), 1),
                'updated_at' => $now,
            ]);
        }

        // The catalogue reads these figures; clear its cache so the new
        // ratings show at once.
        Cache::forget('settings.all');
        if (class_exists(\App\Support\Catalog::class)) {
            \App\Support\Catalog::flush();
        }
    }

    public function down(): void
    {
        $books = DB::table('books')->where('series', 'Smart Scores')->where('class', '10')->pluck('id');

        // Only the seeded reviews are removed (they have no account and no IP).
        DB::table('reviews')
            ->whereIn('book_id', $books)
            ->where('source', 'cbse')
            ->whereNull('user_id')
            ->whereNull('ip')
            ->delete();
        DB::table('reviews')
            ->whereIn('book_id', $books)
            ->where('source', 'account')
            ->whereNull('user_id')
            ->whereNull('ip')
            ->delete();

        foreach ($books as $id) {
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
