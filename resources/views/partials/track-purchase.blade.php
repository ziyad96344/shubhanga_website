{{-- Tells Google and Meta about a confirmed order, once per browser. Expects $order. Sends no name or contact detail. --}}
@if ((config('site.tracking.ga') || config('site.tracking.pixel')) && ! in_array($order->status, ['awaiting_payment', 'cancelled'], true))
    <script>
        (function (id, value, items) {
            try { if (localStorage.getItem('sp-order-' + id)) return; localStorage.setItem('sp-order-' + id, '1'); } catch (e) {}
            if (window.gtag) gtag('event', 'purchase', { transaction_id: id, value: value, currency: 'INR', items: items });
            if (window.fbq) fbq('track', 'Purchase', { value: value, currency: 'INR' });
        })({{ Js::from($order->number) }}, {{ (int) $order->total }}, {{ Js::from($order->items->map(fn ($i) => ['item_id' => $i->slug, 'item_name' => $i->name, 'price' => $i->price, 'quantity' => $i->qty])) }});
    </script>
@endif
