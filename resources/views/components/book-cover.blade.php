@props(['book', 'eager' => false])

@php
    $classLabel = ($book['class'] ?? '') !== '' ? \App\Support\Catalog::classLabel($book['class']) : '';
    $alt = ($book['image_alt'] ?? null) ?: ($book['name'] ?? trim(($book['series'] ?? '').' '.($book['subject'] ?? ''))).($classLabel ? ', '.$classLabel : '').' cover';
    // Books whose real cover is not in yet get a typeset cover instead of one shared placeholder image.
    $typeset = ! empty($book['cover_pending']);
    $heading = $typeset ? (($book['subject_line'] ?? null) ?: ($book['title'] ?? '')) : '';
    $series = $typeset ? (($book['subject_line'] ?? null) ? $book['title'] : ($book['series'] ?? '')) : '';
@endphp

<div {{ $attributes->merge(['class' => 'cover @container']) }}>
    @if ($typeset)
        <div role="img" aria-label="{{ $alt }}"
             class="absolute inset-0 flex flex-col justify-between overflow-hidden bg-linear-to-b from-[var(--color-brand)] to-[var(--color-brand-deep)] p-[9%] text-white">
            <span class="pointer-events-none absolute -right-[18%] -bottom-[10%] aspect-square w-[78%] rounded-full border-[14px] border-white/10"></span>
            <div class="relative flex items-center justify-between gap-2">
                <img src="{{ asset('images/brand/favicon-192.png') }}" alt="" class="!h-auto !w-[18%] !object-contain" width="48" height="48">
                @if ($classLabel)
                    <span class="rounded-full bg-white/15 px-[0.7em] py-[0.25em] font-[family-name:var(--font-ui)] text-[clamp(0.5rem,1.9cqi,0.72rem)] font-semibold uppercase tracking-[0.14em]">{{ $classLabel }}</span>
                @endif
            </div>
            <div class="relative grid gap-[0.4em]">
                <span class="font-[family-name:var(--font-ui)] text-[clamp(0.5rem,1.8cqi,0.7rem)] font-semibold uppercase tracking-[0.2em] text-white/70">{{ $series }}</span>
                <span class="line-clamp-4 font-[family-name:var(--font-display)] text-[clamp(1rem,6.2cqi,1.9rem)] leading-[1.02]">{{ $heading }}</span>
            </div>
            <span class="relative font-[family-name:var(--font-ui)] text-[clamp(0.45rem,1.6cqi,0.62rem)] uppercase tracking-[0.22em] text-white/60">Shubhanga Publications</span>
        </div>
    @else
        <img src="{{ $book['image'] }}"
             alt="{{ $alt }}"
             loading="{{ $eager ? 'eager' : 'lazy' }}"
             decoding="async"
             width="400" height="533">
    @endif
</div>
