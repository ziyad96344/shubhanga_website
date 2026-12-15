<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One change of a book's stock, written by App\Support\Stock. */
class StockMovement extends Model
{
    protected $fillable = ['book_id', 'change', 'balance', 'reason', 'user_id'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
