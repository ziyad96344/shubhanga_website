<?php

namespace App\Support;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Read-only catalogue for the storefront.
 *
 * Books live in the `books` table and are managed from the admin panel.
 * Until that table is seeded, the list in config/catalog.php is used, so a
 * fresh checkout still renders. Adds the display fields the pages need.
 */
class Catalog
{
    /** Filters shown in the catalogue sidebar, in source-site order. */
    public const FILTERS = ['board', 'section', 'class', 'subject'];

    private static ?Collection $cache = null;

    public static function books(): Collection
    {
        return static::$cache ??= static::source()->map(fn (array $book) => static::enrich($book))->values();
    }

    /** Forget the per-request copy (after the admin saves a book). */
    public static function flush(): void
    {
        static::$cache = null;
    }

    private static function source(): Collection
    {
        try {
            if (Schema::hasTable('books') && Book::query()->exists()) {
                $books = Book::active()->orderBy('sort_order')->orderBy('id')->get();
                $parts = $books->pluck('bundle')->filter()->flatten()->unique();
                $parts = $parts->isEmpty() ? collect() : Book::whereIn('id', $parts)->get(['id', 'stock', 'weight'])->keyBy('id');

                return $books->map(function (Book $book) use ($parts) {
                    $array = $book->toCatalogArray();
                    if ($book->bundle) {
                        $inside = $parts->only($book->bundle);
                        $array['stock'] = $inside->count() < count($book->bundle) ? 0 : (int) $inside->min('stock');
                        $array['weight'] = $array['weight'] ?: (int) $inside->sum('weight');
                    }

                    return $array;
                });
            }
        } catch (\Throwable) {
            // no database yet: fall back to the config list
        }

        return collect(config('catalog.books'))->map(fn (array $book) => $book + ['id' => null, 'stock' => 100, 'custom_description' => null, 'sold' => 0, 'weight' => 0, 'bundle_ids' => [], 'related_ids' => []]);
    }

    public static function find(string $slug): ?array
    {
        return static::books()->firstWhere('slug', $slug);
    }

    /**
     * True when every word of the query appears somewhere in the book's
     * title, series, subject, class, boards, section or type ("grade 10 science").
     */
    public static function matches(array $book, string $query): bool
    {
        $haystack = mb_strtolower(implode(' ', [
            $book['name'], $book['listed_as'], $book['series'], $book['subject'], $book['class_label'], 'grade '.$book['class'],
            implode(' ', $book['boards']), $book['section'], $book['type'], $book['isbn'] ?? '', $book['author'] ?? '',
            $book['board_names'], $book['section_label'], $book['subject_label'], $book['type_label'],
        ]));

        foreach (preg_split('/\s+/', mb_strtolower($query)) as $word) {
            if ($word !== '' && ! str_contains($haystack, $word)) {
                return false;
            }
        }

        return true;
    }

    /** Whether a book is listed on a given board page. */
    public static function onBoard(array $book, string $board): bool
    {
        return in_array($board, $book['boards'], true);
    }

    /** Whether a book passes every active filter, optionally ignoring one key. */
    public static function passes(array $book, array $active, ?string $except = null): bool
    {
        foreach ($active as $key => $value) {
            if ($key === $except) {
                continue;
            }
            if ($key === 'board' ? ! static::onBoard($book, $value) : $book[$key] !== $value) {
                return false;
            }
        }

        return true;
    }

    public static function classLabel(string $class): string
    {
        $label = Category::labelFor('class', $class);

        return $label === $class && is_numeric($class) ? 'Grade '.$class : $label;
    }

    /** Every value each filter accepts. */
    public static function filters(): array
    {
        $books = static::books();

        return [
            'board' => config('catalog.boards'),
            'section' => array_map('strval', array_keys(config('catalog.sections'))),
            'class' => collect(config('catalog.classes'))->filter(fn ($class) => $books->contains('class', $class))->values()->all(),
            'subject' => static::subjects($books),
        ];
    }

    /** Subjects that have books, in the admin's order; subjects without a row come last. */
    private static function subjects(Collection $books): array
    {
        $order = array_flip(array_map('strval', array_keys(config('catalog.categories')['subject'] ?? [])));

        return $books->pluck('subject')->unique()
            ->reject(fn ($subject) => Category::isHidden('subject', $subject))
            ->sort()
            ->sortBy(fn ($subject) => $order[$subject] ?? PHP_INT_MAX)
            ->values()->all();
    }

    /** What visitors see for a filter value ("10" is "Grade 10"). */
    public static function label(string $filter, string $value): string
    {
        return match ($filter) {
            'class' => static::classLabel($value),
            'section' => static::sectionLabel($value),
            default => Category::labelFor($filter, $value),
        };
    }

