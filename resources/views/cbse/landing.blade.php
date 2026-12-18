<!DOCTYPE html>
@php
    $count = $books->count();
    $from = $books->min('price');
    $wa = 'https://wa.me/'.$whatsapp.'?text='.rawurlencode('Hi, I want to order CBSE books from Shubhanga.');
    $main = rtrim(config('app.url'), '/');
    // Placeholder tiles until the client sends partner school names and logos.
    $schools = array_fill(0, 8, null);
    $benefits = [
        ['Mapped to the CBSE syllabus', 'Chapters follow the NCERT order and NEP 2020, so the book in the bag matches what is taught in class.'],
        ['Practice on every page', 'Worksheets, activities and end-of-chapter tests that children can do on their own and teachers can check fast.'],
        ['Support for teachers', 'Teacher manuals, answer keys and free specimen copies for schools that adopt the series.'],
        ['Delivered to your door', 'Order online, pay by UPI or card, and follow the parcel until it reaches your home or school.'],
    ];
@endphp
<html lang="en-IN" class="scroll-pt-28">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>CBSE Books, Nursery to Class 10 | Shubhanga Publications</title>
    <meta name="description" content="Buy Shubhanga CBSE books online: {{ $count }} titles from Nursery to Class 10, mapped to NCERT and NEP 2020. Pay online and track your order.">
    <meta name="robots" content="noindex, follow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="icon" href="{{ asset(config('site.logo_icon')) }}">
    @fonts
    @vite(['resources/css/cbse.css', 'resources/js/cbse.js'])
</head>
<body id="top" class="bg-paper font-body text-ink antialiased [overflow-x:clip]">

{{-- Top bar --}}
<header class="fixed inset-x-0 top-0 z-40 transition-[background,box-shadow] duration-300 data-[scrolled]:bg-white/90 data-[scrolled]:shadow-[0_1px_0_rgba(34,21,24,.08)] data-[scrolled]:backdrop-blur" data-bar>
    <div class="mx-auto flex h-18 w-[min(1280px,100%-2rem)] items-center justify-between gap-4">
        <a href="#top" class="flex items-center gap-2.5" aria-label="Shubhanga CBSE Books, back to top">
            <img src="{{ asset(config('site.logo_mark')) }}" alt="" width="34" height="38" class="h-9 w-auto">
            <span class="leading-none">
                <span class="block font-display text-2xl">Shubhanga</span>
                <span class="block text-[10px] font-semibold uppercase tracking-[.24em] text-ink-soft">CBSE Books</span>
            </span>
        </a>
        <nav class="flex items-center gap-1 text-sm font-medium sm:gap-2">
            <a href="#books" class="hidden rounded-full px-4 py-2 hover:bg-cream sm:block">Books</a>
            <a href="#schools" class="hidden rounded-full px-4 py-2 hover:bg-cream md:block">For schools</a>
            <a href="{{ $main }}/track-order" class="whitespace-nowrap rounded-full px-3 py-2 hover:bg-cream sm:px-4">Track order</a>
            <a href="#books" class="whitespace-nowrap rounded-full bg-ink px-4 py-2.5 text-white transition hover:bg-brand sm:px-5">Shop now</a>
        </nav>
    </div>
</header>

