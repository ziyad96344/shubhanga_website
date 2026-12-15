<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Slide;
use App\Models\User;
use App\Support\Cart;
use App\Support\Catalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Book SEO, categories, home slider, titles, the cash on delivery switch, and stock at checkout. */
class StoreManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Book $book;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Setting::flush();
        Category::flush();
        $this->refreshSite();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->book = Book::create([
            'slug' => 'maths-grade-3', 'title' => 'Mathematics', 'subject_filter' => 'Mathematics', 'class' => '3', 'section' => 'Primary',
            'boards' => ['CBSE'], 'type' => 'Textbooks', 'image' => '/images/x.webp', 'mrp' => 400, 'price' => 300, 'stock' => 10, 'is_active' => true,
        ]);
    }

    protected function tearDown(): void
    {
        Catalog::flush();
        parent::tearDown();
    }

    /** A real request boots the app again; a test reuses one app, so reload what boot loads. */
    private function refreshSite(): void
    {
        Setting::applyToConfig();
        Category::applyToConfig();
        Catalog::flush();
    }

    private function bookData(array $overrides = []): array
    {
        return [...['title' => 'Mathematics', 'subject_filter' => 'Mathematics', 'series' => 'Shubhanga', 'class' => '3', 'section' => 'Primary',
            'boards' => ['CBSE'], 'type' => 'Textbooks', 'mrp' => 400, 'price' => 300, 'stock' => 10, 'is_active' => '1'], ...$overrides];
    }

    private function checkoutData(array $overrides = []): array
    {
        return [...['name' => 'Asha Rao', 'email' => 'asha@example.com', 'phone' => '9876543210', 'address_line1' => '12 Lake Road',
            'city' => 'Hyderabad', 'state' => 'Telangana', 'pincode' => '500032', 'payment_method' => 'cod'], ...$overrides];
    }

    public function test_new_admin_pages_open(): void
    {
        $this->actingAs($this->admin);
        foreach (['board', 'section', 'class', 'subject', 'type'] as $kind) {
            $this->get('/admin/categories?kind='.$kind)->assertOk();
            $this->get('/admin/categories/create?kind='.$kind)->assertOk();
        }
        $this->get('/admin/categories/'.Category::first()->id.'/edit')->assertOk();
        $this->get('/admin/slides')->assertOk()->assertSee('From the first alphabet to the board exam.');
        $this->get('/admin/slides/create')->assertOk();
        $this->get('/admin/slides/'.Slide::first()->id.'/edit')->assertOk();
        $this->get('/admin/titles')->assertOk()->assertSee('Home page headings')->assertDontSee('Send a test');
        $this->get('/admin/settings')->assertOk()->assertSee('Cash on delivery')->assertDontSee('Home page headings');
        $this->get('/admin/books/maths-grade-3/edit')->assertOk()->assertSee('SEO title');
    }

    public function test_book_seo_fields_reach_the_page(): void
    {
        $this->actingAs($this->admin)->put('/admin/books/maths-grade-3', $this->bookData([
            'seo_title' => 'Grade 3 Maths Book Online', 'seo_description' => 'Buy the Grade 3 maths book.', 'image_alt' => 'Red maths cover',
            'share' => UploadedFile::fake()->image('share.jpg', 1600, 840),
        ]))->assertSessionHasNoErrors();
        $this->refreshSite();

        $share = $this->book->fresh()->share_image;
        $this->get('/books/maths-grade-3')
            ->assertSee('<title>Grade 3 Maths Book Online</title>', false)
            ->assertSee('<meta name="description" content="Buy the Grade 3 maths book.">', false)
            ->assertSee('alt="Red maths cover"', false)
            ->assertSee($share, false);
        unlink(public_path(strtok($share, '?')));
    }

    public function test_changing_the_web_address_keeps_links_orders_and_carts(): void
    {
        $this->post('/cart/items', ['slug' => 'maths-grade-3', 'qty' => 2]);
        $order = Order::create(['number' => 'SP-1', 'subtotal' => 300, 'shipping' => 0, 'total' => 300, 'payment_status' => 'pending', 'status' => 'placed'] + $this->checkoutData());
        $order->items()->create(['slug' => 'maths-grade-3', 'name' => 'Mathematics', 'price' => 300, 'qty' => 1, 'line_total' => 300]);

        $this->book->update(['slug' => 'new-maths']);
        $this->refreshSite();

        $this->get('/books/maths-grade-3')->assertStatus(301)->assertRedirect('/books/new-maths');
        $this->assertSame('new-maths', $order->items()->first()->slug);
        $this->get('/cart/summary')->assertJsonPath('items.0.id', 'new-maths')->assertJsonPath('items.0.qty', 2);

        // Back to the first address: no redirect loop.
        $this->book->update(['slug' => 'maths-grade-3']);
        $this->refreshSite();
        $this->get('/books/maths-grade-3')->assertOk();
        $this->get('/books/new-maths')->assertRedirect('/books/maths-grade-3');
    }

    public function test_two_books_with_the_same_title_get_different_addresses(): void
    {
        $this->actingAs($this->admin);
        $this->post('/admin/books', $this->bookData())->assertSessionHasNoErrors();
        $this->post('/admin/books', $this->bookData())->assertSessionHasNoErrors();
        $this->assertTrue(Book::where('slug', 'mathematics-class-3')->exists());
        $this->assertTrue(Book::where('slug', 'mathematics-class-3-2')->exists());

        // Saving with the address left empty keeps it.
        $this->put('/admin/books/maths-grade-3', $this->bookData(['slug' => '']));
        $this->assertSame('maths-grade-3', $this->book->fresh()->slug);
    }

    public function test_categories_can_be_added_renamed_hidden_and_deleted(): void
    {
        $this->actingAs($this->admin);
        $this->post('/admin/categories', ['kind' => 'board', 'name' => 'Gujarat', 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->post('/admin/categories', ['kind' => 'board', 'name' => 'Gujarat'])->assertSessionHasErrors('name');
        $this->post('/admin/categories', ['kind' => 'class', 'name' => '11', 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->refreshSite();

        // Usable on a book, and shown in the menu.
        $this->put('/admin/books/maths-grade-3', $this->bookData(['boards' => ['Gujarat'], 'class' => '11']))->assertSessionHasNoErrors();
        $this->refreshSite();
        $this->get('/books?board=Gujarat')->assertOk()->assertSee('Gujarat <em>books</em>', false)->assertSee('Mathematics');
        $this->get('/books?class=11')->assertSee('Grade 11 <em>books</em>', false);

        // A new label changes what is read, not the link.
        $gujarat = Category::firstWhere(['kind' => 'board', 'name' => 'Gujarat']);
        $this->put('/admin/categories/'.$gujarat->id, ['label' => 'Gujarat Board', 'seo_title' => 'GSEB books', 'intro' => 'Books for Gujarat.', 'is_active' => '1']);
        $this->refreshSite();
        $this->get('/books?board=Gujarat')->assertSee('<title>GSEB books</title>', false)->assertSee('Books for Gujarat.')->assertSee('Gujarat Board <em>books</em>', false);

        // In use: refused. Hidden: out of the filters, but the book stays on sale and editable.
        $this->delete('/admin/categories/'.$gujarat->id)->assertSessionHas('error');
        $this->patch('/admin/categories/'.$gujarat->id.'/toggle');
        $this->refreshSite();
        $this->assertNotContains('Gujarat', Catalog::filters()['board']);
        $this->get('/books/maths-grade-3')->assertOk();
        $this->put('/admin/books/maths-grade-3', $this->bookData(['boards' => ['Gujarat'], 'class' => '11']))->assertSessionHasNoErrors();

        $this->put('/admin/books/maths-grade-3', $this->bookData());
        $this->delete('/admin/categories/'.$gujarat->id)->assertSessionHas('success');
        $this->assertNull($gujarat->fresh());
    }

    public function test_home_slider(): void
    {
        $this->get('/')->assertOk()->assertSee('<em>to the board exam.</em>', false)->assertDontSee('data-hero-dot', false);

        $this->actingAs($this->admin);
        $slide = ['title' => "Admissions <b>open</b>\n*Order now*", 'button_label' => 'Order', 'button_url' => '/books', 'is_active' => '1', 'sort_order' => 2];
        $this->post('/admin/slides', $slide)->assertSessionHasErrors('photo');
        $photo = fn () => UploadedFile::fake()->image('a.jpg', 2400, 1350);
        $this->post('/admin/slides', ['button_url' => 'javascript:alert(1)', 'photo' => $photo()] + $slide)->assertSessionHasErrors('button_url');
        $this->post('/admin/slides', ['photo' => $photo()] + $slide)->assertSessionHasNoErrors();

        $new = Slide::orderByDesc('id')->first();
        $this->assertFileExists(public_path($new->image));
        $this->get('/')->assertSee('<em>Order now</em>', false)->assertSee('Admissions &lt;b&gt;open', false)->assertSee('data-hero-dot', false);

        $this->patch('/admin/slides/'.$new->id.'/toggle');
        $this->get('/')->assertDontSee('Order now');
        $this->delete('/admin/slides/'.$new->id);
        $this->assertFileDoesNotExist(public_path($new->image));

        // Nothing left: the standard banner, and its photo stays on disk.
        $this->delete('/admin/slides/'.Slide::first()->id);
        $this->assertFileExists(public_path('images/site/hero-library.webp'));
        $this->get('/')->assertOk()->assertSee('From the first alphabet');
    }

    public function test_titles_and_announcement(): void
    {
        $this->actingAs($this->admin);
        $this->get('/')->assertDontSee('--header-h: 116px', false);
        $this->put('/admin/titles', ['home_seo_title' => 'My store title', 'home_releases_title' => 'Fresh *books*'])->assertSessionHasNoErrors();
        $this->put('/admin/settings', [
            'free_shipping_from' => 799,
            'announcement_on' => '1', 'announcement' => 'Free delivery above {free_shipping}',
        ])->assertSessionHasNoErrors();
        $this->refreshSite();

        $this->get('/')->assertSee('<title>My store title</title>', false)->assertSee('Fresh <em>books</em>', false)->assertSee('Free delivery above ₹799');
        $this->get('/books/maths-grade-3')->assertSee('prepaid orders above ₹799');
        $this->get('/policies/shipping')->assertSee('prepaid orders above ₹799')->assertDontSee('{shipping_fee}');
    }

    public function test_cash_on_delivery_switch(): void
    {
        $this->actingAs($this->admin)->put('/admin/settings', ['cod_enabled' => '0'])->assertSessionHasNoErrors();
        auth()->logout();
        $this->refreshSite();

        // Without Razorpay it stays on, or nobody could pay.
        config(['services.razorpay.key' => null, 'services.razorpay.secret' => null]);
        $this->assertTrue(Cart::codEnabled());
        $this->actingAs($this->admin)->get('/admin/settings')->assertSee('Razorpay keys are not set');
        auth()->logout();

        config(['services.razorpay.key' => 'rzp_test_x', 'services.razorpay.secret' => 's']);
        $this->post('/cart/items', ['slug' => 'maths-grade-3']);
        $this->get('/checkout')->assertOk()->assertDontSee('value="cod"', false)->assertDontSee('Cash on delivery');
        $this->post('/checkout', $this->checkoutData())->assertSessionHasErrors('payment_method');
        $this->assertSame(0, Order::count());
        $this->get('/books/maths-grade-3')->assertDontSee('Cash on delivery');
        $this->get('/policies/payment')->assertDontSee('Cash on delivery');

        // An unpaid online order cannot be moved to cash on delivery either.
        $order = Order::create(['number' => 'SP-9', 'subtotal' => 300, 'shipping' => 0, 'total' => 300, 'payment_status' => 'pending', 'status' => 'awaiting_payment', 'payment_method' => 'online'] + $this->checkoutData());
        $this->withSession(['my_orders' => ['SP-9']])->post('/checkout/pay/SP-9/cod')->assertRedirect(route('checkout.pay', 'SP-9'));
        $this->assertSame('online', $order->fresh()->payment_method);
    }

    public function test_the_last_copy_is_not_sold_twice(): void
    {
        Book::whereKey($this->book->id)->update(['stock' => 1]);
        Catalog::flush();
        $this->post('/cart/items', ['slug' => 'maths-grade-3']);
        $this->get('/checkout')->assertOk();

        // Someone else buys it after this checkout read the catalogue.
        Book::whereKey($this->book->id)->update(['stock' => 0]);
        $this->post('/checkout', $this->checkoutData())->assertRedirect('/cart')->assertSessionHas('error');

        $this->assertSame(0, Order::count());
        $this->assertSame(1, User::count(), 'no account is left behind by the failed order');
        $this->assertSame(0, $this->book->fresh()->stock);
        $this->get('/cart')->assertSee('sold out');
    }

    public function test_out_of_stock_structured_data(): void
    {
        $this->book->update(['stock' => 0]);
        Catalog::flush();
        $this->get('/books/maths-grade-3')->assertSee('schema.org/OutOfStock', false)->assertDontSee('aggregateRating');
        $this->get('/sitemap.xml')->assertSee('<lastmod>'.now()->toDateString().'</lastmod>', false);
        $this->get('/free-resources')->assertOk()->assertDontSee('href="#"', false);
    }
}
