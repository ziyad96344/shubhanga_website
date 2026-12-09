<?php

namespace App\Mail;

use App\Models\Order;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** Tells the store about a new order. Replying goes to the customer. */
class NewOrderAlert extends Mailable
{
    public function __construct(public Order $order)
    {
        $order->loadMissing('items');
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'New order '.$this->order->number.': ₹'.number_format($this->order->total).' ('.$this->order->paymentLabel().')',
            replyTo: [new Address($this->order->email, $this->order->name)],
        );
    }

    public function content(): Content
    {
        return new Content(markdown: 'emails.orders.alert', with: [
            'order' => $this->order,
            'url' => route('admin.orders.show', $this->order),
        ]);
    }
}