<main>
    {{-- 1. Banner: the offer from Admin > Settings, art made in Google Flow --}}
    <section class="relative overflow-hidden bg-[#f7efd8] pt-24 md:pt-28" aria-label="Offer">
        <div class="relative mx-auto grid w-[min(1280px,100%-2rem)] items-center gap-6 lg:min-h-[640px] lg:grid-cols-[1.1fr_.9fr]">
            <div class="relative z-10 grid justify-items-start gap-6 py-6 lg:py-16">
                <p class="inline-flex items-center gap-2 rounded-full bg-white/70 px-4 py-1.5 text-xs font-semibold uppercase tracking-[.18em] text-ink-soft" data-hero>
                    <span class="size-1.5 rounded-full bg-brand"></span> Session 2026–27 · CBSE
                </p>

                @if ($offer)
                    <h1 class="grid text-brand" data-hero-title>
                        <span class="text-[clamp(4.2rem,12vw,9.5rem)] font-bold leading-[.86] tracking-[-.035em]">{{ $offer['headline'] }}</span>
                        <span class="mt-2 text-[clamp(1.9rem,4.6vw,3.6rem)] font-medium leading-none tracking-[-.02em]">on all CBSE books</span>
                    </h1>

                    {{-- Coupon ticket --}}
                    <div class="flex items-stretch overflow-hidden rounded-2xl border-2 border-dashed border-brand/50 bg-white shadow-[0_18px_40px_-24px_rgba(200,16,46,.6)]" data-hero>
                        <div class="grid content-center gap-0.5 px-5 py-3">
                            <span class="text-[11px] font-semibold uppercase tracking-[.2em] text-ink-soft">Use coupon code</span>
                            <span class="font-mono text-2xl font-bold tracking-[.12em] text-ink md:text-3xl" data-offer-code>{{ $offer['code'] }}</span>
                        </div>
                        <button type="button" class="flex items-center gap-2 border-l-2 border-dashed border-brand/40 bg-brand/5 px-5 text-sm font-semibold text-brand transition hover:bg-brand hover:text-white" data-copy="{{ $offer['code'] }}">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><rect x="9" y="9" width="11" height="11" rx="2"/><path d="M5 15V5a2 2 0 0 1 2-2h10"/></svg>
                            <span data-copy-label>Copy</span>
                        </button>
                    </div>
                    <p class="-mt-2 text-sm text-ink-soft" data-hero>
                        Apply it at checkout.{{ $offer['min'] ? ' On orders of ₹'.number_format($offer['min']).' or more.' : '' }}{{ $offer['ends'] ? ' Ends '.$offer['ends'].'.' : '' }}
                    </p>
                @else
                    <h1 class="font-display text-[clamp(3rem,8vw,6.6rem)] uppercase leading-[.88] tracking-[-.01em]" data-hero-title>
                        Every CBSE book, <em class="normal-case text-brand">Nursery</em> to Class&nbsp;10
                    </h1>
                    <p class="max-w-[34rem] text-lg leading-relaxed text-ink-soft" data-hero>
                        {{ $count }} Shubhanga titles mapped to NCERT and NEP 2020. Pick your child's class, pay online, and we deliver to your home or school.
                    </p>
                @endif

                <div class="flex flex-wrap items-center gap-3" data-hero>
                    <a href="#books" class="group inline-flex items-center gap-3 rounded-full bg-brand py-4 pr-4 pl-7 font-semibold text-white shadow-[0_14px_30px_-12px_rgba(200,16,46,.6)] transition hover:bg-brand-deep">
                        Shop by class
                        <span class="grid size-8 place-items-center rounded-full bg-white/15 transition group-hover:translate-x-1">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </span>
                    </a>
                    <a href="{{ $wa }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-full border border-ink/15 bg-white px-6 py-4 font-semibold transition hover:border-whatsapp hover:text-whatsapp">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.4 0 .5l-.4.6-.4.4c-.1.1-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.3 2.4 1.5.3.1.5.1.6-.1l.9-1.1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.2.1.7-.1 1.3Z"/></svg>
                        Ask on WhatsApp
                    </a>
                </div>
                <ul class="flex flex-wrap gap-x-7 gap-y-2 text-sm text-ink-soft" data-hero>
                    <li class="flex items-center gap-2"><svg class="text-leaf" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>{{ $count }} titles, Nursery to Class 10</li>
                    <li class="flex items-center gap-2"><svg class="text-leaf" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true"><path d="m5 12 5 5L20 7"/></svg>UPI, cards and net banking</li>
                </ul>
            </div>

            <div class="relative -mx-4 self-end lg:mx-0 lg:-mr-[6vw]" data-hero-art>
                <img src="{{ asset('images/cbse/hero-books.webp') }}?v=3" alt="A stack of CBSE school books with a pencil and a ruler" width="730" height="900" fetchpriority="high"
                     class="mx-auto w-full max-w-[560px] [mask-image:linear-gradient(90deg,transparent,#000_16%,#000_82%,transparent),linear-gradient(180deg,transparent,#000_12%,#000_88%,transparent)] [mask-composite:intersect] lg:max-w-none">
            </div>
        </div>
    </section>

    {{-- Stats --}}
    <section class="border-y border-ink/10 bg-white">
        <dl class="mx-auto grid w-[min(1280px,100%-2rem)] grid-cols-2 divide-ink/10 md:grid-cols-4 md:divide-x">
            @foreach ([[$count, '', 'CBSE titles'], [1000, '+', 'partner schools'], [11, '', 'states we deliver to'], [5, '', 'day dispatch, or sooner']] as [$value, $suffix, $label])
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
                    <h2 class="font-display text-[clamp(2.6rem,5.5vw,4.6rem)] uppercase leading-[.9]" data-reveal>Pick your <em class="normal-case">class</em></h2>
                </div>
                <p class="max-w-sm text-ink-soft" data-reveal>Tap a class to see every book for it. Each one has a Buy now button that takes you straight to a short checkout.</p>
            </div>

            <div class="sticky top-18 z-30 -mx-4 mt-10 flex flex-col gap-3 bg-paper/95 px-4 py-3 backdrop-blur md:flex-row md:items-center">
                <form role="search" class="relative shrink-0 md:w-72" data-search-form>
                    <label for="book-search" class="sr-only">Search books</label>
                    <svg class="pointer-events-none absolute top-1/2 left-4 -translate-y-1/2 text-ink-soft" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input id="book-search" type="search" autocomplete="off" placeholder="Search a book or subject"
                           class="w-full rounded-full border border-ink/15 bg-white py-2.5 pr-10 pl-11 text-sm outline-none transition placeholder:text-ink-soft/60 focus:border-ink focus:ring-4 focus:ring-ink/5 [&::-webkit-search-cancel-button]:hidden" data-search>
                    <button type="button" class="absolute top-1/2 right-2 hidden size-7 -translate-y-1/2 place-items-center rounded-full text-ink-soft hover:bg-cream hover:text-ink" aria-label="Clear search" data-search-clear>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                    </button>
                </form>
                <div class="flex min-w-0 gap-2 overflow-x-auto [scrollbar-width:none]" role="tablist" aria-label="Choose a class" data-tabs>
                    @foreach ($groups as $i => $group)
                        <button type="button" role="tab" aria-selected="{{ $i === 1 ? 'true' : 'false' }}" data-tab="{{ $group['key'] }}"
                                class="shrink-0 rounded-full border border-ink/12 px-5 py-2.5 text-sm font-semibold transition hover:border-ink aria-selected:border-ink aria-selected:bg-ink aria-selected:text-white">
                            {{ $group['label'] }} <span class="ml-1 font-normal opacity-60">{{ $group['count'] }}</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <p class="mt-6 hidden text-sm text-ink-soft" role="status" data-search-status></p>
            <div class="mt-16 hidden justify-items-center gap-3 text-center" data-search-empty>
                <p class="font-display text-3xl">No book found</p>
                <p class="max-w-sm text-ink-soft">Try a subject like Maths or English, or ask us on WhatsApp and we will help you find it.</p>
            </div>

            <div class="mt-8 grid grid-cols-2 gap-x-4 gap-y-10 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5" data-grid>
                @foreach ($books as $book)
                    @php($off = $book['mrp'] > $book['price'] ? round(100 - $book['price'] / $book['mrp'] * 100) : 0)
                    <article class="group grid content-start gap-3" data-book data-group="{{ $book['group'] }}" data-text="{{ Str::lower($book['series'].' '.$book['title'].' '.$book['subject'].' '.$book['subject_filter'].' '.$book['type'].' '.$book['class_label']) }}" @if ($book['group'] !== ($groups[1]['key'] ?? '')) hidden @endif>
                        <div class="relative overflow-hidden rounded-lg bg-cream p-[10%] transition duration-500 group-hover:bg-sand">
                            @if ($book['cover_pending'])
                                <div class="flex aspect-[3/4] flex-col justify-between rounded-sm bg-gradient-to-b from-brand to-brand-deep p-4 text-white shadow-[0_18px_30px_-16px_rgba(34,21,24,.5)]">
                                    <span class="text-[10px] font-semibold uppercase tracking-[.2em] text-white/70">{{ $book['series'] }}</span>
                                    <span class="font-display text-2xl leading-none">{{ $book['subject'] ?: $book['title'] }}</span>
                                    <span class="text-[10px] uppercase tracking-[.2em] text-white/60">{{ $book['class_label'] }}</span>
                                </div>
                            @else
                                <img src="{{ $book['image'] }}" alt="{{ $book['name'] }}, {{ $book['class_label'] }}" loading="lazy" width="300" height="400"
                                     class="aspect-[3/4] w-full rounded-sm object-cover shadow-[0_18px_30px_-16px_rgba(34,21,24,.5)] transition duration-500 [transition-timing-function:var(--ease-out)] group-hover:-translate-y-1.5 group-hover:-rotate-1">
                            @endif
                            @if ($off >= 5)
                                <span class="absolute top-3 left-3 rounded-full bg-white px-2.5 py-1 text-[11px] font-bold text-brand">{{ $off }}% off</span>
                            @endif
                        </div>
                        <div class="grid gap-1">
                            <p class="text-[11px] font-semibold uppercase tracking-[.16em] text-ink-soft">{{ $book['series'] }} · {{ $book['class_label'] }}</p>
                            <h3 class="line-clamp-2 min-h-[2.6em] font-semibold leading-snug">{{ $book['series'] === $book['title'] ? ($book['subject'] ?: $book['title']) : trim($book['title'].' '.$book['subject']) }}</h3>
                            <p class="flex items-baseline gap-2">
                                <span class="text-lg font-bold">₹{{ number_format($book['price']) }}</span>
                                @if ($off)<s class="text-sm text-ink-soft/70">₹{{ number_format($book['mrp']) }}</s>@endif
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
        </div>
    </section>

    {{-- 3. Schools and benefits --}}
    <section id="schools" class="relative overflow-hidden bg-brand-deep py-20 text-white md:py-28">
        <div class="mx-auto grid w-[min(1280px,100%-2rem)] gap-14 lg:grid-cols-[.9fr_1.1fr]">
            <div class="grid content-start gap-6">
                <p class="text-xs font-semibold uppercase tracking-[.22em] text-brand-soft">Schools that use Shubhanga</p>
                <h2 class="font-display text-[clamp(2.6rem,5.5vw,4.6rem)] uppercase leading-[.9]" data-reveal>Chosen by <em class="normal-case text-brand-soft">1000+</em> schools</h2>
                <p class="max-w-md text-white/70" data-reveal>Principals and teachers pick our CBSE series because children understand it on their own, and parents can follow along at home.</p>
                <a href="{{ $main }}/forms/specimen-copy" class="mt-2 inline-flex w-fit items-center gap-2 rounded-full bg-white px-6 py-3.5 font-semibold text-brand-deep transition hover:bg-brand-soft">Teacher? Get a free specimen copy</a>
            </div>

            <ol class="grid gap-px overflow-hidden rounded-2xl bg-white/10 sm:grid-cols-2" data-benefits>
                @foreach ($benefits as $i => [$heading, $text])
                    <li class="grid content-start gap-3 bg-brand-deep p-7" data-benefit>
                        <span class="font-display text-5xl text-brand-soft">0{{ $i + 1 }}</span>
                        <h3 class="text-lg font-semibold">{{ $heading }}</h3>
                        <p class="text-sm leading-relaxed text-white/70">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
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

    {{-- 4. Testimonials --}}
    @if ($stories->isNotEmpty())
        {{-- One row that slides by itself. The set repeats until it is wider than any screen, then runs twice for a seamless loop. --}}
        @php($set = collect(array_fill(0, (int) ceil(6 / $stories->count()), $stories->all()))->flatten(1))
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
                    @foreach ([$set, $set] as $copy => $list)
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
            <h2 class="font-display text-[clamp(2.6rem,6vw,5rem)] uppercase leading-[.9]" data-reveal>Get the whole <em class="normal-case text-brand">set</em> before school starts</h2>
            <p class="max-w-lg text-ink-soft">Need books for a full class or a whole school? Message us and our order desk will send a quote.</p>
            <div class="flex flex-wrap justify-center gap-3">
                <a href="#books" class="rounded-full bg-brand px-7 py-4 font-semibold text-white transition hover:bg-brand-deep">Shop by class</a>
                <a href="{{ $wa }}" target="_blank" rel="noopener" class="rounded-full border border-ink/15 px-7 py-4 font-semibold transition hover:border-ink">Bulk order on WhatsApp</a>
            </div>
        </div>
    </section>
