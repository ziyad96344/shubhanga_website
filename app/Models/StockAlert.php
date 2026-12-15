<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Someone who asked for an email when a book is back in stock. */
class StockAlert extends Model
{
    protected $fillable = ['book_id', 'email', 'notified_at'];

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
