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
        Http::fake(['api.razorpay.com/*' => Http::response(['id' => 'order_abc'])]);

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
