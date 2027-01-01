<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Content;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Review;
use App\Support\Cart;
use App\Support\FieldRules;
use App\Support\PaymentTest;
use App\Support\Razorpay;
use App\Support\Shipping;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The CBSE ad landing page (cbse.shubhanga.co.in): the Smart Scores Class 10
 * books, one at a time or as the full set, with a short checkout. Orders go
 * into the same store as the main site.
 */
class CbseController extends Controller
{
    /** Session key for the page's own cart: slug => quantity. Kept apart from the main site's cart. */
    private const CART = 'cbse_cart';

    /** The class the page sells. */
    public const GRADE = '10';

    /** The checkout's name for "all the books on the page, one of each". */
    public const SET = 'class-10-full-set';

    /** Word in the subject => cover sent for the ads (public/images/cbse/class10). */
    private const COVERS = [
        'English' => 'english', 'Math' => 'mathematics', 'Physics' => 'science-part-1',
        'Biology' => 'biology', 'Social' => 'social-science', 'Hindi' => 'hindi',
    ];

    /** Short names for the cards, in the same words as the ads. */
    private const NAMES = [
        'English' => 'English (Language and Literature)', 'Math' => 'Mathematics', 'Physics' => 'Science Part 1',
        'Biology' => 'Biology (Science Part 2)', 'Social' => 'Social Science', 'Hindi' => 'Hindi (Sparsh)',
    ];

    public function show(): View
    {
        $books = $this->books();
        $set = $this->set($books);

        return view('cbse.landing', [
            'books' => $books,
            'set' => $set,
            'cart' => $this->cartLines($books, $set),
            'reviews' => $this->reviews($books),
            'offer' => $this->offer(),
            'online' => Razorpay::enabled(),
            'states' => CheckoutController::STATES,
            'stories' => Content::list('testimonial'),
            'whatsapp' => $this->whatsapp(),
        ]);
    }

    /**
     * A page for one book, or the set: its photos (for the set, all the
     * books together first, then each one), price, Buy now and Add to cart,
     * what is inside, and its reviews.
     */
    public function book(string $slug): View
    {
        $books = $this->books();
        $set = $this->set($books);
        $isSet = $slug === self::SET;
        $item = $isSet ? $set : $books->firstWhere('slug', $slug);
        abort_unless($item, 404);

        if ($isSet) {
            $photos = [['src' => $set['image'], 'alt' => 'All '.$set['count'].' Smart Scores CBSE Class 10 books together']];
            foreach ($books as $b) {
                $photos[] = ['src' => $b['image'], 'alt' => $b['name'].', Smart Scores CBSE Class 10', 'caption' => $b['name']];
            }
        } else {
            $photos = [['src' => $item['image'], 'alt' => $item['name'].', Smart Scores CBSE Class 10']];
            foreach (Book::find($item['id'])?->images ?? [] as $image) {
                $photos[] = ['src' => $image->path, 'alt' => $item['name'].', inside pages'];
            }
        }
        $pct = $set && $set['mrp'] ? (int) round(100 - $set['price'] / $set['mrp'] * 100) : 0;

        return view('cbse.book', [
            'item' => $item,
            'isSet' => $isSet,
            'photos' => $photos,
            'books' => $books,
            'set' => $set,
            'others' => $books->where('slug', '!=', $slug)->values(),
            'reviews' => $this->reviews($isSet ? $books : collect([$item])),
            'reviewBook' => $isSet ? 0 : $item['id'],
            'cart' => $this->cartLines($books, $set),
            'offer' => $this->offer(),
            'online' => Razorpay::enabled(),
            'states' => CheckoutController::STATES,
            'home' => $this->home(),
            'pct' => $pct,
            'wa' => 'https://wa.me/'.$this->whatsapp().'?text='.rawurlencode('Hi, I want to order '.($isSet ? 'the complete Smart Scores CBSE Class 10 set' : 'Smart Scores CBSE Class 10 '.$item['name']).'.'),
        ]);
    }

