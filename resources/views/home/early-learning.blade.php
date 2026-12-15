@php($books = \App\Support\Catalog::books()->where('section', 'Pre-primary')->where('type', 'Pre-primary')->unique('series')->take(4))

<section class="section early section--waves" aria-labelledby="early-title">
    <div class="wrap">
        <div class="section-head section-head--split">
            <div style="display: grid; gap: 22px; justify-items: start">
                <p class="eyebrow">{{ config('home.early.eyebrow') }}</p>
                <h2 id="early-title" data-split>{{ \App\Support\Text::heading(config('home.early.title')) }}</h2>
                <p>{{ config('home.early.text') }}</p>
            </div>
            <a href="{{ route('books.index', ['section' => 'Pre-primary']) }}" class="btn btn--ghost">See all early learning</a>
        </div>
        <div class="book-grid" data-reveal-cards>
            @foreach ($books as $book)
                <x-book-card :book="$book" />
            @endforeach
        </div>
    </div>
</section>
