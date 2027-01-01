<!DOCTYPE html>
{{-- One book, or the complete set, on its own page: photos, price, Buy now and Add to cart, what is inside, reviews. --}}
@php
    $base = $home;
    $off = $item['mrp'] > $item['price'] ? (int) round(100 - $item['price'] / $item['mrp'] * 100) : 0;
    $save = $item['mrp'] - $item['price'];
    $kit = [
        ['Fully Syllabus Aligned', 'Strictly updated as per the latest CBSE syllabus, chapter by chapter.'],
        ['Concept Booster Modules', 'Short, clear explanations that make every chapter click.'],
        ['Smart Revision Tools', 'Mind maps and quick recaps for the last weeks before the boards.'],
        ['Performance-Driven Tests', 'Board-style tests to check where you stand.'],
        ['Board Exam Fast-Track', 'The questions that come up again and again, in one place.'],
        ['Competency-Mastery Questions', 'Case-based and competency questions, as in the new paper pattern.'],
        ['Visual Practice Sheets', 'Diagrams, maps and charts to practise until they stick.'],
    ];
    $title = $isSet ? 'Complete Smart Scores CBSE Class 10 set ('.$item['count'].' books)' : 'Smart Scores CBSE Class 10 '.$item['name'];
@endphp
<html lang="en-IN" class="scroll-pt-28">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }}, {{ $off }}% Off | Shubhanga</title>
    <meta name="description" content="{{ $title }}: strictly updated as per the CBSE syllabus, with the last 10 years' solved board papers. ₹{{ number_format($item['price']) }} (MRP ₹{{ number_format($item['mrp']) }}).">
    <meta name="robots" content="noindex, follow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset(config('site.logo_icon')) }}">
    <meta property="og:image" content="{{ $photos[0]['src'] }}">
    @fonts
    @vite(['resources/css/cbse.css', 'resources/js/cbse.js'])
    @include('partials.tracking')
</head>
<body id="top" class="bg-paper font-body text-ink antialiased [overflow-x:clip]{{ $item['stock'] > 0 ? ' max-lg:pb-20' : '' }}" data-book-page="{{ $item['slug'] }}">

@include('cbse.partials.header', ['stripPct' => $off ?: $pct])

