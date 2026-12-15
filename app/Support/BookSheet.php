<?php

namespace App\Support;

use App\Http\Controllers\Admin\BookController;
use App\Models\Book;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * The books CSV: what Export writes and Import reads. Rows are matched by
 * slug. An empty cell leaves that value as it is, and a row without a slug
 * adds a book. One bad row stops the whole sheet, so it is never half loaded.
 */
class BookSheet
{
    public const COLUMNS = [
        'slug', 'title', 'subject', 'subject_filter', 'series', 'class', 'section', 'boards', 'type', 'pages', 'isbn', 'author', 'edition', 'weight',
        'mrp', 'price', 'sale_price', 'sale_starts_at', 'sale_ends_at', 'stock', 'badge', 'is_new', 'is_active', 'sort_order',
        'description', 'seo_title', 'seo_description', 'image_alt',
    ];

    public static function row(Book $book): array
    {
        return array_map(fn ($column) => match ($column) {
            'boards' => implode(' | ', $book->boards ?: []),
            'is_new', 'is_active' => $book->$column ? 'yes' : 'no',
            'sale_starts_at', 'sale_ends_at' => $book->$column?->format('Y-m-d H:i'),
            default => $book->$column,
        }, self::COLUMNS);
    }

    /** @return array{0: array{created: int, updated: int}, 1: list<string>} */
    public static function import(string $path): array
    {
        $rows = Csv::read($path);
        $stats = ['created' => 0, 'updated' => 0];
        if (! $rows) {
            return [$stats, ['The sheet is empty.']];
        }
        if (! array_intersect(['slug', 'title'], array_keys($rows[0]))) {
            return [$stats, ['The first line must hold the column names, as in the exported sheet.']];
        }

        $errors = [];
        DB::beginTransaction();
        foreach ($rows as $i => $row) {
            $data = array_filter(array_intersect_key($row, array_flip(self::COLUMNS)), fn ($v) => $v !== '');
            foreach (['is_new', 'is_active'] as $flag) {
                if (isset($data[$flag])) {
                    $data[$flag] = in_array(strtolower($data[$flag]), ['yes', 'y', '1', 'true'], true);
                }
            }
            if (isset($data['boards'])) {
                $data['boards'] = array_values(array_filter(array_map('trim', explode('|', $data['boards']))));
            }

            $book = isset($data['slug']) ? Book::where('slug', $data['slug'])->first() : null;
            $rules = BookController::rules($book);
            unset($rules['slug']);
            $check = Validator::make($data + ($book ? ['mrp' => $book->mrp, 'price' => $book->price] : ['series' => 'Shubhanga', 'stock' => 0]), $book ? array_intersect_key($rules, $data + ['price' => 1, 'mrp' => 1]) : $rules);
            if ($check->fails() || (isset($data['slug']) && ! preg_match('/^[a-z0-9_-]+$/i', $data['slug']))) {
                $errors[] = 'Line '.($i + 2).' ('.($data['slug'] ?? $data['title'] ?? 'no name').'): '.($check->errors()->first() ?: 'The slug can only have letters, numbers and dashes.');
                if (count($errors) >= 20) {
                    break;
                }

                continue;
            }

            Stock::because('CSV sheet', function () use ($book, $data, &$stats) {
                if ($book) {
                    $book->update($data);
                    $stats['updated']++;

                    return;
                }
                Book::create($data + [
                    'slug' => BookController::freeSlug(Str::slug($data['title'].' '.($data['subject'] ?? '').' class '.$data['class'])),
                    'series' => 'Shubhanga', 'stock' => 0, 'is_active' => false, 'cover_pending' => true, 'sort_order' => (int) Book::max('sort_order') + 1,
                ]);
                $stats['created']++;
            });
        }
        $errors ? DB::rollBack() : DB::commit();

        return [$stats, $errors];
    }
}
