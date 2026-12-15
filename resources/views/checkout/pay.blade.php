@extends('layouts.app', ['title' => 'Payment | '.config('site.full_name'), 'noindex' => true])

@section('content')
    @include('partials.page-head', [
        'crumbs' => ['Checkout' => route('checkout.show'), 'Payment' => null],
        'eyebrow' => 'Order '.$order->number,
        'title' => 'Complete <em>payment</em>',
        'intro' => 'Your order is saved. Pay ₹'.number_format($order->total).' securely to confirm it.',
    ])

    <section class="wrap narrow-page">
        @if (session('payment_error'))
            <div class="form-alert" role="alert">{{ session('payment_error') }}</div>
        @endif

        <div class="pay-card">
            <div class="pay-card-amount">
                <span>Amount to pay</span>
                <strong>₹{{ number_format($order->total) }}</strong>
                <small>{{ $order->items->sum('qty') }} {{ Str::plural('book', $order->items->sum('qty')) }}, delivered to {{ $order->city }}</small>
            </div>
            <div class="pay-card-methods" aria-hidden="true">
                <span>UPI</span><span>Cards</span><span>Net banking</span><span>Wallets</span>
            </div>
            <button type="button" class="btn pay-card-btn" data-razorpay-pay>Pay ₹{{ number_format($order->total) }} now
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </button>
            <p class="pay-card-secure">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/></svg>
                Payments are handled by Razorpay. We never see your card or UPI details.
            </p>
        </div>

        @if (\App\Support\Cart::codEnabled() && ($cod['ok'] ?? false))
        <div class="pay-alt">
            <p>Payment not working? You can pay cash when the books arrive{{ $cod['fee'] ? ' (₹'.number_format($cod['fee']).' delivery charge)' : '' }}.</p>
            <form method="post" action="{{ route('checkout.cod', $order->number) }}">
                @csrf
                <button type="submit" class="btn btn--ghost">Switch to cash on delivery</button>
            </form>
        </div>
        @endif

        <form method="post" action="{{ route('checkout.verify', $order->number) }}" data-razorpay-form hidden>
            @csrf
            <input type="hidden" name="razorpay_payment_id">
            <input type="hidden" name="razorpay_order_id">
            <input type="hidden" name="razorpay_signature">
        </form>
        <form method="post" action="{{ route('checkout.failed', $order->number) }}" data-razorpay-failed hidden>
            @csrf
            <input type="hidden" name="reason">
        </form>
    </section>

    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
        (function () {
            const form = document.querySelector('[data-razorpay-form]');
            const failed = document.querySelector('[data-razorpay-failed]');
            const btn = document.querySelector('[data-razorpay-pay]');
            if (typeof Razorpay === 'undefined') {
                btn.disabled = true;
                btn.textContent = 'Payment window could not load. Refresh the page.';
                return;
            }
            const rzp = new Razorpay({
                key: @json($key),
                amount: {{ $order->total * 100 }},
                currency: 'INR',
                name: @json(config('site.full_name')),
                description: 'Order ' + @json($order->number),
                image: @json(asset('images/brand/favicon-192.png')),
                order_id: @json($order->razorpay_order_id),
                prefill: { name: @json($order->name), email: @json($order->email), contact: @json('+91'.$order->phone) },
                notes: { order_number: @json($order->number) },
                theme: { color: '#c8102e' },
                retry: { enabled: true, max_count: 3 },
                modal: {
                    // Report a failure only once the window is closed, so in-window retries still work.
                    ondismiss: function () {
                        if (failed.reason.value && !form.razorpay_payment_id.value) failed.submit();
                    },
                },
                handler: function (res) {
                    btn.disabled = true;
                    btn.textContent = 'Confirming payment…';
                    form.razorpay_payment_id.value = res.razorpay_payment_id;
                    form.razorpay_order_id.value = res.razorpay_order_id;
                    form.razorpay_signature.value = res.razorpay_signature;
                    form.submit();
                },
            });
            rzp.on('payment.failed', function (res) {
                failed.reason.value = (res.error && res.error.description) || 'The payment did not go through.';
            });
            btn.addEventListener('click', function () { rzp.open(); });
            rzp.open();
        })();
    </script>
@endsection
