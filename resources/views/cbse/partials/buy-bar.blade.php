{{-- Phones and tablets: price and Buy now, always in reach. The script tucks it away while the page's own Buy button (or the book list) is on screen. --}}
<div class="fixed inset-x-0 bottom-0 z-40 border-t border-ink/10 bg-white/95 pb-[env(safe-area-inset-bottom)] shadow-[0_-14px_30px_-18px_rgba(34,21,24,.45)] backdrop-blur transition duration-300 data-[away]:invisible data-[away]:translate-y-full lg:hidden" data-buy-bar>
    <div class="mx-auto flex w-[min(1280px,100%-2rem)] items-center justify-between gap-4 py-3">
        <p class="grid min-w-0 leading-tight">
            <span class="truncate text-xs text-ink-soft">{{ $barName }}</span>
            <span class="flex items-baseline gap-2">
                <span class="text-2xl font-bold tracking-tight">₹{{ number_format($barItem['price']) }}</span>
                @if ($barItem['mrp'] > $barItem['price'])
                    <s class="text-sm text-ink-soft/70">₹{{ number_format($barItem['mrp']) }}</s>
                @endif
            </span>
        </p>
        <button type="button" data-buy="{{ $barItem['slug'] }}" class="shrink-0 rounded-full bg-brand px-8 py-3.5 font-semibold text-white transition hover:bg-brand-deep active:scale-[.98]">Buy now</button>
    </div>
</div>
