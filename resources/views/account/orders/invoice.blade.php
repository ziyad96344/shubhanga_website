<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    @php
        $orders ??= collect([$order]);
    @endphp
    <title>{{ $orders->count() > 1 ? $orders->count().' invoices' : 'Invoice '.$orders->first()->number }} | {{ config('site.full_name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 40px 20px; background: #f4eeee; color: #221518; font: 14px/1.5 system-ui, -apple-system, "Segoe UI", sans-serif; }
        .sheet { max-width: 800px; margin: 0 auto; background: #fff; padding: 48px; border-radius: 6px; }
        header { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; padding-bottom: 28px; border-bottom: 2px solid #c8102e; }
        header img { height: 56px; }
        h1 { margin: 0; font-size: 26px; letter-spacing: .08em; text-transform: uppercase; color: #c8102e; text-align: right; }
        .meta { text-align: right; color: #5a4d50; }
        .cols { display: grid; grid-template-columns: 1fr 1fr; gap: 32px; margin: 28px 0; }
        h2 { margin: 0 0 6px; font-size: 11px; letter-spacing: .2em; text-transform: uppercase; color: #8a7d80; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 11px; letter-spacing: .14em; text-transform: uppercase; color: #8a7d80; border-bottom: 1px solid #e6dcdc; padding: 10px 6px; }
        td { border-bottom: 1px solid #f0e8e8; padding: 12px 6px; vertical-align: top; }
        td small { color: #8a7d80; display: block; }
        .num { text-align: right; white-space: nowrap; }
        .totals { margin-left: auto; width: 280px; margin-top: 18px; }
        .totals div { display: flex; justify-content: space-between; padding: 6px 0; }
        .totals .grand { border-top: 2px solid #221518; margin-top: 6px; padding-top: 12px; font-size: 18px; font-weight: 700; }
        footer { margin-top: 40px; padding-top: 18px; border-top: 1px solid #e6dcdc; color: #8a7d80; font-size: 12px; }
        .actions { max-width: 800px; margin: 0 auto 16px; text-align: right; }
        .actions button { padding: 10px 22px; border: 0; border-radius: 999px; background: #c8102e; color: #fff; font: 600 13px system-ui; cursor: pointer; }
        .stamp { display: inline-block; margin-top: 8px; padding: 3px 10px; border: 1.5px solid currentColor; border-radius: 4px; font-size: 11px; font-weight: 700; letter-spacing: .14em; text-transform: uppercase; color: #2f6b4f; }
        .stamp--due { color: #8c0b20; }
        .sheet + .sheet { margin-top: 24px; }
        @media print { .sheet + .sheet { margin-top: 0; break-before: page; } body { background: #fff; padding: 0; } .sheet { padding: 0; } .actions { display: none; } }
        @media (max-width: 600px) { .sheet { padding: 24px; } .cols { grid-template-columns: 1fr; } header { flex-direction: column; } h1, .meta { text-align: left; } }
    </style>
</head>
<body>
    <div class="actions"><button type="button" onclick="window.print()">Print or save as PDF</button></div>
    @foreach ($orders as $order)
    <div class="sheet">
        <header>
            <div>
                <img src="{{ asset(config('site.logo')) }}" alt="{{ config('site.full_name') }}">
                <p style="margin: 12px 0 0; color: #5a4d50;">{{ config('site.contact.address') }}<br>{{ config('site.contact.email') }}@if (config('site.invoice.gstin'))<br>GSTIN {{ strtoupper(config('site.invoice.gstin')) }}@endif</p>
            </div>
            <div>
                <h1>Invoice</h1>
                <p class="meta">No. {{ $order->number }}<br>Date {{ ($order->paid_at ?? $order->created_at)->format('j M Y') }}</p>
                <div style="text-align: right">
                    @if ($order->payment_status === 'refunded')
                        <span class="stamp stamp--due">Refunded</span>
                    @elseif ($order->status === 'cancelled')
                        <span class="stamp stamp--due">Cancelled</span>
                    @elseif ($order->isPaid())
                        <span class="stamp">Paid</span>
                    @else
                        <span class="stamp stamp--due">{{ $order->payment_method === 'cod' ? 'Pay on delivery' : 'Payment due' }}</span>
                    @endif
                </div>
            </div>
        </header>

        <div class="cols">
            <div>
                <h2>Bill and ship to</h2>
                <p style="margin: 0">{{ $order->name }}<br>{{ $order->address_line1 }}@if ($order->address_line2)<br>{{ $order->address_line2 }}@endif<br>{{ $order->city }}, {{ $order->state }} {{ $order->pincode }}<br>{{ $order->phone }}{{ $order->email ? ' · '.$order->email : '' }}</p>
            </div>
            <div>
                <h2>Payment</h2>
                <p style="margin: 0">{{ $order->paymentLabel() }}@if ($order->razorpay_payment_id)<br><small style="color:#8a7d80">Ref {{ $order->razorpay_payment_id }}</small>@endif</p>
            </div>
        </div>

        <table>
            <thead><tr><th>#</th><th>Book</th><th class="num">Price</th><th class="num">Qty</th><th class="num">Amount</th></tr></thead>
            <tbody>
                @foreach ($order->items as $item)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $item->name }}<small>{{ $item->meta }}@if (config('site.invoice.hsn')) · HSN {{ config('site.invoice.hsn') }}@endif</small></td>
                        <td class="num">₹{{ number_format($item->price) }}</td>
                        <td class="num">{{ $item->qty }}</td>
                        <td class="num">₹{{ number_format($item->line_total) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="totals">
            <div><span>Subtotal</span><span>₹{{ number_format($order->subtotal) }}</span></div>
            @if ($order->discount)<div><span>{{ $order->coupon_code ? 'Coupon '.$order->coupon_code : 'Discount' }}</span><span>−₹{{ number_format($order->discount) }}</span></div>@endif
            <div><span>Shipping</span><span>{{ $order->shipping ? '₹'.number_format($order->shipping) : 'Free' }}</span></div>
            <div class="grand"><span>Total</span><span>₹{{ number_format($order->total) }}</span></div>
            @if ($order->refunded_amount)<div><span>Refunded</span><span>−₹{{ number_format($order->refunded_amount) }}</span></div>@endif
        </div>

        <footer>Printed books are exempt from GST in India. This is a computer generated invoice and needs no signature. Questions: {{ config('site.contact.email') }}</footer>
    </div>
    @endforeach
</body>
</html>
