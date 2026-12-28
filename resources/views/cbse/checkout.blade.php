<!DOCTYPE html>
{{-- Checkout on its own page: what phones open from Buy now (one book or the set) or from the cart. --}}
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Checkout{{ $book ? ': '.$book['name'] : '' }} | Shubhanga CBSE Books</title>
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

<main class="mx-auto w-full max-w-[920px] md:px-4 md:py-10"
      data-checkout data-checkout-page aria-labelledby="checkout-title"
      data-reopen="{{ json_encode(old('items', $items)) }}" data-from-cart="{{ $book ? '' : '1' }}" data-old-coupon="{{ old('coupon_code', $code) }}">
    @include('cbse.partials.checkout', ['asPage' => true])
</main>

<script type="application/json" data-books>{!! \App\Http\Controllers\CbseController::checkoutJson($all) !!}</script>
</body>
</html>
