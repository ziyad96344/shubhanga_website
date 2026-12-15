@extends('admin.layouts.app')

@section('title', 'Customers')
@section('crumb', 'People')
@section('heading', 'Customers')

@section('actions')
    <a href="{{ route('admin.customers.export') }}" class="btn btn--ghost btn--sm">Download CSV</a>
@endsection

@section('content')
    <form method="get" class="card card-pad toolbar">
        <div class="filters">
            <input type="search" name="search" value="{{ request('search') }}" placeholder="Name, email or phone" class="input">
            <button type="submit" class="btn btn--ghost btn--sm"><x-admin.icon name="search" size="14" /> Search</button>
            @if (request('search'))<a href="{{ route('admin.customers.index') }}" class="link">Clear</a>@endif
        </div>
        <p class="muted">Everyone who has ordered, grouped by phone number.</p>
    </form>

    <section class="card">
        @if ($customers->isEmpty())
            <div class="empty"><h3>No customers yet</h3><p>Customers appear here after their first order.</p></div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Customer</th><th>Location</th><th class="num">Orders</th><th class="num">Spent</th><th>Last order</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($customers as $customer)
                            <tr>
                                <td><a href="{{ route('admin.customers.show', $customer->phone) }}" class="strong">{{ $customer->name }}</a><div class="muted">{{ $customer->phone }} · {{ $customer->email }}</div></td>
                                <td>{{ $customer->city }}<div class="muted">{{ $customer->state }}</div></td>
                                <td class="num">{{ $customer->orders }}</td>
                                <td class="num strong">₹{{ number_format($customer->spent) }}</td>
                                <td>{{ \Carbon\Carbon::parse($customer->last_order)->format('d M Y') }}</td>
                                <td><div class="row-actions"><a href="{{ route('admin.customers.show', $customer->phone) }}" class="icon-btn" title="Open"><x-admin.icon name="arrow-right" size="15" /></a></div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @include('admin.partials.pager', ['paginator' => $customers])
    </section>

    <section class="card">
        <div class="card-head">
            <h2>Registered <em>accounts</em></h2>
            <span class="muted">{{ number_format($accounts->total()) }} in all</span>
        </div>
        @if ($accounts->isEmpty())
            <div class="empty"><h3>No accounts yet</h3><p>People who sign up on the website appear here, even before they order.</p></div>
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Account</th><th class="num">Orders</th><th>Signed up</th><th>Last sign in</th><th></th></tr></thead>
                    <tbody>
                        @foreach ($accounts as $account)
                            <tr>
                                <td><a href="{{ route('admin.customers.account', $account) }}" class="strong">{{ $account->name }}</a>@if ($account->blocked_at) <span class="badge badge--brand">Blocked</span>@endif<div class="muted">{{ $account->phone }} · {{ $account->email }}</div></td>
                                <td class="num">{{ $account->orders_count }}</td>
                                <td>{{ $account->created_at->format('d M Y') }}</td>
                                <td>{{ $account->last_login_at?->format('d M Y') ?? 'Never' }}</td>
                                <td>
                                    <div class="row-actions"><a href="{{ route('admin.customers.account', $account) }}" class="icon-btn" title="Open"><x-admin.icon name="arrow-right" size="15" /></a></div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @include('admin.partials.pager', ['paginator' => $accounts])
    </section>
@endsection
