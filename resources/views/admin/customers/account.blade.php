@extends('admin.layouts.app')

@section('title', $account->name)
@section('crumb', 'Customers')
@section('heading'){{ $account->name }}@endsection
@section('actions')
    <a href="{{ route('admin.customers.index') }}" class="btn btn--ghost btn--sm"><x-admin.icon name="arrow-left" size="14" /> All customers</a>
@endsection

@section('content')
    <div class="grid grid-form">
        <div class="grid">
            <section class="card">
                <div class="card-head"><h2>Orders</h2><span class="muted">{{ $orders->count() }} in all</span></div>
                @if ($orders->isEmpty())
                    <div class="empty">No orders yet.</div>
                @else
                    <div class="table-wrap"><table class="table">
                        <thead><tr><th>Order</th><th>Items</th><th>Status</th><th class="num">Total</th></tr></thead>
                        <tbody>
                            @foreach ($orders as $order)
                                <tr>
                                    <td>@if (auth()->user()->canManage('orders'))<a href="{{ route('admin.orders.show', $order) }}" class="link">{{ $order->number }}</a>@else{{ $order->number }}@endif<div class="muted">{{ $order->created_at->format('d M Y') }}</div></td>
                                    <td>{{ $order->items_count }}</td><td>@include('admin.partials.order-status', ['status' => $order->status])</td><td class="num strong">₹{{ number_format($order->total) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table></div>
                @endif
            </section>
            @if ($cart->isNotEmpty())
                <section class="card"><div class="card-head"><h2>In the cart <em>now</em></h2></div>
                    <ul class="mini-list">@foreach ($cart as $book)<li><strong>{{ $book['name'] }}</strong><span>{{ $account->cart[$book['slug']] }} × ₹{{ number_format($book['price']) }}</span></li>@endforeach</ul>
                </section>
            @endif
            @if ($addresses->isNotEmpty())
                <section class="card"><div class="card-head"><h2>Saved <em>addresses</em></h2></div>
                    <ul class="mini-list">@foreach ($addresses as $address)<li><span><strong>{{ $address->label }}</strong><div class="muted">{{ $address->name }}, {{ $address->oneLine() }}, {{ $address->phone }}</div></span></li>@endforeach</ul>
                </section>
            @endif
        </div>
        <div class="sticky-side">
            <form method="post" action="{{ route('admin.customers.account.update', $account) }}" class="card card-pad form">
                @csrf @method('put')
                @foreach ([['name', 'Name', 'text'], ['email', 'Email', 'email'], ['phone', 'Mobile number', 'tel']] as [$name, $label, $type])
                    <div class="field"><label for="{{ $name }}">{{ $label }}</label><input id="{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $account->$name) }}" class="input" @required($name !== 'phone')>@error($name)<span class="field-error">{{ $message }}</span>@enderror</div>
                @endforeach
                <button type="submit" class="btn">Save</button>
            </form>
            <section class="card card-pad form">
                <p class="muted">Signed up {{ $account->created_at->format('d M Y') }}. Last sign in {{ $account->last_login_at?->format('d M Y') ?? 'never' }}.</p>
                @if ($account->blocked_at)<p><span class="badge badge--brand">Blocked since {{ $account->blocked_at->format('d M Y') }}</span></p>@endif
                <form method="post" action="{{ route('admin.customers.block', $account) }}" @unless ($account->blocked_at) data-confirm="Block {{ $account->name }}? They are signed out and cannot order with this email." @endunless>
                    @csrf @method('patch')
                    <button type="submit" class="btn btn--ghost btn--sm">{{ $account->blocked_at ? 'Allow again' : 'Block this customer' }}</button>
                </form>
            </section>
        </div>
    </div>
@endsection
