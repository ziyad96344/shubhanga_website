<?php

namespace App\Mail;

use App\Models\Order;
use App\Support\Invoice;

/** The invoice on its own, sent from the order page in the admin panel. */
class OrderInvoice extends Notice
{
    public function __construct(public Order $order)
    {
        parent::__construct('Invoice for order '.$order->number, ['Hello '.strtok($order->name, ' ').',', 'The invoice for your order '.$order->number.' is attached as a PDF.']);
    }

    public function attachments(): array
    {
        return Invoice::attachments($this->order);
    }
}
