<!DOCTYPE html>
@php
    $count = $books->count();
    $wa = 'https://wa.me/'.$whatsapp.'?text='.rawurlencode('Hi, I want to order the Smart Scores CBSE Class 10 books.');
    $waBulk = 'https://wa.me/'.$whatsapp.'?text='.rawurlencode('Hi, I want special pricing on a bulk order of Smart Scores CBSE Class 10 books.');
    $main = 'https://'.config('site.domain');
    // The deal is the gap between MRP and selling price (10% in the ad copy kit).
    $saveAll = $set ? $set['mrp'] - $set['price'] : 0;
    $pct = $set && $set['mrp'] ? (int) round(100 - $set['price'] / $set['mrp'] * 100) : (int) round($books->max(fn ($b) => $b['mrp'] ? 100 - $b['price'] / $b['mrp'] * 100 : 0));
    // Placeholder tiles until the client sends partner school names and logos.
    $schools = array_fill(0, 8, null);
    $kit = [
        ['Fully Syllabus Aligned', 'Strictly updated as per the latest CBSE syllabus, chapter by chapter.'],
        ['Concept Booster Modules', 'Short, clear explanations that make every chapter click.'],
        ['Smart Revision Tools', 'Mind maps and quick recaps for the last weeks before the boards.'],
        ['Performance-Driven Tests', 'Board-style tests to check where your child stands.'],
        ['Board Exam Fast-Track', 'The questions that come up again and again, in one place.'],
        ['Competency-Mastery Questions', 'Case-based and competency questions, as in the new paper pattern.'],
        ['Visual Practice Sheets', 'Diagrams, maps and charts to practise until they stick.'],
    ];
    // Banners made in Flow for the ads; they take turns in the hero.
    $slides = [
        ['hero-books', 'The six Smart Scores CBSE Class 10 books standing on a study desk with a pencil and a ruler'],
        ['hero-student', 'A Class 10 student revising from the Smart Scores Mathematics and Science books'],
        ['hero-stack', 'The Smart Scores books stacked beside an open solved board exam paper and a cup of tea'],
    ];
@endphp
<html lang="en-IN" class="scroll-pt-36">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Smart Scores CBSE Class 10 Study Material, {{ $pct }}% Off | Shubhanga</title>
    <meta name="description" content="Smart Scores CBSE Class 10 study material: English, Maths, Science, Biology, Social Science and Hindi, with the last 10 years' solved board papers. Order today and get {{ $pct }}% off.">
    <meta name="robots" content="noindex, follow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset(config('site.logo_icon')) }}">
    @fonts
    @vite(['resources/css/cbse.css', 'resources/js/cbse.js'])
</head>
<body id="top" class="bg-paper font-body text-ink antialiased [overflow-x:clip]">

{{-- Deal strip and top bar --}}
<header class="fixed inset-x-0 top-0 z-40" data-bar>
    <a href="#books" class="flex items-center justify-center gap-x-3 gap-y-1 bg-brand px-4 py-2 text-center text-[13px] font-semibold text-white">
        <span class="flex items-center gap-2"><span class="size-2 animate-pulse rounded-full bg-white"></span>Limited time deal: {{ $pct }}% off</span>
        <span class="text-white/70">·</span>
        <span>Ends in <span class="font-mono tabular-nums" data-deal-text>1d 14h 00m 00s</span></span>
    </a>
    <div class="transition-[background,box-shadow] duration-300 [[data-scrolled]_&]:bg-white/90 [[data-scrolled]_&]:shadow-[0_1px_0_rgba(34,21,24,.08)] [[data-scrolled]_&]:backdrop-blur">
        <div class="mx-auto flex h-16 w-[min(1280px,100%-2rem)] items-center justify-between gap-4">
            <a href="#top" class="flex items-center gap-2.5" aria-label="Shubhanga Smart Scores, back to top">
                <img src="{{ asset(config('site.logo_mark')) }}" alt="" width="34" height="38" class="h-9 w-auto">
                <span class="leading-none">
                    <span class="block font-display text-2xl">Shubhanga</span>
                    <span class="block whitespace-nowrap text-[10px] font-semibold uppercase tracking-[.16em] text-ink-soft sm:tracking-[.24em]">CBSE Class 10</span>
                </span>
            </a>
            <nav class="flex items-center gap-1 text-sm font-medium sm:gap-2">
                <a href="#books" class="hidden rounded-full px-4 py-2 hover:bg-cream sm:block">Books</a>
                <a href="#schools" class="hidden rounded-full px-4 py-2 hover:bg-cream md:block">For schools</a>
                <a href="#reviews" class="hidden rounded-full px-4 py-2 hover:bg-cream lg:block">Reviews</a>
                <a href="{{ route('cbse.track') }}" class="whitespace-nowrap rounded-full px-3 py-2 hover:bg-cream sm:px-4">Track order</a>
                <button type="button" class="relative grid size-10 shrink-0 place-items-center rounded-full hover:bg-cream" data-cart-open aria-label="Open cart">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 7h12l-1 13H7L6 7Z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
                    <span class="absolute -top-0.5 -right-0.5 grid min-w-5 place-items-center rounded-full bg-brand px-1 text-[11px] font-bold leading-5 text-white empty:hidden" data-cart-count>{{ collect($cart)->sum('qty') ?: '' }}</span>
                </button>
                <a href="#books" class="hidden whitespace-nowrap rounded-full bg-ink px-4 py-2.5 text-white transition hover:bg-brand min-[400px]:block sm:px-5">Shop now</a>
            </nav>
        </div>
    </div>
</header>

