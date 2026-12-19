<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Content;
use App\Models\Coupon;
use App\Models\Order;
use App\Support\Cart;
use App\Support\FieldRules;
use App\Support\Razorpay;
use App\Support\Shipping;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * The CBSE ad landing page (cbse.shubhanga.co.in): the Smart Scores Class 10
 * books, one at a time or as the full set, with a short checkout. Orders go
 * into the same store as the main site.
 */
class CbseController extends Controller
{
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

        return view('cbse.landing', [
            'books' => $books,
            'set' => $this->set($books),
            'offer' => $this->offer(),
            'online' => Razorpay::enabled(),
            'states' => CheckoutController::STATES,
            'stories' => Content::list('testimonial'),
            'whatsapp' => $this->whatsapp(),
        ]);
    }

    /**
     * Checkout for one book, or the set, on its own page. Phones open this
     * instead of the popup, which cannot scroll well on a small screen. Same
     * form, same quote and order routes, so the flow is the same.
     */
    public function checkout(Request $request, string $slug): View
    {
        $books = $this->books();
        $book = $slug === self::SET ? $this->set($books) : $books->firstWhere('slug', $slug);
        abort_unless($book, 404);

        return view('cbse.checkout', [
            'book' => $book,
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
     * One of each book, sold together. Null while any book is missing or
     * out of stock, so the set is never sold short.
     *
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $books
     */
    private function set($books): ?array
    {
        if ($books->count() < 2 || $books->contains(fn ($b) => $b['stock'] < 1)) {
            return null;
        }

        return [
            'slug' => self::SET,
            'series' => 'Smart Scores',
            'title' => 'Smart Scores',
            'subject' => 'Complete Class 10 set',
            'name' => 'Complete Class 10 set ('.$books->count().' books)',
            'class_label' => 'Class '.self::GRADE,
            'price' => $books->sum('price'),
            'mrp' => $books->sum('mrp'),
            'stock' => $books->min('stock'),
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
            'slug' => ['required', 'string', 'max:200'],
            'qty' => ['required', 'integer', 'min:1', 'max:'.Cart::MAX_QTY],
            'code' => ['nullable', 'string', 'max:40'],
            'state' => ['nullable', 'string', 'max:40'],
            'pincode' => ['nullable', 'string', 'max:6'],
        ]);

        $couponError = $this->fillCart($data['slug'], $data['qty'], $data['code'] ?? null);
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
            'qty' => $cart['items'][0]['qty'],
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
            'slug' => ['required', 'string', 'max:200'],
            'qty' => ['required', 'integer', 'min:1', 'max:'.Cart::MAX_QTY],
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

        $couponError = $this->fillCart($request->input('slug'), (int) $request->input('qty'), $request->input('coupon_code'));
        if ($couponError) {
            return back()->withInput()->withErrors(['coupon_code' => $couponError]);
        }

        $request->merge([
            'address_line1' => $request->input('address'),
            'payment_method' => $this->method(),
        ]);

        return app(CheckoutController::class)->store($request);
    }

    /** Razorpay when its keys are set; cash on delivery only while they are not. */
    private function method(): string
    {
        return Razorpay::enabled() ? 'online' : 'cod';
    }

    /**
     * Makes this visit's cart hold just the one book, with only the coupon
     * typed in (no automatic offers), and returns why a code failed.
     */
    private function fillCart(string $slug, int $qty, ?string $code): ?string
    {
        Cart::clear();
        if ($slug === self::SET) {
            foreach ($this->books() as $book) {
                Cart::set($book['slug'], $qty);
            }
        } else {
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
