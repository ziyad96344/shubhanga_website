{{-- Ratings and reviews of the books on the page: only approved ones show; anyone can write one. --}}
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