<main>
    {{-- 1. Banner: the deal, the price of the set and the countdown --}}
    <section class="relative overflow-hidden bg-[#f7efd8] pt-[6.25rem] lg:flex lg:min-h-svh lg:items-center lg:pt-[7rem] lg:pb-12" aria-label="Offer" data-slides>
        {{-- Banners made in Flow fill the hero and take turns; the offer sits on their empty left side --}}
        <div class="relative aspect-[16/10] lg:absolute lg:inset-y-0 lg:right-0 lg:left-[28%] lg:aspect-auto" data-hero-art>
            @foreach ($slides as $i => [$file, $alt])
                <img src="{{ asset('images/cbse/banners/'.$file.'-1280.webp') }}" srcset="{{ asset('images/cbse/banners/'.$file.'-1280.webp') }} 1280w, {{ asset('images/cbse/banners/'.$file.'-1920.webp') }} 1920w"
                     sizes="100vw" alt="{{ $alt }}" width="1920" height="1080" @if ($i === 0) fetchpriority="high" @else loading="lazy" @endif
                     class="absolute inset-0 size-full object-cover object-[78%_center] transition-opacity duration-1000 {{ $i === 0 ? 'opacity-100' : 'opacity-0' }}" data-slide @if ($i) aria-hidden="true" @endif>
            @endforeach
            {{-- Keeps the text readable: cream on the left on wide screens, a fade into the text below on phones --}}
            <span class="absolute inset-0 hidden bg-[linear-gradient(90deg,#f7efd8_0%,rgb(247_239_216/.85)_14%,rgb(247_239_216/0)_38%)] lg:block" aria-hidden="true"></span>
            <span class="absolute inset-x-0 bottom-0 h-1/3 bg-gradient-to-t from-[#f7efd8] lg:hidden" aria-hidden="true"></span>
        </div>

        <div class="relative mx-auto w-[min(1280px,100%-2rem)] pb-10 lg:pb-0">
            <div class="relative z-10 grid max-w-[40rem] justify-items-start gap-5 lg:gap-[clamp(.75rem,2svh,1.5rem)]">
                <p class="inline-flex flex-wrap items-center gap-2 text-xs font-semibold uppercase tracking-[.18em]" data-hero>
                    <span class="rounded-full bg-white/70 px-4 py-1.5 text-ink-soft">CBSE Class 10 · Boards 2027</span>
                    <span class="flex items-center gap-1.5 rounded-full bg-brand px-3 py-1.5 text-white"><span class="size-1.5 animate-pulse rounded-full bg-white"></span>Limited time deal</span>
                </p>

                <h1 class="font-display text-[clamp(2.8rem,min(6vw,9svh),5.4rem)] uppercase leading-[.88] tracking-[-.01em]" data-hero-title>
                    Learn smart, <em class="normal-case text-brand">score big</em> in the boards
                </h1>
                <p class="max-w-[36rem] leading-relaxed text-ink-soft sm:text-lg" data-hero>
                    Smart Scores is complete CBSE Class 10 study material for every subject, strictly updated as per the CBSE syllabus, with the
                    <strong class="font-semibold text-ink">last 10 years' solved board papers</strong> in every book.
                </p>

                {{-- Price of the set and the countdown --}}
                <div class="grid w-full max-w-[34rem] gap-4 rounded-3xl bg-white p-5 shadow-[0_24px_50px_-28px_rgba(34,21,24,.45)]" data-hero>
                    @if ($set)
                        <div class="flex flex-wrap items-end justify-between gap-3">
                            <div class="grid gap-1">
                                <span class="text-xs font-semibold uppercase tracking-[.18em] text-ink-soft">Full set of {{ $set['count'] }} books</span>
                                <span class="flex items-baseline gap-3">
                                    <span class="text-4xl font-bold tracking-tight sm:text-5xl">₹{{ number_format($set['price']) }}</span>
                                    <s class="text-lg text-ink-soft/70">₹{{ number_format($set['mrp']) }}</s>
                                </span>
                            </div>
                            <span class="rounded-full bg-leaf/10 px-3 py-1.5 text-sm font-semibold text-leaf">You save ₹{{ number_format($saveAll) }}</span>
                        </div>
                    @endif
                    <div class="grid gap-2">
                        <p class="flex items-center gap-2 text-sm font-semibold text-brand">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 2.5M9 2h6"/></svg>
                            {{ $pct }}% off ends in
                        </p>
                        @include('cbse.partials.timer')
                    </div>
                    <div class="grid gap-3 sm:grid-cols-[1fr_auto]">
                        @if ($set)
                            <button type="button" data-buy="{{ $set['slug'] }}" class="group flex items-center justify-center gap-3 rounded-full bg-brand py-3 pr-3 pl-7 font-semibold text-white shadow-[0_14px_30px_-12px_rgba(200,16,46,.6)] transition hover:bg-brand-deep active:scale-[.98]">
                                Buy the full set
                                <span class="grid size-8 place-items-center rounded-full bg-white/15 transition group-hover:translate-x-1">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                                </span>
                            </button>
                        @endif
                        <a href="#books" class="flex items-center justify-center rounded-full border border-ink/15 px-6 py-3 font-semibold transition hover:border-ink">Single books</a>
                    </div>
                </div>

                @if ($offer)
                    <p class="flex flex-wrap items-center gap-2 text-sm text-ink-soft" data-hero>
                        Extra {{ $offer['label'] }} with code
                        <button type="button" class="rounded-lg border-2 border-dashed border-brand/50 bg-white px-3 py-1 font-mono font-bold tracking-[.1em] text-ink transition hover:border-brand" data-copy="{{ $offer['code'] }}">
                            {{ $offer['code'] }} <span class="ml-1 font-body text-xs font-semibold tracking-normal text-brand" data-copy-label>Copy</span>
                        </button>
                    </p>
                @endif

                <ul class="flex flex-wrap gap-x-6 gap-y-2 text-sm text-ink-soft" data-hero>
                    @foreach (['10 years of solved board papers', 'Latest CBSE syllabus', 'Delivered to your door', 'UPI, cards and net banking'] as $point)
                        <li class="flex items-center gap-2"><svg class="text-leaf" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>{{ $point }}</li>
                    @endforeach
                </ul>
            </div>

        </div>

        <div class="absolute right-[max(1rem,calc((100%-1280px)/2))] bottom-5 z-10 flex gap-2 max-lg:top-[calc(6.25rem+62.5vw-2.25rem)] max-lg:bottom-auto max-lg:left-1/2 max-lg:right-auto max-lg:-translate-x-1/2" role="group" aria-label="Choose a banner">
            @foreach ($slides as $i => $slide)
                <button type="button" class="h-2.5 rounded-full shadow-sm transition-all {{ $i === 0 ? 'w-8 bg-brand' : 'w-2.5 bg-ink/25 hover:bg-ink/45' }}" data-dot="{{ $i }}" aria-label="Banner {{ $i + 1 }}" @if ($i === 0) aria-current="true" @endif></button>
            @endforeach
        </div>
    </section>

    {{-- Stats --}}
    <section class="border-y border-ink/10 bg-white">
        <dl class="mx-auto grid w-[min(1280px,100%-2rem)] grid-cols-2 divide-ink/10 md:grid-cols-4 md:divide-x">
            @foreach ([[$count, '', 'books, every subject'], [10, '', "years' solved board papers"], [7, '', 'learning tools in each book'], [1000, '+', 'partner schools']] as [$value, $suffix, $label])
                <div class="flex flex-col-reverse px-6 py-8 text-center">
                    <dt class="text-sm text-ink-soft">{{ $label }}</dt>
                    <dd class="font-display text-5xl"><span data-count="{{ $value }}">{{ $value }}</span>{{ $suffix }}</dd>
                </div>
            @endforeach
        </dl>
    </section>

    {{-- 2. Products --}}
    <section id="books" class="py-20 md:py-28">
        <div class="mx-auto w-[min(1280px,100%-2rem)]">
            <div class="flex flex-wrap items-end justify-between gap-6">
                <div class="grid gap-4">
                    <p class="text-xs font-semibold uppercase tracking-[.22em] text-brand">The books</p>
                    <h2 class="font-display text-[clamp(2.6rem,5.5vw,4.6rem)] uppercase leading-[.9]" data-reveal>Every Class 10 <em class="normal-case">subject</em></h2>
                </div>
                <p class="max-w-sm text-ink-soft" data-reveal>Buy one book or the full set, or add a few to your cart and check out once.</p>
            </div>

            {{-- The full set --}}
            @if ($set)
                <div class="mt-12 grid items-center gap-8 overflow-hidden rounded-3xl bg-ink p-6 text-white sm:p-10 lg:grid-cols-[1.1fr_.9fr]" data-reveal>
                    <div class="grid content-start gap-5">
                        <span class="flex w-fit items-center gap-2 rounded-full bg-brand px-3 py-1.5 text-xs font-semibold uppercase tracking-[.18em]"><span class="size-1.5 animate-pulse rounded-full bg-white"></span>Best value</span>
                        <h3 class="font-display text-[clamp(2.2rem,4.4vw,3.6rem)] uppercase leading-[.9]">The complete <em class="normal-case text-brand-soft">set</em> of {{ $set['count'] }}</h3>
                        <p class="max-w-md text-white/70">{{ $books->pluck('name')->map(fn ($n) => preg_replace('/\s*\(.*\)$/', '', $n))->join(', ', ' and ') }}. Everything your child needs for the boards, in one order.</p>
                        <p class="flex flex-wrap items-baseline gap-3">
                            <span class="text-5xl font-bold tracking-tight">₹{{ number_format($set['price']) }}</span>
                            <s class="text-xl text-white/50">₹{{ number_format($set['mrp']) }}</s>
                            <span class="rounded-full bg-white/10 px-3 py-1 text-sm font-semibold text-brand-soft">Save ₹{{ number_format($saveAll) }}</span>
                        </p>
                        <div class="grid gap-2">
                            <span class="text-sm text-white/60">Offer ends in</span>
                            @include('cbse.partials.timer', ['dark' => true])
                        </div>
                        <div class="mt-1 flex flex-col gap-3 sm:flex-row">
                            <button type="button" data-buy="{{ $set['slug'] }}" class="rounded-full bg-brand px-8 py-4 font-semibold text-white transition hover:bg-white hover:text-brand active:scale-[.98]">Buy the full set · ₹{{ number_format($set['price']) }}</button>
                            <button type="button" data-add="{{ $set['slug'] }}" class="flex items-center justify-center gap-2 rounded-full border border-white/25 px-6 py-4 font-semibold transition hover:border-white active:scale-[.98]">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 7h12l-1 13H7L6 7Z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
                                <span data-add-label>Add to cart</span>
                            </button>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-3 sm:gap-4">
                        @foreach ($books->take(6) as $book)
                            <img src="{{ $book['image'] }}" alt="{{ $book['name'] }}" loading="lazy" width="200" height="267" class="aspect-[3/4] w-full rounded-sm object-cover shadow-[0_18px_30px_-16px_rgba(0,0,0,.7)]">
                        @endforeach
                    </div>
                </div>
            @endif

            <div class="mt-12 grid grid-cols-2 gap-x-4 gap-y-10 sm:gap-x-6 lg:grid-cols-3" data-grid>
                @foreach ($books as $book)
                    @php($off = $book['mrp'] > $book['price'] ? (int) round(100 - $book['price'] / $book['mrp'] * 100) : 0)
                    <article class="group grid content-start gap-3" data-book>
                        <div class="relative overflow-hidden rounded-2xl bg-cream p-[9%] transition duration-500 group-hover:bg-sand">
                            <img src="{{ $book['image'] }}" alt="{{ $book['name'] }}, Smart Scores CBSE Class 10" loading="lazy" width="300" height="400"
                                 class="aspect-[3/4] w-full rounded-sm object-cover shadow-[0_18px_30px_-16px_rgba(34,21,24,.5)] transition duration-500 [transition-timing-function:var(--ease-out)] group-hover:-translate-y-1.5 group-hover:-rotate-1">
                            @if ($off >= 1)
                                <span class="absolute top-3 left-3 rounded-full bg-brand px-2.5 py-1 text-[11px] font-bold text-white">{{ $off }}% off</span>
                            @endif
                        </div>
                        <div class="grid gap-1">
                            <p class="text-[11px] font-semibold uppercase tracking-[.16em] text-ink-soft">{{ $book['class_label'] }} · CBSE</p>
                            <h3 class="line-clamp-2 min-h-[2.6em] font-semibold leading-snug sm:text-lg">{{ $book['name'] }}</h3>
                            @if ($book['reviews'])
                                <a href="#reviews" class="flex w-fit items-center gap-1.5 text-xs text-ink-soft hover:text-ink">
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
                                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 7h12l-1 13H7L6 7Z"/><path d="M9 7a3 3 0 0 1 6 0"/><path d="M12 11v5M9.5 13.5h5"/></svg>
                                </button>
                                <button type="button" data-buy="{{ $book['slug'] }}"
                                        class="rounded-full bg-brand px-4 py-3 text-sm font-semibold text-white transition hover:bg-brand-deep active:scale-[.98]">Buy now</button>
                            </div>
                        @else
                            <span class="rounded-full border border-ink/15 px-4 py-3 text-center text-sm font-semibold text-ink-soft">Out of stock</span>
                        @endif
                    </article>
                @endforeach
            </div>
            @if ($books->isEmpty())
                <div class="mt-16 grid justify-items-center gap-3 text-center">
                    <p class="font-display text-3xl">Back in stock soon</p>
                    <p class="max-w-sm text-ink-soft">Message us on WhatsApp and we will keep a set for you.</p>
                </div>
            @endif
        </div>
    </section>

    {{-- 3. What is inside: the Scholar's Success Kit --}}
    <section class="bg-cream py-20 md:py-28">
        <div class="mx-auto grid w-[min(1280px,100%-2rem)] gap-12 lg:grid-cols-[.85fr_1.15fr]">
            <div class="grid content-start gap-6">
                <p class="text-xs font-semibold uppercase tracking-[.22em] text-brand">Inside every book</p>
                <h2 class="font-display text-[clamp(2.6rem,5.5vw,4.6rem)] uppercase leading-[.9]" data-reveal>The scholar's <em class="normal-case text-brand">success</em> kit</h2>
                <div class="grid gap-3 rounded-3xl bg-brand p-7 text-white" data-reveal>
                    <span class="font-display text-7xl leading-none">10</span>
                    <p class="text-xl font-semibold leading-snug">years of solved CBSE board question papers, in every book</p>
                    <p class="text-sm text-white/75">Practise with the real papers, see how answers are marked, and walk into the exam knowing what to expect.</p>
                </div>
            </div>
            <ol class="grid gap-px overflow-hidden rounded-3xl bg-ink/10 sm:grid-cols-2" data-benefits>
                @foreach ($kit as $i => [$heading, $text])
                    <li class="grid content-start gap-2 bg-white p-6 @if ($loop->last) sm:col-span-2 @endif" data-benefit>
                        <span class="font-display text-4xl text-brand">0{{ $i + 1 }}</span>
                        <h3 class="text-lg font-semibold">{{ $heading }}</h3>
                        <p class="text-sm leading-relaxed text-ink-soft">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- 4. For parents and for students --}}
    <section class="py-20 md:py-28">
        <div class="mx-auto grid w-[min(1280px,100%-2rem)] gap-5 md:grid-cols-2">
            @foreach ([
                ['For parents', 'Everything your child needs for the Class 10 boards', 'One trusted, syllabus-aligned set for every subject, so you are not hunting for guides chapter by chapter.'],
                ['For students', 'Revise faster. Practise smarter. Score big.', 'Concept boosters, quick revision tools, visual practice sheets and board-style tests, with 10 years of solved papers to finish.'],
            ] as [$eyebrow, $heading, $text])
                <div class="grid content-start gap-4 rounded-3xl border border-ink/10 p-8 md:p-10" data-reveal>
                    <p class="text-xs font-semibold uppercase tracking-[.22em] text-brand">{{ $eyebrow }}</p>
                    <h3 class="font-display text-[clamp(2rem,3.4vw,2.8rem)] leading-[1]">{{ $heading }}</h3>
                    <p class="text-ink-soft">{{ $text }}</p>
                    <a href="#books" class="mt-2 w-fit font-semibold text-brand underline decoration-brand/30 underline-offset-4 hover:decoration-brand">See the books</a>
                </div>
            @endforeach
        </div>
    </section>

    {{-- 5. Schools, tuition centres and dealers --}}
    <section id="schools" class="relative overflow-hidden bg-brand-deep py-20 text-white md:py-28">
        <div class="mx-auto grid w-[min(1280px,100%-2rem)] gap-10 lg:grid-cols-[1fr_auto] lg:items-end">
            <div class="grid content-start gap-6">
                <p class="text-xs font-semibold uppercase tracking-[.22em] text-brand-soft">Schools, tuition centres and dealers</p>
                <h2 class="font-display text-[clamp(2.6rem,5.5vw,4.6rem)] uppercase leading-[.9]" data-reveal>Special pricing on <em class="normal-case text-brand-soft">bulk</em> orders</h2>
                <p class="max-w-xl text-white/70" data-reveal>Equip your Class 10 students for the 2027 boards. Smart Scores follows the CBSE syllabus subject by subject, with solved board papers, tests and competency-based questions built in. Ask for sample copies.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ $waBulk }}" target="_blank" rel="noopener" class="rounded-full bg-white px-6 py-3.5 font-semibold text-brand-deep transition hover:bg-brand-soft">Bulk order on WhatsApp</a>
                <a href="{{ $main }}/specimen-copy" class="rounded-full border border-white/30 px-6 py-3.5 font-semibold transition hover:border-white">Request a sample copy</a>
            </div>
        </div>

        {{-- School logos, scrolling --}}
        <div class="mt-16 overflow-hidden border-y border-white/10 py-6 [mask-image:linear-gradient(90deg,transparent,#000_12%,#000_88%,transparent)]">
            <div class="flex w-max animate-marquee gap-4 hover:[animation-play-state:paused]">
                @foreach ([...$schools, ...$schools] as $school)
                    <div class="grid h-16 w-48 shrink-0 place-items-center rounded-xl border border-dashed border-white/25 text-xs uppercase tracking-[.18em] text-white/50">School logo</div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 6. Testimonials --}}
    @if ($stories->isNotEmpty())
        {{-- One row that slides by itself. The set repeats until it is wider than any screen, then runs twice for a seamless loop. --}}
        @php($storyRow = collect(array_fill(0, (int) ceil(6 / $stories->count()), $stories->all()))->flatten(1))
        <section class="overflow-clip bg-cream py-20 md:py-28">
            <div class="mx-auto flex w-[min(1280px,100%-2rem)] flex-wrap items-end justify-between gap-6">
                <div class="grid gap-4">
                    <p class="text-xs font-semibold uppercase tracking-[.22em] text-brand">In their words</p>
                    <h2 class="font-display text-[clamp(2.6rem,5.5vw,4.6rem)] uppercase leading-[.9]" data-reveal>What schools and <em class="normal-case">parents</em> say</h2>
                </div>
                <p class="text-sm text-ink-soft">Hover to pause</p>
            </div>

            <div class="mt-12 [mask-image:linear-gradient(90deg,transparent,#000_6%,#000_94%,transparent)]" data-stories>
                <div class="flex w-max animate-stories gap-5 hover:[animation-play-state:paused] focus-within:[animation-play-state:paused] motion-reduce:animate-none">
                    @foreach ([$storyRow, $storyRow] as $copy => $list)
                        @foreach ($list as $story)
                            <figure class="grid w-[min(26rem,82vw)] shrink-0 content-between gap-8 rounded-2xl bg-white p-8 md:p-10" @if ($copy) aria-hidden="true" @endif>
                                <svg class="text-brand" width="34" height="26" viewBox="0 0 34 26" aria-hidden="true"><path d="M0 26V15C0 6.7 4.4 1.7 13.2 0l1.6 3.6C10 5 7.7 7.9 7.4 12H14v14H0Zm19 0V15c0-8.3 4.4-13.3 13.2-15l1.6 3.6C29 5 26.7 7.9 26.4 12H33v14H19Z" fill="currentColor"/></svg>
                                <blockquote class="font-display text-[clamp(1.5rem,2.2vw,1.9rem)] leading-[1.15]">{{ $story['quote'] }}</blockquote>
                                <figcaption class="flex items-center gap-3 border-t border-ink/10 pt-5">
                                    <span class="grid size-11 place-items-center rounded-full bg-brand-soft/60 font-semibold text-brand-deep">{{ mb_substr($story['title'], 0, 1) }}</span>
                                    <span class="leading-tight"><strong class="block">{{ $story['title'] }}</strong><span class="text-sm text-ink-soft">{{ $story['role'] ?? '' }}</span></span>
                                </figcaption>
                            </figure>
                        @endforeach
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 7. Ratings and reviews: only approved ones show; anyone can write one --}}
    @php($rv = $reviews)
    <section id="reviews" class="py-20 md:py-28">
        <div class="mx-auto grid w-[min(1280px,100%-2rem)] gap-10 lg:grid-cols-[22rem_1fr] lg:gap-14">
            <div class="grid content-start gap-6 lg:sticky lg:top-32 lg:self-start">
                <div class="grid gap-4">
                    <p class="text-xs font-semibold uppercase tracking-[.22em] text-brand">Ratings and reviews</p>
                    <h2 class="font-display text-[clamp(2.6rem,5.5vw,4rem)] uppercase leading-[.9]" data-reveal>From <em class="normal-case text-brand">readers</em></h2>
                </div>

                @if ($rv['count'])
                    <div class="grid gap-5 rounded-3xl bg-cream p-6">
                        <div class="flex items-center gap-4">
                            <span class="font-display text-6xl leading-none">{{ number_format($rv['average'], 1) }}</span>
                            <span class="grid gap-1">
                                @include('cbse.partials.stars', ['rating' => $rv['average'], 'size' => 20])
                                <span class="text-sm text-ink-soft">{{ $rv['count'] }} {{ Str::plural('review', $rv['count']) }}</span>
                            </span>
                        </div>
                        <ul class="grid gap-2 text-sm">
                            @foreach ($rv['stars'] as $n => $c)
                                <li class="grid grid-cols-[2.5rem_1fr_2rem] items-center gap-3">
                                    <span class="flex items-center gap-1 font-semibold">{{ $n }}<svg class="text-[#f2a516]" width="13" height="13" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m12 2.5 2.9 6 6.6.8-4.9 4.5 1.3 6.5L12 17l-5.9 3.3 1.3-6.5-4.9-4.5 6.6-.8z"/></svg></span>
                                    <span class="h-2 overflow-hidden rounded-full bg-ink/10"><span class="block h-full rounded-full bg-[#f2a516]" style="width: {{ round($c / $rv['count'] * 100) }}%"></span></span>
                                    <span class="text-right text-ink-soft">{{ $c }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (session('review_sent'))
                    <p class="flex gap-3 rounded-2xl bg-leaf/10 p-4 text-sm text-leaf" role="status">
                        <svg class="mt-0.5 shrink-0" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>
                        <span><strong class="block">Thank you for your review.</strong>It shows here once our team has read it.</span>
                    </p>
                @endif

                <div class="grid gap-3">
                    <p class="text-ink-soft">Used Smart Scores? Tell other parents and students what helped. No account needed.</p>
                    <button type="button" class="flex w-full items-center justify-center gap-2 rounded-full bg-ink px-6 py-3.5 font-semibold text-white transition hover:bg-brand sm:w-fit lg:w-full" data-review-open>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                        Write a review
                    </button>
                </div>
            </div>

            <div>
                @forelse ($rv['list'] as $r)
                    <article class="grid gap-3 border-b border-ink/10 py-7 first:pt-0" @if ($loop->index >= 4) data-more-review hidden @endif>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            @include('cbse.partials.stars', ['rating' => $r['rating']])
                            <span class="text-xs text-ink-soft">{{ $r['date'] }}</span>
                        </div>
                        <p class="text-xs font-semibold uppercase tracking-[.14em] text-ink-soft">{{ $r['book'] }}</p>
                        <p class="leading-relaxed whitespace-pre-line">{{ $r['text'] }}</p>
                        <p class="flex flex-wrap items-center gap-2 text-sm">
                            <span class="grid size-8 place-items-center rounded-full bg-brand-soft/60 text-xs font-bold text-brand-deep" aria-hidden="true">{{ mb_strtoupper(mb_substr($r['name'], 0, 1)) }}</span>
                            <strong class="font-semibold">{{ $r['name'] }}</strong>
                            @if ($r['verified'])
                                <span class="flex items-center gap-1 rounded-full bg-leaf/10 px-2 py-0.5 text-xs font-semibold text-leaf">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>Verified buyer
                                </span>
                            @endif
                        </p>
                        @if ($r['reply'])
                            <div class="ml-4 rounded-2xl bg-cream p-4 text-sm">
                                <p class="font-semibold">Reply from Shubhanga</p>
                                <p class="mt-1 text-ink-soft">{{ $r['reply'] }}</p>
                            </div>
                        @endif
                    </article>
                @empty
                    <div class="grid justify-items-start gap-3 rounded-3xl border border-dashed border-ink/20 p-8 md:p-10">
                        @include('cbse.partials.stars', ['rating' => 0, 'size' => 24])
                        <p class="font-display text-3xl leading-tight">No reviews yet</p>
                        <p class="max-w-md text-ink-soft">Be the first to tell other families how Smart Scores helped with the Class 10 boards.</p>
                    </div>
                @endforelse
                @if (count($rv['list']) > 4)
                    <button type="button" class="mt-6 rounded-full border border-ink/15 px-6 py-3 font-semibold transition hover:border-ink" data-more-reviews>Show more reviews</button>
                @endif
            </div>
        </div>
    </section>

    {{-- Closing call --}}
    <section class="py-20 text-center md:py-28">
        <div class="mx-auto grid w-[min(860px,100%-2rem)] justify-items-center gap-6">
            <p class="flex items-center gap-2 rounded-full bg-brand/10 px-4 py-1.5 text-sm font-semibold text-brand"><span class="size-1.5 animate-pulse rounded-full bg-brand"></span>{{ $pct }}% off ends soon</p>
            <h2 class="font-display text-[clamp(2.6rem,6vw,5rem)] uppercase leading-[.9]" data-reveal>Grab the <em class="normal-case text-brand">deal</em> before it ends</h2>
            @include('cbse.partials.timer')
            <div class="flex flex-wrap justify-center gap-3">
                @if ($set)
                    <button type="button" data-buy="{{ $set['slug'] }}" class="rounded-full bg-brand px-7 py-4 font-semibold text-white transition hover:bg-brand-deep">Buy the full set · ₹{{ number_format($set['price']) }}</button>
                @endif
                <a href="#books" class="rounded-full border border-ink/15 px-7 py-4 font-semibold transition hover:border-ink">Single books</a>
            </div>
        </div>
    </section>
</main>

<footer class="border-t border-ink/10 py-10 text-sm text-ink-soft">
    <div class="mx-auto flex w-[min(1280px,100%-2rem)] flex-wrap items-center justify-between gap-4">
        <p>© {{ date('Y') }} {{ config('site.full_name') }}, Hyderabad</p>
        <nav class="flex flex-wrap gap-x-6 gap-y-2">
            <a href="{{ $main }}" class="hover:text-ink">{{ config('site.domain') }}</a>
            <a href="{{ route('cbse.track') }}" class="hover:text-ink">Track order</a>
            <a href="{{ route('policy', 'shipping-policy') }}" class="hover:text-ink">Shipping</a>
            <a href="{{ route('policy', 'refund-policy') }}" class="hover:text-ink">Returns</a>
            <a href="mailto:{{ config('site.contact.order_email') }}" class="hover:text-ink">{{ config('site.contact.order_email') }}</a>
        </nav>
    </div>
</footer>

{{-- Floating buttons --}}
<a href="#books" class="fixed bottom-5 left-5 z-40 flex translate-y-24 items-center gap-3 rounded-full bg-ink py-2.5 pr-2.5 pl-5 font-semibold text-white opacity-0 shadow-[0_18px_40px_-14px_rgba(34,21,24,.6)] transition duration-500 [transition-timing-function:var(--ease-out)] data-[on]:translate-y-0 data-[on]:opacity-100 md:left-6" data-float-buy>
    <span class="grid leading-tight">
        <span>Buy now</span>
        <span class="font-mono text-[11px] font-normal tabular-nums text-white/70" data-deal-text>1d 14h 00m 00s</span>
    </span>
    <span class="grid size-9 place-items-center rounded-full bg-brand"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M6 6h15l-1.5 9h-12L6 6Zm0 0L5 3H2M9 20h.01M18 20h.01"/></svg></span>
</a>

<a href="{{ $wa }}" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp"
   class="group fixed right-5 bottom-5 z-40 flex items-center rounded-full bg-whatsapp p-3.5 text-white shadow-[0_16px_34px_-12px_rgba(31,168,85,.7)] transition hover:pr-6">
    <span class="absolute inset-0 animate-ping rounded-full bg-whatsapp/40 [animation-duration:2.4s]"></span>
    <svg class="relative" width="28" height="28" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.4 0 .5l-.4.6-.4.4c-.1.1-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.3 2.4 1.5.3.1.5.1.6-.1l.9-1.1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.2.1.7-.1 1.3Z"/></svg>
    <span class="relative max-w-0 overflow-hidden whitespace-nowrap font-semibold transition-[max-width,margin] duration-300 group-hover:ml-2 group-hover:max-w-40">Chat with us</span>
</a>

{{-- Cart: slides in from the right. The script fills the lines from the server's answer. --}}
<dialog class="m-0 ml-auto h-dvh max-h-dvh w-[min(26rem,100%)] max-w-full overflow-hidden bg-white p-0 text-ink shadow-2xl backdrop:bg-ink/50 backdrop:backdrop-blur-sm" data-cart data-lenis-prevent aria-labelledby="cart-title">
    <div class="flex h-full flex-col">
        <div class="flex items-center justify-between border-b border-ink/10 px-5 py-4">
            <h2 id="cart-title" class="font-display text-3xl uppercase leading-none">Your <em class="normal-case text-brand">cart</em></h2>
            <button type="button" class="grid size-10 place-items-center rounded-full bg-cream hover:bg-sand" data-cart-close aria-label="Close cart">✕</button>
        </div>

        <ul class="flex-1 divide-y divide-ink/10 overflow-y-auto overscroll-contain px-5" data-cart-lines></ul>

        <div class="hidden flex-1 flex-col items-center justify-center gap-3 px-8 text-center" data-cart-empty>
            <svg class="text-ink/20" width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 7h12l-1 13H7L6 7Z"/><path d="M9 7a3 3 0 0 1 6 0"/></svg>
            <p class="font-display text-3xl">Your cart is empty</p>
            <p class="text-sm text-ink-soft">Add the books your child needs, then check out once.</p>
            <a href="#books" class="mt-2 rounded-full bg-ink px-6 py-3 font-semibold text-white hover:bg-brand" data-cart-close>See the books</a>
        </div>

        <div class="grid gap-3 border-t border-ink/10 bg-cream p-5" data-cart-foot>
            <div class="flex items-baseline justify-between">
                <span class="text-ink-soft">Subtotal</span>
                <span class="text-2xl font-bold" data-cart-total></span>
            </div>
            <p class="-mt-2 text-sm font-semibold text-leaf empty:hidden" data-cart-save></p>
            <p class="text-xs text-ink-soft">Delivery and any coupon are worked out at checkout.</p>
            <button type="button" class="flex items-center justify-center gap-2 rounded-full bg-brand px-6 py-4 font-semibold text-white transition hover:bg-brand-deep active:scale-[.98]" data-cart-checkout>
                Checkout
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </button>
        </div>
    </div>
    <template data-cart-line>
        <li class="flex gap-4 py-4">
            <img src="" alt="" width="64" height="85" class="h-[5.3rem] w-16 shrink-0 rounded-sm object-cover shadow-[0_10px_18px_-10px_rgba(34,21,24,.5)]" data-l-image>
            <div class="grid flex-1 content-start gap-1">
                <p class="text-sm font-semibold leading-snug" data-l-name></p>
                <p class="text-sm"><span class="font-bold" data-l-price></span> <s class="text-xs text-ink-soft/70" data-l-mrp></s></p>
                <div class="mt-1 flex items-center justify-between">
                    <div class="flex items-center gap-1 rounded-full border border-ink/15 p-0.5">
                        <button type="button" class="grid size-8 place-items-center rounded-full text-lg hover:bg-cream" data-l-step="-1" aria-label="One less">−</button>
                        <output class="w-7 text-center text-sm font-semibold" data-l-qty></output>
                        <button type="button" class="grid size-8 place-items-center rounded-full text-lg hover:bg-cream disabled:opacity-30" data-l-step="1" aria-label="One more">+</button>
                    </div>
                    <button type="button" class="text-sm text-ink-soft underline underline-offset-4 hover:text-brand" data-l-remove>Remove</button>
                </div>
            </div>
        </li>
    </template>
</dialog>

{{-- Write a review. No account needed; it shows once our team approves it. --}}
@php($re = $errors->review)
@php($reField = 'w-full min-w-0 rounded-xl border border-ink/15 bg-white px-4 py-3 outline-none transition placeholder:text-ink-soft/50 focus:border-ink focus:ring-4 focus:ring-ink/5 aria-invalid:border-brand aria-invalid:bg-brand/[.03]')
<dialog class="m-auto max-h-[calc(100dvh-1.5rem)] w-[min(34rem,100%-1.5rem)] overflow-y-auto overscroll-contain rounded-3xl bg-white p-0 text-ink shadow-2xl backdrop:bg-ink/60 backdrop:backdrop-blur-sm" data-review data-lenis-prevent aria-labelledby="review-title" @if ($re->any()) data-open-now @endif>
    <form method="post" action="{{ route('cbse.review') }}" class="grid gap-5 p-6 sm:p-8" novalidate data-review-form>
        @csrf
        <div class="flex items-start justify-between gap-4">
            <div class="grid gap-1">
                <h2 id="review-title" class="font-display text-4xl uppercase leading-none">Write a <em class="normal-case text-brand">review</em></h2>
                <p class="text-sm text-ink-soft">It shows on this page once our team has read it.</p>
            </div>
            <button type="button" class="grid size-9 shrink-0 place-items-center rounded-full bg-cream hover:bg-sand" data-review-close aria-label="Close">✕</button>
        </div>

        {{-- Bots fill every field; people never see this one --}}
        <div class="absolute -left-[9999px]" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

        <fieldset class="grid gap-2" data-field="review_rating">
            <legend class="mb-2 text-sm font-medium">Your rating</legend>
            <div class="flex w-fit flex-row-reverse justify-end gap-1 [&>input:checked~label]:text-[#f2a516] [&>label:hover]:text-[#f2a516] [&>label:hover~label]:text-[#f2a516]">
                @for ($n = 5; $n >= 1; $n--)
                    <input type="radio" id="rv-star-{{ $n }}" name="review_rating" value="{{ $n }}" class="peer sr-only" @checked((int) old('review_rating') === $n) required>
                    <label for="rv-star-{{ $n }}" class="cursor-pointer text-ink/15 transition hover:scale-110 [input:focus-visible+&]:rounded-md [input:focus-visible+&]:ring-2 [input:focus-visible+&]:ring-ink" title="{{ $n }} {{ Str::plural('star', $n) }}">
                        <span class="sr-only">{{ $n }} {{ Str::plural('star', $n) }}</span>
                        <svg width="36" height="36" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m12 2.5 2.9 6 6.6.8-4.9 4.5 1.3 6.5L12 17l-5.9 3.3 1.3-6.5-4.9-4.5 6.6-.8z"/></svg>
                    </label>
                @endfor
            </div>
            <span class="text-xs text-brand empty:hidden" data-error>{{ $re->first('review_rating') }}</span>
        </fieldset>

        <div class="grid gap-1.5" data-field="review_book">
            <label for="rv-book" class="text-sm font-medium">Which book did you use?</label>
            <span class="relative">
                <select id="rv-book" name="review_book" required class="{{ $reField }} appearance-none pr-9" aria-describedby="rv-book-error" @if ($re->has('review_book')) aria-invalid="true" @endif>
                    <option value="">Choose a book</option>
                    @foreach ($books as $book)
                        <option value="{{ $book['id'] }}" @selected((int) old('review_book') === $book['id'])>{{ $book['name'] }}</option>
                    @endforeach
                </select>
                <svg class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-ink-soft" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </span>
            <span id="rv-book-error" class="text-xs text-brand empty:hidden" data-error>{{ $re->first('review_book') }}</span>
        </div>

        <div class="grid gap-1.5" data-field="review_name">
            <label for="rv-name" class="text-sm font-medium">Your name</label>
            <input id="rv-name" name="review_name" autocomplete="name" maxlength="120" placeholder="For example, Priya S. (parent)" required value="{{ old('review_name') }}"
                   class="{{ $reField }}" aria-describedby="rv-name-error" @if ($re->has('review_name')) aria-invalid="true" @endif>
            <span id="rv-name-error" class="text-xs text-brand empty:hidden" data-error>{{ $re->first('review_name') }}</span>
        </div>

        <div class="grid gap-1.5" data-field="review_text">
            <div class="flex items-baseline justify-between gap-3">
                <label for="rv-text" class="text-sm font-medium">Your review</label>
                <span class="text-xs tabular-nums text-ink-soft" data-review-count>0 / 1000</span>
            </div>
            <textarea id="rv-text" name="review_text" rows="5" maxlength="1000" required placeholder="What helped most? The solved papers, the revision tools, a chapter that finally made sense?"
                      class="{{ $reField }} resize-y" aria-describedby="rv-text-error" @if ($re->has('review_text')) aria-invalid="true" @endif>{{ old('review_text') }}</textarea>
            <span id="rv-text-error" class="text-xs text-brand empty:hidden" data-error>{{ $re->first('review_text') }}</span>
        </div>

        <button type="submit" class="rounded-full bg-brand px-6 py-4 font-semibold text-white transition hover:bg-brand-deep disabled:opacity-60">Send review</button>
    </form>
</dialog>

{{-- Checkout popup (tablets and up). Phones go to the checkout page instead. --}}
<dialog class="m-auto max-h-[calc(100dvh-1.5rem)] w-[min(920px,100%-1.5rem)] overflow-y-auto overscroll-contain rounded-3xl bg-white p-0 text-ink shadow-2xl backdrop:bg-ink/60 backdrop:backdrop-blur-sm" data-checkout data-lenis-prevent aria-labelledby="checkout-title"
        data-page-url="{{ route('cbse.checkout', '__slug__') }}"
        data-reopen="{{ old('items') ? json_encode(old('items')) : '' }}" data-old-coupon="{{ old('coupon_code') }}">
    @include('cbse.partials.checkout')
</dialog>

<script type="application/json" data-cart-json>{!! json_encode($cart, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
<script type="application/json" data-books>{!! \App\Http\Controllers\CbseController::checkoutJson([...$books, $set]) !!}</script>
</body>
</html>
