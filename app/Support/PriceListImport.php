<?php

namespace App\Support;

use App\Models\Book;
use App\Models\BookRedirect;
use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Loads the publisher's "Books List & Prices" sheet (saved as CSV in
 * database/data/price-list.csv) into the books table.
 *
 * Columns: sn, class, series, title, pages, price, price_plus_10, discounted_7.
 * The site shows "price_plus_10" as the MRP and sells at "discounted_7".
 *
 * Re-running is safe: rows are matched by slug and updated. Existing covers,
 * stock and ratings are kept. Books that are not in the sheet are hidden
 * (not deleted), so past orders and links keep working.
 */
class PriceListImport
{
    private const PRE_PRIMARY = ['Play Group', 'Nursery', 'PP1', 'PP2'];

    private const CLASS_MAP = [
        'Play Group' => 'Play Group',
        'Nursery' => 'Nursery',
        'Lower KG' => 'PP1',
        'Upper KG' => 'PP2',
        'PP - 1' => 'PP1',
        'PP - 2' => 'PP2',
    ];

    /** Keyword => subject used by the catalogue filter. First match wins. */
    private const SUBJECTS = [
        'Learning Ladder' => 'Integrated',
        'Foundation Kit' => 'IIT-JEE / NEET Foundation',
        'Kit' => 'Complete Kit',
        'Hand Writing' => 'Handwriting',
        'Art & Craft' => 'Art and Craft',
        'Computer' => 'Computer',
        'Vedic' => 'Vedic Maths',
        'Abacus' => 'Abacus',
        'General Knowledge' => 'General Knowledge',
        'Financial Literacy' => 'Financial Literacy',
        'Logical Thinking' => 'Logical Thinking',
        'EVS' => 'EVS',
        'Grammar' => 'English Grammar',
        'Map Book' => 'Social Studies',
        'Hindi' => 'Hindi',
        'Telugu' => 'Telugu',
        'Kannada' => 'Kannada',
        'Tamil' => 'Tamil',
        'English' => 'English',
        'Math' => 'Mathematics',
        'Physics' => 'Science',
        'Chemistry' => 'Science',
        'Biology' => 'Science',
        'Science' => 'Science',
        'Social' => 'Social Studies',
        'Geography' => 'Social Studies',
        'History' => 'Social Studies',
        'Civics' => 'Social Studies',
        'Economics' => 'Social Studies',
    ];

    /** Tidy spellings from the sheet for display. */
    private const TIDY = [
        '/\bText Book\b/' => 'Textbook',
        '/\bWork Book\b/' => 'Workbook',
        '/\bHand Writing\b/' => 'Handwriting',
        '/\bVedic Math\b/' => 'Vedic Maths',
        '/\bMath Textbook\b/' => 'Maths Textbook',
        '/\bMath Workbook\b/' => 'Maths Workbook',
        '/\s*-\s*Sem\s*-\s*(\d)/' => ', Semester $1',
        '/\s*-\s*Series\s*-\s*(\d)/' => ', Series $1',
        '/\s*-\s*Workbook\b/' => ' Workbook',
        '/\(Part\s*-\s*1\s*&\s*2\)/' => '(Parts 1 and 2)',
        '/\s*-\s*Science\s*-\s*Part\s*-\s*(\d)/' => ' (Science Part $1)',
        '/\s*-\s*SL$/' => ', Second Language',
        '/\s*-\s*FL$/' => ', First Language',
        '/\s*-\s*Skill \/ Map Book\s*-\s*CBSE$/' => ' Skill and Map Book (CBSE)',
        '/\s*-\s*Skill \/ Map Book\s*-\s*AP$/' => ' Skill and Map Book (Andhra Pradesh)',
        '/\s*-\s*Skill \/ Map Book\s*-\s*TG$/' => ' Skill and Map Book (Telangana)',
        '/\s*-\s*Skill Book\s*-\s*TG$/' => ' Skill Book (Telangana)',
        '/\s*-\s*Skill Book$/' => ' Skill Book',
        '/\s*-\s*Hand/' => ' Hand',
        '/Art & Craft/' => 'Art and Craft',
    ];

    /** Reads the CSV into associative rows. */
    public static function read(string $path): array
    {
        $handle = fopen($path, 'r');
        $head = fgetcsv($handle, null, ',', '"', '');
        $rows = [];
        while (($line = fgetcsv($handle, null, ',', '"', '')) !== false) {
            if (count($line) === count($head)) {
                $rows[] = array_combine($head, array_map('trim', $line));
            }
        }
        fclose($handle);

        return $rows;
    }

