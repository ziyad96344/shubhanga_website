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
                <a href="{{ route('cbse.track') }}" class="whitespace-nowrap rounded-full px-3 py-2 hover:bg-cream sm:px-4">Track order</a>
                <a href="#books" class="whitespace-nowrap rounded-full bg-ink px-4 py-2.5 text-white transition hover:bg-brand sm:px-5">Shop now</a>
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
                <p class="max-w-sm text-ink-soft" data-reveal>Buy one book or the full set. Each one has a Buy now button that takes you straight to a short checkout.</p>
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
                        <button type="button" data-buy="{{ $set['slug'] }}" class="mt-1 w-full rounded-full bg-brand px-8 py-4 font-semibold text-white transition hover:bg-white hover:text-brand active:scale-[.98] sm:w-fit">Buy the full set · ₹{{ number_format($set['price']) }}</button>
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
                            <p class="flex flex-wrap items-baseline gap-x-2">
                                <span class="text-xl font-bold">₹{{ number_format($book['price']) }}</span>
                                @if ($off)
                                    <s class="text-sm text-ink-soft/70">₹{{ number_format($book['mrp']) }}</s>
                                    <span class="text-xs font-semibold text-leaf">Save ₹{{ number_format($book['mrp'] - $book['price']) }}</span>
                                @endif
                            </p>
                        </div>
                        @if ($book['stock'] > 0)
                            <button type="button" data-buy="{{ $book['slug'] }}"
                                    class="rounded-full bg-brand px-4 py-3 text-sm font-semibold text-white transition hover:bg-brand-deep active:scale-[.98]">Buy now</button>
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

{{-- Checkout popup (tablets and up). Phones go to the checkout page instead. --}}
<dialog class="m-auto max-h-[calc(100dvh-1.5rem)] w-[min(920px,100%-1.5rem)] overflow-y-auto overscroll-contain rounded-3xl bg-white p-0 text-ink shadow-2xl backdrop:bg-ink/60 backdrop:backdrop-blur-sm" data-checkout data-lenis-prevent aria-labelledby="checkout-title"
        data-page-url="{{ route('cbse.checkout', '__slug__') }}"
        data-reopen="{{ old('slug') }}" data-old-qty="{{ old('qty', 1) }}" data-old-coupon="{{ old('coupon_code') }}">
    @include('cbse.partials.checkout')
</dialog>

<script type="application/json" data-books>{!! \App\Http\Controllers\CbseController::checkoutJson([...$books, $set]) !!}</script>
</body>
</html>
