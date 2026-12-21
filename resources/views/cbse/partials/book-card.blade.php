{{-- One book in a grid: cover and name open its page; Add to cart and Buy now. --}}
@php($off = $book['mrp'] > $book['price'] ? (int) round(100 - $book['price'] / $book['mrp'] * 100) : 0)
<article class="group grid content-start gap-3" data-book>
    <a href="{{ route('cbse.book', $book['slug']) }}" class="relative block overflow-hidden rounded-2xl bg-cream p-[9%] transition duration-500 group-hover:bg-sand" tabindex="-1" aria-hidden="true">
        <img src="{{ $book['image'] }}" alt="{{ $book['name'] }}, Smart Scores CBSE Class 10" loading="lazy" width="300" height="400"
             class="aspect-[3/4] w-full rounded-sm object-cover shadow-[0_18px_30px_-16px_rgba(34,21,24,.5)] transition duration-500 [transition-timing-function:var(--ease-out)] group-hover:-translate-y-1.5 group-hover:-rotate-1">
        @if ($off >= 1)
            <span class="absolute top-3 left-3 rounded-full bg-brand px-2.5 py-1 text-[11px] font-bold text-white">{{ $off }}% off</span>
        @endif
    </a>
    <div class="grid gap-1">
        <p class="text-[11px] font-semibold uppercase tracking-[.16em] text-ink-soft">{{ $book['class_label'] }} · CBSE</p>
        <h3 class="line-clamp-2 min-h-[2.6em] font-semibold leading-snug sm:text-lg"><a href="{{ route('cbse.book', $book['slug']) }}" class="hover:text-brand">{{ $book['name'] }}</a></h3>
        @if ($book['reviews'])
            <a href="{{ route('cbse.book', $book['slug']) }}#reviews" class="flex w-fit items-center gap-1.5 text-xs text-ink-soft hover:text-ink">
                @include('cbse.partials.stars', ['rating' => $book['rating'], 'size' => 14])
                <span>{{ number_format($book['rating'], 1) }} ({{ $book['reviews'] }})</span>
            </a>
        @endif
        <p class="flex flex-wrap items-baseline gap-x-2">
            <span class="text-xl font-bold">₹{{ number_format($book['price']) }}</span>
            @if ($off)
                <s class="text-sm text-ink-soft/70">₹{{ number_format($book['mrp']) }}</s>
                <span class="text-xs font-semibold text-leaf">Save ₹{{ number_format($book['mrp'] - $book['price']) }}</span>
            @endif
        </p>
    </div>
    @if ($book['stock'] > 0)
        <div class="grid grid-cols-[auto_1fr] gap-2">
            <button type="button" data-add="{{ $book['slug'] }}" aria-label="Add {{ $book['name'] }} to cart"
                    class="grid size-[2.875rem] place-items-center rounded-full border border-ink/15 transition hover:border-ink active:scale-95 data-[added]:border-leaf data-[added]:bg-leaf data-[added]:text-white">
                @include('cbse.partials.cart-icon', ['size' => 20, 'plus' => true])
            </button>
            <button type="button" data-buy="{{ $book['slug'] }}"
                    class="rounded-full bg-brand px-4 py-3 text-sm font-semibold text-white transition hover:bg-brand-deep active:scale-[.98]">Buy now</button>
        </div>
    @else
        <span class="rounded-full border border-ink/15 px-4 py-3 text-center text-sm font-semibold text-ink-soft">Out of stock</span>
    @endif
</article>