    /**
     * Checkout for one book, or the set, on its own page. Phones open this
     * instead of the popup, which cannot scroll well on a small screen. Same
     * form, same quote and order routes, so the flow is the same.
     */
    public function checkout(Request $request, string $slug): View|RedirectResponse
    {
        $books = $this->books();
        $set = $this->set($books);
        // "cart" opens what is in the cart; any other slug is that one book, or the set.
        $items = $slug === 'cart' ? $this->cartItems($books, $set) : [$slug => 1];
        $test = $slug === PaymentTest::SLUG ? PaymentTest::row() : null;
        $book = $slug === 'cart' ? null : ($slug === self::SET ? $set : $test ?? $books->firstWhere('slug', $slug));
        if ($slug === 'cart' && ! $items) {
            return redirect()->to($this->home().'#books');
        }
        abort_unless($items && ($slug === 'cart' || $book), 404);

        return view('cbse.checkout', [
            'book' => $book,
            'items' => $items,
            'all' => $books->concat([$set, $test])->filter()->values(),
            'offer' => $this->offer(),
            'online' => Razorpay::enabled(),
            'states' => CheckoutController::STATES,
            'code' => strtoupper(substr(trim((string) $request->query('code')), 0, 40)),
            'home' => $this->home(),
        ]);
    }

    /** Track an order, in the CBSE page's look. Same lookup as the main site's Track order. */
    public function trackForm(): View
    {
        return view('cbse.track', ['order' => null, 'home' => $this->home(), 'whatsapp' => $this->whatsapp()]);
    }

    /** Finds the order by its number and the mobile number it was placed with. */
    public function track(Request $request)
    {
        $request->merge(['number' => strtoupper(preg_replace('/\s+/', '', (string) $request->input('number')))]);
        FieldRules::tidy($request, ['phone' => 'phone']);

        $data = $request->validate([
            'number' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9-]+$/'],
            'phone' => ['required', ...FieldRules::for('phone')],
        ], [
            'required' => 'Please fill in this field.',
            'number.regex' => 'Enter the order number from your email, like SP-26-95DCFF.',
        ] + FieldRules::messages(['phone' => 'phone']));

        $order = Order::with('items')->where('number', $data['number'])->where('phone', $data['phone'])->first();
        if (! $order) {
            return back()->withInput()->withErrors(['number' => 'We could not find an order with this number and mobile number. Check both and try again.']);
        }

