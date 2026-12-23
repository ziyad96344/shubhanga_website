{{-- Invoice (DomPDF). DomPDF cannot run Tailwind, so this one page keeps its own styles, with tables instead of flex or grid. --}}
@php
    $logo = public_path(ltrim((string) config('site.logo'), '/'));
    $rs = fn ($rupees) => '₹'.number_format($rupees);
@endphp
<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <title>{{ $orders->count() > 1 ? $orders->count().' invoices' : 'Invoice '.$orders->first()->number }}</title>
    <style>
        @page { margin: 36px 40px; }
        * { font-family: "DejaVu Sans", sans-serif; }
        body { margin: 0; color: #221518; font-size: 10px; line-height: 1.45; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; text-align: left; padding: 0; }
        p { margin: 0; }
        h1 { margin: 0; font-size: 20px; letter-spacing: 2px; color: #c8102e; }
        h2 { margin: 0 0 4px; font-size: 8px; letter-spacing: 1.5px; text-transform: uppercase; color: #8a7d80; }
        .r { text-align: right; }
        .muted { color: #6f6265; }
        .head td { padding-bottom: 16px; border-bottom: 2px solid #c8102e; }
        .cols { margin: 18px 0; }
        .cols td { width: 50%; }
        .lines th { font-size: 8px; letter-spacing: 1px; text-transform: uppercase; color: #8a7d80; border-bottom: 1px solid #d9cccc; padding: 7px 4px; }
        .lines td { border-bottom: 1px solid #f0e8e8; padding: 8px 4px; }
        .lines .r { white-space: nowrap; }
        .totals { width: 44%; margin: 12px 0 0 56%; }
        .totals td { padding: 4px; }
        .totals .grand td { border-top: 2px solid #221518; padding-top: 8px; font-size: 13px; font-weight: bold; }
        .stamp { display: inline-block; margin-top: 6px; padding: 2px 8px; border: 1px solid #8c0b20; color: #8c0b20; font-size: 8px; font-weight: bold; text-transform: uppercase; }
        .stamp-ok { border-color: #2f6b4f; color: #2f6b4f; }
        .foot { margin-top: 28px; padding-top: 10px; border-top: 1px solid #e6dcdc; color: #6f6265; font-size: 8.5px; }
    </style>
</head>
<body>
@foreach ($orders as $order)
<div @if (! $loop->last) style="page-break-after: always;" @endif>
    <table class="head"><tr>
        <td>
            @if (is_file($logo))<img src="{{ $logo }}" alt="" style="height: 46px;">@else<strong style="font-size: 16px;">{{ config('site.full_name') }}</strong>@endif
            <p style="margin-top: 8px;"><strong>{{ config('site.full_name') }}</strong></p>
            <p class="muted">{!! nl2br(e(config('site.contact.address'))) !!}<br>{{ config('site.contact.email') }}@if (config('site.invoice.gstin'))<br>GSTIN {{ strtoupper(config('site.invoice.gstin')) }}@endif</p>
        </td>
        <td class="r">
            <h1>INVOICE</h1>
            <p>No. {{ $order->number }}<br>Date {{ ($order->paid_at ?? $order->created_at)->format('j M Y') }}</p>
            @if ($order->payment_status === 'refunded')
                <span class="stamp">Refunded</span>
            @elseif ($order->status === 'cancelled')
                <span class="stamp">Cancelled</span>
            @elseif ($order->isPaid())
                <span class="stamp stamp-ok">Paid</span>
            @else
                <span class="stamp">{{ $order->payment_method === 'cod' ? 'Pay on delivery' : 'Payment due' }}</span>
            @endif
        </td>
    </tr></table>

    <table class="cols"><tr>
        <td>
            <h2>Bill and ship to</h2>
            <p><strong>{{ $order->name }}</strong><br>{{ $order->address_line1 }}@if ($order->address_line2)<br>{{ $order->address_line2 }}@endif<br>{{ $order->city }}, {{ $order->state }} {{ $order->pincode }}<br>{{ $order->phone }}@if ($order->email)<br>{{ $order->email }}@endif</p>
        </td>
        <td>
            <h2>Payment</h2>
            <p>{{ $order->paymentLabel() }}@if ($order->razorpay_payment_id)<br><span class="muted">Ref {{ $order->razorpay_payment_id }}</span>@endif</p>
        </td>
    </tr></table>

    <table class="lines">
        <thead><tr><th style="width: 22px;">#</th><th>Book</th><th class="r">Price</th><th class="r" style="width: 40px;">Qty</th><th class="r" style="width: 80px;">Amount</th></tr></thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $item->name }}<br><span class="muted">{{ $item->meta }}@if (config('site.invoice.hsn')) · HSN {{ config('site.invoice.hsn') }}@endif</span></td>
                    <td class="r">{{ $rs($item->price) }}</td>
                    <td class="r">{{ $item->qty }}</td>
                    <td class="r">{{ $rs($item->line_total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Subtotal</td><td class="r">{{ $rs($order->subtotal) }}</td></tr>
        @if ($order->discount)<tr><td>{{ $order->coupon_code ? 'Coupon '.$order->coupon_code : 'Discount' }}</td><td class="r">-{{ $rs($order->discount) }}</td></tr>@endif
        <tr><td>Shipping</td><td class="r">{{ $order->shipping ? $rs($order->shipping) : 'Free' }}</td></tr>
        <tr class="grand"><td>Total</td><td class="r">{{ $rs($order->total) }}</td></tr>
        @if ($order->refunded_amount)<tr><td>Refunded</td><td class="r">-{{ $rs($order->refunded_amount) }}</td></tr>@endif
    </table>

    <p class="foot">Printed books are exempt from GST in India. This is a computer generated invoice and needs no signature. Questions: {{ config('site.contact.email') }}</p>
</div>
@endforeach
</body>
</html>
