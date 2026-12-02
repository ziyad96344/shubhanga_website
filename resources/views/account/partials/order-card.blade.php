{{-- One order in a list: number, date, status, first covers, total. --}}
<article class="order-card">
    <a href="{{ route('account.orders.show', $order->number) }}" class="order-card-link">
        <div class="order-card-head">
            <div>
                <strong>{{ $order->number }}</strong>
                <span>{{ $order->created_at->format('j M Y') }} · {{ $order->items->sum('qty') }} {{ Str::plural('book', $order->items->sum('qty')) }}</span>
            </div>
            <span class="status-pill status-pill--{{ $order->status }}">{{ $order->statusLabel() }}</span>
        </div>
        <div class="order-card-body">
            <ul class="order-covers" aria-hidden="true">
                @foreach ($order->items->take(4) as $item)
                    <li><img src="{{ $item->image }}" alt="" loading="lazy"></li>
                @endforeach
                @if ($order->items->count() > 4)
                    <li class="order-covers-more">+{{ $order->items->count() - 4 }}</li>
                @endif
            </ul>
            <div class="order-card-total">
                <span>{{ $order->paymentLabel() }}</span>
                <strong>₹{{ number_format($order->total) }}</strong>
            </div>
        </div>
    </a>
</article>