        return view('cbse.track', ['order' => $order, 'home' => $this->home(), 'whatsapp' => $this->whatsapp()]);
    }

    private function whatsapp(): string
    {
        return preg_replace('/\D/', '', (string) config('site.contact.phones.1.number'));
    }

    /**
     * The page's cart: add a book, change its quantity, or take it out
     * (quantity 0). Answers with the cart as it now stands.
     */
    public function cart(Request $request): JsonResponse
    {
        $books = $this->books();
        $set = $this->set($books);
        $data = $request->validate([
            'slug' => ['required', 'string', 'in:'.$this->sellable($books, $set)->implode(',')],
            'qty' => ['required', 'integer', 'min:0', 'max:'.Cart::MAX_QTY],
            'add' => ['sometimes', 'boolean'],
        ]);

        $cart = $this->cartItems($books, $set);
        $stock = $this->sellable($books, $set, true)[$data['slug']];
        $qty = $request->boolean('add') ? ($cart[$data['slug']] ?? 0) + max(1, $data['qty']) : $data['qty'];
        $qty = min($qty, $stock, Cart::MAX_QTY);
        if ($qty > 0) {
            $cart[$data['slug']] = $qty;
        } else {
            unset($cart[$data['slug']]);
        }
        session([self::CART => $cart]);

        return response()->json(['ok' => true, 'lines' => $this->cartLines($books, $set)]);
    }

    /**
     * A review written on the page. No account is needed: a name, the book
     * and a few words. Admin > Reviews approves it before anyone sees it.
     */
    public function review(Request $request): RedirectResponse
    {
        // A field people cannot see: anything typed in it came from a bot.
        if (filled($request->input('website'))) {
            return redirect()->to($this->back().'#reviews')->with('review_sent', true);
        }

        FieldRules::tidy($request, ['review_name' => 'name']);
        $request->merge(['review_text' => trim(preg_replace("/[ \t]+/", ' ', (string) $request->input('review_text')))]);
        $books = $this->books();

        $data = $request->validateWithBag('review', [
            'review_book' => ['required', 'integer', 'in:'.$books->pluck('id')->implode(',')],
            'review_rating' => ['required', 'integer', 'between:1,5'],
            'review_name' => ['required', ...FieldRules::for('name')],
            'review_text' => ['required', 'string', 'min:15', 'max:1000', 'regex:/\p{L}{2}/u'],
        ], [
            'review_book.*' => 'Please choose the book you used.',
            'review_rating.*' => 'Please pick a star rating.',
            'review_name.required' => 'Please enter your name.',
            'review_text.required' => 'Please write a few words about the book.',
            'review_text.min' => 'Please write a little more (at least 15 characters).',
            'review_text.max' => 'Please keep it under 1000 characters.',
            'review_text.regex' => 'Please write your review in words.',
        ] + FieldRules::messages(['review_name' => 'name']));

        Review::create([
            'book_id' => $data['review_book'],
            'name' => $data['review_name'],
            'rating' => $data['review_rating'],
            'text' => $data['review_text'],
            'status' => 'pending',
            'source' => 'cbse',
            'ip' => $request->ip(),
        ]);

        return redirect()->to($this->back().'#reviews')->with('review_sent', true);
    }

    /**
     * Approved reviews of the page's books: the newest ones, the average,
     * and how many gave each number of stars.
     *
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $books
     */
    private function reviews($books): array
    {
        $names = $books->pluck('name', 'id');
        $shown = Review::whereIn('book_id', $names->keys())->where('status', 'approved');
        $count = (clone $shown)->count();
        $stars = (clone $shown)->selectRaw('rating, COUNT(*) as c')->groupBy('rating')->pluck('c', 'rating');

        return [
            'count' => $count,
            'average' => $count ? round((float) (clone $shown)->avg('rating'), 1) : 0,
            'stars' => collect([5, 4, 3, 2, 1])->mapWithKeys(fn ($n) => [$n => (int) ($stars[$n] ?? 0)])->all(),
            'list' => (clone $shown)->latest()->take(12)->get()->map(fn (Review $r) => [
                'name' => $r->name,
                'rating' => (int) $r->rating,
                'text' => $r->text,
                'reply' => $r->reply,
                'book' => $names[$r->book_id] ?? '',
                'date' => $r->created_at->format('j M Y'),
                'verified' => $r->source === 'account',
            ]),
        ];
    }

    /**
     * What may be bought here, slug => in stock: each book and the set.
     *
     * @return \Illuminate\Support\Collection<string, int>|\Illuminate\Support\Collection<int, string>
     */
    private function sellable(\Illuminate\Support\Collection $books, ?array $set, bool $withStock = false)
    {
        $all = $books->concat([$set])->filter()->mapWithKeys(fn ($b) => [$b['slug'] => (int) $b['stock']]);

        return $withStock ? $all : $all->keys();
    }

    /** Rules for the books being bought: items[slug] => quantity. */
    private function itemRules(): array
    {
        $books = $this->books();
        $slugs = $this->sellable($books, $this->set($books))->concat(PaymentTest::open() ? [PaymentTest::SLUG] : [])->implode(',');

        return [
            'items' => ['required', 'array', 'min:1', 'max:10', function (string $attribute, mixed $value, \Closure $fail) use ($slugs) {
                if (array_diff(array_keys((array) $value), explode(',', $slugs))) {
                    $fail('One of these books is no longer on sale. Please go back and pick again.');
                }
            }],
            'items.*' => ['integer', 'min:1', 'max:'.Cart::MAX_QTY],
        ];
    }

    /**
     * The cart, slug => quantity, keeping only what is still on sale and in stock.
     *
     * @return array<string, int>
     */
    private function cartItems(\Illuminate\Support\Collection $books, ?array $set): array
    {
        $stock = $this->sellable($books, $set, true);
        $items = [];
        foreach ((array) session(self::CART, []) as $slug => $qty) {
            if (($stock[$slug] ?? 0) > 0) {
                $items[$slug] = min((int) $qty, $stock[$slug], Cart::MAX_QTY);
            }
        }

        return array_filter($items);
    }

    /** The cart with each line's name, picture and price, for the page. */
    private function cartLines(\Illuminate\Support\Collection $books, ?array $set): array
    {
        $all = $books->concat([$set])->filter()->keyBy('slug');
        $lines = [];
        foreach ($this->cartItems($books, $set) as $slug => $qty) {
            $b = $all[$slug];
            $lines[] = ['slug' => $slug, 'qty' => $qty, 'name' => $b['name'], 'price' => $b['price'], 'mrp' => $b['mrp'], 'image' => $b['image'], 'stock' => (int) $b['stock']];
        }

        return $lines;
    }

    /** The page the review form was sent from (the landing page or a book page), without its #part. */
    private function back(): string
    {
        $previous = strtok(url()->previous(), '#');

        return parse_url($previous, PHP_URL_HOST) === request()->getHost() ? $previous : $this->home();
    }

    /** The landing page on whichever host the visitor is using. */
    private function home(): string
    {
        $domain = config('site.cbse.domain');

        return $domain && request()->getHost() === $domain ? route('cbse.home') : route('cbse.landing');
    }

    /**
     * The Smart Scores CBSE Class 10 books on sale, with the ad covers and names.
     *
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function books()
    {
        return Book::active()
            ->whereJsonContains('boards', 'CBSE')
            ->where('class', self::GRADE)
            ->where('series', 'Smart Scores')
            ->whereNull('bundle')
            ->orderBy('sort_order')->orderBy('id')
            ->get()
            ->map(function (Book $book) {
                $row = $book->toCatalogArray();
                $row['class_label'] = 'Class '.$book->class;
                $row['name'] = $book->subject ?: $book->title;
                foreach (self::COVERS as $word => $file) {
                    if (stripos((string) $book->subject, $word) !== false) {
                        $row['image'] = asset('images/cbse/class10/'.$file.'.webp');
                        $row['cover_pending'] = false;
                        $row['name'] = self::NAMES[$word];
                        break;
                    }
                }

                return $row;
            });
    }

    /**
     * One of each book, sold together as a combo. This is a real `bundle`
     * book with its own price (20% off the total MRP, a better deal than
     * the single books at 15%), so the checkout charges exactly the price
     * shown here. Its stock is the scarcest book in it. Null while the
     * bundle is missing or any book in it is out of stock, so the set is
     * never sold short.
     *
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $books
     */
    private function set($books): ?array
    {
        if ($books->count() < 2 || $books->contains(fn ($b) => $b['stock'] < 1)) {
            return null;
        }

        $bundle = Book::active()->whereNotNull('bundle')->where('slug', self::SET)->first();
        if (! $bundle || $bundle->available() < 1) {
            return null;
        }

        return [
            'slug' => self::SET,
            'series' => 'Smart Scores',
            'title' => 'Smart Scores',
            'subject' => 'Complete Class 10 set',
            'name' => 'Complete Class 10 set ('.$books->count().' books)',
            'class_label' => 'Class '.self::GRADE,
            'price' => $bundle->currentPrice(),
            'mrp' => (int) $bundle->mrp,
            'stock' => $bundle->available(),
            'image' => asset('images/cbse/class10/full-set.webp'),
            'count' => $books->count(),
        ];
    }

    /**
     * What the checkout script needs about each book, keyed by slug.
     *
     * @param  iterable<array<string, mixed>>  $books
     */
    public static function checkoutJson(iterable $books): string
    {
        return json_encode(collect($books)->filter()->mapWithKeys(fn ($b) => [$b['slug'] => [
            'name' => $b['name'],
            'meta' => $b['series'].' · '.$b['class_label'],
            'price' => $b['price'],
            'mrp' => $b['mrp'],
            'image' => $b['image'],
            'stock' => $b['stock'],
        ]]), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
    }

    /**
     * The coupon picked in Admin > Settings, while it can still be used.
     * Null hides the offer in the banner and at checkout.
     */
    private function offer(): ?array
    {
        [$coupon, $problem] = self::offerCoupon();
        if ($problem) {
            return null;
        }

        return [
            'code' => $coupon->code,
            'headline' => $coupon->type === 'percent' ? $coupon->value.'% OFF' : '₹'.number_format($coupon->value).' OFF',
            'label' => $coupon->label(),
            'min' => (int) $coupon->min_cart_value,
            'ends' => $coupon->expires_at?->format('j F'),
        ];
    }

    /**
     * The coupon named in Admin > Settings and, when the page cannot show
     * it, why not. Admin > Settings prints the reason beside the field.
     *
     * @return array{0: ?Coupon, 1: ?string}
     */
    public static function offerCoupon(): array
    {
        $code = strtoupper(trim((string) config('site.cbse.coupon')));
        if ($code === '') {
            return [null, 'No coupon chosen: the page shows no offer.'];
        }
        $coupon = Coupon::where('code', $code)->first();

        return [$coupon, match (true) {
            ! $coupon => 'There is no coupon '.$code.' under Coupons. Create it there with this exact code.',
            ! $coupon->is_active => $code.' is switched off under Coupons.',
            $coupon->value <= 0 => $code.' takes nothing off. Give it a percentage or amount.',
            $coupon->starts_at && $coupon->starts_at->isFuture() => $code.' starts on '.$coupon->starts_at->format('j F').'.',
            $coupon->expires_at && $coupon->expires_at->copy()->endOfDay()->isPast() => $code.' has expired.',
            $coupon->max_uses && $coupon->used_count >= $coupon->max_uses => $code.' has been fully used.',
            default => null,
        }];
    }

    /**
     * Prices the popup: the one book, the coupon typed in and, once the
     * address is known, delivery. It fills the visit's cart exactly as the
     * order will, so the total shown is the total charged.
     */
    public function quote(Request $request): JsonResponse
    {
        $data = $request->validate([
            ...$this->itemRules(),
            'code' => ['nullable', 'string', 'max:40'],
            'state' => ['nullable', 'string', 'max:40'],
            'pincode' => ['nullable', 'string', 'max:6'],
        ]);

        $couponError = $this->fillCart($data['items'], $data['code'] ?? null);
        $cart = Cart::summary();
        if (! $cart['items']) {
            return response()->json(['ok' => false, 'message' => 'This book is no longer available.'], 422);
        }

        $state = in_array($data['state'] ?? null, CheckoutController::STATES, true) ? $data['state'] : null;
        $pincode = preg_match('/^[1-9]\d{5}$/', (string) ($data['pincode'] ?? '')) ? $data['pincode'] : null;
        $shipping = null;
        $shippingText = 'Add your state and PIN code';
        $deliverable = true;
        if ($state && $pincode) {
            $quote = Shipping::quote($cart['subtotal'], $this->method(), $cart['weight'], $state, $pincode, $cart['free_shipping']);
            $deliverable = $quote['ok'];
            $shipping = $quote['ok'] ? $quote['fee'] : null;
            $shippingText = $quote['ok'] ? ($quote['fee'] ? '₹'.number_format($quote['fee']) : 'Free') : ($quote['message'] ?? 'We do not deliver here yet.');
        }

        $total = max(0, $cart['subtotal'] - $cart['discount']) + (int) $shipping;

        return response()->json([
            'ok' => true,
            'subtotal' => $cart['subtotal'],
            'discount' => $cart['discount'],
            'coupon' => $cart['coupon']['code'] ?? null,
            'coupon_message' => $couponError ?? ($cart['coupon'] ? $cart['coupon']['code'].' applied: '.$cart['coupon']['label'].'.' : null),
            'coupon_ok' => ! $couponError,
            'shipping' => $shipping,
            'shipping_text' => $shippingText,
            'deliverable' => $deliverable,
            'total' => $total,
        ]);
    }

    /**
     * Places the order through the store's own checkout, so stock, coupons,
     * the customer account, admin alerts, emails and Razorpay all work as on
     * the main site. Online payment opens Razorpay next.
     */
    public function order(Request $request)
    {
        // Tidy what people type, the same way the page does, before checking it.
        $phone = preg_replace('/\D/', '', (string) $request->input('phone'));
        $request->merge([
            'name' => trim(preg_replace('/\s+/', ' ', (string) $request->input('name'))),
            'city' => trim(preg_replace('/\s+/', ' ', (string) $request->input('city'))),
            'address' => trim((string) $request->input('address')),
            'phone' => preg_match('/^(91|0)\d{10}$/', $phone) ? substr($phone, -10) : $phone,
            'pincode' => trim((string) $request->input('pincode')),
        ]);

        $request->validate([
            ...$this->itemRules(),
            'coupon_code' => ['nullable', 'string', 'max:40'],
            'name' => ['required', 'string', 'min:2', 'max:120', "regex:/^\\p{L}[\\p{L} .'-]*$/u"],
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/', 'not_regex:/^(\d)\1{9}$/'],
            'email' => ['required', 'email:rfc', 'max:160', 'regex:/\.[a-z]{2,}$/i'],
            'address' => ['required', 'string', 'min:10', 'max:200', 'regex:/\p{L}/u'],
            'city' => ['required', 'string', 'min:2', 'max:80', "regex:/^\\p{L}[\\p{L} .'-]*$/u"],
            'state' => ['required', 'in:'.implode(',', CheckoutController::STATES)],
            'pincode' => ['required', 'regex:/^[1-9]\d{5}$/'],
        ], [
            'name.required' => 'Please enter your name.',
            'name.min' => 'Name is too short.',
            'name.regex' => 'Use letters only, without numbers or symbols.',
            'phone.required' => 'Please enter your mobile number.',
            'phone.regex' => 'Enter a 10 digit mobile number starting with 6, 7, 8 or 9.',
            'phone.not_regex' => 'Enter a real mobile number.',
            'email.required' => 'Please enter your email. We send the order details there.',
            'email.email' => 'Enter a valid email, like name@gmail.com.',
            'email.regex' => 'Enter a valid email, like name@gmail.com.',
            'address.required' => 'Please enter the delivery address.',
            'address.min' => 'Add more detail: house number, street and area.',
            'address.regex' => 'Add the street or area name.',
            'city.required' => 'Please enter your city.',
            'city.*' => 'Enter a valid city name.',
            'state.*' => 'Please choose your state.',
            'pincode.*' => 'Enter a 6 digit PIN code.',
        ]);

        $couponError = $this->fillCart($request->input('items'), $request->input('coupon_code'));
        if ($couponError) {
            return back()->withInput()->withErrors(['coupon_code' => $couponError]);
        }

        $request->merge([
            'address_line1' => $request->input('address'),
            'payment_method' => $this->method(),
        ]);

        $response = app(CheckoutController::class)->store($request);
        // The store empties its cart once the order is saved; the page's cart goes with it.
        if (! Cart::raw()) {
            session()->forget(self::CART);
        }

        return $response;
    }

    /** Razorpay when its keys are set; cash on delivery only while they are not. */
    private function method(): string
    {
        return Razorpay::enabled() ? 'online' : 'cod';
    }

    /**
     * Makes this visit's store cart hold just the books being bought here
     * (the set counts as one of each), with only the coupon typed in (no
     * automatic offers), and returns why a code failed.
     *
     * @param  array<string, int>  $items  slug => quantity
     */
    private function fillCart(array $items, ?string $code): ?string
    {
        Cart::clear();
        // The set is its own bundle line, charged at the set price; single
        // books are their own lines. Both go into the cart as they are.
        $wanted = [];
        foreach ($items as $slug => $qty) {
            $wanted[$slug] = min(Cart::MAX_QTY, ($wanted[$slug] ?? 0) + (int) $qty);
        }
        foreach ($wanted as $slug => $qty) {
            Cart::set($slug, $qty);
        }
        session()->forget('coupon');
        session(['no_offers' => true]);

        $code = strtoupper(trim((string) $code));
        if ($code === '') {
            return null;
        }

        $cart = Cart::summary();
        [$coupon, $error] = Coupon::check($code, $cart['subtotal'], $cart['items']);
        if (! $coupon) {
            return $error ?? 'This coupon code is not valid.';
        }
        session(['coupon' => $coupon->code]);
        session()->forget('no_offers');

        return null;
    }
}
