<?php

namespace App\Mail;

use App\Models\Order;
use App\Support\Invoice;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Order confirmation for the customer, sent when a COD order is placed or an online payment succeeds. */
class OrderPlaced extends Mailable
{
    public function __construct(public Order $order)
    {
        $order->loadMissing('items');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Order '.$this->order->number.' confirmed | '.config('site.full_name'),
            replyTo: [new Address(config('site.contact.order_email') ?: config('site.contact.email'), config('site.full_name'))],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.orders.placed', with: [
            'order' => $this->order,
            'url' => $this->order->user_id ? route('account.orders.show', $this->order->number) : route('orders.track'),
        ]);
    }

    public function attachments(): array
    {
        return Invoice::attachments($this->order);
    }
}
