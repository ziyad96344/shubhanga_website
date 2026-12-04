<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Coupon;
use App\Models\Enquiry;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Support\Catalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Book $book;

    protected function setUp(): void
    {
        parent::setUp();
        Catalog::flush();
        Setting::flush();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->book = Book::create([
            'slug' => 'maths-grade-3', 'title' => 'Mathematics', 'subject' => 'Grade 3', 'subject_filter' => 'Mathematics',
            'class' => '3', 'section' => 'Primary', 'boards' => ['CBSE'], 'image' => '/images/x.webp',
            'mrp' => 400, 'price' => 300, 'stock' => 10,
        ]);
    }

    protected function tearDown(): void
    {
        Catalog::flush();
        Setting::flush();
        @unlink(public_path('images/books/admin-test-book-english-class-4.webp'));
        parent::tearDown();
    }

    private function bookData(array $overrides = []): array
    {
        return [...[
            'title' => 'Admin Test Book', 'subject' => 'English', 'subject_filter' => 'English', 'series' => 'Shubhanga',
            'class' => '4', 'section' => 'Primary', 'boards' => ['CBSE'], 'type' => 'Textbooks',
            'mrp' => 300, 'price' => 250, 'stock' => 20, 'pages' => 120, 'is_active' => '1',
        ], ...$overrides];
    }

    private function order(array $overrides = []): Order
    {
        $order = Order::create([...[
            'number' => 'SP-TEST-'.random_int(1000, 9999), 'name' => 'Asha Rao', 'email' => 'asha@example.com', 'phone' => '9876543210',
            'address_line1' => '12 Lake Road', 'city' => 'Hyderabad', 'state' => 'Telangana', 'pincode' => '500032',
            'subtotal' => 600, 'shipping' => 0, 'discount' => 0, 'total' => 600,
            'payment_method' => 'cod', 'payment_status' => 'pending', 'status' => 'placed',
        ], ...$overrides]);
        $order->items()->create(['slug' => 'maths-grade-3', 'name' => 'Mathematics', 'meta' => 'Grade 3', 'price' => 300, 'qty' => 2, 'line_total' => 600]);

        return $order;
    }

    public function test_only_admins_get_in(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->actingAs(User::factory()->create(['role' => 'customer']))->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_every_admin_page_opens(): void
    {
        $order = $this->order();
        $enquiry = Enquiry::create(['type' => 'contact', 'name' => 'Ravi', 'email' => 'ravi@example.com', 'phone' => '9876500000', 'data' => ['message' => 'Hi'], 'status' => 'new']);
        $coupon = Coupon::create(['code' => 'SCHOOL10', 'type' => 'percent', 'value' => 10, 'is_active' => true]);
        $this->actingAs($this->admin);

        foreach (['/admin', '/admin/orders', '/admin/orders/'.$order->id, '/admin/books', '/admin/books/create', '/admin/books/maths-grade-3/edit',
            '/admin/coupons', '/admin/coupons/create', '/admin/coupons/'.$coupon->id.'/edit', '/admin/customers', '/admin/customers/9876543210',
            '/admin/enquiries', '/admin/enquiries/'.$enquiry->id, '/admin/reports/sales', '/admin/settings'] as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/admin/customers')->assertSee('<h1>Customers</h1>', false)->assertSee('Registered');
    }

    public function test_book_can_be_added_with_cover_and_pages_then_hidden_and_deleted(): void
    {
        $this->actingAs($this->admin)->get('/admin/books?status=active');

        $this->post('/admin/books', $this->bookData(['cover' => UploadedFile::fake()->image('cover.png', 900, 1200)]))
            ->assertRedirect('/admin/books?status=active');

        $book = Book::where('slug', 'admin-test-book-english-class-4')->firstOrFail();
        $this->assertSame(120, $book->pages);
        $this->assertFalse($book->cover_pending);
        $this->assertFileExists(public_path('images/books/admin-test-book-english-class-4.webp'));
        $this->get('/books/admin-test-book-english-class-4')->assertOk();

        $this->patch('/admin/books/'.$book->slug.'/toggle');
        $this->assertFalse($book->fresh()->is_active);

        $this->delete('/admin/books/'.$book->slug);
        $this->assertNull($book->fresh());
    }

    public function test_book_price_cannot_exceed_mrp(): void
    {
        $this->actingAs($this->admin)->post('/admin/books', $this->bookData(['price' => 500]))->assertSessionHasErrors('price');
    }

    public function test_coupon_works_through_its_expiry_day_and_respects_the_use_limit(): void
    {
        $this->actingAs($this->admin)->post('/admin/coupons', [
            'code' => 'today5', 'type' => 'flat', 'value' => 50, 'max_uses' => 1, 'expires_at' => today()->toDateString(), 'is_active' => '1',
        ])->assertRedirect(route('admin.coupons.index'));

        [$coupon] = Coupon::check('TODAY5', 600);
        $this->assertNotNull($coupon, 'A coupon expiring today still works today.');

        $coupon->update(['used_count' => 1]);
        [$none, $error] = Coupon::check('TODAY5', 600);
        $this->assertNull($none);
        $this->assertSame('This coupon has been fully used.', $error);
    }

    public function test_admin_cancel_restocks_and_a_refunded_order_cannot_be_reopened(): void
    {
        $order = $this->order();
        $this->actingAs($this->admin)->patch('/admin/orders/'.$order->id, ['status' => 'cancelled']);

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(12, $this->book->fresh()->stock);

        $order->update(['payment_method' => 'online', 'payment_status' => 'refunded']);
        $this->patch('/admin/orders/'.$order->id, ['status' => 'placed'])->assertSessionHas('error');
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(12, $this->book->fresh()->stock);
    }

    public function test_delivered_cod_order_is_marked_paid(): void
    {
        $order = $this->order();
        $this->actingAs($this->admin)->patch('/admin/orders/'.$order->id, ['status' => 'delivered']);

        $this->assertSame(['delivered', 'paid'], [$order->fresh()->status, $order->fresh()->payment_status]);
    }

    public function test_sales_report_handles_bad_and_reversed_dates(): void
    {
        $this->actingAs($this->admin);
        $this->get('/admin/reports/sales?from=garbage')->assertSessionHasErrors('from');
        $this->get('/admin/reports/sales?from=2026-12-04&to=2026-11-01')->assertOk();
    }

    public function test_enquiry_status_and_delete(): void
    {
        $enquiry = Enquiry::create(['type' => 'contact', 'name' => 'Ravi', 'email' => 'ravi@example.com', 'phone' => '9876500000', 'data' => ['message' => 'Hi'], 'status' => 'new']);
        $this->actingAs($this->admin)->patch('/admin/enquiries/'.$enquiry->id, ['status' => 'done']);
        $this->assertSame('done', $enquiry->fresh()->status);

        $this->delete('/admin/enquiries/'.$enquiry->id)->assertRedirect(route('admin.enquiries.index'));
        $this->assertNull($enquiry->fresh());
    }

    public function test_settings_change_the_site(): void
    {
        $this->actingAs($this->admin)->put('/admin/settings', ['shipping_fee' => 59, 'contact_phone_2' => '+91 99999 00000'])->assertSessionHas('success');

        // Settings are applied when the app boots; a test reuses one booted app, so apply them again.
        Setting::applyToConfig();
        $this->get('/')->assertSee('+91 99999 00000');
    }
}
