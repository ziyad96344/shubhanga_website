<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use App\Support\Stock;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Book extends Model
{
    protected $fillable = [
        'slug', 'title', 'subject', 'subject_filter', 'series', 'class', 'section', 'boards', 'listed_as',
        'type', 'pages', 'image', 'description', 'mrp', 'price', 'stock', 'sold_count', 'rating', 'reviews',
        'badge', 'is_new', 'cover_pending', 'is_active', 'sort_order',
        'seo_title', 'seo_description', 'image_alt', 'share_image',
        'isbn', 'author', 'edition', 'weight', 'sample_pdf', 'sale_price', 'sale_starts_at', 'sale_ends_at', 'related', 'bundle',
    ];

    protected function casts(): array
    {
        return [
            'boards' => 'array',
            'is_new' => 'boolean',
            'cover_pending' => 'boolean',
            'is_active' => 'boolean',
            'rating' => 'float',
            'sale_starts_at' => 'datetime',
            'sale_ends_at' => 'datetime',
            'related' => 'array',
            'bundle' => 'array',
        ];
    }

    protected static function booted(): void
    {
        // Every stock change leaves a line in the book's stock history.
        static::created(fn (Book $book) => Stock::record($book, (int) $book->stock));
        static::updated(function (Book $book) {
            if ($book->wasChanged('stock')) {
                Stock::record($book, $book->stock - (int) ($book->getPrevious()['stock'] ?? 0));
            }
        });

        // A new web address must not lose anything that points at the old one:
        // links redirect, and past orders and wishlists follow the book.
        static::updated(function (Book $book) {
            if (! $book->wasChanged('slug')) {
                return;
            }
            $old = $book->getPrevious()['slug'] ?? null;
            if (! $old) {
                return;
            }
            BookRedirect::where('old_slug', $book->slug)->delete();
            BookRedirect::updateOrCreate(['old_slug' => $old], ['book_id' => $book->id]);
            OrderItem::where('slug', $old)->update(['slug' => $book->slug]);
            $saved = WishlistItem::where('slug', $book->slug)->pluck('user_id');
            WishlistItem::where('slug', $old)->whereIn('user_id', $saved)->delete();
            WishlistItem::where('slug', $old)->update(['slug' => $book->slug]);
        });

        // A book that takes an address for itself ends any redirect from it.
        static::created(fn (Book $book) => BookRedirect::where('old_slug', $book->slug)->delete());
    }

    public function images(): HasMany
    {
        return $this->hasMany(BookImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function reviewList(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class)->latest('id');
    }

    public function onSale(): bool
    {
        return $this->sale_price !== null
            && (! $this->sale_starts_at || $this->sale_starts_at->isPast())
            && (! $this->sale_ends_at || $this->sale_ends_at->isFuture());
    }

    /** What the book costs right now. */
    public function currentPrice(): int
    {
        return (int) ($this->onSale() ? min($this->sale_price, $this->price) : $this->price);
    }

    /** Copies that can be sold. A combo has as many as its scarcest book. */
    public function available(): int
    {
        if (! $this->bundle) {
            return (int) $this->stock;
        }
        $parts = static::whereIn('id', $this->bundle)->pluck('stock');

        return $parts->count() < count($this->bundle) ? 0 : (int) $parts->min();
    }

    /** Visible books about to run out. Combos have no stock of their own. */
    public function scopeLowStock(Builder $query): Builder
    {
        return $query->where('is_active', true)->whereNull('bundle')->where('stock', '<=', (int) config('site.low_stock_at'));
    }

    public function scopeActive(Builder $query): Builder
    {
        // The Rs 2 payment test item was removed; this keeps it off the shop where its row is still in the database.
        return $query->where('is_active', true)->where('slug', '!=', 'payment-test-7k2m9q');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** "Mathematics Semester 1", "Smart Scores Science" */
    public function displayName(): string
    {
        return trim($this->title.' '.$this->subject);
    }

    /**
     * The array shape the storefront has always used (it was read from
     * config/catalog.php before the admin panel existed).
     */
    public function toCatalogArray(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'image' => $this->image ?: '/images/books/placeholder.webp',
            'series' => $this->series,
            'title' => $this->title,
            'subject' => (string) $this->subject,
            'subject_filter' => $this->subject_filter,
            'class' => $this->class,
            'section' => $this->section,
            'boards' => $this->boards ?: [],
            'listed_as' => (string) $this->listed_as,
            'type' => $this->type,
            'pages' => $this->pages,
            'custom_description' => $this->description,
            'mrp' => (int) $this->mrp,
            'price' => $this->currentPrice(),
            'sale_ends' => $this->onSale() ? $this->sale_ends_at?->toIso8601String() : null,
            'stock' => (int) $this->stock,
            'rating' => (float) $this->rating,
            'reviews' => (int) $this->reviews,
            'badge' => $this->badge,
            'new' => (bool) $this->is_new,
            'cover_pending' => (bool) $this->cover_pending,
            'sold' => (int) $this->sold_count,
            'updated' => $this->updated_at?->toDateString(),
            'seo_title' => $this->seo_title,
            'seo_description' => $this->seo_description,
            'image_alt' => $this->image_alt,
            'share_image' => $this->share_image,
            'isbn' => $this->isbn,
            'author' => $this->author,
            'edition' => $this->edition,
            'weight' => (int) $this->weight,
            'sample_pdf' => $this->sample_pdf,
            'related_ids' => $this->related ?: [],
            'bundle_ids' => $this->bundle ?: [],
        ];
    }
}
