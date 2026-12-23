@extends('layouts.app', ['title' => 'Order '.$order->number.' | '.config('site.full_name'), 'noindex' => true])

@php
    $steps = \App\Models\Order::STEPS;
    $reached = array_search($order->status, $steps, true);
@endphp

@section('content')
    @include('partials.page-head', [
        'crumbs' => [$justPlaced ? 'Order placed' : 'Track order' => null],
        'eyebrow' => 'Order '.$order->number,
        'title' => $justPlaced ? 'Thank you, <em>'.e(strtok($order->name, ' ')).'</em>' : 'Your <em>order</em>',
        'intro' => $justPlaced
            ? 'Your order is confirmed. We have sent the details to '.$order->email.'. Keep your order number to track it.'
            : 'Placed on '.$order->created_at->format('j F Y').'.',
    ])

    @includeWhen($justPlaced, 'partials.track-purchase')
    <section class="wrap order-page">
        <div class="order-main">
            @if ($order->status === 'cancelled')
                <div class="form-alert">This order was cancelled.</div>
            @elseif ($order->status === 'awaiting_payment')
                <div class="pay-due">
                    <div><strong>Payment pending</strong><p>This order is saved but not paid yet.</p></div>
                    @if (in_array($order->number, session('my_orders', []), true))
                        <a href="{{ route('checkout.pay', $order->number) }}" class="btn">Pay ₹{{ number_format($order->total) }}</a>
                    @endif
                </div>
            @else
                <ol class="order-steps !grid-cols-5" aria-label="Order progress">
                    @foreach ($steps as $i => $step)
                        <li class="{{ $reached !== false && $i <= $reached ? 'is-done' : '' }}">
                            <span class="order-dot" aria-hidden="true"></span>
                            {{ \App\Models\Order::STATUS_LABELS[$step] }}
                        </li>
                    @endforeach
                </ol>
                @if ($order->expected_delivery_at && $order->isTravelling())<p class="tracking-line">Expected by <strong>{{ $order->expected_delivery_at->format('l, j F') }}</strong></p>@endif
                @if ($order->tracking_number && in_array($order->status, ['shipped', 'out_for_delivery', 'delivered'], true))
                    <p class="tracking-line">{{ $order->courier ?: 'Courier' }} tracking number: <strong>{{ $order->tracking_number }}</strong>@if ($order->tracking_url) <a href="{{ $order->tracking_url }}" target="_blank" rel="noopener" class="font-semibold text-brand underline underline-offset-4">Track parcel</a>@endif</p>
                @endif
            @endif

            <div class="order-box">
                <h2>Items</h2>
                <ul class="summary-items">
                    @foreach ($order->items as $item)
                        <li>
                            <span class="summary-thumb"><img src="{{ $item->image }}" alt=""><b>{{ $item->qty }}</b></span>
                            <span class="summary-name">{{ $item->name }}<small>{{ $item->meta }}</small></span>
                            <span>₹{{ number_format($item->line_total) }}</span>
                        </li>
                    @endforeach
                </ul>
                <dl class="summary-rows">
                    <div><dt>Subtotal</dt><dd>₹{{ number_format($order->subtotal) }}</dd></div>
                    @if ($order->discount)
                        <div class="summary-discount"><dt>{{ $order->coupon_code ? 'Coupon '.$order->coupon_code : 'Discount' }}</dt><dd>−₹{{ number_format($order->discount) }}</dd></div>
                    @endif
                    <div><dt>Shipping</dt><dd>{{ $order->shipping ? '₹'.$order->shipping : 'Free' }}</dd></div>
                    <div class="summary-total"><dt>Total</dt><dd>₹{{ number_format($order->total) }}</dd></div>
                </dl>
            </div>
        </div>

        <aside class="order-side">
            <div class="aside-card">
                <h2>Delivery</h2>
                <p>{{ $order->name }}<br>{{ $order->address_line1 }}@if ($order->address_line2)<br>{{ $order->address_line2 }}@endif<br>{{ $order->city }}, {{ $order->state }} {{ $order->pincode }}</p>
                <p class="aside-muted">{{ $order->phone }}</p>
            </div>
            <div class="aside-card">
                <h2>Payment</h2>
                <p>{{ $order->paymentLabel() }}</p>
                <p class="aside-muted">Status: {{ $order->statusLabel() }}</p>
            </div>
            @guest
                <div class="aside-card aside-card--brand">
                    <h2>Save time next order</h2>
                    <p>Create an account to keep your orders in one place and check out with saved addresses.</p>
                    <a href="{{ route('register') }}" class="btn btn--gold">Create account</a>
                </div>
            @endguest
            <a href="{{ route('books.index') }}" class="btn">Continue shopping</a>
        </aside>
    </section>
@endsection
