@props(['rating', 'size' => 16])
<span class="inline-flex gap-0.5 text-brand" role="img" aria-label="{{ $rating }} out of 5">
    @for ($i = 1; $i <= 5; $i++)
        <svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="{{ $i <= round($rating) ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m12 2.5 2.9 6 6.6.8-4.9 4.6 1.3 6.6L12 17.3l-5.9 3.2 1.3-6.6-4.9-4.6 6.6-.8z"/></svg>
    @endfor
</span>
