<?php

use App\Http\Controllers\Account\AccountController;
use App\Http\Controllers\Account\AuthController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\BookController;
use App\Http\Controllers\RazorpayWebhookController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CheckoutController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\EnquiryController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'home')->name('home');

// Catalogue
Route::get('/books', [BookController::class, 'index'])->name('books.index');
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
Route::post('/checkout/coupon', [CheckoutController::class, 'applyCoupon'])->middleware('throttle:20,1')->name('checkout.coupon');
Route::post('/checkout/coupon/remove', [CheckoutController::class, 'removeCoupon'])->name('checkout.coupon.remove');
Route::get('/checkout/pay/{number}', [CheckoutController::class, 'pay'])->name('checkout.pay');
Route::post('/checkout/pay/{number}', [CheckoutController::class, 'verify'])->middleware('throttle:20,1')->name('checkout.verify');
Route::post('/checkout/pay/{number}/failed', [CheckoutController::class, 'failed'])->name('checkout.failed');
Route::post('/checkout/pay/{number}/cod', [CheckoutController::class, 'switchToCod'])->middleware('throttle:10,1')->name('checkout.cod');
Route::post('/webhooks/razorpay', RazorpayWebhookController::class)->name('webhooks.razorpay');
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

    Route::middleware(['auth', 'admin'])->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        Route::resource('books', Admin\BookController::class)->except(['show']);
        Route::patch('books/{book}/toggle', [Admin\BookController::class, 'toggle'])->name('books.toggle');

        Route::get('orders', [Admin\OrderController::class, 'index'])->name('orders.index');
        Route::get('orders/{order}', [Admin\OrderController::class, 'show'])->name('orders.show');
        Route::patch('orders/{order}', [Admin\OrderController::class, 'updateStatus'])->name('orders.update');
        Route::post('orders/{order}/refund', [Admin\OrderController::class, 'refund'])->name('orders.refund');

        Route::resource('coupons', Admin\CouponController::class)->except(['show']);

        Route::get('enquiries', [Admin\EnquiryController::class, 'index'])->name('enquiries.index');
        Route::get('enquiries/{enquiry}', [Admin\EnquiryController::class, 'show'])->name('enquiries.show');
        Route::patch('enquiries/{enquiry}', [Admin\EnquiryController::class, 'update'])->name('enquiries.update');
        Route::delete('enquiries/{enquiry}', [Admin\EnquiryController::class, 'destroy'])->name('enquiries.destroy');
        Route::get('enquiries/{enquiry}/file/{field}', [Admin\EnquiryController::class, 'file'])->name('enquiries.file');

        Route::get('customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
        Route::get('customers/{phone}', [Admin\CustomerController::class, 'show'])->name('customers.show');

        Route::get('reports/sales', [Admin\ReportController::class, 'sales'])->name('reports.sales');

        Route::get('settings', [Admin\SettingsController::class, 'index'])->name('settings');
        Route::put('settings', [Admin\SettingsController::class, 'update'])->name('settings.update');
        Route::post('settings/test-mail', [Admin\SettingsController::class, 'testMail'])->middleware('throttle:5,1')->name('settings.test-mail');
    });
});
