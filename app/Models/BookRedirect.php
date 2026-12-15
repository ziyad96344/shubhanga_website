<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An address a book used to have, so old links move to the new one. */
class BookRedirect extends Model
{
    protected $fillable = ['old_slug', 'book_id'];

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    /** The current address of a renamed book, or null. */
    public static function currentSlug(string $oldSlug): ?string
    {
        return static::where('old_slug', $oldSlug)->first()?->book?->slug;
    }
}
