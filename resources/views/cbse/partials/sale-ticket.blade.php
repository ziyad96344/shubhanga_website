{{-- The sale as an applied coupon: $mrp and $price give what it takes off. Shown only while the sale runs. --}}
@if (\App\Support\BoardSale::on() && $mrp > $price)
    <div class="relative flex items-center gap-2.5 overflow-hidden rounded-xl border border-dashed border-leaf/50 bg-leaf/5 px-4 py-3">
        <span class="absolute top-1/2 -left-2 size-4 -translate-y-1/2 rounded-full border border-dashed border-leaf/50 {{ $notch ?? 'bg-cream' }}" aria-hidden="true"></span>
        <span class="absolute top-1/2 -right-2 size-4 -translate-y-1/2 rounded-full border border-dashed border-leaf/50 {{ $notch ?? 'bg-cream' }}" aria-hidden="true"></span>
        <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-leaf text-white">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0l-7.2-7.2V4h9.4l7.2 7.2a1.6 1.6 0 0 1 0 2.2Z"/><circle cx="8" cy="8" r="1.4" fill="currentColor"/></svg>
        </span>
        <span class="grid flex-1 leading-tight">
            <span class="text-sm font-semibold">{{ \App\Support\BoardSale::NAME }}</span>
            <span class="text-xs text-ink-soft">{{ (int) round(100 - $price / $mrp * 100) }}% off, ₹{{ number_format($mrp - $price) }} saved</span>
        </span>
        <span class="flex items-center gap-1 text-sm font-semibold text-leaf">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
            Applied
        </span>
    </div>
@endif
