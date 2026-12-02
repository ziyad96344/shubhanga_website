@extends('account.layout', [
    'pageTitle' => 'My orders',
    'crumbs' => ['Orders' => null],
    'eyebrow' => 'Order history',
    'heading' => 'My <em>orders</em>',
])

@section('account')
    <nav class="account-tabs" aria-label="Filter orders">
        @foreach ([null => 'All', 'active' => 'Active', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled'] as $key => $label)
            <a href="{{ route('account.orders', array_filter(['filter' => $key ?: null])) }}" @if ($filter == $key) aria-current="page" class="is-active" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    <div class="order-list">
        @forelse ($orders as $order)
            @include('account.partials.order-card', ['order' => $order])
        @empty
            <div class="empty-state empty-state--left">
                <h2>Nothing here</h2>
                <p>{{ $filter ? 'No orders match this filter.' : 'You have not placed an order yet.' }}</p>
                <a href="{{ route('books.index') }}" class="btn">Browse books</a>
            </div>
        @endforelse
    </div>

    @if ($orders->hasPages())
        <div class="account-pager">{{ $orders->links('pagination::simple-default') }}</div>
    @endif
@endsection
