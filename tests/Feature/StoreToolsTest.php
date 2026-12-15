<?php

namespace Tests\Feature;

use App\Mail\Notice;
use App\Models\ActivityLog;
use App\Models\Book;
use App\Models\Category;
use App\Models\Content;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\Review;
use App\Models\Setting;
use App\Models\StockAlert;
use App\Models\User;
use App\Support\Catalog;
use App\Support\Orders;
use App\Support\Totp;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Staff and passwords, book tools, orders by staff, returns, zones, coupons, website text, reviews and reminders. */
class StoreToolsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Book $maths;

    private Book $science;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Setting::flush();
        Category::flush();
        $this->refreshSite();
        $this->admin = User::factory()->create(['role' => 'admin', 'password' => 'old-password-1']);
        $this->maths = $this->book('maths-grade-3', 'Mathematics');
        $this->science = $this->book('science-grade-3', 'Science');
    }

    protected function tearDown(): void
    {
        Catalog::flush();
        parent::tearDown();
    }

    private function refreshSite(): void
    {
        Setting::applyToConfig();
        Category::applyToConfig();
        Catalog::flush();
    }

    private function book(string $slug, string $title, array $more = []): Book
    {
        return Book::create($more + ['slug' => $slug, 'title' => $title, 'subject_filter' => $title, 'class' => '3', 'section' => 'Primary',
            'boards' => ['CBSE'], 'type' => 'Textbooks', 'image' => '/images/x.webp', 'mrp' => 400, 'price' => 300, 'stock' => 10, 'is_active' => true]);
    }

    private function address(array $more = []): array
    {
        return $more + ['name' => 'Asha Rao', 'email' => 'asha@example.com', 'phone' => '9876543210', 'address_line1' => '12 Lake Road', 'city' => 'Hyderabad', 'state' => 'Telangana', 'pincode' => '500032'];
    }

    private function deliveredOrder(User $user, int $qty = 2): Order
    {
        $order = Order::create($this->address(['number' => 'SP-77', 'user_id' => $user->id, 'subtotal' => 300 * $qty, 'shipping' => 0, 'total' => 300 * $qty,
            'payment_method' => 'cod', 'payment_status' => 'paid', 'status' => 'delivered', 'delivered_at' => now()]));
        $order->items()->create(['slug' => 'maths-grade-3', 'name' => 'Mathematics', 'meta' => 'Grade 3', 'price' => 300, 'qty' => $qty, 'line_total' => 300 * $qty]);

        return $order;
    }

    public function test_every_new_admin_page_opens(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $order = $this->deliveredOrder($customer);
        $order->returns()->create(['wants' => 'refund', 'reason' => 'Other', 'items' => [$order->items[0]->id => 1], 'status' => 'approved']);
        Review::create(['book_id' => $this->maths->id, 'user_id' => $customer->id, 'name' => 'Asha', 'rating' => 5, 'text' => 'Good', 'status' => 'pending']);
        $placed = Order::create($this->address(['number' => 'SP-78', 'subtotal' => 300, 'shipping' => 0, 'total' => 300, 'payment_method' => 'cod', 'status' => 'placed']));

        $this->actingAs($this->admin);
        foreach (['/admin', '/admin/profile', '/admin/staff', '/admin/staff/create', "/admin/staff/{$this->admin->id}/edit", '/admin/activity', '/admin/reviews', '/admin/returns',
            '/admin/orders/create', "/admin/orders/{$order->id}", "/admin/orders/{$placed->id}/edit", "/admin/orders/print/invoice?ids={$order->id},{$placed->id}", "/admin/orders/print/slip?ids={$order->id}", "/admin/orders/print/label?ids={$order->id}",
            '/admin/books/import', '/admin/books?quick=1', '/admin/books?status=low', '/admin/books?status=combo', "/admin/customers/account/{$customer->id}", '/admin/customers',
            '/admin/coupons/create', '/admin/settings', '/admin/titles', '/admin/orders/export', '/admin/customers/export', '/admin/enquiries/export', '/admin/reports/sales?export=books'] as $url) {
            $response = $this->get($url);
            $this->assertSame(200, $response->getStatusCode(), $url.': '.substr((string) ($response->baseResponse->exception ?? null)?->getMessage(), 0, 300));
        }
        foreach (array_keys(Content::KINDS) as $kind) {
            $this->get("/admin/content/$kind")->assertOk();
            $this->get("/admin/content/$kind/create")->assertOk();
            if ($row = Content::where('kind', $kind)->first()) {
                $this->get("/admin/content/$kind/{$row->id}/edit")->assertOk();
            }
        }
    }

    public function test_admin_changes_own_password(): void
    {
        $this->actingAs($this->admin);
        $this->put('/admin/profile/password', ['current_password' => 'wrong', 'password' => 'new-password-2', 'password_confirmation' => 'new-password-2'])->assertSessionHasErrorsIn('password', 'current_password');
        $this->put('/admin/profile/password', ['current_password' => 'old-password-1', 'password' => 'new-password-2', 'password_confirmation' => 'other'])->assertSessionHasErrorsIn('password', 'password');
        $this->assertTrue(Hash::check('old-password-1', $this->admin->fresh()->password));

        $this->put('/admin/profile/password', ['current_password' => 'old-password-1', 'password' => 'new-password-2', 'password_confirmation' => 'new-password-2'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('new-password-2', $this->admin->fresh()->password));
        $this->assertTrue(ActivityLog::where('text', 'like', 'Password changed%')->exists());

        // The email needs the password too.
        $this->put('/admin/profile', ['name' => 'New Name', 'email' => 'new@example.com'])->assertSessionHasErrorsIn('profile', 'your_password');
        $this->put('/admin/profile', ['name' => 'New Name', 'email' => 'new@example.com', 'your_password' => 'new-password-2'])->assertSessionHasNoErrors();
        $this->assertSame('new@example.com', $this->admin->fresh()->email);
    }

    public function test_staff_see_only_their_areas(): void
    {
        $this->actingAs($this->admin)->post('/admin/staff', ['name' => 'Ravi', 'email' => 'ravi@example.com', 'role' => 'staff', 'permissions' => ['orders'], 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1'])->assertSessionHasNoErrors();
        $staff = User::where('email', 'ravi@example.com')->first();

        $this->actingAs($staff);
        $this->get('/admin')->assertOk()->assertDontSee('Staff accounts');
        $this->get('/admin/orders')->assertOk();
        foreach (['/admin/books', '/admin/settings', '/admin/staff', '/admin/activity', '/admin/customers', '/admin/content/page', '/admin/content/zone', '/admin/titles'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->put('/admin/staff/'.$staff->id, ['role' => 'admin'])->assertForbidden();

        // The last owner stays an owner, and nobody removes themselves.
        $this->actingAs($this->admin)->delete('/admin/staff/'.$this->admin->id)->assertSessionHas('error');
        $this->put('/admin/staff/'.$this->admin->id, ['name' => 'A', 'email' => $this->admin->email, 'role' => 'staff'])->assertSessionHas('error');
        $this->assertTrue($this->admin->fresh()->isAdmin());
        $this->delete('/admin/staff/'.$staff->id)->assertSessionHas('success');
        $this->assertNull($staff->fresh());
    }

    public function test_two_step_sign_in(): void
    {
        $this->actingAs($this->admin)->get('/admin/profile')->assertOk();
        $secret = session('two_factor_new');
        $this->post('/admin/profile/two-factor', ['code' => '000'])->assertSessionHasErrorsIn('two', 'code');
        $codes = $this->post('/admin/profile/two-factor', ['code' => Totp::code($secret)])->assertSessionHas('recovery_codes')->getSession()->get('recovery_codes');

        $this->post('/admin/logout');
        $this->post('/admin/login', ['email' => $this->admin->email, 'password' => 'old-password-1']);
        $this->get('/admin/orders')->assertRedirect(route('admin.two-factor'));
        $this->get('/admin/two-factor')->assertOk();
        $this->post('/admin/two-factor', ['code' => 'nope'])->assertSessionHasErrors('code');
        $this->post('/admin/two-factor', ['code' => $codes[0]])->assertRedirect();
        $this->get('/admin/orders')->assertOk();
        $this->assertCount(7, $this->admin->fresh()->two_factor_codes);
    }

    public function test_bulk_quick_edit_and_duplicate(): void
    {
        $this->actingAs($this->admin);
        $ids = [$this->maths->id, $this->science->id];
        $this->post('/admin/books/bulk', ['ids' => $ids, 'action' => 'stock', 'amount' => 55])->assertSessionHasNoErrors();
        $this->assertSame(55, $this->maths->fresh()->stock);
        $this->assertSame(45, $this->maths->stockMovements()->latest('id')->first()->change);
        $this->post('/admin/books/bulk', ['ids' => $ids, 'action' => 'percent', 'amount' => 50]);
        $this->assertSame(400, $this->maths->fresh()->price, 'The price stops at the MRP.');
        $this->post('/admin/books/bulk', ['ids' => $ids, 'action' => 'sale', 'amount' => 25]);
        $this->get('/books/maths-grade-3')->assertSee('₹300')->assertSee('25% off');
        $this->post('/admin/books/bulk', ['ids' => $ids, 'action' => 'sale_off']);
        $this->assertNull($this->maths->fresh()->sale_price);

        $row = ['mrp' => 500, 'price' => 450, 'stock' => 7, 'sort_order' => 3];
        $this->post('/admin/books/quick', ['books' => [$this->maths->id => ['price' => 900] + $row]])->assertSessionHasErrors();
        $this->post('/admin/books/quick', ['books' => [$this->maths->id => $row]])->assertSessionHasNoErrors();
        $this->assertSame([500, 450, 7], array_values($this->maths->fresh()->only('mrp', 'price', 'stock')));

        $this->post('/admin/books/'.$this->maths->slug.'/duplicate')->assertRedirect();
        $copy = Book::latest('id')->first();
        $this->assertSame(['Mathematics (copy)', false, 0], [$copy->title, $copy->is_active, $copy->stock]);
    }

    public function test_csv_sheet_is_all_or_nothing(): void
    {
        $this->actingAs($this->admin);
        $sheet = fn (string $text) => $this->post('/admin/books/import', ['sheet' => UploadedFile::fake()->createWithContent('books.csv', $text)]);

        $sheet("slug,price,stock\nmaths-grade-3,250,\nscience-grade-3,999,5\n")->assertSessionHas('sheet_errors');
        $this->assertSame(300, $this->maths->fresh()->price);

        $sheet("slug,price,stock\nmaths-grade-3,250,\nscience-grade-3,280,5\n")->assertSessionHas('success');
        $this->assertSame([250, 10], [$this->maths->fresh()->price, $this->maths->fresh()->stock]);
        $this->assertSame(5, $this->science->fresh()->stock);

        $sheet("title,subject_filter,class,section,boards,type,mrp,price,stock\nHindi,Hindi,3,Primary,CBSE | Telangana,Textbooks,200,150,9\n")->assertSessionHas('success');
        $new = Book::where('title', 'Hindi')->first();
        $this->assertSame([['CBSE', 'Telangana'], false, 9], [$new->boards, $new->is_active, $new->stock]);

        $this->assertStringContainsString('maths-grade-3', $this->get('/admin/books/export')->streamedContent());
    }

    public function test_book_photos_pdf_and_combo(): void
    {
        $this->actingAs($this->admin);
        $set = $this->book('grade-3-set', 'Grade 3 set', ['price' => 500, 'mrp' => 800, 'stock' => 0]);
        $this->put('/admin/books/grade-3-set', ['title' => 'Grade 3 set', 'subject_filter' => 'Sets', 'series' => 'Shubhanga', 'class' => '3', 'section' => 'Primary', 'boards' => ['CBSE'], 'type' => 'Textbooks',
            'mrp' => 800, 'price' => 500, 'stock' => 0, 'is_active' => 1, 'isbn' => '978-81-1234-567-8', 'bundle' => [$this->maths->id, $this->science->id], 'related' => [$this->science->id],
            'photos' => [UploadedFile::fake()->image('back.png', 400, 500)], 'pdf' => UploadedFile::fake()->createWithContent('a.pdf', "%PDF-1.4\n%%EOF")])->assertSessionHasNoErrors();
        $set->refresh();
        $photo = $set->images()->first();
        $this->assertFileExists(public_path($photo->path));
        $this->assertFileExists(public_path($set->sample_pdf));

        $this->get('/books/grade-3-set')->assertOk()->assertSee('This set has 2 books')->assertSee('978-81-1234-567-8')->assertSee($photo->path, false)->assertSee('Look inside (PDF)')->assertSee('Add to cart');

        auth()->logout();
        $this->post('/cart/items', ['slug' => 'grade-3-set', 'qty' => 2]);
        $this->post('/checkout', $this->address(['payment_method' => 'cod']))->assertSessionHasNoErrors();
        $this->assertSame([8, 8], [$this->maths->fresh()->stock, $this->science->fresh()->stock]);
        Orders::cancel(Order::first()->load('items'), 'Test');
        $this->assertSame([10, 10], [$this->maths->fresh()->stock, $this->science->fresh()->stock]);

        $this->actingAs($this->admin)->delete('/admin/books/grade-3-set')->assertSessionHas('success');
        $this->assertFileDoesNotExist(public_path($photo->path));
        $this->assertFileDoesNotExist(public_path($set->sample_pdf));
    }

    public function test_staff_add_and_change_an_order(): void
    {
        $this->actingAs($this->admin);
        $this->post('/admin/orders', $this->address(['books' => [$this->maths->id => 3], 'discount' => 100, 'shipping' => 50, 'pay' => 'cod', 'notify' => 1]))->assertSessionHasNoErrors();
        $order = Order::first();
        $this->assertSame([900, 850, 'cod', true], [$order->subtotal, $order->total, $order->payment_method, (bool) $order->by_staff]);
        $this->assertSame(7, $this->maths->fresh()->stock);

        $this->put('/admin/orders/'.$order->id, $this->address(['city' => 'Warangal', 'books' => [$this->maths->id => 1, $this->science->id => 2], 'shipping' => 50]))->assertSessionHasNoErrors();
        $order->refresh();
        $this->assertSame(['Warangal', 900, 950], [$order->city, $order->subtotal, $order->total]);
        $this->assertSame([9, 8], [$this->maths->fresh()->stock, $this->science->fresh()->stock]);

        $this->put('/admin/orders/'.$order->id, $this->address(['books' => [$this->maths->id => 500]]))->assertSessionHas('error');
        $this->assertSame(9, $this->maths->fresh()->stock);

        $this->post('/admin/orders/bulk', ['ids' => [$order->id], 'action' => 'shipped'])->assertSessionHas('success');
        $this->assertSame('shipped', $order->fresh()->status);
        $this->get('/admin/orders/'.$order->id.'/edit')->assertForbidden();
        $this->patch('/admin/orders/'.$order->id, ['status' => 'cancelled'])->assertSessionHas('success');
        $this->assertSame([10, 10], [$this->maths->fresh()->stock, $this->science->fresh()->stock]);
    }

    public function test_customer_return_is_refunded_and_restocked(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $order = $this->deliveredOrder($customer);
        $item = $order->items[0];

        $this->actingAs($customer)->get('/account/orders/SP-77')->assertOk()->assertSee('Return or replace books');
        $this->post('/account/orders/SP-77/return', ['wants' => 'refund', 'return_reason' => 'Other', 'items' => [$item->id => 0]])->assertSessionHasErrors('items');
        $this->post('/account/orders/SP-77/return', ['wants' => 'refund', 'return_reason' => 'Other', 'items' => [$item->id => 9]])->assertSessionHasNoErrors();
        $return = OrderReturn::first();
        $this->assertSame(600, $return->value(), 'Never more copies than were ordered.');
        $this->get('/account/orders/SP-77')->assertDontSee('Return or replace books');

        $this->actingAs($this->admin);
        $this->patch('/admin/returns/'.$return->id, ['status' => 'received'])->assertSessionHasErrors('status');
        $this->patch('/admin/returns/'.$return->id, ['status' => 'approved']);
        $this->patch('/admin/returns/'.$return->id, ['status' => 'received', 'refund' => 700])->assertSessionHasErrors('refund');
        $this->patch('/admin/returns/'.$return->id, ['status' => 'received', 'refund' => 300, 'restock' => 1])->assertSessionHas('success');
        $this->assertSame(300, (int) $order->fresh()->refunded_amount);
        $this->assertSame(12, $this->maths->fresh()->stock);
    }

    public function test_shipping_zone_and_pin_check(): void
    {
        $this->actingAs($this->admin);
        $this->post('/admin/content/zone', ['title' => 'Far', 'states' => ['Assam'], 'fee' => 200, 'free_from' => 5000, 'no_cod' => 1, 'is_active' => 1])->assertSessionHasNoErrors();
        $this->post('/admin/content/zone', ['title' => 'None', 'pincodes' => '7810', 'no_delivery' => 1, 'is_active' => 1])->assertSessionHasNoErrors();

        $this->getJson('/delivery-check?slug=maths-grade-3&pincode=781001')->assertJson(['ok' => false]);
        config(['services.razorpay.key' => 'rzp_test_x', 'services.razorpay.secret' => 's']);
        $this->assertStringContainsString('₹200', $this->getJson('/delivery-check?slug=maths-grade-3&pincode=785001')->assertJson(['ok' => true])->json('message'));
        $this->assertStringContainsString('cash on delivery it is ₹', $this->getJson('/delivery-check?slug=maths-grade-3&pincode=500032')->json('message'));
        $this->getJson('/delivery-check?pincode=12')->assertJson(['ok' => false]);

        auth()->logout();
        $this->post('/cart/items', ['slug' => 'maths-grade-3']);
        $this->getJson('/checkout/quote?state=Assam&pincode=785001')->assertJsonPath('cod.ok', false);
        $this->post('/checkout', $this->address(['state' => 'Assam', 'pincode' => '785001', 'payment_method' => 'cod']));
        $this->assertSame(0, Order::count());
    }

    public function test_coupon_rules(): void
    {
        $this->actingAs($this->admin);
        $this->post('/admin/coupons', ['code' => 'maths20', 'type' => 'percent', 'value' => 20, 'max_discount' => 50, 'per_customer' => 1, 'applies_kind' => 'books', 'applies' => ['books' => [$this->maths->id]], 'is_active' => 1])->assertSessionHasNoErrors();
        $this->post('/admin/coupons', ['code' => 'AUTO10', 'type' => 'flat', 'value' => 10, 'automatic' => 1, 'is_active' => 1])->assertSessionHasNoErrors();
        $this->post('/admin/coupons', ['code' => 'EMPTY', 'type' => 'flat', 'value' => 10, 'applies_kind' => 'board'])->assertSessionHasErrors('applies_kind');
        $coupon = Coupon::where('code', 'MATHS20')->first();
        $this->get('/admin/coupons/'.$coupon->id.'/edit')->assertOk()->assertSee('Mathematics');
        auth()->logout();

        $this->post('/cart/items', ['slug' => 'science-grade-3']);
        $this->get('/checkout')->assertSee('AUTO10');
        $this->post('/checkout/coupon', ['coupon_code' => 'MATHS20'])->assertSessionHasErrors('coupon_code');
        $this->post('/cart/items', ['slug' => 'maths-grade-3']);
        $this->post('/checkout/coupon', ['coupon_code' => 'MATHS20'])->assertSessionHasNoErrors();
        $this->post('/checkout', $this->address(['payment_method' => 'cod']));
        $this->assertSame(50, Order::first()->discount);

        // The same customer cannot use it again.
        $this->post('/cart/items', ['slug' => 'maths-grade-3']);
        $this->post('/checkout/coupon', ['coupon_code' => 'MATHS20']);
        $this->post('/checkout', $this->address(['payment_method' => 'cod']));
        $this->assertSame(1, Order::where('coupon_code', 'MATHS20')->count());
    }

    public function test_website_text_is_edited_in_the_admin(): void
    {
        $this->get('/')->assertOk()->assertSee('Free resources');
        $this->actingAs($this->admin);
        $this->post('/admin/content/page', ['title' => 'Offers', 'body' => "## Big sale\n\n<script>alert(1)</script>", 'is_active' => 1])->assertSessionHasNoErrors();
        $this->get('/pages/offers')->assertOk()->assertSee('<h2>Big sale</h2>', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->post('/admin/content/menu', ['title' => 'Offers now', 'place' => 'header', 'url' => 'javascript:alert(1)'])->assertSessionHasErrors('url');
        $this->post('/admin/content/menu', ['title' => 'Offers now', 'place' => 'header', 'url' => '/pages/offers', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->post('/admin/content/post', ['title' => 'Exam tips', 'excerpt' => 'Short', 'body' => 'Read **daily**.', 'date' => now()->toDateString(), 'is_active' => 1])->assertSessionHasNoErrors();
        $this->post('/admin/content/post', ['title' => 'Next year', 'excerpt' => 'Short', 'body' => 'Later', 'date' => now()->addYear()->toDateString(), 'is_active' => 1]);
        $this->post('/admin/content/faq', ['title' => 'Do you gift wrap?', 'answer' => 'Yes.', 'is_active' => 1]);

        $this->get('/')->assertSee('Offers now');
        $this->get('/blog')->assertSee('Exam tips')->assertDontSee('Next year');
        $this->get('/blog/exam-tips')->assertOk()->assertSee('<strong>daily</strong>', false);
        $this->get('/blog/next-year')->assertNotFound();
        $this->get('/faq')->assertSee('Do you gift wrap?');
        $this->get('/sitemap.xml')->assertSee('/pages/offers');
        foreach (['/about', '/bookshops', '/free-resources', '/policies/shipping'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->put('/admin/titles', ['show_stories' => '0'])->assertSessionHasNoErrors();
        $this->refreshSite();
        $this->get('/')->assertDontSee('enriching lives');
    }

    public function test_staff_text_cannot_run_script_on_the_website(): void
    {
        $bad = '</script><script>alert(1)</script>';
        Content::create(['kind' => 'faq', 'title' => $bad, 'data' => ['answer' => $bad], 'is_active' => true]);
        Content::create(['kind' => 'page', 'slug' => 'bad-page', 'title' => $bad, 'data' => ['body' => $bad], 'is_active' => true]);
        Content::create(['kind' => 'post', 'slug' => 'bad-post', 'title' => $bad, 'data' => ['body' => $bad, 'excerpt' => $bad, 'date' => now()->toDateString()], 'is_active' => true]);
        $this->maths->update(['subject' => $bad, 'series' => $bad, 'description' => $bad, 'author' => $bad]);

        foreach (['/faq', '/pages/bad-page', '/blog', '/blog/bad-post', '/books', '/books/maths-grade-3'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringContainsString('alert(1)', $html, $url);
            $this->assertStringNotContainsString('<script>alert(1)', $html, $url);
        }
    }

    public function test_reviews_need_a_delivered_order_and_approval(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'name' => 'Asha Rao']);
        $this->actingAs($customer)->post('/books/maths-grade-3/review', ['rating' => 5])->assertForbidden();
        $this->deliveredOrder($customer);
        $this->post('/books/maths-grade-3/review', ['rating' => 4, 'text' => 'Clear steps'])->assertSessionHasNoErrors();
        $this->get('/books/maths-grade-3')->assertDontSee('from 1 review');

        $review = Review::first();
        $this->actingAs($this->admin)->patch('/admin/reviews/'.$review->id, ['status' => 'approved', 'reply' => 'Thank you'])->assertSessionHasNoErrors();
        $this->get('/books/maths-grade-3')->assertSee('Clear steps')->assertSee('Thank you')->assertSee('4 from 1 review')->assertSee('"reviewCount":1', false);
    }

    public function test_scheduled_emails(): void
    {
        $this->maths->update(['stock' => 0]);
        Catalog::flush();
        $this->get('/books/maths-grade-3')->assertSee('Email me when it is back');
        $this->post('/books/maths-grade-3/notify', ['email' => 'Asha@Example.com'])->assertSessionHasNoErrors();
        $this->artisan('store:stock-alerts');
        Mail::assertNothingSent();
        $this->maths->update(['stock' => 3]);
        $this->artisan('store:stock-alerts');
        $this->artisan('store:stock-alerts');
        Mail::assertSent(Notice::class, 1);
        $this->assertNotNull(StockAlert::first()->notified_at);

        $user = User::factory()->create(['role' => 'customer']);
        $user->forceFill(['cart' => ['science-grade-3' => 1], 'cart_updated_at' => now()->subDays(2)])->saveQuietly();
        $this->artisan('store:cart-reminders');
        Mail::assertSent(Notice::class, 1);
        config(['site.cart_reminder' => true, 'site.low_stock_email' => true]);
        $this->artisan('store:cart-reminders');
        $this->artisan('store:cart-reminders');
        Mail::assertSent(Notice::class, 2);
        $this->artisan('store:low-stock');
        Mail::assertSent(Notice::class, 3);
    }

    public function test_owner_adds_header_and_footer_code(): void
    {
        $staff = User::factory()->create(['role' => 'staff', 'permissions' => ['settings', 'content']]);
        $this->actingAs($staff)->get('/admin/code')->assertForbidden();
        $this->put('/admin/code', ['code_head' => '<script>bad()</script>'])->assertForbidden();
        $this->put('/admin/settings', ['code_head' => '<script>bad()</script>']);
        $this->put('/admin/titles', ['code_head' => '<script>bad()</script>']);
        $this->assertEmpty(Setting::where('key', 'code_head')->value('value'));

        $this->actingAs($this->admin)->get('/admin/code')->assertOk();
        $this->put('/admin/code', ['code_head' => '<script>headCode("{{ 1 }}")</script>', 'code_body' => '<noscript>bodyCode</noscript>', 'code_footer' => '<script>footCode()</script>'])->assertSessionHasNoErrors();
        $this->refreshSite();
        $this->get('/admin/code')->assertOk()->assertDontSee('<script>headCode', false)->assertSee('headCode');
        auth()->logout();

        $this->get('/')->assertOk()->assertSeeInOrder(['<script>headCode("{{ 1 }}")</script>', '</head>', '<body', '<noscript>bodyCode</noscript>', '<main', '<script>footCode()</script>', '</body>'], false);
        $this->get('/forgot-password')->assertOk()->assertDontSee('headCode');

        $this->actingAs($this->admin)->put('/admin/code', ['code_head' => '', 'code_body' => '', 'code_footer' => '']);
        config(['site.code' => ['head' => null, 'body' => null, 'footer' => null]]);
        $this->refreshSite();
        $this->get('/')->assertDontSee('headCode');
    }

    public function test_block_maintenance_and_tracking(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'email' => 'asha@example.com', 'password' => 'pass-word-1']);
        $this->actingAs($this->admin)->patch("/admin/customers/account/{$customer->id}/block")->assertSessionHas('success');
        $this->put('/admin/settings', ['ga_id' => '"><script>'])->assertSessionHasErrors('ga_id');
        $this->put('/admin/settings', ['ga_id' => 'G-ABC123', 'maintenance' => '1'])->assertSessionHasNoErrors();
        $this->refreshSite();
        $this->get('/')->assertOk();
        auth()->logout();

        $this->get('/')->assertStatus(503)->assertSee('Back soon');
        $this->get('/admin/login')->assertOk();
        config(['site.maintenance' => false]);
        $this->get('/')->assertOk()->assertSee('G-ABC123');
        $this->post('/login', ['login' => 'asha@example.com', 'password' => 'pass-word-1']);
        $this->assertGuest();
    }
}
