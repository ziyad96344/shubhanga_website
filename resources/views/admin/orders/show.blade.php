@extends('admin.layouts.app')

@section('title', 'Order '.$order->number)
@section('crumb', 'Orders')
@section('heading')Order <em>{{ $order->number }}</em>@endsection
@section('actions')
    @if ($order->canBeEdited())
        <a href="{{ route('admin.orders.edit', $order) }}" class="btn btn--ghost btn--sm"><x-admin.icon name="edit" size="14" /> Change</a>
    @endif
    @foreach (['invoice' => 'Invoice', 'slip' => 'Packing slip', 'label' => 'Label'] as $type => $label)
        <a href="{{ route('admin.orders.print', ['type' => $type, 'ids' => $order->id]) }}" target="_blank" class="btn btn--ghost btn--sm">{{ $label }}</a>
    @endforeach
    @if ($order->email)
        <form method="post" action="{{ route('admin.orders.invoice.email', $order) }}" data-confirm="Email the invoice to {{ $order->email }}?">@csrf<button type="submit" class="btn btn--ghost btn--sm">Email invoice</button></form>
    @endif
    <a href="{{ route('admin.orders.index') }}" class="btn btn--ghost btn--sm"><x-admin.icon name="arrow-left" size="14" /> All orders</a>
@endsection

