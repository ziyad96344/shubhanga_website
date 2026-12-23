@extends('account.layout', [
    'pageTitle' => 'Order '.$order->number,
    'crumbs' => ['Orders' => route('account.orders'), $order->number => null],
    'eyebrow' => 'Order '.$order->number,
    'heading' => $justPlaced ? 'Thank you, <em>'.e(strtok($order->name, ' ')).'</em>' : 'Order <em>details</em>',
])

@php
    $steps = [
        'placed' => ['Order placed', $order->created_at],
        'packed' => ['Packed', null],
        'shipped' => ['Shipped', $order->shipped_at],
        'out_for_delivery' => ['Out for delivery', null],
        'delivered' => ['Delivered', $order->delivered_at],
    ];
    $reached = array_search($order->status, array_keys($steps), true);
    $phone = collect(config('site.contact.phones'))->first()['number'] ?? null;
@endphp

@section('account')
    @includeWhen($justPlaced, 'partials.track-purchase')
    @if ($justPlaced)
        <div class="placed-banner">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m7.5 12.5 3 3 6-6.5"/></svg>
            <p><strong>Your order is confirmed.</strong> We have emailed the details to {{ $order->email }}. Books are dispatched within 2 working days.</p>
        </div>
    @endif

    <div class="order-detail">
        <div class="order-main">
            @if ($order->status === 'cancelled')
                <div class="form-alert">
                    Cancelled on {{ $order->cancelled_at?->format('j M Y') ?? $order->updated_at->format('j M Y') }}.
                    @if ($order->payment_status === 'refunded')
                        Refund of ₹{{ number_format($order->refunded_amount) }} started; it reaches your account in 5 to 7 working days.
                    @elseif ($order->isPaid())
                        Your refund is being processed.
                    @endif
                </div>
            @elseif ($order->status === 'awaiting_payment')
                <div class="pay-due">
                    <div>
                        <strong>Payment pending</strong>
                        <p>{{ $order->payment_status === 'failed' ? 'The last payment attempt did not go through.' : 'This order is saved but not paid yet.' }} Books are reserved for a few hours.</p>
                    </div>
                    <a href="{{ route('checkout.pay', $order->number) }}" class="btn">Pay ₹{{ number_format($order->total) }}</a>
                </div>
            @else
                <ol class="order-steps order-steps--dated !grid-cols-5" aria-label="Order progress">
                    @foreach ($steps as $key => [$label, $at])
                        <li class="{{ $reached !== false && $loop->index <= $reached ? 'is-done' : '' }}">
                            <span class="order-dot" aria-hidden="true"></span>
                            {{ $label }}
                            @if ($at && $reached !== false && $loop->index <= $reached)<small>{{ $at->format('j M') }}</small>@endif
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
                            <span class="summary-name"><a href="{{ route('books.show', $item->slug) }}">{{ $item->name }}</a><small>{{ $item->meta }} · ₹{{ number_format($item->price) }} each</small>@if ($order->status === 'delivered')<a href="{{ route('books.show', $item->slug) }}#reviews" class="text-sm font-semibold text-brand underline-offset-4 hover:underline">Write a review</a>@endif</span>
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
                    @if ($order->refunded_amount)<div><dt>Refunded</dt><dd>₹{{ number_format($order->refunded_amount) }}</dd></div>@endif
                </dl>
            </div>

            @foreach ($order->returns as $return)
                <div class="order-box">
                    <h2>Return: {{ strtolower(\App\Models\OrderReturn::STATUSES[$return->status]) }}</h2>
                    <p>{{ $return->reason }}, asked for a {{ $return->wants }} on {{ $return->created_at->format('j M Y') }}.</p>
                    @if ($return->refunded)<p>₹{{ number_format($return->refunded) }} refunded.</p>@endif
                    @if ($return->note)<p class="aside-muted">{{ $return->note }}</p>@endif
                </div>
            @endforeach

            @if ($order->canBeReturned())
                <details class="cancel-box" @if ($errors->hasAny(['wants', 'return_reason', 'items'])) open @endif>
                    <summary>Return or replace books</summary>
                    <form method="post" action="{{ route('account.orders.return', $order->number) }}" class="form-grid">
                        @csrf
                        <div class="field">
                            <label for="r-wants">You would like</label>
                            <select id="r-wants" name="wants" class="select" required>
                                <option value="refund" @selected(old('wants') === 'refund')>A refund</option>
                                <option value="replacement" @selected(old('wants') === 'replacement')>A replacement</option>
                            </select>
                        </div>
                        <div class="field {{ $errors->has('return_reason') ? 'has-error' : '' }}">
                            <label for="r-reason">Reason</label>
                            <select id="r-reason" name="return_reason" class="select" required>
                                <option value="" disabled @selected(! old('return_reason'))>Choose a reason</option>
                                @foreach (\App\Models\OrderReturn::REASONS as $r)<option @selected(old('return_reason') === $r)>{{ $r }}</option>@endforeach
                            </select>
                            @error('return_reason')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                        <fieldset class="field--wide grid gap-3">
                            <legend class="mb-2 font-semibold">Copies to send back</legend>
                            @foreach ($order->items as $item)
                                <label class="flex items-center justify-between gap-4 text-sm">
                                    <span>{{ $item->name }}<small class="block text-ink/60">{{ $item->meta }}</small></span>
                                    <input type="number" name="items[{{ $item->id }}]" min="0" max="{{ $item->qty }}" value="{{ old('items.'.$item->id, 0) }}" class="field-input !w-20">
                                </label>
                            @endforeach
                            @error('items')<span class="field-error">{{ $message }}</span>@enderror
                        </fieldset>
                        <div class="field field--wide">
                            <label for="r-details">What went wrong (optional)</label>
                            <textarea id="r-details" name="details" rows="3" maxlength="1000" class="field-input">{{ old('details') }}</textarea>
                        </div>
                        <div class="field--wide"><button type="submit" class="btn btn--ghost">Send request</button></div>
                    </form>
                </details>
            @endif

            @if ($order->canBeCancelled())
                <details class="cancel-box" @if ($errors->has('reason')) open @endif>
                    <summary>Cancel this order</summary>
                    <form method="post" action="{{ route('account.orders.cancel', $order->number) }}" class="form-grid">
                        @csrf
                        <div class="field field--wide {{ $errors->has('reason') ? 'has-error' : '' }}">
                            <label for="cancel-reason">Why are you cancelling?</label>
                            <select id="cancel-reason" name="reason" class="select" required>
                                <option value="" disabled selected>Choose a reason</option>
                                @foreach (['Ordered by mistake', 'Ordered the wrong class or board', 'Found the books elsewhere', 'Delivery is taking too long', 'Want to change the address', 'Other'] as $r)
                                    <option>{{ $r }}</option>
                                @endforeach
                            </select>
                            @error('reason')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                        <p class="field--wide aside-muted">
                            {{ $order->isPaid() ? 'Your payment of ₹'.number_format($order->total).' is refunded to the same account in 5 to 7 working days.' : 'Nothing has been charged, so there is nothing to refund.' }}
                        </p>
                        <div class="field--wide"><button type="submit" class="btn btn--ghost">Yes, cancel order</button></div>
                    </form>
                </details>
            @endif
        </div>

        <aside class="order-side">
            <div class="order-actions">
                @if ($order->status !== 'awaiting_payment')
                    <a href="{{ route('account.orders.invoice', $order->number) }}" class="btn btn--ghost" target="_blank">Invoice</a>
                @endif
                <form method="post" action="{{ route('account.orders.reorder', $order->number) }}">
                    @csrf
                    <button type="submit" class="btn">Buy again</button>
                </form>
            </div>
            <div class="aside-card">
                <h2>Delivery</h2>
                <p>{{ $order->name }}<br>{{ $order->address_line1 }}@if ($order->address_line2)<br>{{ $order->address_line2 }}@endif<br>{{ $order->city }}, {{ $order->state }} {{ $order->pincode }}</p>
                <p class="aside-muted">{{ $order->phone }}</p>
                @if ($order->notes)<p class="aside-muted">Note: {{ $order->notes }}</p>@endif
            </div>
            <div class="aside-card">
                <h2>Payment</h2>
                <p>{{ $order->paymentLabel() }}</p>
                <p class="aside-muted">Placed {{ $order->created_at->format('j M Y, g:i a') }}</p>
            </div>
            @if ($phone)
                <div class="aside-card aside-card--brand">
                    <h2>Need help?</h2>
                    <p>Call us with your order number {{ $order->number }}.</p>
                    <a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" class="aside-phone"><span>Phone</span>{{ $phone }}</a>
                </div>
            @endif
        </aside>
    </div>
@endsection
