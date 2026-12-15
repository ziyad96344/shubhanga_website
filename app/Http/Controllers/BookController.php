<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BookRedirect;
use App\Models\Category;
use App\Models\Review;
use App\Models\StockAlert;
use App\Support\Cart;
use App\Support\Catalog;
use App\Support\Razorpay;
use App\Support\Shipping;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class BookController extends Controller
{
    private const PER_PAGE = 12;

    private const SORTS = [
        'catalogue' => 'Catalogue order',
        'popular' => 'Most popular',
        'new' => 'Newest first',
        'price_asc' => 'Price: low to high',
        'price_desc' => 'Price: high to low',
    ];

    public function index(Request $request)
    {
        $filters = Catalog::filters();

        // Only accept values that exist, so the query string can't inject anything odd.
        $active = [];
        foreach (array_keys($filters) as $key) {
            $value = $request->query($key);
            if (is_string($value) && in_array($value, $filters[$key], true)) {
                $active[$key] = $value;
            }
        }

        $sort = array_key_exists($request->query('sort'), self::SORTS) ? $request->query('sort') : 'catalogue';
        $q = trim(mb_substr((string) $request->query('q', ''), 0, 80));

        // Old links used ?type=; map the two that have a section equivalent.
        if (! isset($active['section']) && in_array($request->query('type'), ['Pre-primary', 'Practice books'], true)) {
            $active['section'] = $request->query('type') === 'Pre-primary' ? 'Pre-primary' : 'CBSE High School';
        }

        $books = Catalog::books()->filter(function (array $book) use ($active, $q) {
            if ($q !== '' && ! Catalog::matches($book, $q)) {
                return false;
            }

            return Catalog::passes($book, $active);
        });

        $books = match ($sort) {
            'new' => $books->sortByDesc('new'),
            'price_asc' => $books->sortBy('price'),
            'price_desc' => $books->sortByDesc('price'),
            'popular' => $books->sortByDesc('sold'),
            default => $books, // the source site's board > section > grade order
        };

        $page = max(1, (int) $request->query('page', 1));
        $paginator = new LengthAwarePaginator(
            $books->forPage($page, self::PER_PAGE)->values(),
            $books->count(),
            self::PER_PAGE,
            $page,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('books.index', [
            'books' => $paginator,
            'filters' => Catalog::facets($active),
            'active' => $active,
            'sort' => $sort,
            'sorts' => self::SORTS,
            'q' => $q,
            // A list filtered by one category uses that category's own text and SEO fields.
            'category' => count($active) === 1 && $q === '' ? Category::info(array_key_first($active), reset($active)) : null,
        ]);
    }

    /** Quick matches for the header search box. */
    public function suggest(Request $request)
    {
        $q = trim(mb_substr((string) $request->query('q', ''), 0, 80));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        return response()->json(
            Catalog::books()
                ->filter(fn ($book) => Catalog::matches($book, $q))
                ->sortByDesc('sold')
                ->take(5)
                ->map(fn ($book) => [
                    'name' => $book['name'],
                    'meta' => $book['class_label'].', '.$book['board'],
                    'price' => $book['price'],
                    'image' => $book['image'],
                    'url' => route('books.show', $book['slug']),
                ])
                ->values()
        );
    }

    public function show(string $slug)
    {
        $book = Catalog::find($slug);

        // A book taken off the site (old catalogue) keeps its links working:
        // they move permanently to that grade's book list instead of a 404.
        if (! $book && $new = BookRedirect::currentSlug($slug)) {
            return redirect()->route('books.show', $new, 301);
        }
        if (! $book) {
            $hidden = \App\Models\Book::where('slug', $slug)->where('is_active', false)->first() ?? abort(404);

            return redirect()->route('books.index', $hidden->class ? ['class' => $hidden->class] : [], 301);
        }

        $all = Catalog::books();
        $row = $book['id'] ? Book::with('images')->find($book['id']) : null;
        // Books picked by hand come first; the rest of the shelf fills up to four.
        $picked = $all->whereIn('id', $book['related_ids'])->sortBy(fn ($b) => array_search($b['id'], $book['related_ids']));

        $related = $all
            ->where('slug', '!=', $book['slug'])
            ->whereNotIn('slug', $picked->pluck('slug'))
            ->filter(fn ($other) => array_intersect($other['boards'], $book['boards']))
            ->sortByDesc(fn ($other) => ($other['class'] === $book['class'] ? 4 : 0) + ($other['section'] === $book['section'] ? 2 : 0) + ($other['series'] === $book['series'] ? 1 : 0) - ($other['cover_pending'] ? 3 : 0))
            ->take(4);
        $related = $picked->concat($related)->take(max(4, $picked->count()))->values();

        $user = auth()->user();

        return view('books.show', [
            'book' => $book,
            'related' => $related,
            'photos' => $row ? $row->images->pluck('path') : collect(),
            'inside' => $all->whereIn('id', $book['bundle_ids'])->values(),
            'reviews' => $row ? $row->reviewList()->where('status', 'approved')->latest()->take(20)->get() : collect(),
            'canReview' => $row && Review::allowedFor($user, $slug),
            'myReview' => $row && $user ? Review::where('book_id', $row->id)->where('user_id', $user->id)->first() : null,
        ]);
    }

    /** A review from someone whose order with this book was delivered. It shows once the store approves it. */
    public function review(Request $request, string $slug)
    {
        $book = Book::active()->where('slug', $slug)->firstOrFail();
        abort_unless(Review::allowedFor($request->user(), $slug), 403, 'Only customers who received this book can review it.');

        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'text' => ['nullable', 'string', 'max:2000'],
        ], ['rating.required' => 'Choose how many stars.']);

        // Changing a review sends it back to the store for another look.
        Review::updateOrCreate(['book_id' => $book->id, 'user_id' => $request->user()->id], $data + ['name' => $request->user()->name, 'status' => 'pending', 'reply' => null]);

        return redirect()->to(route('books.show', $slug).'#reviews')->with('status', 'Thank you. Your review shows here once our team has read it.');
    }

    /** "Email me when it is back" on a sold out book. */
    public function notify(Request $request, string $slug)
    {
        $book = Book::active()->where('slug', $slug)->firstOrFail();
        $email = strtolower($request->validate(['email' => ['required', 'email', 'max:160']], ['email.*' => 'Enter a valid email address.'])['email']);

        StockAlert::updateOrCreate(['book_id' => $book->id, 'email' => $email], ['notified_at' => null]);

        return back()->with('status', 'We will email you when this book is back in stock.');
    }

    /** Delivery charge for a PIN code, asked from a book page. */
    public function deliveryCheck(Request $request)
    {
        $pincode = (string) $request->query('pincode');
        if (! preg_match('/^[1-9]\d{5}$/', $pincode)) {
            return response()->json(['ok' => false, 'message' => 'Enter a 6-digit PIN code.']);
        }
        $book = Catalog::find((string) $request->query('slug'));
        $state = Shipping::stateOf($pincode);
        $online = Shipping::quote($book['price'] ?? 1, 'online', $book['weight'] ?? 0, $state, $pincode);
        $cod = Shipping::quote($book['price'] ?? 1, 'cod', $book['weight'] ?? 0, $state, $pincode);
        if (! $online['ok']) {
            return response()->json(['ok' => false, 'message' => 'We do not deliver to '.$pincode.' yet.']);
        }

        $charge = fn (int $fee) => $fee ? '₹'.number_format($fee) : 'free';
        $parts = [];
        if (Razorpay::enabled()) {
            $parts[] = 'Delivery for this book is '.$charge($online['fee']).' when you pay online.';
        }
        if (Cart::codEnabled()) {
            $parts[] = $cod['ok'] ? 'With cash on delivery it is '.$charge($cod['fee']).'.' : $cod['message'];
        }

        return response()->json(['ok' => true, 'message' => 'We deliver to '.$pincode.'. '.implode(' ', $parts)]);
    }
}