</main>

<footer class="border-t border-ink/10 py-10 text-sm text-ink-soft">
    <div class="mx-auto flex w-[min(1280px,100%-2rem)] flex-wrap items-center justify-between gap-4">
        <p>© {{ date('Y') }} {{ config('site.full_name') }}, Hyderabad</p>
        <nav class="flex flex-wrap gap-x-6 gap-y-2">
            <a href="{{ $main }}" class="hover:text-ink">shubhanga.co.in</a>
            <a href="{{ $main }}/track-order" class="hover:text-ink">Track order</a>
            <a href="{{ $main }}/policies/shipping-policy" class="hover:text-ink">Shipping</a>
            <a href="{{ $main }}/policies/refund-policy" class="hover:text-ink">Returns</a>
            <a href="mailto:{{ config('site.contact.order_email') }}" class="hover:text-ink">{{ config('site.contact.order_email') }}</a>
        </nav>
    </div>
</footer>

{{-- Floating buttons --}}
<a href="#books" class="fixed bottom-5 left-1/2 z-40 flex -translate-x-1/2 translate-y-24 items-center gap-2 rounded-full bg-ink py-3.5 pr-3.5 pl-6 font-semibold text-white opacity-0 shadow-[0_18px_40px_-14px_rgba(34,21,24,.6)] transition duration-500 [transition-timing-function:var(--ease-out)] data-[on]:translate-y-0 data-[on]:opacity-100 md:left-6 md:translate-x-0" data-float-buy>
    Buy now
    <span class="grid size-8 place-items-center rounded-full bg-brand"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M6 6h15l-1.5 9h-12L6 6Zm0 0L5 3H2M9 20h.01M18 20h.01"/></svg></span>
