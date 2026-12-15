{{-- Reviews by customers who received the book. Expects $book, $reviews, $canReview, $myReview. --}}
<section class="section" id="reviews">
    <div class="wrap grid gap-10 lg:grid-cols-[1.4fr_1fr]">
        <div class="grid content-start gap-6">
            <h2 class="font-display text-4xl">Customer reviews</h2>
            @if ($book['reviews'] > 0)
                <p class="flex items-center gap-3"><x-stars :rating="$book['rating']" size="20" /> <strong>{{ $book['rating'] }}</strong> <span class="text-ink/60">from {{ $book['reviews'] }} {{ Str::plural('review', $book['reviews']) }}</span></p>
            @endif
            @forelse ($reviews as $review)
                <article class="grid gap-2 border-t border-ink/10 pt-5">
                    <p class="flex flex-wrap items-center gap-3"><x-stars :rating="$review->rating" /> <strong>{{ $review->name }}</strong> <span class="text-sm text-ink/60">{{ $review->created_at->format('j F Y') }}</span></p>
                    @if ($review->text)<p class="whitespace-pre-line text-ink/80">{{ $review->text }}</p>@endif
                    @if ($review->reply)<p class="rounded-xl bg-cream p-4 text-sm"><strong>{{ config('site.full_name') }}:</strong> {{ $review->reply }}</p>@endif
                </article>
            @empty
                <p class="text-ink/70">No reviews yet. Customers can write one after their order is delivered.</p>
            @endforelse
        </div>
        @if ($canReview)
            <form method="post" action="{{ route('books.review', $book['slug']) }}" class="grid content-start gap-5 rounded-2xl bg-cream p-6">
                @csrf
                <h3 class="font-display text-2xl">{{ $myReview ? 'Change your review' : 'Write a review' }}</h3>
                @if ($myReview?->status === 'pending')<p class="text-sm text-ink/70">Your review is with our team.</p>@endif
                <div class="field {{ $errors->has('rating') ? 'has-error' : '' }}">
                    <label for="r-rating">Stars</label>
                    <select id="r-rating" name="rating" class="select" required>
                        <option value="">Choose</option>
                        @foreach ([5 => 'Excellent', 4 => 'Good', 3 => 'Okay', 2 => 'Poor', 1 => 'Bad'] as $n => $word)
                            <option value="{{ $n }}" @selected((int) old('rating', $myReview?->rating) === $n)>{{ $n }}: {{ $word }}</option>
                        @endforeach
                    </select>
                    @error('rating')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field">
                    <label for="r-text">Your review</label>
                    <textarea id="r-text" name="text" rows="4" maxlength="2000" class="field-input">{{ old('text', $myReview?->text) }}</textarea>
                </div>
                <button type="submit" class="btn">Send review</button>
            </form>
        @endif
    </div>
</section>
