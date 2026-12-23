<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $fillable = [
        'user_id', 'number', 'name', 'email', 'phone',
        'address_line1', 'address_line2', 'city', 'state', 'pincode', 'notes',
        'subtotal', 'shipping', 'discount', 'coupon_code', 'total',
        'payment_method', 'payment_status', 'status',
        'tracking_number', 'admin_notes', 'shipped_at', 'delivered_at',
        'razorpay_order_id', 'razorpay_payment_id', 'ip',
        'paid_at', 'cancelled_at', 'cancel_reason', 'razorpay_refund_id', 'refunded_amount',
        'courier', 'tracking_url', 'by_staff',
        'courier_provider', 'courier_order_id', 'courier_shipment_id', 'courier_attempt', 'courier_status', 'courier_pickup_at', 'courier_synced_at', 'expected_delivery_at',
    ];

    protected function casts(): array
    {
        return [
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'paid_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'courier_pickup_at' => 'datetime',
            'courier_synced_at' => 'datetime',
            'expected_delivery_at' => 'datetime',
            'by_staff' => 'boolean',
        ];
    }

    /** Status and payment changes write themselves into the order's history. */
    protected static function booted(): void
    {
        static::created(fn (Order $order) => $order->log($order->by_staff ? 'Order entered by the store' : 'Order placed on the website'));
        static::updated(function (Order $order) {
            if ($order->wasChanged('status')) {
                $order->log($order->statusLabel().($order->status === 'cancelled' && $order->cancel_reason ? ': '.$order->cancel_reason : ''));
            }
            if ($order->wasChanged('payment_status')) {
                $order->log('Payment: '.$order->payment_status);
            }
        });
    }

    public function log(string $text): void
    {
        $this->events()->create(['text' => mb_substr($text, 0, 255), 'user_id' => auth()->user()?->isStaff() ? auth()->id() : null]);
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class)->orderBy('id');
    }

    public function returns(): HasMany
    {
        return $this->hasMany(OrderReturn::class)->latest('id');
    }

    public const STATUS_LABELS = [
        'awaiting_payment' => 'Awaiting payment',
        'placed' => 'Order placed',
        'packed' => 'Packed',
        'shipped' => 'Shipped',
        'out_for_delivery' => 'Out for delivery',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
    ];

    /** Where staff can move an order next. Only forwards; delivered is final, and a cancelled order can be opened again. */
    public const NEXT = [
        'awaiting_payment' => ['placed', 'cancelled'],
        'placed' => ['packed', 'shipped', 'out_for_delivery', 'delivered', 'cancelled'],
        'packed' => ['shipped', 'out_for_delivery', 'delivered', 'cancelled'],
        'shipped' => ['out_for_delivery', 'delivered', 'cancelled'],
        'out_for_delivery' => ['delivered', 'cancelled'],
        'delivered' => [],
        'cancelled' => ['placed'],
    ];

    /** The steps a customer sees, in order. */
    public const STEPS = ['placed', 'packed', 'shipped', 'out_for_delivery', 'delivered'];

    public function canMoveTo(string $status): bool
    {
        return in_array($status, self::NEXT[$this->status] ?? [], true);
    }

    /** How far along it is; -1 when unpaid or cancelled. */
    public function stageIndex(?string $status = null): int
    {
        $index = array_search($status ?? $this->status, self::STEPS, true);

        return $index === false ? -1 : $index;
    }

    /** Booked with a courier partner (App\Support\Shipments). */
    public function hasParcel(): bool
    {
        return filled($this->courier_provider) && filled($this->tracking_number);
    }

    public function isTravelling(): bool
    {
        return $this->hasParcel() && ! in_array($this->status, ['delivered', 'cancelled'], true);
    }

    /** Ready to be booked with a courier partner: not gone yet, and paid if it was to be paid online. */
    public function canBeShipped(): bool
    {
        return ! $this->hasParcel() && in_array($this->status, ['placed', 'packed'], true)
            && ! ($this->payment_method === 'online' && ! $this->isPaid());
    }

    /** Staff can correct an order until it leaves, or until the courier has its address on a label. */
    public function canBeEdited(): bool
    {
        return blank($this->courier_provider) && in_array($this->status, ['awaiting_payment', 'placed', 'packed'], true);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Customers can cancel until the parcel is packed. */
    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['awaiting_payment', 'placed'], true);
    }

    /** Rupees that can still be given back. */
    public function refundable(): int
    {
        return $this->isPaid() ? max(0, $this->total - (int) $this->refunded_amount) : 0;
    }

    /** The books can change until they are packed, unless Razorpay holds a payment for the old total. */
    public function canChangeItems(): bool
    {
        return $this->status === 'placed' && $this->canBeEdited() && $this->payment_method !== 'online';
    }

    /** A delivered order can be sent back for the days set in Settings, one request at a time. */
    public function canBeReturned(): bool
    {
        return $this->status === 'delivered'
            && (int) config('site.return_days') > 0
            && $this->delivered_at?->copy()->addDays((int) config('site.return_days'))->endOfDay()->isFuture()
            && ! $this->returns()->whereIn('status', ['requested', 'approved'])->exists();
    }

    /** An online order whose payment never went through can be paid again. */
    public function canBePaid(): bool
    {
        return $this->payment_method === 'online' && $this->status === 'awaiting_payment' && $this->payment_status !== 'paid';
    }

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function paymentLabel(): string
    {
        return match (true) {
            $this->payment_status === 'refunded' => 'Refunded',
            $this->payment_method === 'manual' => $this->isPaid() ? 'Paid to the store' : 'To be paid to the store',
            $this->payment_method === 'cod' => $this->isPaid() ? 'Cash on delivery (paid)' : 'Cash on delivery',
            $this->isPaid() => 'Paid online',
            $this->payment_status === 'failed' => 'Online payment failed',
            default => 'Online payment pending',
        };
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }

    /** Short, readable order number, e.g. SP-26-7F3K9Q */
    public static function newNumber(): string
    {
        do {
            $number = 'SP-'.now()->format('y').'-'.strtoupper(substr(str_replace(['0', 'O', '1', 'I'], '', bin2hex(random_bytes(6))), 0, 6));
        } while (static::where('number', $number)->exists());

        return $number;
    }
}