</a>

<a href="{{ $wa }}" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp"
   class="group fixed right-5 bottom-5 z-40 flex items-center rounded-full bg-whatsapp p-3.5 text-white shadow-[0_16px_34px_-12px_rgba(31,168,85,.7)] transition hover:pr-6">
    <span class="absolute inset-0 animate-ping rounded-full bg-whatsapp/40 [animation-duration:2.4s]"></span>
    <svg class="relative" width="28" height="28" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2Zm5.3 14.1c-.2.6-1.3 1.2-1.8 1.2-.5.1-1 .2-3.3-.7-2.8-1.1-4.6-4-4.7-4.2-.1-.2-1.1-1.5-1.1-2.9s.7-2 1-2.3c.2-.3.5-.3.7-.3h.5c.2 0 .4 0 .6.5l.8 2c.1.2.1.4 0 .5l-.4.6-.4.4c-.1.1-.3.3-.1.6.2.3.8 1.3 1.7 2.1 1.2 1 2.1 1.3 2.4 1.5.3.1.5.1.6-.1l.9-1.1c.2-.3.4-.2.6-.1l1.9.9c.3.1.5.2.5.3.1.2.1.7-.1 1.3Z"/></svg>
    <span class="relative max-w-0 overflow-hidden whitespace-nowrap font-semibold transition-[max-width,margin] duration-300 group-hover:ml-2 group-hover:max-w-40">Chat with us</span>
