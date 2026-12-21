@extends('admin.layouts.app')

@section('title', 'Reviews')
@section('crumb', 'Catalogue')
@section('heading')Customer <em>reviews</em>@endsection

@section('content')
    <div class="tabs">
        <a href="{{ route('admin.reviews.index') }}" class="tab {{ request('status') ? '' : 'is-active' }}">All <b>{{ $counts->sum() }}</b></a>
        @foreach (\App\Models\Review::STATUSES as $key => $label)
            <a href="{{ route('admin.reviews.index', ['status' => $key]) }}" class="tab {{ request('status') === $key ? 'is-active' : '' }}">{{ $label }} <b>{{ $counts[$key] ?? 0 }}</b></a>
        @endforeach
    </div>
    @forelse ($reviews as $review)
        <section class="card card-pad form">
            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 10px;">
                <p><strong>{{ $review->rating }} / 5</strong> by {{ $review->name }}@if ($review->source === 'cbse') <span class="badge badge--muted">CBSE page, no account</span>@endif on <a href="{{ route('books.show', $review->book->slug) }}" target="_blank" class="link">{{ $review->book->displayName() }}</a> <span class="muted">{{ $review->created_at->format('d M Y') }}</span></p>
                <span class="badge badge--{{ ['pending' => 'brand', 'approved' => 'ok'][$review->status] ?? 'muted' }}">{{ \App\Models\Review::STATUSES[$review->status] }}</span>
            </div>
            @if ($review->text)<p style="white-space: pre-line;">{{ $review->text }}</p>@endif
            <form method="post" action="{{ route('admin.reviews.update', $review) }}" class="form">
                @csrf @method('patch')
                <div class="field">
                    <label for="reply-{{ $review->id }}">Your reply</label>
                    <input id="reply-{{ $review->id }}" name="reply" value="{{ $review->reply }}" class="input" maxlength="1000" placeholder="Optional, shown under the review">
                </div>
                <div class="form-actions">
                    <button type="submit" name="status" value="approved" class="btn btn--sm">Show on website</button>
                    <button type="submit" name="status" value="hidden" class="btn btn--ghost btn--sm">Hide</button>
                </div>
            </form>
        </section>
    @empty
        <section class="card"><div class="empty"><h3>No reviews yet</h3><p>Customers can review a book once their order with it is delivered, and anyone can write one on the CBSE page.</p></div></section>
    @endforelse
    @include('admin.partials.pager', ['paginator' => $reviews])
@endsection
