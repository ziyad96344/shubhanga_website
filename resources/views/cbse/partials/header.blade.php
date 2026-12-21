{{-- Deal strip and top bar. $base is '' on the landing page and its address elsewhere, so #books still lands there. --}}
@php($base = $base ?? '')
<header class="fixed inset-x-0 top-0 z-40" data-bar @if ($base) data-scrolled @endif>
    <a href="{{ $base }}#books" class="flex items-center justify-center gap-x-3 gap-y-1 bg-brand px-4 py-2 text-center text-[13px] font-semibold text-white">
        <span class="flex items-center gap-2"><span class="size-2 animate-pulse rounded-full bg-white"></span>Limited time deal: {{ $pct }}% off</span>
        <span class="text-white/70">·</span>
        <span>Ends in <span class="font-mono tabular-nums" data-deal-text>1d 14h 00m 00s</span></span>
    </a>
    <div class="transition-[background,box-shadow] duration-300 [[data-scrolled]_&]:bg-white/90 [[data-scrolled]_&]:shadow-[0_1px_0_rgba(34,21,24,.08)] [[data-scrolled]_&]:backdrop-blur">
        <div class="mx-auto flex h-16 w-[min(1280px,100%-2rem)] items-center justify-between gap-4">
            <a href="{{ $base ?: '#top' }}" class="flex items-center gap-2.5" aria-label="Shubhanga Smart Scores, back to top">
                <img src="{{ asset(config('site.logo_mark')) }}" alt="" width="34" height="38" class="h-9 w-auto">
                <span class="leading-none">
                    <span class="block font-display text-2xl">Shubhanga</span>
                    <span class="block whitespace-nowrap text-[10px] font-semibold uppercase tracking-[.16em] text-ink-soft sm:tracking-[.24em]">CBSE Class 10</span>
                </span>
            </a>
            <nav class="flex items-center gap-1 text-sm font-medium sm:gap-2">
                <a href="{{ $base }}#books" class="hidden rounded-full px-4 py-2 hover:bg-cream sm:block">Books</a>
                <a href="{{ $base }}#schools" class="hidden rounded-full px-4 py-2 hover:bg-cream md:block">For schools</a>
                <a href="{{ $base }}#reviews" class="hidden rounded-full px-4 py-2 hover:bg-cream lg:block">Reviews</a>
                <a href="{{ route('cbse.track') }}" class="whitespace-nowrap rounded-full px-3 py-2 hover:bg-cream sm:px-4">Track order</a>
                <button type="button" class="relative grid size-10 shrink-0 place-items-center rounded-full hover:bg-cream" data-cart-open aria-label="Open cart">
                    @include('cbse.partials.cart-icon')
                    <span class="absolute -top-0.5 -right-0.5 grid min-w-5 place-items-center rounded-full bg-brand px-1 text-[11px] font-bold leading-5 text-white empty:hidden" data-cart-count>{{ collect($cart)->sum('qty') ?: '' }}</span>
                </button>
                <a href="{{ $base }}#books" class="hidden whitespace-nowrap rounded-full bg-ink px-4 py-2.5 text-white transition hover:bg-brand min-[400px]:block sm:px-5">Shop now</a>
            </nav>
        </div>
    </div>
</header>