</a>

{{-- Checkout: places a real order through the store's checkout --}}
@php($field = 'w-full min-w-0 rounded-xl border border-ink/15 bg-white px-4 py-3 outline-none transition placeholder:text-ink-soft/50 focus:border-ink focus:ring-4 focus:ring-ink/5 aria-invalid:border-brand aria-invalid:bg-brand/[.03] aria-invalid:focus:ring-brand/10')
<dialog class="m-auto w-[min(920px,100%-1.5rem)] overflow-hidden rounded-3xl bg-white p-0 text-ink shadow-2xl backdrop:bg-ink/60 backdrop:backdrop-blur-sm" data-checkout aria-labelledby="checkout-title"
        data-reopen="{{ old('slug') }}" data-old-qty="{{ old('qty', 1) }}" data-old-coupon="{{ old('coupon_code') }}">
    <form method="post" action="{{ route('cbse.order') }}" class="grid md:grid-cols-[.85fr_1.15fr]" data-checkout-form novalidate>
        @csrf
        <input type="hidden" name="slug" data-co-slug>
        <input type="hidden" name="qty" value="1" data-co-qty-input>
        <input type="hidden" name="coupon_code" data-co-coupon-input>
        <input type="hidden" name="seen_total" data-co-seen>

        <div class="grid content-start gap-5 bg-cream p-6 md:p-8">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold uppercase tracking-[.2em] text-ink-soft">Your order</p>
                <button type="button" class="grid size-9 place-items-center rounded-full bg-white md:hidden" data-close aria-label="Close">✕</button>
            </div>
            <div class="flex gap-4">
                <img src="" alt="" width="96" height="128" class="h-32 w-24 shrink-0 rounded-sm object-cover shadow-[0_14px_24px_-12px_rgba(34,21,24,.5)]" data-co-image>
                <div class="grid content-start gap-1">
                    <p class="text-[11px] font-semibold uppercase tracking-[.16em] text-ink-soft" data-co-meta></p>
                    <p class="font-semibold leading-snug" data-co-name></p>
                    <p class="text-sm text-ink-soft"><span data-co-price></span> each</p>
                </div>
            </div>
            <div class="flex items-center justify-between rounded-2xl bg-white p-3">
                <span class="pl-2 text-sm font-medium">Quantity</span>
                <div class="flex items-center gap-1">
                    <button type="button" class="grid size-9 place-items-center rounded-full border border-ink/15 text-lg hover:border-ink" data-qty="-1" aria-label="One less">−</button>
                    <output class="w-10 text-center font-semibold" data-co-qty>1</output>
                    <button type="button" class="grid size-9 place-items-center rounded-full border border-ink/15 text-lg hover:border-ink" data-qty="1" aria-label="One more">+</button>
                </div>
            </div>

            {{-- Coupon --}}
            <div class="grid gap-2" data-coupon>
                <label for="co-coupon" class="text-sm font-medium">Coupon code</label>
                <div class="flex gap-2">
                    <input id="co-coupon" type="text" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="40" placeholder="Enter code"
                           class="w-full min-w-0 rounded-xl border border-ink/15 bg-white px-4 py-2.5 font-mono uppercase tracking-[.08em] outline-none transition placeholder:font-body placeholder:normal-case placeholder:tracking-normal placeholder:text-ink-soft/50 focus:border-ink focus:ring-4 focus:ring-ink/5" data-coupon-input>
                    <button type="button" class="shrink-0 rounded-xl bg-ink px-4 text-sm font-semibold text-white transition hover:bg-brand disabled:opacity-50" data-coupon-apply>Apply</button>
                </div>
                <p class="hidden text-sm" role="status" data-coupon-msg></p>
                @if ($offer)
                    <button type="button" class="flex items-center gap-3 rounded-xl border border-dashed border-brand/50 bg-white p-3 text-left transition hover:border-brand hover:bg-brand/5" data-coupon-suggest="{{ $offer['code'] }}">
                        <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-brand text-white">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0l-7.2-7.2V4h9.4l7.2 7.2a1.6 1.6 0 0 1 0 2.2Z"/><circle cx="8" cy="8" r="1.4" fill="currentColor"/></svg>
                        </span>
                        <span class="grid flex-1 leading-tight">
                            <span class="text-sm font-semibold">{{ $offer['label'] }} on CBSE books</span>
                            <span class="text-xs text-ink-soft">Use code <strong class="font-mono tracking-[.08em] text-ink">{{ $offer['code'] }}</strong></span>
                        </span>
                        <span class="text-sm font-semibold text-brand">Apply</span>
                    </button>
                @endif
            </div>

            <dl class="grid gap-2 border-t border-ink/10 pt-4 text-sm">
                <div class="flex justify-between"><dt class="text-ink-soft">Books</dt><dd data-co-sub></dd></div>
                <div class="hidden justify-between text-leaf" data-co-discount-row><dt>Coupon <span class="font-mono" data-co-code></span></dt><dd data-co-discount></dd></div>
                <div class="flex justify-between gap-4"><dt class="text-ink-soft">Delivery</dt><dd class="text-right" data-co-ship>Add your state and PIN code</dd></div>
                <div class="flex justify-between border-t border-ink/10 pt-3 text-base font-bold"><dt>Total</dt><dd data-co-total></dd></div>
            </dl>
        </div>

        <div class="relative grid content-start gap-4 p-6 md:p-8">
            <button type="button" class="absolute top-6 right-6 hidden size-9 place-items-center rounded-full bg-cream hover:bg-sand md:grid" data-close aria-label="Close">✕</button>
            <h2 id="checkout-title" class="font-display text-4xl uppercase leading-none">Delivery <em class="normal-case text-brand">details</em></h2>
            <p class="-mt-1 text-sm text-ink-soft">We send the order confirmation and tracking link to your email.</p>

            @if (session('payment_error') || $errors->any())
                <div class="rounded-xl bg-brand/8 p-3 text-sm text-brand-deep" role="alert">
                    {{ session('payment_error') ?: ($errors->first('coupon_code') ?: 'Please check the details marked below.') }}
                </div>
            @endif

            {{-- Each field checks itself as the customer types; the server checks the same rules again. --}}
            @php($err = fn ($key) => $errors->first($key) ?: ($key === 'address' ? $errors->first('address_line1') : ''))
            @foreach ([
                ['name', 'Full name', 'text', 'name', 'Parent or student name', 'maxlength=120'],
                ['phone', 'Mobile number', 'tel', 'tel', '10 digit mobile number', 'inputmode=tel maxlength=16'],
                ['email', 'Email', 'email', 'email', 'you@example.com', 'maxlength=160 inputmode=email autocapitalize=off spellcheck=false'],
            ] as [$name, $label, $type, $auto, $hint, $extra])
                <div class="grid gap-1.5" data-field="{{ $name }}">
                    <label for="co-{{ $name }}" class="text-sm font-medium">{{ $label }}</label>
                    <input id="co-{{ $name }}" name="{{ $name }}" type="{{ $type }}" autocomplete="{{ $auto }}" placeholder="{{ $hint }}" required value="{{ old($name) }}"
                           {!! collect(explode(' ', $extra))->map(fn ($a) => str_replace('=', '="', $a).'"')->implode(' ') !!}
                           aria-describedby="co-{{ $name }}-error" @if ($err($name)) aria-invalid="true" @endif class="{{ $field }}">
                    <span id="co-{{ $name }}-error" class="text-xs text-brand empty:hidden" data-error>{{ $err($name) }}</span>
                </div>
            @endforeach

            <div class="grid gap-1.5" data-field="address">
                <label for="co-address" class="text-sm font-medium">Delivery address</label>
                <textarea id="co-address" name="address" rows="2" autocomplete="street-address" placeholder="House number, street, area, landmark" required maxlength="200"
                          aria-describedby="co-address-error" @if ($err('address')) aria-invalid="true" @endif class="{{ $field }} resize-none">{{ old('address') }}</textarea>
                <span id="co-address-error" class="text-xs text-brand empty:hidden" data-error>{{ $err('address') }}</span>
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="grid content-start gap-1.5" data-field="city">
                    <label for="co-city" class="text-sm font-medium">City</label>
                    <input id="co-city" name="city" autocomplete="address-level2" placeholder="Hyderabad" required maxlength="80" value="{{ old('city') }}"
                           aria-describedby="co-city-error" @if ($err('city')) aria-invalid="true" @endif class="{{ $field }}">
                    <span id="co-city-error" class="text-xs text-brand empty:hidden" data-error>{{ $err('city') }}</span>
                </div>
                <div class="grid content-start gap-1.5" data-field="state">
                    <label for="co-state" class="text-sm font-medium">State</label>
                    <span class="relative">
                        <select id="co-state" name="state" autocomplete="address-level1" required aria-describedby="co-state-error" @if ($err('state')) aria-invalid="true" @endif class="{{ $field }} appearance-none pr-9" data-co-state>
                            <option value="">Choose</option>
                            @foreach ($states as $state)
                                <option @selected(old('state') === $state)>{{ $state }}</option>
                            @endforeach
                        </select>
                        <svg class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-ink-soft" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </span>
                    <span id="co-state-error" class="text-xs text-brand empty:hidden" data-error>{{ $err('state') }}</span>
                </div>
                <div class="grid content-start gap-1.5" data-field="pincode">
                    <label for="co-pincode" class="text-sm font-medium">PIN code</label>
                    <input id="co-pincode" name="pincode" inputmode="numeric" maxlength="6" autocomplete="postal-code" placeholder="500001" required value="{{ old('pincode') }}"
                           aria-describedby="co-pincode-error" @if ($err('pincode')) aria-invalid="true" @endif class="{{ $field }}" data-co-pin>
                    <span id="co-pincode-error" class="text-xs text-brand empty:hidden" data-error>{{ $err('pincode') }}</span>
                </div>
            </div>

            <button type="submit" class="mt-2 flex items-center justify-center gap-2 rounded-full bg-brand px-6 py-4 font-semibold text-white transition hover:bg-brand-deep disabled:cursor-wait disabled:opacity-60" data-co-pay>
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
                @if ($online) Pay <span data-co-total></span> securely @else Place order · <span data-co-total></span> @endif
            </button>
            <p class="text-center text-xs text-ink-soft">
                @if ($online) Secured by Razorpay · UPI, cards, net banking @else Pay cash when the books arrive @endif
            </p>
        </div>
    </form>
</dialog>

<script type="application/json" data-books>{!! json_encode($books->mapWithKeys(fn ($b) => [$b['slug'] => [
    'name' => $b['series'] === $b['title'] ? ($b['subject'] ?: $b['title']) : trim($b['title'].' '.$b['subject']),
    'meta' => $b['series'].' · '.$b['class_label'],
    'price' => $b['price'],
    'image' => $b['image'],
    'stock' => $b['stock'],
]]), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) !!}</script>
</body>
</html>
