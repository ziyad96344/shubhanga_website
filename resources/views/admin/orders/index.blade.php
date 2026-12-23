@extends('admin.layouts.app')

@section('title', 'Orders')
@section('crumb', 'Sales')
@section('heading')All <em>orders</em>@endsection

@section('actions')
    <a href="{{ route('admin.orders.export', request()->query()) }}" class="btn btn--ghost btn--sm">Download CSV</a>
    <a href="{{ route('admin.orders.create') }}" class="btn btn--sm"><x-admin.icon name="plus" size="14" /> New order</a>
@endsection

@section('content')
    <div class="tabs">
        <a href="{{ route('admin.orders.index', request()->except(['status', 'page'])) }}" class="tab {{ request('status') ? '' : 'is-active' }}">All <b>{{ $counts->sum() }}</b></a>
        @foreach (\App\Models\Order::STATUS_LABELS as $key => $label)
            <a href="{{ route('admin.orders.index', ['status' => $key] + request()->except(['status', 'page'])) }}" class="tab {{ request('status') === $key ? 'is-active' : '' }}">{{ $label }} <b>{{ $counts[$key] ?? 0 }}</b></a>
        @endforeach
    </div>

    <form method="get" class="card card-pad toolbar">
        @if (request('status'))<input type="hidden" name="status" value="{{ request('status') }}">@endif
        <div class="filters">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Order number, name, phone or email" class="input">
            <select name="payment" class="select" data-autosubmit>
                <option value="">Any payment</option>
                <option value="cod" @selected(request('payment') === 'cod')>Cash on delivery</option>
                <option value="online" @selected(request('payment') === 'online')>Online</option>
                <option value="manual" @selected(request('payment') === 'manual')>Paid to the store</option>
            </select>
            <select name="paid" class="select" data-autosubmit aria-label="Payment status">
                <option value="">Paid or not</option>
                @foreach (['pending' => 'Not paid', 'paid' => 'Paid', 'failed' => 'Failed', 'refunded' => 'Refunded'] as $key => $label)
                    <option value="{{ $key }}" @selected(request('paid') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <input type="date" name="from" value="{{ request('from') }}" class="input" aria-label="From date" title="From date">
            <input type="date" name="to" value="{{ request('to') }}" class="input" aria-label="To date" title="To date">
            <button type="submit" class="btn btn--ghost btn--sm"><x-admin.icon name="search" size="14" /> Search</button>
            @if (request()->hasAny(['search', 'payment', 'paid', 'from', 'to']))<a href="{{ route('admin.orders.index', request()->only('status')) }}" class="link">Clear</a>@endif
        </div>
    </form>

    @if ($orders->isNotEmpty())
        <form method="post" action="{{ route('admin.orders.bulk') }}" id="bulk" class="card card-pad toolbar" data-bulk="orders">
            @csrf
            <div class="filters">
                <label class="check"><input type="checkbox" data-check-all="bulk"> All on this page</label>
                <select name="action" class="select" aria-label="Action for the ticked orders" required>
                    <option value="">With ticked orders…</option>
                    <option value="packed">Mark packed</option>
                    <option value="shipped">Mark shipped</option>
                    <option value="out_for_delivery">Mark out for delivery</option>
                    <option value="delivered">Mark delivered</option>
                    <option value="invoice">Print invoices</option>
                    <option value="slip">Print packing slips</option>
                    <option value="label">Print shipping labels</option>
                </select>
                <button type="submit" class="btn btn--sm">Apply</button>
                <span class="muted" data-bulk-count></span>
            </div>
            @error('ids')<span class="field-error">{{ $message }}</span>@enderror
        </form>
    @endif

    <section class="card">
        @if ($orders->isEmpty())
            <div class="empty"><h3>No orders here</h3><p>Orders placed on the website appear in this list.</p></div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th></th><th>Order</th><th>Customer</th><th>Items</th><th>Payment</th><th>Status</th><th class="num">Total</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td style="width: 34px;"><input type="checkbox" form="bulk" name="ids[]" value="{{ $order->id }}" data-check aria-label="Select order {{ $order->number }}"></td>
                                <td><a href="{{ route('admin.orders.show', $order) }}" class="link">{{ $order->number }}</a><div class="muted">{{ $order->created_at->format('d M Y, g:i a') }}</div></td>
                                <td><span class="strong">{{ $order->name }}</span><div class="muted">{{ $order->phone }} · {{ $order->city }}</div></td>
                                <td>{{ $order->items_count }}</td>
                                <td>
                                    {{ ['cod' => 'COD', 'manual' => 'To store'][$order->payment_method] ?? 'Online' }}
                                    <div><span class="badge {{ $order->payment_status === 'paid' ? 'badge--ok' : ($order->payment_status === 'failed' ? 'badge--brand' : 'badge--muted') }}">{{ ucfirst($order->payment_status) }}</span></div>
                                </td>
                                <td>@include('admin.partials.order-status', ['status' => $order->status])
                                    @if ($order->isTravelling() && $order->courier_status)<div class="muted">{{ $order->courier_status }}</div>@endif</td>
                                <td class="num strong">₹{{ number_format($order->total) }}</td>
                                <td><div class="row-actions">
                                    @if (\App\Models\Order::NEXT[$order->status] ?? [])
                                        <button type="button" class="icon-btn" title="Change status" aria-label="Change status of {{ $order->number }}" data-status-open="{{ json_encode([
                                            'number' => $order->number, 'url' => route('admin.orders.update', $order), 'parcel' => (bool) $order->courier_provider,
                                            'next' => collect(\App\Models\Order::NEXT[$order->status])->mapWithKeys(fn ($s) => [$s => $order->status === 'cancelled' ? 'Open again' : \App\Models\Order::STATUS_LABELS[$s]]),
                                            'courier' => $order->courier, 'tracking_number' => $order->tracking_number, 'tracking_url' => $order->tracking_url,
                                        ]) }}"><x-admin.icon name="edit" size="15" /></button>
                                    @endif
                                    <a href="{{ route('admin.orders.show', $order) }}" class="icon-btn" title="Open"><x-admin.icon name="arrow-right" size="15" /></a></div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @include('admin.partials.pager', ['paginator' => $orders])
    </section>

    {{-- One box for every row; admin.js fills it from the button that was pressed. --}}
    <dialog data-status-box class="card" style="width: min(440px, calc(100vw - 32px)); margin: auto;">
        <form method="post" class="card-pad form" data-once="Saving…">
            @csrf @method('patch')
            <h2 style="font-family: var(--display); font-size: 1.35rem;">Order <em style="color: var(--brand);" data-status-number></em></h2>
            <div class="field">
                <label for="q-status">Move to</label>
                <select id="q-status" name="status" class="select" required></select>
            </div>
            <fieldset data-status-courier style="border: 0; margin: 0; padding: 0; display: grid; gap: 14px;">
                <div class="field"><label for="q-courier">Courier</label><input id="q-courier" name="courier" class="input" maxlength="60" list="couriers" placeholder="e.g. DTDC"></div>
                <div class="field"><label for="q-number">Tracking number</label><input id="q-number" name="tracking_number" class="input" maxlength="100"></div>
                <div class="field"><label for="q-url">Tracking link</label><input id="q-url" type="url" name="tracking_url" class="input" maxlength="255" placeholder="https://"></div>
            </fieldset>
            <datalist id="couriers">@foreach (\App\Http\Controllers\Admin\OrderController::COURIERS as $name)<option value="{{ $name }}">@endforeach</datalist>
            <small class="muted">The customer gets an email. Cancelling puts the stock back, refunds online payments and cancels a booked parcel.</small>
            <div class="form-actions"><button type="submit" class="btn btn--sm">Save</button><button type="button" class="btn btn--ghost btn--sm" data-status-close>Close</button></div>
        </form>
    </dialog>
@endsection
