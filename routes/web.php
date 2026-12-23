<?php

use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Account\AuthController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CbseController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\CourierWebhookController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\RazorpayWebhookController;
use App\Models\Content;
use Illuminate\Support\Facades\Route;

// cbse.shubhanga.co.in opens the CBSE landing page at its root. It runs the
// same app, so checkout, orders and payment work there as on the main site.
if ($cbseDomain = config('site.cbse.domain')) {
    Route::domain($cbseDomain)->group(function () {
        Route::get('/', [CbseController::class, 'show'])->name('cbse.home');
    });
}

Route::view('/', 'home')->name('home');

// CBSE ad landing page, also at the root of cbse.shubhanga.co.in (above).
Route::get('/cbse', [CbseController::class, 'show'])->name('cbse.landing');
Route::get('/cbse/books/{slug}', [CbseController::class, 'book'])->name('cbse.book');
Route::get('/cbse/track', [CbseController::class, 'trackForm'])->name('cbse.track');
Route::post('/cbse/track', [CbseController::class, 'track'])->middleware('throttle:10,1')->name('cbse.track.submit');
Route::get('/cbse/checkout/{slug}', [CbseController::class, 'checkout'])->name('cbse.checkout');
Route::post('/cbse/quote', [CbseController::class, 'quote'])->middleware('throttle:120,1')->name('cbse.quote');
Route::post('/cbse/order', [CbseController::class, 'order'])->middleware('throttle:10,1')->name('cbse.order');
Route::post('/cbse/cart', [CbseController::class, 'cart'])->middleware('throttle:120,1')->name('cbse.cart');
Route::post('/cbse/review', [CbseController::class, 'review'])->middleware('throttle:cbse-review')->name('cbse.review');

// Catalogue
Route::get('/books', [BookController::class, 'index'])->name('books.index');
Route::post('/books/{slug}/review', [BookController::class, 'review'])->middleware(['auth', 'throttle:10,1'])->name('books.review');
Route::post('/books/{slug}/notify', [BookController::class, 'notify'])->middleware('throttle:10,1')->name('books.notify');
Route::get('/delivery-check', [BookController::class, 'deliveryCheck'])->middleware('throttle:60,1')->name('delivery.check');
Route::get('/books/suggest', [BookController::class, 'suggest'])->name('books.suggest');
Route::get('/books/{slug}', [BookController::class, 'show'])->name('books.show');

// Cart (session based; JSON for the drawer, redirects for no-JS forms)
Route::get('/cart', [CartController::class, 'show'])->name('cart.show');
Route::get('/cart/summary', [CartController::class, 'summary'])->name('cart.summary');
Route::post('/cart/items', [CartController::class, 'add'])->name('cart.add');
Route::post('/buy-now', [CartController::class, 'buyNow'])->middleware('throttle:30,1')->name('cart.buy-now');
Route::patch('/cart/items/{slug}', [CartController::class, 'update'])->name('cart.update');
Route::delete('/cart/items/{slug}', [CartController::class, 'remove'])->name('cart.remove');

