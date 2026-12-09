<?php

namespace Tests\Feature;

use App\Mail\NewOrderAlert;
use App\Mail\OrderPlaced;
use App\Mail\OrderStatusUpdated;
use App\Mail\WelcomeCustomer;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use App\Support\Catalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** The whole buying journey: account, order, payment and every email on the way. */
class OrderFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Catalog::flush();
        Mail::fake();
        config(['site.notify_email' => 'orders@shop.test']);

        Book::create([
            'slug' => 'maths-grade-3', 'title' => 'Mathematics', 'subject' => 'Grade 3', 'subject_filter' => 'Mathematics',
            'class' => '3', 'section' => 'Primary', 'boards' => ['CBSE'], 'image' => '/images/x.webp',
            'mrp' => 400, 'price' => 300, 'stock' => 10,
        ]);
    }

    protected function tearDown(): void
    {
        Catalog::flush();
        parent::tearDown();
    }

    private function checkout(array $overrides = []): \Illuminate\Testing\TestResponse
    {
        $this->postJson('/cart/items', ['slug' => 'maths-grade-3', 'qty' => 2]);

        return $this->post('/checkout', [...[
            'name' => 'Asha Rao', 'email' => 'Asha@Example.com', 'phone' => '9876543210',
            'address_line1' => '12 Lake Road', 'city' => 'Hyderabad', 'state' => 'Telangana', 'pincode' => '500032',
            'payment_method' => 'cod',
        ], ...$overrides]);
    }

    public function test_guest_checkout_makes_an_account_and_sends_every_email(): void
    {
        $response = $this->checkout();

        $user = User::where('email', 'asha@example.com')->firstOrFail();
        $order = Order::firstOrFail();

        $this->assertSame('customer', $user->role);
        $this->assertSame('9876543210', $user->phone);
        $this->assertSame($user->id, $order->user_id);
        // Not signed in: nobody has proved they own the email yet. The order page still opens in this browser.
        $this->assertGuest();
        $response->assertRedirect(route('orders.show', $order->number));

        Mail::assertSent(WelcomeCustomer::class, fn ($m) => $m->hasTo('asha@example.com') && $m->setPasswordUrl !== null);
        Mail::assertSent(OrderPlaced::class, fn ($m) => $m->hasTo('asha@example.com') && $m->order->is($order));
        Mail::assertSent(NewOrderAlert::class, fn ($m) => $m->hasTo('orders@shop.test'));

        // The order page opens and the email content renders.
        $this->get(route('orders.show', $order->number))->assertOk()->assertSee($order->number);
        $this->assertStringContainsString($order->number, (new OrderPlaced($order))->render());
        $this->assertStringContainsString('Choose your password', (new WelcomeCustomer($user, 'https://example.com/x'))->render());
        $this->assertStringContainsString('Asha Rao', (new NewOrderAlert($order))->render());
    }

    public function test_the_set_password_link_from_the_welcome_email_lets_the_owner_sign_in(): void
    {
        $this->checkout();
        $url = null;
        Mail::assertSent(WelcomeCustomer::class, function ($m) use (&$url) {
            $url = $m->setPasswordUrl;

            return true;
        });

        $this->get($url)->assertOk();
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $token = basename(parse_url($url, PHP_URL_PATH));

        $this->post('/reset-password', [
            'token' => $token, 'email' => $query['email'], 'password' => 'newpass123', 'password_confirmation' => 'newpass123',
        ])->assertRedirect(route('login'));

        $this->post('/login', ['login' => '9876543210', 'password' => 'newpass123'])->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_guest_order_with_an_existing_email_joins_that_account_without_signing_in(): void
    {
        $existing = User::factory()->create(['email' => 'asha@example.com', 'phone' => '9000000000', 'role' => 'customer']);

        $this->checkout();

        $this->assertSame($existing->id, Order::first()->user_id);
        $this->assertGuest();
        $this->assertSame(1, User::count());
        Mail::assertNotSent(WelcomeCustomer::class);
        Mail::assertSent(OrderPlaced::class);
    }

    public function test_new_account_skips_a_mobile_number_another_account_uses(): void
    {
        User::factory()->create(['email' => 'other@example.com', 'phone' => '9876543210', 'role' => 'customer']);

        $this->checkout();

        $this->assertNull(User::where('email', 'asha@example.com')->value('phone'));
        $this->assertSame('9876543210', Order::first()->phone);
    }

    public function test_signed_in_customer_order_stays_on_their_account(): void
    {
        $user = User::factory()->create(['email' => 'me@example.com', 'phone' => '9111111111', 'role' => 'customer']);
        $this->actingAs($user);

        $this->checkout(['email' => 'someone.else@example.com']);

        $this->assertSame($user->id, Order::first()->user_id);
        $this->assertSame(1, User::count());
        Mail::assertSent(OrderPlaced::class, fn ($m) => $m->hasTo('someone.else@example.com'));
    }

    public function test_sign_up_sends_a_welcome_email(): void
    {
        $this->post('/register', [
            'name' => 'Ravi Kumar', 'email' => 'ravi@example.com', 'phone' => '9222222222',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ]);

        Mail::assertSent(WelcomeCustomer::class, fn ($m) => $m->hasTo('ravi@example.com') && $m->setPasswordUrl === null);
    }

    public function test_online_order_emails_only_after_payment(): void
    {
        config(['services.razorpay.key' => 'rzp_test_x', 'services.razorpay.secret' => 'sec']);
        $this->fakeRazorpay(fn (Order $o) => ['order_id' => 'order_abc', 'amount' => $o->total * 100, 'currency' => 'INR', 'status' => 'captured']);

        $this->checkout(['payment_method' => 'online'])->assertRedirect();
        $order = Order::firstOrFail();
        $this->assertSame('awaiting_payment', $order->status);
        Mail::assertNotSent(OrderPlaced::class);
        Mail::assertSent(WelcomeCustomer::class);

        $this->get(route('checkout.pay', $order->number))->assertOk();
        $this->post(route('checkout.verify', $order->number), [
            'razorpay_payment_id' => 'pay_1', 'razorpay_order_id' => 'order_abc',
            'razorpay_signature' => hash_hmac('sha256', 'order_abc|pay_1', 'sec'),
        ])->assertRedirect();

        $this->assertSame(['placed', 'paid'], [$order->fresh()->status, $order->fresh()->payment_status]);
        Mail::assertSent(OrderPlaced::class);
        Mail::assertSent(NewOrderAlert::class);
    }

    /* ---------- Payment cannot be faked from the browser ---------- */

    /** Razorpay API stand-in: creating an order returns order_abc; looking up pay_1 returns what $payment gives. */
    private function fakeRazorpay(\Closure $payment, int $lookupStatus = 200): void
    {
        config(['services.razorpay.key' => 'rzp_test_x', 'services.razorpay.secret' => 'sec']);
        Http::fake(function (\Illuminate\Http\Client\Request $request) use ($payment, $lookupStatus) {
            $url = $request->url();
            if (str_ends_with($url, '/orders')) {
                return Http::response(['id' => 'order_abc']);
            }
            if (str_ends_with($url, '/capture')) {
                return Http::response(['id' => 'pay_1', 'status' => 'captured']);
            }
            if (str_contains($url, '/payments/pay_1')) {
                return $lookupStatus === 200
                    ? Http::response(['id' => 'pay_1'] + $payment(Order::firstOrFail()))
                    : Http::response(['error' => 'x'], $lookupStatus);
            }

            return Http::response([], 404);
        });
    }

    private function payOnline(array $post = []): \Illuminate\Testing\TestResponse
    {
        $this->checkout(['payment_method' => 'online']);
        $order = Order::firstOrFail();
        $this->get(route('checkout.pay', $order->number));

        return $this->post(route('checkout.verify', $order->number), $post + [
            'razorpay_payment_id' => 'pay_1', 'razorpay_order_id' => 'order_abc',
            'razorpay_signature' => hash_hmac('sha256', 'order_abc|pay_1', 'sec'),
        ]);
    }

    public function test_prices_sent_from_the_browser_are_ignored(): void
    {
        $this->checkout(['total' => 1, 'subtotal' => 1, 'price' => 1, 'shipping' => 0, 'discount' => 500]);

        $order = Order::with('items')->firstOrFail();
        $this->assertSame(600, $order->subtotal);
        $this->assertSame(300, $order->items->first()->price);
        $this->assertSame(0, $order->discount);
        $this->assertSame(600 + $order->shipping, $order->total);
    }

    public function test_razorpay_is_asked_for_the_order_total_from_the_database(): void
    {
        $this->fakeRazorpay(fn () => []);
        $this->checkout(['payment_method' => 'online', 'total' => 1]);
        $order = Order::firstOrFail();
        $this->get(route('checkout.pay', $order->number))->assertOk();

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/orders') && $r['amount'] === $order->total * 100);
    }

    public function test_forged_signature_does_not_mark_paid(): void
    {
        $this->fakeRazorpay(fn (Order $o) => ['order_id' => 'order_abc', 'amount' => $o->total * 100, 'currency' => 'INR', 'status' => 'captured']);
        $this->payOnline(['razorpay_signature' => hash_hmac('sha256', 'order_abc|pay_1', 'guessed-secret')]);

        $this->assertNotSame('paid', Order::first()->payment_status);
        Mail::assertNotSent(OrderPlaced::class);
    }

    public function test_signature_for_another_razorpay_order_does_not_mark_paid(): void
    {
        $this->fakeRazorpay(fn (Order $o) => ['order_id' => 'order_other', 'amount' => $o->total * 100, 'currency' => 'INR', 'status' => 'captured']);
        $this->payOnline(['razorpay_order_id' => 'order_other', 'razorpay_signature' => hash_hmac('sha256', 'order_other|pay_1', 'sec')]);

        $this->assertNotSame('paid', Order::first()->payment_status);
    }

    public function test_payment_for_a_smaller_amount_does_not_mark_paid(): void
    {
        $this->fakeRazorpay(fn (Order $o) => ['order_id' => 'order_abc', 'amount' => 100, 'currency' => 'INR', 'status' => 'captured']);
        $this->payOnline()->assertRedirect();

        $this->assertSame(['awaiting_payment', 'failed'], [Order::first()->status, Order::first()->payment_status]);
    }

    public function test_failed_payment_does_not_mark_paid(): void
    {
        $this->fakeRazorpay(fn (Order $o) => ['order_id' => 'order_abc', 'amount' => $o->total * 100, 'currency' => 'INR', 'status' => 'failed']);
        $this->payOnline();

        $this->assertNotSame('paid', Order::first()->payment_status);
    }

    public function test_authorised_payment_is_captured_then_marked_paid(): void
    {
        $this->fakeRazorpay(fn (Order $o) => ['order_id' => 'order_abc', 'amount' => $o->total * 100, 'currency' => 'INR', 'status' => 'authorized']);
        $this->payOnline();

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/payments/pay_1/capture'));
        $this->assertSame('paid', Order::first()->payment_status);
    }

    public function test_when_razorpay_cannot_be_reached_the_order_waits_for_the_webhook(): void
    {
        $this->fakeRazorpay(fn () => [], 503);
        $this->payOnline();

        $this->assertSame('awaiting_payment', Order::first()->status);
        $this->assertNotSame('paid', Order::first()->payment_status);
        Mail::assertNotSent(OrderPlaced::class);
    }

    public function test_someone_else_cannot_confirm_payment_for_an_order(): void
    {
        $this->fakeRazorpay(fn (Order $o) => ['order_id' => 'order_abc', 'amount' => $o->total * 100, 'currency' => 'INR', 'status' => 'captured']);
        $this->checkout(['payment_method' => 'online']);
        $order = Order::firstOrFail();
        $this->get(route('checkout.pay', $order->number));

        // A different browser, with no link to this order.
        $this->flushSession();
        $this->post(route('checkout.verify', $order->number), [
            'razorpay_payment_id' => 'pay_1', 'razorpay_order_id' => 'order_abc',
            'razorpay_signature' => hash_hmac('sha256', 'order_abc|pay_1', 'sec'),
        ])->assertNotFound();
    }

    public function test_webhook_with_a_forged_signature_is_refused(): void
    {
        config(['services.razorpay.webhook_secret' => 'whsec']);
        $this->fakeRazorpay(fn () => []);
        $this->checkout(['payment_method' => 'online']);
        $order = Order::firstOrFail();
        $this->get(route('checkout.pay', $order->number));

        $body = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_x', 'order_id' => 'order_abc', 'amount' => $order->total * 100]]]]);
        $this->call('POST', route('webhooks.razorpay'), [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'wrong')], $body)->assertStatus(400);

        $this->assertNotSame('paid', $order->fresh()->payment_status);
    }

    public function test_clear_orders_seeder_wipes_shop_activity_and_keeps_the_rest(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $coupon = \App\Models\Coupon::create(['code' => 'SAVE10', 'type' => 'percent', 'value' => 10, 'used_count' => 3, 'is_active' => true]);
        $this->checkout(); // 2 books, stock 10 -> 8
        $this->post('/contact', ['name' => 'Ravi', 'email' => 'ravi@example.com', 'topic' => 'A book', 'message' => 'Hello']);
        $this->assertSame(8, Book::first()->stock);

        $this->seed(\Database\Seeders\ClearOrdersSeeder::class);

        $this->assertSame([0, 0, 0], [Order::count(), \App\Models\OrderItem::count(), \App\Models\Enquiry::count()]);
        $this->assertSame([$admin->id], User::pluck('id')->all());
        $this->assertSame([10, 0], [Book::first()->stock, Book::first()->sold_count]);
        $this->assertSame(0, $coupon->fresh()->used_count);
    }

    public function test_checkout_message_does_not_reveal_whether_an_account_exists(): void
    {
        $this->checkout(['email' => 'new@example.com']);
        $new = session('status');

        User::factory()->create(['email' => 'old@example.com', 'phone' => '9000000001', 'role' => 'customer']);
        User::factory()->create(['email' => 'boss@example.com', 'phone' => '9000000002', 'role' => 'admin']);
        $this->checkout(['email' => 'old@example.com']);
        $old = session('status');
        $this->checkout(['email' => 'boss@example.com']);
        $admin = session('status');

        $strip = fn ($s) => str_replace(['new@example.com', 'old@example.com', 'boss@example.com'], '', $s);
        $this->assertNotEmpty($new);
        $this->assertSame($strip($new), $strip($old));
        $this->assertSame($strip($new), $strip($admin));
    }

    public function test_customer_text_in_emails_cannot_become_a_link(): void
    {
        $this->checkout(['name' => 'Asha [Claim prize](https://evil.test)', 'address_line1' => '<a href="https://evil.test">x</a> 12 Lake Road']);
        $html = (new OrderPlaced(Order::first()))->render();

        foreach ([$html, (new NewOrderAlert(Order::first()))->render()] as $mail) {
            $this->assertDoesNotMatchRegularExpression('/<a [^>]*href="https:\/\/evil\.test"/', $mail);
            $this->assertStringContainsString('[Claim prize](https://evil.test)', $mail);
        }
    }

    public function test_status_change_emails_the_customer(): void
    {
        $this->checkout();
        $order = Order::first();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->patch('/admin/orders/'.$order->id, ['status' => 'shipped', 'tracking_number' => 'AWB123']);

        Mail::assertSent(OrderStatusUpdated::class, fn ($m) => $m->hasTo('asha@example.com') && str_contains($m->line, 'AWB123'));

        // Without SMTP the admin panel warns that no emails go out.
        config(['mail.default' => 'log']);
        $this->get('/admin/orders')->assertSee('Emails are not being sent');
        config(['mail.default' => 'smtp']);
        $this->get('/admin/orders')->assertDontSee('Emails are not being sent');
    }
}