<main class="pt-[7.5rem] md:pt-[8.5rem]">
    <div class="mx-auto w-[min(1280px,100%-2rem)]">
        <nav class="flex flex-wrap items-center gap-2 text-sm text-ink-soft" aria-label="Breadcrumb">
            <a href="{{ $home }}#books" class="hover:text-ink">Class 10 books</a>
            <span aria-hidden="true">/</span>
            <span class="text-ink" aria-current="page">{{ $isSet ? 'Complete set' : $item['name'] }}</span>
        </nav>

        <div class="mt-6 grid gap-10 lg:grid-cols-[1.05fr_.95fr] lg:gap-14">
            {{-- Photos: swipe on phones, arrows and thumbnails on wider screens --}}
            <div class="grid content-start gap-4 lg:sticky lg:top-32 lg:self-start" data-gallery>
                <div class="relative overflow-hidden rounded-3xl bg-cream">
                    <ul class="flex snap-x snap-mandatory overflow-x-auto [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" data-gallery-track aria-label="Photos" tabindex="0">
                        @foreach ($photos as $i => $photo)
                            <li class="grid w-full shrink-0 snap-center place-items-center p-[8%]" data-gallery-slide aria-label="Photo {{ $i + 1 }} of {{ count($photos) }}">
                                <img src="{{ $photo['src'] }}" alt="{{ $photo['alt'] }}" width="600" height="800" @if ($i) loading="lazy" @else fetchpriority="high" @endif
                                     class="max-h-[min(30rem,52svh)] w-auto max-w-full rounded-md object-contain shadow-[0_28px_50px_-24px_rgba(34,21,24,.55)]">
                            </li>
                        @endforeach
                    </ul>
                    @if ($off)
                        <span class="absolute top-4 left-4 rounded-full bg-brand px-3 py-1.5 text-xs font-bold text-white">{{ $off }}% off</span>
                    @endif
                    @if (count($photos) > 1)
                        <span class="absolute top-4 right-4 rounded-full bg-white/85 px-3 py-1 text-xs font-semibold tabular-nums backdrop-blur" data-gallery-count>1 / {{ count($photos) }}</span>
                        <p class="absolute inset-x-0 bottom-4 text-center text-sm font-semibold empty:hidden" data-gallery-caption></p>
                        @foreach ([[-1, 'left-3', 'Previous photo', 'M15 18l-6-6 6-6'], [1, 'right-3', 'Next photo', 'M9 6l6 6-6 6']] as [$dir, $side, $label, $path])
                            <button type="button" class="absolute top-1/2 {{ $side }} hidden size-11 -translate-y-1/2 place-items-center rounded-full bg-white shadow-md transition hover:bg-ink hover:text-white disabled:pointer-events-none disabled:opacity-0 md:grid" data-gallery-step="{{ $dir }}" aria-label="{{ $label }}">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="{{ $path }}"/></svg>
                            </button>
                        @endforeach
                    @endif
                </div>
                @if (count($photos) > 1)
                    <div class="flex gap-2 overflow-x-auto pb-1 [scrollbar-width:thin]" role="group" aria-label="Choose a photo">
                        @foreach ($photos as $i => $photo)
                            <button type="button" class="shrink-0 rounded-xl border-2 bg-cream p-1.5 transition {{ $i ? 'border-transparent hover:border-ink/20' : 'border-ink' }}" data-gallery-thumb="{{ $i }}" data-caption="{{ $photo['caption'] ?? '' }}" aria-label="Photo {{ $i + 1 }}{{ isset($photo['caption']) ? ': '.$photo['caption'] : '' }}" @if (! $i) aria-current="true" @endif>
                                <img src="{{ $photo['src'] }}" alt="" width="56" height="74" loading="lazy" class="h-[4.6rem] w-14 rounded object-cover">
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Name, price, deal and buttons --}}
            <div class="grid content-start gap-6">
                <div class="grid gap-3">
                    <p class="text-xs font-semibold uppercase tracking-[.2em] text-brand">Smart Scores · CBSE Class 10 · Boards 2027</p>
                    <h1 class="font-display text-[clamp(2.4rem,4.6vw,3.8rem)] uppercase leading-[.92]">
                        @if ($isSet) The complete <em class="normal-case text-brand">set</em> of {{ $item['count'] }} @else {{ $item['name'] }} @endif
                    </h1>
                    @if ($reviews['count'])
                        <a href="#reviews" class="flex w-fit items-center gap-2 text-sm text-ink-soft hover:text-ink">
                            @include('cbse.partials.stars', ['rating' => $reviews['average']])
                            <span><strong class="text-ink">{{ number_format($reviews['average'], 1) }}</strong> · {{ $reviews['count'] }} {{ Str::plural('review', $reviews['count']) }}</span>
                        </a>
                    @endif
                    <p class="leading-relaxed text-ink-soft">
                        @if ($isSet)
                            Every Class 10 subject in one order: {{ $books->pluck('name')->map(fn ($n) => preg_replace('/\s*\(.*\)$/', '', $n))->join(', ', ' and ') }}. Each book follows the latest CBSE syllabus and has the last 10 years' solved board papers.
                        @else
                            Study material for CBSE Class 10 {{ preg_replace('/\s*\(.*\)$/', '', $item['name']) }}, strictly updated as per the latest CBSE syllabus, with the last 10 years' solved board papers.
                        @endif
                    </p>
                </div>

                <div class="grid gap-4 rounded-3xl bg-cream p-5 sm:p-6">
                    <div class="flex flex-wrap items-end justify-between gap-3">
                        <p class="flex flex-wrap items-baseline gap-3">
                            <span class="text-4xl font-bold tracking-tight sm:text-5xl">₹{{ number_format($item['price']) }}</span>
                            @if ($save > 0)
                                <s class="text-lg text-ink-soft/70">₹{{ number_format($item['mrp']) }}</s>
                            @endif
                        </p>
                        @if ($save > 0)
                            <span class="rounded-full bg-leaf/10 px-3 py-1.5 text-sm font-semibold text-leaf">You save ₹{{ number_format($save) }}</span>
                        @endif
                    </div>
                    <p class="-mt-2 text-xs text-ink-soft">Inclusive of all taxes. Delivery worked out at checkout.</p>
                    @include('cbse.partials.sale-ticket', ['mrp' => $item['mrp'], 'price' => $item['price']])
                    <div class="grid gap-2">
                        <p class="text-sm font-semibold text-brand">{{ \App\Support\BoardSale::on() ? 'Sale ends in' : $off.'% off MRP' }}</p>
                        @include('cbse.partials.timer')
                    </div>
                    @if ($item['stock'] > 0)
                        <div class="grid gap-3 sm:grid-cols-2">
                            <button type="button" data-buy="{{ $item['slug'] }}" class="rounded-full bg-brand px-6 py-4 font-semibold text-white shadow-[0_14px_30px_-12px_rgba(200,16,46,.6)] transition hover:bg-brand-deep active:scale-[.98]">Buy now</button>
                            <button type="button" data-add="{{ $item['slug'] }}" class="flex items-center justify-center gap-2 rounded-full border border-ink/20 bg-white px-6 py-4 font-semibold transition hover:border-ink active:scale-[.98] data-[added]:border-leaf data-[added]:bg-leaf data-[added]:text-white">
                                @include('cbse.partials.cart-icon', ['size' => 20, 'plus' => true])
                                <span data-add-label>Add to cart</span>
                            </button>
                        </div>
                    @else
                        <p class="rounded-full border border-ink/15 px-6 py-4 text-center font-semibold text-ink-soft">Out of stock</p>
                    @endif
                    @if ($offer)
                        <p class="text-sm text-ink-soft">Extra {{ $offer['label'] }} with code <strong class="font-mono tracking-[.08em] text-ink">{{ $offer['code'] }}</strong> at checkout.</p>
                    @endif
                </div>

                <ul class="grid gap-3 text-sm sm:grid-cols-2">
                    @foreach (['10 years of solved board papers', 'Latest CBSE syllabus', 'Delivered to your door', 'UPI, cards and net banking'] as $point)
                        <li class="flex items-center gap-2"><svg class="shrink-0 text-leaf" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>{{ $point }}</li>
                    @endforeach
                </ul>

                @if ($isSet)
                    {{-- What the set holds, each with its own page --}}
                    <div class="grid gap-3">
                        <h2 class="text-sm font-semibold uppercase tracking-[.16em] text-ink-soft">In this set</h2>
                        <ul class="divide-y divide-ink/10 rounded-2xl border border-ink/10">
                            @foreach ($books as $b)
                                <li>
                                    <a href="{{ route('cbse.book', $b['slug']) }}" class="flex items-center gap-4 p-3 transition hover:bg-cream">
                                        <img src="{{ $b['image'] }}" alt="" width="40" height="53" loading="lazy" class="h-[3.3rem] w-10 shrink-0 rounded-sm object-cover shadow-sm">
                                        <span class="flex-1 text-sm font-semibold">{{ $b['name'] }}</span>
                                        <span class="text-right text-sm"><span class="font-semibold">₹{{ number_format($b['price']) }}</span> <s class="block text-xs text-ink-soft/70">₹{{ number_format($b['mrp']) }}</s></span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @else
                    <dl class="grid grid-cols-2 gap-px overflow-hidden rounded-2xl bg-ink/10 text-sm sm:grid-cols-4">
                        @foreach (array_filter(['Class' => '10', 'Board' => 'CBSE', 'Series' => 'Smart Scores', 'Pages' => $item['pages'] ?? null]) as $label => $value)
                            <div class="grid gap-0.5 bg-white p-4"><dt class="text-xs text-ink-soft">{{ $label }}</dt><dd class="font-semibold">{{ $value }}</dd></div>
                        @endforeach
                    </dl>
                @endif
            </div>
        </div>
    </div>

    {{-- Inside every book --}}
    <section class="mt-20 bg-cream py-16 md:mt-28 md:py-24">
        <div class="mx-auto w-[min(1280px,100%-2rem)]">
            <div class="flex flex-wrap items-end justify-between gap-6">
                <h2 class="font-display text-[clamp(2.2rem,4.6vw,3.6rem)] uppercase leading-[.9]">Inside {{ $isSet ? 'every' : 'the' }} <em class="normal-case text-brand">book</em></h2>
                <p class="flex items-center gap-3 rounded-2xl bg-brand px-5 py-3 text-white"><span class="font-display text-4xl leading-none">10</span><span class="text-sm font-semibold leading-tight">years of solved CBSE<br>board question papers</span></p>
            </div>
            <ol class="mt-10 grid gap-px overflow-hidden rounded-3xl bg-ink/10 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($kit as $i => [$heading, $text])
                    <li class="grid content-start gap-2 bg-white p-6 @if ($loop->last) lg:col-span-1 sm:col-span-2 @endif">
                        <span class="font-display text-3xl text-brand">0{{ $i + 1 }}</span>
                        <h3 class="font-semibold">{{ $heading }}</h3>
                        <p class="text-sm leading-relaxed text-ink-soft">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    @include('cbse.partials.reviews')

    {{-- The rest of the books, and the set --}}
    <section class="border-t border-ink/10 py-16 md:py-24">
        <div class="mx-auto w-[min(1280px,100%-2rem)]">
            <div class="flex flex-wrap items-end justify-between gap-6">
                <h2 class="font-display text-[clamp(2.2rem,4.6vw,3.6rem)] uppercase leading-[.9]">{{ $isSet ? 'Or pick' : 'Complete' }} <em class="normal-case text-brand">{{ $isSet ? 'single books' : 'your set' }}</em></h2>
                @if (! $isSet && $set)
                    <a href="{{ route('cbse.book', $set['slug']) }}" class="flex items-center gap-2 rounded-full bg-ink px-6 py-3 font-semibold text-white transition hover:bg-brand">
                        All {{ $set['count'] }} books for ₹{{ number_format($set['price']) }}
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </a>
                @endif
            </div>
            <div class="mt-10 grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 sm:grid-cols-3 {{ $isSet ? 'xl:grid-cols-6' : 'xl:grid-cols-5' }}">
                @foreach ($others as $book)
                    @include('cbse.partials.book-card')
                @endforeach
            </div>
        </div>
    </section>
</main>

@include('cbse.partials.footer')
@if ($item['stock'] > 0)
    @include('cbse.partials.buy-bar', ['barItem' => $item, 'barName' => $isSet ? 'Full set of '.$item['count'].' books' : preg_replace('/\s*\(.*\)$/', '', $item['name'])])
@endif
@include('cbse.partials.shell', ['raised' => $item['stock'] > 0])
</body>
</html>
