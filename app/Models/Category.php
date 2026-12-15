<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Boards, sections, grades, subjects and book types, managed from
 * Admin > Categories.
 *
 * `name` is the value saved on each book and used in links, so it stays the
 * same for good. Renaming a category changes its `label`, which is what
 * visitors see.
 */
class Category extends Model
{
    public const KINDS = [
        'board' => 'Boards',
        'section' => 'Sections',
        'class' => 'Grades',
        'subject' => 'Subjects',
        'type' => 'Book types',
    ];

    /** The books column each kind is saved in. */
    public const COLUMNS = ['board' => 'boards', 'section' => 'section', 'class' => 'class', 'subject' => 'subject_filter', 'type' => 'type'];

    protected $fillable = ['kind', 'name', 'label', 'note', 'intro', 'seo_title', 'seo_description', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => static::flush());
        static::deleted(fn () => static::flush());
    }

    public function displayLabel(): string
    {
        return $this->label ?: $this->name;
    }

    /** Every book in this category, hidden ones included. */
    public function books(): Builder
    {
        $column = self::COLUMNS[$this->kind];

        return $this->kind === 'board'
            ? Book::whereJsonContains($column, $this->name)
            : Book::where($column, $this->name);
    }

    /** All rows as plain arrays, grouped by kind and then keyed by name. */
    public static function tree(): array
    {
        try {
            if ($saved = Cache::get('categories.all')) {
                return $saved;
            }
            if (! Schema::hasTable('categories')) {
                return [];
            }
            $tree = [];
            foreach (static::orderBy('sort_order')->orderBy('id')->get() as $row) {
                $tree[$row->kind][$row->name] = $row->only(['name', 'label', 'note', 'intro', 'seo_title', 'seo_description', 'is_active']);
            }
            Cache::forever('categories.all', $tree);

            return $tree;
        } catch (\Throwable) {
            return []; // database not ready (fresh install, CI)
        }
    }

    /** Copies the visible categories over the lists in config/catalog.php. Called once per request. */
    public static function applyToConfig(): void
    {
        $tree = static::tree();
        $visible = fn (string $kind) => array_filter($tree[$kind] ?? [], fn ($row) => $row['is_active']);
        $names = fn (string $kind) => array_map('strval', array_keys($visible($kind)));

        foreach (['board' => 'boards', 'class' => 'classes', 'type' => 'book_types'] as $kind => $key) {
            if (! empty($tree[$kind])) {
                config(["catalog.$key" => $names($kind)]);
            }
        }
        if (! empty($tree['section'])) {
            config(['catalog.sections' => array_map(
                fn ($row) => ['label' => $row['label'] ?: $row['name'], 'note' => (string) $row['note']],
                $visible('section'),
            )]);
        }
        config(['catalog.categories' => $tree]);
    }

    /** One category as an array, or null when it has no row. */
    public static function info(string $kind, string $name): ?array
    {
        return config('catalog.categories')[$kind][$name] ?? null;
    }

    /** What visitors see for a stored value. */
    public static function labelFor(string $kind, string $name): string
    {
        return (static::info($kind, $name)['label'] ?? null) ?: $name;
    }

    public static function isHidden(string $kind, string $name): bool
    {
        return (static::info($kind, $name)['is_active'] ?? true) === false;
    }

    /** Subjects typed on a book or loaded from the price list get a row of their own. */
    public static function addMissingSubjects(): void
    {
        $known = static::where('kind', 'subject')->pluck('name')->all();
        $order = (int) static::where('kind', 'subject')->max('sort_order');
        foreach (Book::query()->distinct()->orderBy('subject_filter')->pluck('subject_filter')->diff($known) as $name) {
            static::create(['kind' => 'subject', 'name' => $name, 'sort_order' => ++$order]);
        }
    }

    public static function flush(): void
    {
        Cache::forget('categories.all');
    }
}