    /** Turns one sheet row into book attributes (without slug-matching or kept fields). */
    public static function map(array $row): array
    {
        $class = static::CLASS_MAP[$row['class']] ?? (preg_match('/(\d+)/', $row['class'], $m) ? $m[1] : $row['class']);
        $raw = $row['title'];
        $additional = $row['series'] === 'Additional Book';
        $clean = static::tidy($raw);
        $boards = static::boards($row['series'], $raw);

        $section = match (true) {
            in_array($class, self::PRE_PRIMARY, true) => 'Pre-primary',
            (int) $class <= 5 => 'Primary',
            $boards === ['CBSE'] => 'CBSE High School',
            default => 'State Board High School',
        };

        $type = match (true) {
            $row['series'] === 'Smart Scores' => 'Practice books',
            str_contains($raw, 'Kit') => in_array($class, self::PRE_PRIMARY, true) ? 'Pre-primary' : 'Kits',
            (bool) preg_match('/Work ?book/i', $raw) => 'Workbooks',
            $additional && str_contains($raw, 'Hand Writing') => 'Skill books',
            $additional && ! preg_match('/^(Hindi|Telugu|Kannada|EVS)\b/', $raw) => 'Skill books',
            default => 'Textbooks',
        };

        return [
            'series' => $additional ? 'Shubhanga' : $row['series'],
            'title' => $additional ? $clean : $row['series'],
            'subject' => $additional ? null : $clean,
            'subject_filter' => static::subject($raw),
            'class' => $class,
            'section' => $section,
            'boards' => $boards,
            'listed_as' => $row['class'].' '.$raw,
            'type' => $type,
            'pages' => $row['pages'] !== '' ? (int) $row['pages'] : null,
            'mrp' => max((int) $row['price_plus_10'], (int) $row['discounted_7']),
            'price' => (int) $row['discounted_7'],
            'sort_order' => (int) $row['sn'],
        ];
    }

    public static function slugFor(array $book): string
    {
        $classPart = is_numeric($book['class']) ? 'class '.$book['class'] : $book['class'];

        return Str::slug(trim($book['title'].' '.$book['subject'].' '.$classPart));
    }

    /**
     * Imports every row. Returns counts for the console.
     *
     * @return array{created: int, updated: int, hidden: int, no_cover: int}
     */
    public static function run(string $path, bool $hideOthers = true): array
    {
        $stats = ['created' => 0, 'updated' => 0, 'hidden' => 0, 'no_cover' => 0];

        DB::transaction(function () use ($path, $hideOthers, &$stats) {
            $touched = [];

            foreach (static::read($path) as $row) {
                $data = static::map($row);
                $book = static::existingSmartScores($data, $touched)
                    ?? Book::where('slug', static::slugFor($data))->first()
                    ?? BookRedirect::where('old_slug', static::slugFor($data))->first()?->book; // renamed in the admin

                $hasCover = $book && $book->image && ! $book->cover_pending && ! str_contains($book->image, 'placeholder');
                $image = $hasCover ? $book->image : null;

                // Covers shipped in public/images/books/sheet (from catalog:import-covers,
                // named by sheet serial number) are picked up on any database,
                // e.g. on the server after a pull.
                $shipped = '/images/books/sheet/'.$data['sort_order'].'.webp';
                if (! $hasCover && is_file(public_path(ltrim($shipped, '/')))) {
                    [$hasCover, $image] = [true, $shipped];
                }

                $attributes = $data + [
                    'is_active' => true,
                    'image' => $image,
                    'cover_pending' => ! $hasCover,
                ];

                if ($book) {
                    $book->update($attributes);
                    $stats['updated']++;
                } else {
                    $book = Book::create($attributes + ['slug' => static::uniqueSlug(static::slugFor($data)), 'stock' => 100]);
                    $stats['created']++;
                }

                $stats['no_cover'] += $hasCover ? 0 : 1;
                $touched[] = $book->id;
            }

            if ($hideOthers) {
                $stats['hidden'] = Book::whereNotIn('id', $touched)->where('is_active', true)->update(['is_active' => false]);
            }
        });

        Category::addMissingSubjects();
        Catalog::flush();

        return $stats;
    }

    /** Smart Scores books already on the site keep their slug and cover. */
    private static function existingSmartScores(array $data, array $touched): ?Book
    {
        if ($data['series'] !== 'Smart Scores') {
            return null;
        }

        return Book::where('series', 'Smart Scores')
            ->where('class', $data['class'])
            ->where('subject_filter', $data['subject_filter'])
            ->whereNotIn('id', $touched)
            ->orderBy('id')
            ->first();
    }

    private static function uniqueSlug(string $slug): string
    {
        $base = $slug;
        $i = 2;
        while (Book::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }

    private static function tidy(string $title): string
    {
        $title = preg_replace(array_keys(self::TIDY), array_values(self::TIDY), $title);

        return trim(preg_replace('/\s+/', ' ', $title));
    }

    private static function subject(string $title): string
    {
        foreach (self::SUBJECTS as $needle => $subject) {
            if (stripos($title, $needle) !== false) {
                return $subject;
            }
        }

        return 'General';
    }

    private static function boards(string $series, string $title): array
    {
        return match (true) {
            $series === 'Smart Scores', str_ends_with($title, '- CBSE') => ['CBSE'],
            str_ends_with($title, '- AP') => ['Andhra Pradesh'],
            str_ends_with($title, '- TG') => ['Telangana'],
            in_array($series, ['Scholar Edge', 'Excelpath'], true), str_contains($title, 'Telugu') => ['Andhra Pradesh', 'Telangana'],
            str_contains($title, 'Kannada') => ['Karnataka'],
            str_contains($title, 'Tamil') => ['Tamil Nadu'],
            default => config('catalog.boards'),
        };
    }
}
