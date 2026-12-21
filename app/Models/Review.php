<?php

namespace App\Models;

use App\Support\Catalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A review of a book, shown once the store approves it. From the main site
 * only a customer whose order with the book was delivered can write one;
 * the CBSE page also takes them from visitors without an account (source cbse).
 */
class Review extends Model
{
    public const STATUSES = ['pending' => 'Waiting', 'approved' => 'Shown', 'hidden' => 'Hidden'];

    protected $fillable = ['book_id', 'user_id', 'name', 'rating', 'text', 'reply', 'status', 'source', 'ip'];

    protected static function booted(): void
    {
        $count = function (Review $review) {
            $shown = static::where('book_id', $review->book_id)->where('status', 'approved');
            Book::whereKey($review->book_id)->update(['reviews' => $shown->count(), 'rating' => round((float) $shown->avg('rating'), 1)]);
            Catalog::flush();
        };
        static::saved($count);
        static::deleted($count);
    }

    /** Only someone who received the book may review it. */
    public static function allowedFor(?User $user, string $slug): bool
    {
        return $user && OrderItem::where('slug', $slug)
            ->whereHas('order', fn ($q) => $q->where('user_id', $user->id)->where('status', 'delivered'))->exists();
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }
}