// Checkout and orders
Route::get('/checkout', [CheckoutController::class, 'show'])->name('checkout.show');
Route::post('/checkout', [CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
Route::get('/checkout/quote', [CheckoutController::class, 'quote'])->middleware('throttle:120,1')->name('checkout.quote');
Route::post('/checkout/coupon', [CheckoutController::class, 'applyCoupon'])->middleware('throttle:20,1')->name('checkout.coupon');
Route::post('/checkout/coupon/remove', [CheckoutController::class, 'removeCoupon'])->name('checkout.coupon.remove');
Route::get('/checkout/pay/{number}', [CheckoutController::class, 'pay'])->name('checkout.pay');
Route::post('/checkout/pay/{number}', [CheckoutController::class, 'verify'])->middleware('throttle:20,1')->name('checkout.verify');
Route::post('/checkout/pay/{number}/failed', [CheckoutController::class, 'failed'])->name('checkout.failed');
Route::post('/checkout/pay/{number}/cod', [CheckoutController::class, 'switchToCod'])->middleware('throttle:10,1')->name('checkout.cod');
Route::post('/webhooks/razorpay', RazorpayWebhookController::class)->name('webhooks.razorpay');
Route::post('/webhooks/courier', CourierWebhookController::class)->middleware('throttle:240,1')->name('webhooks.courier');
Route::get('/orders/{number}', [OrderController::class, 'show'])->name('orders.show');
Route::get('/track-order', [OrderController::class, 'trackForm'])->name('orders.track');
Route::post('/track-order', [OrderController::class, 'track'])->middleware('throttle:10,1')->name('orders.track.submit');

// Customer accounts
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:8,1')->name('login.post');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:6,1')->name('register.post');
    Route::get('/forgot-password', [AuthController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [AuthController::class, 'sendResetLink'])->middleware('throttle:4,1')->name('password.email');
    Route::get('/reset-password/{token}', [AuthController::class, 'showReset'])->name('password.reset');
    Route::post('/reset-password', [AuthController::class, 'reset'])->middleware('throttle:6,1')->name('password.update');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->prefix('account')->name('account.')->controller(AccountController::class)->group(function () {
    Route::get('/', 'dashboard')->name('dashboard');
    Route::get('/orders', 'orders')->name('orders');
    Route::get('/orders/{number}', 'order')->name('orders.show');
    Route::post('/orders/{number}/cancel', 'cancel')->name('orders.cancel');
    Route::post('/orders/{number}/return', 'requestReturn')->middleware('throttle:10,1')->name('orders.return');
    Route::post('/orders/{number}/reorder', 'reorder')->name('orders.reorder');
    Route::get('/orders/{number}/invoice', 'invoice')->name('orders.invoice');
    Route::get('/addresses', 'addresses')->name('addresses');
    Route::get('/addresses/new', 'createAddress')->name('addresses.create');
    Route::post('/addresses', 'storeAddress')->name('addresses.store');
    Route::get('/addresses/{address}/edit', 'editAddress')->name('addresses.edit');
    Route::put('/addresses/{address}', 'updateAddress')->name('addresses.update');
    Route::patch('/addresses/{address}/default', 'defaultAddress')->name('addresses.default');
    Route::delete('/addresses/{address}', 'destroyAddress')->name('addresses.destroy');
    Route::get('/profile', 'profile')->name('profile');
    Route::put('/profile', 'updateProfile')->name('profile.update');
    Route::put('/profile/password', 'updatePassword')->name('password.change');
    Route::get('/wishlist', 'wishlist')->name('wishlist');
    Route::post('/wishlist/{slug}', 'toggleWishlist')->middleware('throttle:60,1')->name('wishlist.toggle');
});

// Content pages
Route::get('/about', [PageController::class, 'about'])->name('about');
Route::get('/faq', [PageController::class, 'faq'])->name('faq');
Route::get('/free-resources', [PageController::class, 'resources'])->name('resources');
Route::get('/bookshops', [PageController::class, 'bookshops'])->name('bookshops');
Route::get('/policies/{slug}', [PageController::class, 'policy'])->name('policy');
Route::get('/pages/{slug}', [PageController::class, 'page'])->name('page');
Route::get('/blog', [PageController::class, 'blog'])->name('blog.index');
Route::get('/blog/{slug}', [PageController::class, 'post'])->name('blog.show');

Route::post('/newsletter', [EnquiryController::class, 'newsletter'])->middleware('throttle:6,1')->name('newsletter');
Route::get('/sitemap.xml', [PageController::class, 'sitemap'])->name('sitemap');

// Forms (defined in config/forms.php)
$forms = 'specimen-copy|bulk-order|become-a-distributor|write-for-us|contact';
Route::get('/{form}', [EnquiryController::class, 'show'])->where('form', $forms)->name('forms.show');
Route::post('/{form}', [EnquiryController::class, 'store'])->where('form', $forms)->middleware('throttle:6,1')->name('forms.store');

/*
|--------------------------------------------------------------------------
| Admin panel (/admin)
|--------------------------------------------------------------------------
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [Admin\AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [Admin\AuthController::class, 'login'])->middleware('throttle:5,1')->name('login.post');
    Route::post('logout', [Admin\AuthController::class, 'logout'])->name('logout');

    Route::middleware('auth')->group(function () {
        Route::get('two-factor', [Admin\AuthController::class, 'twoFactorForm'])->name('two-factor');
        Route::post('two-factor', [Admin\AuthController::class, 'twoFactor'])->middleware('throttle:6,1')->name('two-factor.check');
    });

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        // The signed-in person's own account
        Route::get('profile', [Admin\ProfileController::class, 'show'])->name('profile');
        Route::put('profile', [Admin\ProfileController::class, 'update'])->middleware('throttle:10,1')->name('profile.update');
        Route::put('profile/password', [Admin\ProfileController::class, 'password'])->middleware('throttle:10,1')->name('profile.password');
        Route::post('profile/two-factor', [Admin\ProfileController::class, 'enableTwoFactor'])->middleware('throttle:10,1')->name('profile.two-factor');
        Route::delete('profile/two-factor', [Admin\ProfileController::class, 'disableTwoFactor'])->middleware('throttle:10,1')->name('profile.two-factor.off');

        Route::middleware('admin:books')->group(function () {
            Route::get('books/export', [Admin\BookToolsController::class, 'export'])->name('books.export');
            Route::get('books/import', [Admin\BookToolsController::class, 'importForm'])->name('books.import');
            Route::post('books/import', [Admin\BookToolsController::class, 'import'])->name('books.import.run');
            Route::post('books/bulk', [Admin\BookToolsController::class, 'bulk'])->name('books.bulk');
            Route::post('books/quick', [Admin\BookToolsController::class, 'quickSave'])->name('books.quick');
            Route::post('books/{book}/duplicate', [Admin\BookToolsController::class, 'duplicate'])->name('books.duplicate');
            Route::delete('books/{book}/photos/{image}', [Admin\BookToolsController::class, 'removeImage'])->name('books.photos.destroy');
            Route::resource('books', Admin\BookController::class)->except(['show']);
            Route::patch('books/{book}/toggle', [Admin\BookController::class, 'toggle'])->name('books.toggle');

            Route::resource('categories', Admin\CategoryController::class)->except(['show']);
            Route::patch('categories/{category}/toggle', [Admin\CategoryController::class, 'toggle'])->name('categories.toggle');

            Route::get('reviews', [Admin\ReviewController::class, 'index'])->name('reviews.index');
            Route::patch('reviews/{review}', [Admin\ReviewController::class, 'update'])->name('reviews.update');
            Route::delete('reviews/{review}', [Admin\ReviewController::class, 'destroy'])->name('reviews.destroy');
        });

        Route::middleware('admin:orders')->group(function () {
            Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
            Route::get('orders/export', [Admin\OrderController::class, 'export'])->name('orders.export');
            Route::get('orders/create', [Admin\OrderController::class, 'create'])->name('orders.create');
            Route::post('orders', [Admin\OrderController::class, 'store'])->name('orders.store');
            Route::post('orders/bulk', [Admin\OrderController::class, 'bulk'])->name('orders.bulk');
            Route::get('orders/print/{type}', [Admin\OrderController::class, 'print'])->name('orders.print');
            Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
            Route::get('orders/{order}/edit', [Admin\OrderController::class, 'edit'])->name('orders.edit');
            Route::put('orders/{order}', [Admin\OrderController::class, 'update'])->name('orders.change');
            Route::patch('orders/{order}', [Admin\OrderController::class, 'updateStatus'])->name('orders.update');
            Route::post('orders/{order}/refund', [Admin\OrderController::class, 'refund'])->name('orders.refund');
            Route::post('orders/{order}/invoice', [Admin\OrderController::class, 'emailInvoice'])->middleware('throttle:20,1')->name('orders.invoice.email');
            Route::post('orders/{order}/parcel', [Admin\ShipmentController::class, 'store'])->name('orders.parcel');
            Route::delete('orders/{order}/parcel', [Admin\ShipmentController::class, 'destroy'])->name('orders.parcel.cancel');
            Route::post('orders/{order}/parcel/sync', [Admin\ShipmentController::class, 'sync'])->name('orders.parcel.sync');
            Route::get('orders/{order}/parcel/label', [Admin\ShipmentController::class, 'label'])->name('orders.parcel.label');

            Route::get('returns', [Admin\ReturnController::class, 'index'])->name('returns.index');
            Route::patch('returns/{return}', [Admin\ReturnController::class, 'update'])->name('returns.update');
        });

        Route::middleware('admin:marketing')->group(function () {
            Route::resource('coupons', Admin\CouponController::class)->except(['show']);
        });

        Route::middleware('admin:customers')->group(function () {
            Route::get('enquiries', [Admin\EnquiryController::class, 'index'])->name('enquiries.index');
            Route::get('enquiries/export', [Admin\EnquiryController::class, 'export'])->name('enquiries.export');
            Route::get('enquiries/{enquiry}', [Admin\EnquiryController::class, 'show'])->name('enquiries.show');
            Route::patch('enquiries/{enquiry}', [Admin\EnquiryController::class, 'update'])->name('enquiries.update');
            Route::delete('enquiries/{enquiry}', [Admin\EnquiryController::class, 'destroy'])->name('enquiries.destroy');
            Route::get('enquiries/{enquiry}/file/{field}', [Admin\EnquiryController::class, 'file'])->name('enquiries.file');

            Route::get('customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
            Route::get('customers/export', [Admin\CustomerController::class, 'export'])->name('customers.export');
            Route::get('customers/account/{user}', [Admin\CustomerController::class, 'account'])->name('customers.account');
            Route::put('customers/account/{user}', [Admin\CustomerController::class, 'updateAccount'])->name('customers.account.update');
            Route::patch('customers/account/{user}/block', [Admin\CustomerController::class, 'block'])->name('customers.block');
            Route::get('customers/{phone}', [Admin\CustomerController::class, 'show'])->name('customers.show');
        });

        Route::middleware('admin:content')->group(function () {
            Route::resource('slides', Admin\SlideController::class)->except(['show']);
            Route::patch('slides/{slide}/toggle', [Admin\SlideController::class, 'toggle'])->name('slides.toggle');
            Route::get('titles', [Admin\SettingsController::class, 'titles'])->name('titles');
            Route::put('titles', [Admin\SettingsController::class, 'updateTitles'])->name('titles.update');
        });

        // Pages, blog, menus, FAQ ... and shipping zones. The controller checks the area: it depends on the kind.
        Route::controller(Admin\ContentController::class)->prefix('content/{kind}')->name('content.')->whereIn('kind', array_keys(Content::KINDS))->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('{id}/edit', 'edit')->whereNumber('id')->name('edit');
            Route::put('{id}', 'update')->whereNumber('id')->name('update');
            Route::patch('{id}/toggle', 'toggle')->whereNumber('id')->name('toggle');
            Route::delete('{id}', 'destroy')->whereNumber('id')->name('destroy');
        });

        Route::get('reports/sales', [Admin\ReportController::class, 'sales'])->middleware('admin:reports')->name('reports.sales');

        Route::middleware('admin:settings')->group(function () {
            Route::get('settings', [Admin\SettingsController::class, 'index'])->name('settings');
            Route::put('settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
            Route::post('settings/test-mail', [Admin\SettingsController::class, 'testMail'])->middleware('throttle:5,1')->name('settings.test-mail');
            Route::get('courier', [Admin\SettingsController::class, 'courier'])->name('courier');
            Route::put('courier', [Admin\SettingsController::class, 'updateCourier'])->name('courier.update');
            Route::post('courier/test', [Admin\SettingsController::class, 'testCourier'])->middleware('throttle:10,1')->name('courier.test');
        });

        Route::middleware('admin:owner')->group(function () {
            Route::get('code', [Admin\SettingsController::class, 'code'])->name('code');
            Route::put('code', [Admin\SettingsController::class, 'updateCode'])->name('code.update');
            Route::get('activity', [Admin\StaffController::class, 'activity'])->name('activity');
            Route::resource('staff', Admin\StaffController::class)->except(['show'])->parameters(['staff' => 'member']);
        });
    });
});
