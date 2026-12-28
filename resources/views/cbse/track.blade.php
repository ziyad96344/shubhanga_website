<!DOCTYPE html>
{{-- Track order in the CBSE page's look. Same lookup as the main site: order number and mobile number. --}}
@php
    $steps = \App\Models\Order::STEPS;
    $reached = $order ? array_search($order->status, $steps, true) : false;
    $wa = 'https://wa.me/'.$whatsapp.'?text='.rawurlencode($order ? 'Hi, I have a question about my order '.$order->number.'.' : 'Hi, I need help tracking my Smart Scores order.');
    $field = 'w-full rounded-xl border border-ink/15 bg-white px-4 py-3.5 text-base outline-none transition placeholder:text-ink-soft/50 focus:border-brand focus:ring-4 focus:ring-brand/10 aria-invalid:border-brand aria-invalid:bg-brand/[.03]';
@endphp
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $order ? 'Order '.$order->number : 'Track your order' }} | Shubhanga CBSE Books</title>
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset(config('site.logo_icon')) }}">
    @fonts
    @vite(['resources/css/cbse.css', 'resources/js/cbse.js'])
    @include('partials.tracking')
</head>
<body class="bg-cream font-body text-ink antialiased">

<header class="sticky top-0 z-40 bg-white/90 shadow-[0_1px_0_rgba(34,21,24,.08)] backdrop-blur">
    <div class="mx-auto flex h-16 w-[min(920px,100%-2rem)] items-center justify-between gap-4">
        <a href="{{ $home }}#books" class="flex items-center gap-2 rounded-full py-2 pr-3 text-sm font-medium hover:text-brand">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>
            Back to books
        </a>
        <a href="{{ $home }}" class="flex items-center gap-2" aria-label="Shubhanga CBSE Books">
            <img src="{{ asset(config('site.logo_mark')) }}" alt="" width="34" height="38" class="h-8 w-auto">
            <span class="font-display text-xl leading-none">Shubhanga</span>
        </a>
    </div>
</header>

