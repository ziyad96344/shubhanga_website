<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A customer's request to send books back after delivery. */
class OrderReturn extends Model
{
    public const STATUSES = ['requested' => 'Requested', 'approved' => 'Approved', 'rejected' => 'Declined', 'received' => 'Received back'];

    public const REASONS = ['Damaged in delivery', 'Misprint or missing pages', 'Wrong book received', 'Other'];

    protected $fillable = ['order_id', 'wants', 'reason', 'details', 'items', 'status', 'note', 'refunded'];

    protected function casts(): array
    {
        return ['items' => 'array'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /** [[OrderItem, quantity], ...] */
    public function lines(): array
    {
        return $this->order->items->filter(fn ($item) => isset($this->items[$item->id]))
            ->map(fn ($item) => [$item, (int) $this->items[$item->id]])->values()->all();
    }

    public function value(): int
    {
        return array_sum(array_map(fn ($line) => $line[0]->price * $line[1], $this->lines()));
    }
}
