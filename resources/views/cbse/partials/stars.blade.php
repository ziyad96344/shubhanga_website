{{-- Five stars, filled to the rating (halves shown as a part-filled star). --}}
@php($size = $size ?? 16)
<span class="inline-flex items-center gap-0.5 text-[#f2a516]" role="img" aria-label="{{ $rating }} out of 5 stars">
    @for ($i = 1; $i <= 5; $i++)
        @php($fill = max(0, min(1, $rating - $i + 1)))
        <span class="relative inline-block" style="width: {{ $size }}px; height: {{ $size }}px" aria-hidden="true">
            <svg class="absolute inset-0 text-ink/15" width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="currentColor"><path d="m12 2.5 2.9 6 6.6.8-4.9 4.5 1.3 6.5L12 17l-5.9 3.3 1.3-6.5-4.9-4.5 6.6-.8z"/></svg>
            @if ($fill > 0)
                <span class="absolute inset-y-0 left-0 overflow-hidden" style="width: {{ $fill * 100 }}%">
                    <svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="currentColor"><path d="m12 2.5 2.9 6 6.6.8-4.9 4.5 1.3 6.5L12 17l-5.9 3.3 1.3-6.5-4.9-4.5 6.6-.8z"/></svg>
                </span>
            @endif
        </span>
    @endfor
</span>