<main class="mx-auto grid w-[min(920px,100%-2rem)] gap-6 py-8 md:py-12">
    <div class="grid gap-2">
        <p class="text-xs font-semibold uppercase tracking-[.2em] text-brand">{{ $order ? 'Order '.$order->number : 'Smart Scores · CBSE Class 10' }}</p>
        <h1 class="font-display text-[clamp(2.4rem,7vw,3.6rem)] uppercase leading-[.9]">
            @if ($order) Your <em class="normal-case text-brand">order</em> @else Track your <em class="normal-case text-brand">order</em> @endif
        </h1>
        <p class="text-ink-soft">
            {{ $order ? 'Placed on '.$order->created_at->format('j F Y').'.' : 'Enter the order number from your confirmation email and the mobile number you ordered with.' }}
        </p>
    </div>

    {{-- The lookup form: always here, so another order can be checked --}}
    <form method="post" action="{{ route('cbse.track.submit') }}" novalidate data-track
          class="grid gap-4 rounded-3xl bg-white p-5 shadow-[0_24px_50px_-30px_rgba(34,21,24,.45)] sm:grid-cols-[1fr_1fr_auto] sm:items-start sm:p-6">
        @csrf
        @foreach ([['number', 'Order number', 'SP-26-XXXXXX', 'text', 'off', 'characters'], ['phone', 'Mobile number', '10 digit mobile', 'tel', 'tel-national', 'none']] as [$name, $label, $placeholder, $type, $auto, $caps])
            @php($error = $errors->first($name))
            <div class="grid gap-1.5" data-field>
                <label for="t-{{ $name }}" class="text-sm font-semibold">{{ $label }}</label>
                <input id="t-{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $order?->{$name}) }}" placeholder="{{ $placeholder }}"
                       autocomplete="{{ $auto }}" autocapitalize="{{ $caps }}" @if ($name === 'phone') inputmode="numeric" maxlength="14" @else maxlength="20" spellcheck="false" @endif
                       required class="{{ $field }} {{ $name === 'number' ? 'uppercase placeholder:normal-case' : '' }}" aria-describedby="t-{{ $name }}-error" @if ($error) aria-invalid="true" @endif>
                <span id="t-{{ $name }}-error" class="text-sm text-brand empty:hidden" data-error>{{ $error }}</span>
            </div>
        @endforeach
        <button type="submit" class="flex items-center justify-center gap-2 rounded-full bg-brand px-7 py-3.5 font-semibold text-white transition hover:bg-brand-deep active:scale-[.98] sm:mt-[1.85rem]">
            Track
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
        </button>
    </form>

    @if ($order)
        <div class="grid gap-6 md:grid-cols-[1.4fr_1fr] md:items-start">
            <div class="grid gap-6">
                {{-- Where the order is --}}
                <section class="rounded-3xl bg-white p-5 sm:p-6" aria-label="Order progress">
                    @if ($order->status === 'cancelled')
                        <p class="rounded-2xl bg-brand/10 px-4 py-3 font-semibold text-brand">This order was cancelled.</p>
                    @elseif ($order->status === 'awaiting_payment')
                        <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-[#fff4d6] px-4 py-4">
                            <div>
                                <p class="font-semibold">Payment pending</p>
                                <p class="text-sm text-ink-soft">This order is saved but not paid yet.</p>
                            </div>
                            @if (in_array($order->number, session('my_orders', []), true))
                                <a href="{{ route('checkout.pay', $order->number) }}" class="rounded-full bg-brand px-6 py-3 font-semibold text-white transition hover:bg-brand-deep">Pay ₹{{ number_format($order->total) }}</a>
                            @endif
                        </div>
                    @else
                        <p class="text-sm text-ink-soft">Status: <strong class="font-semibold text-ink">{{ $order->statusLabel() }}</strong></p>
                        <ol class="mt-5 grid grid-cols-5">
                            @foreach ($steps as $i => $step)
                                @php($done = $reached !== false && $i <= $reached)
                                @php($now = $reached === $i && $step !== 'delivered')
                                <li class="relative grid justify-items-center gap-2.5 text-center text-xs font-semibold leading-tight sm:text-sm {{ $done ? 'text-ink' : 'text-ink-soft/70' }}" @if ($reached === $i) aria-current="step" @endif>
                                    @if ($i)
                                        {{-- Line from the step before, stopping short of both circles --}}
                                        <span class="absolute top-[1.125rem] right-[calc(50%+1.5rem)] left-[calc(-50%+1.5rem)] h-0.5 -translate-y-1/2 rounded-full {{ $done ? 'bg-leaf' : 'bg-ink/10' }}" aria-hidden="true"></span>
                                    @endif
                                    <span class="relative z-10 grid size-9 place-items-center rounded-full text-sm {{ $done ? 'bg-leaf text-white' : 'bg-cream text-ink-soft/70' }} {{ $now ? 'ring-4 ring-leaf/20' : '' }}" aria-hidden="true">
                                        @if ($done)
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                                        @else
                                            {{ $i + 1 }}
                                        @endif
                                    </span>
                                    {{ \App\Models\Order::STATUS_LABELS[$step] }}
                                    <span class="sr-only">{{ $done ? '(done)' : '(not yet)' }}</span>
                                </li>
                            @endforeach
                        </ol>
                        @if ($order->expected_delivery_at && $order->isTravelling())<p class="mt-5 text-sm">Expected by <strong>{{ $order->expected_delivery_at->format('l, j F') }}</strong></p>@endif
                        @if ($order->tracking_number && in_array($order->status, ['shipped', 'out_for_delivery', 'delivered'], true))
                            <p class="mt-5 rounded-2xl bg-cream px-4 py-3 text-sm">
                                {{ $order->courier ?: 'Courier' }} tracking number: <strong class="font-mono">{{ $order->tracking_number }}</strong>
                                @if ($order->tracking_url)
                                    <a href="{{ $order->tracking_url }}" target="_blank" rel="noopener" class="ml-1 font-semibold text-brand underline underline-offset-4">Track parcel</a>
                                @endif
                            </p>
                        @endif
                    @endif
                </section>

                {{-- What was ordered --}}
                <section class="rounded-3xl bg-white p-5 sm:p-6">
                    <h2 class="font-display text-2xl uppercase">Items</h2>
                    <ul class="mt-4 grid gap-4">
                        @foreach ($order->items as $item)
                            <li class="flex items-center gap-4">
                                <span class="relative shrink-0">
                                    <img src="{{ $item->image }}" alt="" width="48" height="64" class="h-16 w-12 rounded-md object-cover shadow-sm">
                                    <b class="absolute -top-2 -right-2 grid size-5 place-items-center rounded-full bg-ink text-[11px] text-white">{{ $item->qty }}</b>
                                </span>
                                <span class="min-w-0 flex-1 text-sm font-semibold">{{ $item->name }}<small class="block font-normal text-ink-soft">{{ $item->meta }}</small></span>
                                <span class="text-sm font-semibold">₹{{ number_format($item->line_total) }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <dl class="mt-5 grid gap-2 border-t border-ink/10 pt-4 text-sm">
                        <div class="flex justify-between"><dt class="text-ink-soft">Books</dt><dd>₹{{ number_format($order->subtotal) }}</dd></div>
                        @if ($order->discount)
                            <div class="flex justify-between text-leaf"><dt>{{ $order->coupon_code ? 'Coupon '.$order->coupon_code : 'Discount' }}</dt><dd>−₹{{ number_format($order->discount) }}</dd></div>
                        @endif
                        <div class="flex justify-between"><dt class="text-ink-soft">Delivery</dt><dd>{{ $order->shipping ? '₹'.number_format($order->shipping) : 'Free' }}</dd></div>
                        <div class="mt-1 flex justify-between border-t border-ink/10 pt-3 text-lg font-bold"><dt>Total</dt><dd>₹{{ number_format($order->total) }}</dd></div>
                    </dl>
                </section>
            </div>

            <aside class="grid gap-4">
                <section class="rounded-3xl bg-white p-5 sm:p-6">
                    <h2 class="font-display text-2xl uppercase">Delivery</h2>
                    <p class="mt-2 text-sm leading-relaxed">
                        {{ $order->name }}<br>{{ $order->address_line1 }}@if ($order->address_line2)<br>{{ $order->address_line2 }}@endif
                        <br>{{ $order->city }}, {{ $order->state }} {{ $order->pincode }}
                    </p>
                    <p class="mt-1 text-sm text-ink-soft">{{ $order->phone }}</p>
                </section>
                <section class="rounded-3xl bg-white p-5 sm:p-6">
                    <h2 class="font-display text-2xl uppercase">Payment</h2>
                    <p class="mt-2 text-sm">{{ $order->paymentLabel() }}</p>
                    <p class="mt-1 text-sm text-ink-soft">Status: {{ $order->statusLabel() }}</p>
                </section>
                <a href="{{ $wa }}" target="_blank" rel="noopener" class="flex items-center justify-center gap-2 rounded-full bg-whatsapp px-6 py-3.5 font-semibold text-white transition hover:brightness-95">
                    Questions? Ask on WhatsApp
                </a>
                <a href="{{ $home }}#books" class="flex items-center justify-center rounded-full border border-ink/15 bg-white px-6 py-3.5 font-semibold transition hover:border-ink">Continue shopping</a>
            </aside>
        </div>
    @else
        <p class="text-sm text-ink-soft">
            Can't find your order number? It is in the confirmation email we sent when you ordered.
            <a href="{{ $wa }}" target="_blank" rel="noopener" class="font-semibold text-brand underline underline-offset-4">Ask us on WhatsApp</a>
        </p>
    @endif
</main>

</body>
</html>