    /**
     * Options to show for each filter given the others already chosen, like
     * the source site's board page > section > grade drill-down. A value
     * that is already active always stays visible.
     */
    public static function facets(array $active): array
    {
        $books = static::books();
        $facets = [];
        foreach (static::filters() as $key => $values) {
            $pool = $books->filter(fn ($book) => static::passes($book, $active, $key));
            $facets[$key] = collect($values)->filter(function ($value) use ($key, $pool, $active) {
                if (($active[$key] ?? null) === $value) {
                    return true;
                }

                return $key === 'board'
                    ? $pool->contains(fn ($book) => static::onBoard($book, $value))
                    : $pool->contains($key, $value);
            })->values()->all();
        }

        return $facets;
    }

    public static function sectionLabel(string $section): string
    {
        $label = Category::labelFor('section', $section);

        return $label !== $section ? $label : (config('catalog.sections')[$section]['label'] ?? $section);
    }

    private static function enrich(array $book): array
    {
        // `subject` in config is the line shown under the title; keep it for
        // display and use `subject_filter` as the book's subject everywhere else.
        $book['name'] = trim($book['title'].' '.$book['subject']);
        $book['subject_line'] = $book['subject'];
        $book['subject'] = $book['subject_filter'] ?? $book['subject'];

        $book['class_label'] = static::classLabel($book['class']);
        $book['section_label'] = static::sectionLabel($book['section']);
        $book['board_names'] = implode(', ', array_map(fn ($board) => Category::labelFor('board', $board), $book['boards']));
        $book['subject_label'] = Category::labelFor('subject', $book['subject']);
        $book['type_label'] = Category::labelFor('type', $book['type']);
        $book['board_label'] = match (true) {
            $book['section'] === 'CBSE High School' => Category::labelFor('board', 'CBSE'),
            count($book['boards']) >= 6 => 'All states',
            default => $book['board_names'],
        };
        $book['board'] = $book['board_label'];
        $book['off'] = $book['mrp'] > $book['price'] ? (int) round((1 - $book['price'] / $book['mrp']) * 100) : 0;
        $book['language'] = in_array($book['subject'], ['Hindi', 'Telugu', 'Kannada', 'Tamil'], true) ? $book['subject'] : 'English';
        $book['description'] = filled($book['custom_description'] ?? null) ? $book['custom_description'] : static::describe($book);
        $book['contents'] = static::features($book);

        return $book;
    }

    private static function describe(array $book): string
    {
        $syllabus = match (true) {
            $book['section'] === 'CBSE High School' => 'CBSE schools',
            count($book['boards']) >= 6 => 'schools across every state',
            $book['section'] === 'State Board High School' => $book['board_label'].' State Board schools',
            default => 'schools in '.$book['board_label'],
        };

        return match (true) {
            $book['subject'] === 'Complete Kit' => "{$book['name']} for {$book['class_label']}: every book a child needs for the year in one box, from the Shubhanga pre-primary programme. Playful, activity-based learning that builds school readiness, aligned to NEP 2020 and NCF 2023.",
            $book['type'] === 'Kits' => "{$book['name']} for {$book['class_label']}: a complete foundation course that builds the concepts behind IIT-JEE and NEET from middle school, with practice sets and assessments for every chapter.",
            default => static::describeByType($book, $syllabus),
        };
    }

    private static function describeByType(array $book, string $syllabus): string
    {
        return match ($book['type']) {
            'Pre-primary' => "{$book['series']} is part of the Shubhanga pre-primary programme for {$book['class_label']}: playful, activity-based pages for {$book['subject']} that build school readiness, aligned to NEP 2020 and NCF 2023.",
            'Practice books' => "Smart Scores {$book['subject']} for {$book['class_label']} CBSE: concept-driven practice with mind maps, worksheets and board-based assessments to help students prepare with confidence.",
            'Skill books' => "{$book['name']} for {$book['class_label']}, a Shubhanga skill book used by {$syllabus}. Step-by-step activities and regular practice to build the skill through the year.",
            default => "{$book['name']} for {$book['class_label']}, written by experienced educators for {$syllabus}. Syllabus-mapped, error-free content with activities, worksheets and assessments, aligned to NEP 2020.",
        };
    }

    /** "What's inside" points, drawn from what Shubhanga says about its books. */
    private static function features(array $book): array
    {
        return match ($book['type']) {
            'Kits' => ['Concept building for IIT-JEE and NEET', 'Chapter-wise practice sets', 'Assessments to track progress', 'Made for Grades 6 to 9'],
            'Pre-primary' => ['Activity-based pages for little learners', 'Aligned to NEP 2020 and NCF 2023', 'Teacher and parent guidance', 'Part of a complete pre-primary programme'],
            'Practice books' => ['Concept-driven explanations', 'Mind maps for quick revision', 'Worksheets for regular practice', 'Board-based assessments'],
            default => ['Syllabus-mapped chapters', 'Activities, worksheets and mind maps', 'Assessments for every unit', 'Multi-reviewed, error-free content'],
        };
    }
}
