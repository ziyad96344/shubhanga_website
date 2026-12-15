<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/** A slide of the home page banner, managed from Admin > Home slider. */
class Slide extends Model
{
    /** Shown when no slide is switched on, and the first slide on a new database. */
    public const DEFAULT = [
        'eyebrow' => 'NEP 2020 aligned school books',
        'title' => "From the first alphabet\n*to the board exam.*",
        'text' => 'Textbooks, skill books and practice books from Nursery to Grade 10 for CBSE and state board schools across eleven states.',
        'image' => '/images/site/hero-library.webp',
        'button_label' => 'Browse books',
        'button_url' => '/books',
        'button2_label' => 'Request a specimen copy',
        'button2_url' => '/specimen-copy',
    ];

    protected $fillable = ['eyebrow', 'title', 'text', 'image', 'button_label', 'button_url', 'button2_label', 'button2_url', 'is_active', 'sort_order'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public static function forHome(): Collection
    {
        $slides = Schema::hasTable('slides')
            ? static::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get()
            : collect();

        return $slides->isEmpty() ? collect([new static(self::DEFAULT)]) : $slides;
    }
}
