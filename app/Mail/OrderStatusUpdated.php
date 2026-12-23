<?php

namespace App\Mail;

use App\Models\Order;
use App\Support\Invoice;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Packed, shipped, out for delivery, delivered (with the final invoice) or cancelled. */
class OrderStatusUpdated extends Mailable
{
    public function __construct(public Order $order, public string $line) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Order '.$this->order->number.': '.$this->order->statusLabel().' | '.config('site.full_name'));
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.orders.status', with: [
            'order' => $this->order,
            'line' => $this->line,
            'url' => $this->order->user_id ? route('account.orders.show', $this->order->number) : route('orders.track'),
        ]);
    }

    public function attachments(): array
    {
        return $this->order->status === 'delivered' ? Invoice::attachments($this->order) : [];
    }
}
