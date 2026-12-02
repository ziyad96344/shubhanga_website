@extends('account.layout', ['pageTitle' => 'My account'])

@section('account')
    <div class="account-stats">
        <a href="{{ route('account.orders') }}"><strong>{{ $counts['orders'] }}</strong><span>{{ Str::plural('Order', $counts['orders']) }}</span></a>
        <a href="{{ route('account.orders', ['filter' => 'active']) }}"><strong>{{ $counts['active'] }}</strong><span>On the way</span></a>
        <a href="{{ route('account.wishlist') }}"><strong>{{ $counts['wishlist'] }}</strong><span>In wishlist</span></a>
        <a href="{{ route('account.addresses') }}"><strong>{{ $counts['addresses'] }}</strong><span>{{ Str::plural('Address', $counts['addresses']) }}</span></a>
    </div>

    <section class="account-section">
        <div class="account-section-head">
            <h2>Recent <em>orders</em></h2>
            @if ($counts['orders'] > 3)
                <a href="{{ route('account.orders') }}" class="link-arrow">All orders
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </a>
            @endif
        </div>

        @forelse ($recent as $order)
            @include('account.partials.order-card', ['order' => $order])
        @empty
            <div class="empty-state empty-state--left">
                <h2>No orders yet</h2>
                <p>When you order books they show up here, with live status from packing to delivery.</p>
                <a href="{{ route('books.index') }}" class="btn">Browse books</a>
            </div>
        @endforelse
    </section>

    <div class="account-duo">
        <section class="aside-card">
            <h2>Default address</h2>
            @if ($defaultAddress)
                <p>{{ $defaultAddress->name }}<br>{{ $defaultAddress->oneLine() }}</p>
                <p class="aside-muted">{{ $defaultAddress->phone }}</p>
                <a href="{{ route('account.addresses') }}" class="auth-link">Manage addresses</a>
            @else
                <p class="aside-muted">Save an address once and checkout fills it in for you.</p>
                <a href="{{ route('account.addresses.create') }}" class="auth-link">Add an address</a>
            @endif
        </section>
        <section class="aside-card">
            <h2>Account</h2>
            <p>{{ $user->name }}<br>{{ $user->email }}</p>
            <p class="aside-muted">{{ $user->phone }}</p>
            <a href="{{ route('account.profile') }}" class="auth-link">Edit profile</a>
        </section>
    </div>
@endsection
