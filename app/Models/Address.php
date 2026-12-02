<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Address extends Model
{
    public const LABELS = ['Home', 'Work', 'School', 'Other'];

    protected $fillable = [
        'label', 'name', 'phone', 'address_line1', 'address_line2', 'city', 'state', 'pincode', 'is_default',
    ];

    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** One line, e.g. for the checkout address picker. */
    public function oneLine(): string
    {
        return collect([$this->address_line1, $this->address_line2, $this->city, $this->state.' '.$this->pincode])
            ->filter()->implode(', ');
    }

    /** Fields copied onto an order. */
    public function forOrder(): array
    {
        return $this->only(['name', 'phone', 'address_line1', 'address_line2', 'city', 'state', 'pincode']);
    }
}
