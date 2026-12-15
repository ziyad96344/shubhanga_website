@php($catalog = config('catalog'))

<section class="hero" aria-labelledby="hero-title">
    <div class="hero-bg" aria-hidden="true">
        @foreach ($slides as $slide)
            <div class="absolute inset-0 transition-opacity duration-1000 motion-reduce:transition-none {{ $loop->first ? '' : 'opacity-0' }}" data-hero-photo>
                <img src="{{ $slide->image }}" alt="" fetchpriority="{{ $loop->first ? 'high' : 'low' }}" data-hero-bg>
            </div>
        @endforeach
    </div>
    <div class="hero-frame" aria-hidden="true"></div>


    <div class="wrap hero-grid">
        <div>
            <div class="grid" data-hero-slides>
                @foreach ($slides as $slide)
                    {{-- Slides share one grid cell, so the banner keeps the height of the tallest. --}}
                    <div class="[grid-area:1/1] transition-[opacity,visibility] duration-700 motion-reduce:transition-none {{ $loop->first ? '' : 'invisible opacity-0' }}" data-hero-slide
                         @if ($slides->count() > 1) role="group" aria-roledescription="slide" aria-label="{{ $loop->iteration }} of {{ $slides->count() }}" @endif>
                        @if ($slide->eyebrow)<p class="eyebrow eyebrow--light" data-hero-fade>{{ $slide->eyebrow }}</p>@endif
                        <h1 @if ($loop->first) id="hero-title" data-hero-title @endif class="display">
                            @foreach (preg_split('/\R/', trim($slide->title)) as $line)
                                <span class="line">{{ \App\Support\Text::heading($line) }}</span>
                            @endforeach
                        </h1>
                        @if ($slide->text)<p class="hero-lede" data-hero-fade>{{ $slide->text }}</p>@endif
                        @if ($slide->button_label || $slide->button2_label)
                            <div class="hero-ctas" data-hero-fade>
                                @if ($slide->button_label)
                                    <a href="{{ $slide->button_url }}" class="btn btn--gold">{{ $slide->button_label }}
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                                    </a>
                                @endif
                                @if ($slide->button2_label)<a href="{{ $slide->button2_url }}" class="btn btn--ghost-light">{{ $slide->button2_label }}</a>@endif
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
            @if ($slides->count() > 1)
                <div class="mt-7 flex items-center gap-1" data-hero-fade>
                    <button type="button" class="grid size-8 place-items-center rounded-full text-white/80 hover:bg-white/15 hover:text-white motion-reduce:hidden" aria-label="Pause the slides" data-hero-pause>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6 4h4v16H6zM14 4h4v16h-4z" data-icon-pause /><path d="M7 4v16l13-8z" class="hidden" data-icon-play /></svg>
                    </button>
                    @foreach ($slides as $slide)
                        <button type="button" class="group grid h-8 place-items-center px-1" aria-label="Slide {{ $loop->iteration }}" @if ($loop->first) aria-current="true" @endif data-hero-dot>
                            <span class="block h-1 w-6 rounded-full bg-white/35 transition-all group-hover:bg-white/70 group-aria-[current=true]:w-11 group-aria-[current=true]:bg-white"></span>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="finder" data-hero-fade>
            <h2>Find your books</h2>
            <p>Choose a syllabus and grade to see the full book list.</p>
            <form action="{{ route('books.index') }}" method="get">
                <div class="row">
                    <label>Syllabus
                        <select class="select" name="board">
                            @foreach ($catalog['boards'] as $board)
                                <option value="{{ $board }}">{{ \App\Support\Catalog::label('board', $board) }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label>Grade
                        <select class="select" name="class">
                            @foreach ($catalog['classes'] as $class)
                                <option value="{{ $class }}" @selected($class === '6')>{{ \App\Support\Catalog::classLabel($class) }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                <button type="submit" class="btn">Show books
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                </button>
            </form>
        </div>
    </div>

</section>
