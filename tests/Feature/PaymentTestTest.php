<?php

namespace Tests\Feature;

use App\Models\Book;
use App\Models\Order;
use App\Support\PaymentTest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** The temporary Rs 2 item: a real payment from its own link, and nowhere else in the shop. */
class PaymentTestTest extends TestCase
{
    use RefreshDatabase;

    private const LINK = '/cbse/checkout/'.PaymentTest::SLUG;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-02 10:00:00');
        config(['services.razorpay.key' => 'rzp_test_x', 'services.razorpay.secret' => 'secret', 'site.shipping.fee' => 49]);
        Http::fake(['api.razorpay.com/v1/orders' => Http::response(['id' => 'order_T1'])]);
        Book::create(['slug' => 'smart-scores-maths-10', 'title' => 'Smart Scores', 'subject' => 'Mathematics', 'subject_filter' => 'Mathematics', 'series' => 'Smart Scores', 'class' => '10', 'section' => 'CBSE High School',
            'boards' => ['CBSE'], 'type' => 'Guides', 'image' => '/images/x.webp', 'mrp' => 1119, 'price' => 451, 'stock' => 10, 'is_active' => true]);
    }

    private function order(array $items)
    {
        return $this->post('/cbse/order', ['items' => $items, 'name' => 'Test Order', 'phone' => '9876543210', 'email' => 'buyer@example.com',
            'address' => 'House 1, Test street', 'city' => 'Hyderabad', 'state' => 'Telangana', 'pincode' => '500001']);
    }

    public function test_it_goes_to_razorpay_for_two_rupees_with_free_delivery(): void
    {
        $this->get(self::LINK)->assertOk()->assertSee('Payment test');
        $this->postJson('/cbse/quote', ['items' => [PaymentTest::SLUG => 1], 'state' => 'Telangana', 'pincode' => '500001'])
            ->assertOk()->assertJson(['total' => 2, 'shipping' => 0]);

        $this->order([PaymentTest::SLUG => 1])->assertSessionHasNoErrors();
        $order = Order::firstOrFail();
        $this->assertSame([2, 0, 'online'], [(int) $order->total, (int) $order->shipping, $order->payment_method]);

        $this->get('/checkout/pay/'.$order->number)->assertOk()->assertSee('order_T1');
        Http::assertSent(fn ($request) => $request['amount'] === 200);
    }

    public function test_no_shop_page_lists_it_and_real_books_still_pay_delivery(): void
    {
        $this->get(self::LINK)->assertOk();
        $this->assertTrue(Book::where('slug', PaymentTest::SLUG)->exists());

        foreach (['/cbse', '/cbse/books/smart-scores-maths-10', '/books', '/sitemap.xml'] as $page) {
            $this->get($page)->assertOk()->assertDontSee(PaymentTest::SLUG, false);
        }
        $this->get('/books/'.PaymentTest::SLUG)->assertNotFound();

        $this->postJson('/cbse/quote', ['items' => [PaymentTest::SLUG => 1, 'smart-scores-maths-10' => 1], 'state' => 'Telangana', 'pincode' => '500001'])
            ->assertOk()->assertJson(['total' => 502, 'shipping' => 49]);
    }

    public function test_the_link_closes_on_its_own(): void
    {
        $this->get(self::LINK)->assertOk();
        $this->travelTo('2027-01-08 00:00:01');

        $this->get(self::LINK)->assertNotFound();
        $this->order([PaymentTest::SLUG => 1])->assertSessionHasErrors('items');
        $this->assertSame(0, Order::count());
    }
}
