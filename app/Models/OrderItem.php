<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    /** `bundle` holds the ids of the books a combo was made of when it was sold. */
    protected $fillable = ['order_id', 'slug', 'name', 'meta', 'image', 'price', 'qty', 'line_total', 'bundle'];

    protected function casts(): array
    {
        return ['bundle' => 'array'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
