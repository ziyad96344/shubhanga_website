@extends('account.layout', [
    'pageTitle' => 'Wishlist',
    'crumbs' => ['Wishlist' => null],
    'eyebrow' => count($books).' saved',
    'heading' => 'My <em>wishlist</em>',
])

@section('account')
    @if ($books->isEmpty())
        <div class="empty-state empty-state--left">
            <h2>Nothing saved yet</h2>
            <p>Tap the heart on any book to keep it here for later, for example next term's list.</p>
            <a href="{{ route('books.index') }}" class="btn">Browse books</a>
        </div>
    @else
        <div class="wishlist-grid">
            @foreach ($books as $book)
                <div class="wishlist-item">
                    <x-book-card :book="$book" />
                    <form method="post" action="{{ route('account.wishlist.toggle', $book['slug']) }}">
                        @csrf
                        <button type="submit" class="wishlist-remove">Remove</button>
                    </form>
                </div>
            @endforeach
        </div>
    @endif
@endsection