@section('content')
    <div class="grid grid-form">
        <div class="grid">
            <section class="card">
                <div class="card-head">
                    <h2>Books <em>ordered</em></h2>
                    @include('admin.partials.order-status', ['status' => $order->status])
                </div>
                <ul class="mini-list">
                    @foreach ($order->items as $item)
                        <li>
                            <a href="{{ route('books.show', $item->slug) }}" target="_blank" class="cell-book">
                                <img src="{{ $item->image }}" alt="">
                                <span><strong>{{ $item->name }}</strong><span class="muted">{{ $item->meta }}</span></span>
                            </a>
                            <span class="muted" style="white-space: nowrap;">{{ $item->qty }} × ₹{{ number_format($item->price) }}</span>
                            <strong>₹{{ number_format($item->line_total) }}</strong>
                        </li>
                    @endforeach
                </ul>
                <dl class="totals">
                    <div><dt>Subtotal</dt><dd>₹{{ number_format($order->subtotal) }}</dd></div>
                    @if ($order->discount)
                        <div><dt>{{ $order->coupon_code ? 'Coupon '.$order->coupon_code : 'Discount' }}</dt><dd class="up">−₹{{ number_format($order->discount) }}</dd></div>
                    @endif
                    <div><dt>Shipping</dt><dd>{{ $order->shipping ? '₹'.number_format($order->shipping) : 'Free' }}</dd></div>
                    <div class="total"><dt>Total</dt><dd>₹{{ number_format($order->total) }}</dd></div>
                    @if ($order->refunded_amount)<div><dt>Refunded</dt><dd>−₹{{ number_format($order->refunded_amount) }}</dd></div>@endif
                </dl>
            </section>

            @foreach ($order->returns as $return)
                @include('admin.returns._card', ['return' => $return])
            @endforeach

            <div class="grid grid-2-even">
                <section class="card card-pad">
                    <h2 style="font-family: var(--display); font-size: 1.35rem; margin-bottom: 16px;">Customer</h2>
                    <dl class="dl">
                        <div><dt>Name</dt><dd><a href="{{ route('admin.customers.show', $order->phone) }}" class="link">{{ $order->name }}</a></dd></div>
                        <div><dt>Phone</dt><dd><a href="tel:{{ $order->phone }}">{{ $order->phone }}</a></dd></div>
                        <div><dt>Email</dt><dd><a href="mailto:{{ $order->email }}">{{ $order->email }}</a></dd></div>
                        <div><dt>Account</dt><dd>{{ $order->by_staff ? 'Entered by the store' : ($order->user ? 'Registered customer' : 'Guest checkout') }}</dd></div>
                    </dl>
                </section>
                <section class="card card-pad">
                    <h2 style="font-family: var(--display); font-size: 1.35rem; margin-bottom: 16px;">Deliver to</h2>
                    <p>{{ $order->address_line1 }}@if ($order->address_line2)<br>{{ $order->address_line2 }}@endif<br>{{ $order->city }}, {{ $order->state }} {{ $order->pincode }}</p>
                    @if ($order->notes)<p class="muted" style="margin-top: 12px;">Note: {{ $order->notes }}</p>@endif
                </section>
            </div>

            <section class="card">
                <div class="card-head"><h2>History</h2></div>
                <ul class="mini-list">
                    @foreach ($order->events->sortByDesc('id') as $event)
                        <li><span>{{ $event->text }}<div class="muted">{{ $event->user?->name ?? 'Customer or website' }}</div></span><span class="muted" style="white-space: nowrap;">{{ $event->created_at->format('d M Y, g:i a') }}</span></li>
                    @endforeach
                    <li><span>Order placed</span><span class="muted" style="white-space: nowrap;">{{ $order->created_at->format('d M Y, g:i a') }}</span></li>
                </ul>
            </section>
        </div>

        <div class="sticky-side">
            @include('admin.orders._parcel')

            <form method="post" action="{{ route('admin.orders.update', $order) }}" class="card card-pad form">
                @csrf @method('patch')
                <h2 style="font-family: var(--display); font-size: 1.35rem;">Update <em style="color: var(--brand);">order</em></h2>
                <div class="field">
                    <label for="status">Status</label>
                    <select id="status" name="status" class="select">
                        <option value="{{ $order->status }}">{{ $order->statusLabel() }} (now)</option>
                        @foreach (\App\Models\Order::NEXT[$order->status] ?? [] as $key)
                            <option value="{{ $key }}" @selected(old('status') === $key)>{{ $order->status === 'cancelled' ? 'Open again' : \App\Models\Order::STATUS_LABELS[$key] }}</option>
                        @endforeach
                    </select>
                    <small>Every status change emails the customer. Cancelling puts the stock back, refunds online payments and cancels a booked parcel automatically.</small>
                </div>
                <div class="field">
                    <label for="payment_status">Payment</label>
                    <select id="payment_status" name="payment_status" class="select">
                        @foreach (['pending' => 'Pending', 'paid' => 'Paid', 'failed' => 'Failed', 'refunded' => 'Refunded'] as $key => $label)
                            <option value="{{ $key }}" @selected($order->payment_status === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <small>{{ $order->payment_method !== 'online' ? ($order->payment_method === 'cod' ? 'Cash on delivery: marked paid automatically when delivered.' : 'Paid to the store directly.') : 'Online payment'.($order->razorpay_payment_id ? ' · '.$order->razorpay_payment_id : '') }}</small>
                </div>
                @unless ($order->courier_provider)
                <div class="field">
                    <label for="courier">Courier</label>
                    <input id="courier" name="courier" value="{{ old('courier', $order->courier) }}" class="input" list="couriers" placeholder="e.g. DTDC">
                    <datalist id="couriers">@foreach (\App\Http\Controllers\Admin\OrderController::COURIERS as $name)<option value="{{ $name }}">@endforeach</datalist>
                </div>
                <div class="field">
                    <label for="tracking_number">Courier tracking number</label>
                    <input id="tracking_number" name="tracking_number" value="{{ old('tracking_number', $order->tracking_number) }}" class="input" placeholder="Shared with the customer when shipped">
                </div>
                <div class="field">
                    <label for="tracking_url">Tracking link</label>
                    <input id="tracking_url" type="url" name="tracking_url" value="{{ old('tracking_url', $order->tracking_url) }}" class="input" placeholder="https://">
                    @error('tracking_url')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                @endunless
                <div class="field">
                    <label for="admin_notes">Private notes</label>
                    <textarea id="admin_notes" name="admin_notes" class="textarea" style="min-height: 80px;" placeholder="Only visible to admins">{{ old('admin_notes', $order->admin_notes) }}</textarea>
                </div>
                <button type="submit" class="btn"><x-admin.icon name="check" size="15" /> Save</button>
            </form>

            <section class="card card-pad">
                <dl class="dl">
                    <div><dt>Placed</dt><dd>{{ $order->created_at->format('d M Y, g:i a') }}</dd></div>
                    @if ($order->shipped_at)<div><dt>Shipped</dt><dd>{{ $order->shipped_at->format('d M Y') }}</dd></div>@endif
                    @if ($order->delivered_at)<div><dt>Delivered</dt><dd>{{ $order->delivered_at->format('d M Y') }}</dd></div>@endif
                    <div><dt>Payment</dt><dd>{{ $order->paymentLabel() }}</dd></div>
                    @if ($order->paid_at)<div><dt>Paid</dt><dd>{{ $order->paid_at->format('d M Y, g:i a') }}</dd></div>@endif
                    @if ($order->cancelled_at)<div><dt>Cancelled</dt><dd>{{ $order->cancelled_at->format('d M Y') }}</dd></div>@endif
                    @if ($order->cancel_reason)<div><dt>Reason</dt><dd>{{ $order->cancel_reason }}</dd></div>@endif
                    @if ($order->razorpay_refund_id)<div><dt>Last refund</dt><dd>{{ $order->razorpay_refund_id }}</dd></div>@endif
                </dl>
                @if ($order->payment_method === 'online' && $order->isPaid() && $order->refundable() > 0)
                    <form method="post" action="{{ route('admin.orders.refund', $order) }}" class="form" style="margin-top: 16px;" onsubmit="return confirm('Refund ₹' + this.amount.value + ' to the customer through Razorpay? This cannot be undone.')">
                        @csrf
                        <div class="field">
                            <label for="amount">Refund through Razorpay (₹)</label>
                            <input id="amount" type="number" name="amount" min="1" max="{{ $order->refundable() }}" value="{{ $order->refundable() }}" class="input" required>
                            <small>Type less for a part refund. The order itself stays open.</small>
                            @error('amount')<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                        <button type="submit" class="btn btn--ghost btn--sm">Send refund</button>
                    </form>
                @endif
            </section>
        </div>
    </div>
@endsection
