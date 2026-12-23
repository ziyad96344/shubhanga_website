<?php

namespace App\Support;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/** The invoice as a PDF, for the admin panel, the customer account and the emails. */
class Invoice
{
    /** One page or more for each order. */
    public static function pdf(Order|Collection $orders): \Barryvdh\DomPDF\PDF
    {
        $orders = $orders instanceof Order ? collect([$orders]) : $orders;
        $orders->each->loadMissing('items');

        // Only the letters used go into the file, which keeps the email small.
        return Pdf::loadView('pdf.invoice', ['orders' => $orders])->setPaper('a4')->setOption('isFontSubsettingEnabled', true);
    }

    public static function filename(Order $order): string
    {
        return 'Invoice-'.$order->number.'.pdf';
    }

    /** For an email. Without a PDF the email still goes out. @return list<Attachment> */
    public static function attachments(Order $order): array
    {
        try {
            $pdf = static::pdf($order)->output();
        } catch (\Throwable $e) {
            Log::error('Invoice PDF failed', ['order' => $order->number, 'error' => $e->getMessage()]);

            return [];
        }

        return [Attachment::fromData(fn () => $pdf, static::filename($order))->withMime('application/pdf')];
    }
}
