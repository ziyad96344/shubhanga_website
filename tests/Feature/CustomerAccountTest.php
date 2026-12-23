<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Book;
use App\Models\Order;
use App\Models\User;
use App\Support\Catalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    private Book $book;

    protected function setUp(): void
    {
        parent::setUp();
        Catalog::flush();

        $this->book = Book::create([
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

    private function customer(array $attrs = []): User
    {
        return User::factory()->create($attrs + ['phone' => '9876543210', 'role' => 'customer']);
    }

    private function checkoutData(array $overrides = []): array
    {
        return $overrides + [
            'name' => 'Asha Rao', 'email' => 'asha@example.com', 'phone' => '9876543210',
            'address_line1' => '12 Lake Road', 'city' => 'Hyderabad', 'state' => 'Telangana', 'pincode' => '500032',
            'payment_method' => 'cod',
        ];
    }

    public function test_customer_can_register_and_lands_in_account(): void
    {
        $this->post('/register', [
            'name' => 'Asha Rao', 'email' => 'Asha@Example.com', 'phone' => '9876543210',
            'password' => 'secret123', 'password_confirmation' => 'secret123',
        ])->assertRedirect(route('account.dashboard'));

        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', ['email' => 'asha@example.com', 'role' => 'customer']);
        $this->get('/account')->assertOk()->assertSee('Recent');
    }

    public function test_customer_can_sign_in_with_mobile_number(): void
    {
        $user = $this->customer();

        $this->post('/login', ['login' => '+91 98765 43210', 'password' => 'password'])
            ->assertRedirect(route('account.dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->customer();

        $this->post('/login', ['login' => '9876543210', 'password' => 'nope'])->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_account_pages_need_sign_in_and_send_guests_to_customer_login(): void
    {
        $this->get('/account/orders')->assertRedirect(route('login'));
        $this->get('/admin')->assertRedirect(route('admin.login'));
    }

    public function test_guest_cart_merges_into_saved_cart_on_sign_in(): void
    {
        $user = $this->customer(['cart' => ['maths-grade-3' => 1]]);

        $this->postJson('/cart/items', ['slug' => 'maths-grade-3', 'qty' => 3])->assertOk();
        $this->post('/login', ['login' => $user->email, 'password' => 'password']);

        $this->assertSame(['maths-grade-3' => 3], $user->fresh()->cart);
        $this->getJson('/cart/summary')->assertJsonPath('count', 3);
    }

    public function test_signed_in_checkout_links_order_and_saves_address(): void
    {
        $user = $this->customer();
        $this->actingAs($user)->postJson('/cart/items', ['slug' => 'maths-grade-3', 'qty' => 2]);

        $response = $this->post('/checkout', $this->checkoutData(['save_address' => '1']));

        $order = Order::firstOrFail();
        $response->assertRedirect(route('account.orders.show', ['number' => $order->number, 'placed' => 1]));
        $this->assertSame($user->id, $order->user_id);
        $this->assertSame(8, $this->book->fresh()->stock);
        $this->assertDatabaseHas('addresses', ['user_id' => $user->id, 'pincode' => '500032', 'is_default' => true]);
        $this->assertNull($user->fresh()->cart);

        $this->get(route('account.orders.show', $order->number))->assertOk()->assertSee($order->number);
        $this->get(route('account.orders.invoice', $order->number))->assertOk()->assertHeader('content-type', 'application/pdf');
    }

    public function test_checkout_with_saved_address_uses_its_fields(): void
    {
        $user = $this->customer();
        $address = $user->addresses()->create([
            'label' => 'School', 'name' => 'Ravi Rao', 'phone' => '9123456780', 'address_line1' => 'DPS Campus',
            'city' => 'Pune', 'state' => 'Maharashtra', 'pincode' => '411001', 'is_default' => true,
        ]);
        $this->actingAs($user)->postJson('/cart/items', ['slug' => 'maths-grade-3']);

        $this->post('/checkout', [
            'address_id' => $address->id, 'name' => 'x', 'email' => 'asha@example.com', 'phone' => '9876543210', 'payment_method' => 'cod',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('orders', ['user_id' => $user->id, 'city' => 'Pune', 'name' => 'Ravi Rao']);
    }

    public function test_customer_cannot_see_someone_elses_order(): void
    {
        $owner = $this->customer();
        $other = User::factory()->create(['phone' => '9000000001']);
        $order = Order::create($this->checkoutData() + ['user_id' => $owner->id, 'number' => 'SP-26-AAAAAA', 'subtotal' => 300, 'shipping' => 49, 'total' => 349]);

        $this->actingAs($other)->get(route('account.orders.show', $order->number))->assertNotFound();
        $this->actingAs($other)->post(route('account.orders.cancel', $order->number), ['reason' => 'x'])->assertNotFound();
    }

    public function test_customer_can_cancel_and_stock_returns(): void
    {
        $user = $this->customer();
        $this->actingAs($user)->postJson('/cart/items', ['slug' => 'maths-grade-3', 'qty' => 2]);
        $this->post('/checkout', $this->checkoutData());
        $order = Order::firstOrFail();

        $this->post(route('account.orders.cancel', $order->number), ['reason' => 'Ordered by mistake'])->assertSessionHas('status');

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame(10, $this->book->fresh()->stock);

        // Back on the just-placed URL, a cancelled order shows no thank-you banner.
        $this->get(route('account.orders.show', [$order->number, 'placed' => 1]))
            ->assertOk()
            ->assertDontSee('Your order is confirmed.');
    }

    public function test_buy_now_puts_the_book_in_the_cart_and_opens_checkout(): void
    {
        $this->post('/buy-now', ['slug' => 'maths-grade-3', 'qty' => 3])->assertRedirect(route('checkout.show'));
        $this->assertSame(['maths-grade-3' => 3], session('cart'));

        $this->get('/books/maths-grade-3')->assertSee('Buy now');

        $this->book->update(['stock' => 0]);
        Catalog::flush();
        $this->post('/buy-now', ['slug' => 'maths-grade-3'])->assertSessionHas('error');
    }

    public function test_hidden_book_link_moves_to_its_grade_list(): void
    {
        $this->book->update(['is_active' => false]);
        \App\Support\Catalog::flush();

        $this->get('/books/'.$this->book->slug)->assertRedirect(route('books.index', ['class' => $this->book->class]))->assertStatus(301);
        $this->get('/books/no-such-book')->assertNotFound();
    }

    public function test_packed_order_cannot_be_cancelled_by_customer(): void
    {
        $user = $this->customer();
        $order = Order::create($this->checkoutData() + ['user_id' => $user->id, 'number' => 'SP-26-BBBBBB', 'subtotal' => 300, 'shipping' => 49, 'total' => 349, 'status' => 'packed']);

        $this->actingAs($user)->post(route('account.orders.cancel', $order->number), ['reason' => 'x'])->assertSessionHas('error');
        $this->assertSame('packed', $order->fresh()->status);
    }

    public function test_reorder_puts_books_back_in_cart(): void
    {
        $user = $this->customer();
        $order = Order::create($this->checkoutData() + ['user_id' => $user->id, 'number' => 'SP-26-CCCCCC', 'subtotal' => 600, 'shipping' => 0, 'total' => 600, 'status' => 'delivered']);
        $order->items()->create(['slug' => 'maths-grade-3', 'name' => 'Maths', 'price' => 300, 'qty' => 2, 'line_total' => 600]);

        $this->actingAs($user)->post(route('account.orders.reorder', $order->number))->assertRedirect(route('cart.show'));
        $this->getJson('/cart/summary')->assertJsonPath('count', 2);
    }

    public function test_address_book_crud_keeps_one_default(): void
    {
        $user = $this->customer();
        $data = ['label' => 'Home', 'name' => 'Asha', 'phone' => '9876543210', 'address_line1' => 'A', 'city' => 'B', 'state' => 'Goa', 'pincode' => '403001'];

        $this->actingAs($user)->post(route('account.addresses.store'), $data)->assertRedirect(route('account.addresses'));
        $this->post(route('account.addresses.store'), ['label' => 'Work'] + $data + ['is_default' => '1']);

        $this->assertSame(1, $user->addresses()->where('is_default', true)->count());
        $this->assertSame('Work', $user->defaultAddress->label);

        $first = $user->addresses()->where('label', 'Home')->first();
        $this->patch(route('account.addresses.default', $first));
        $this->assertTrue($first->fresh()->is_default);

        $other = User::factory()->create(['phone' => '9000000002']);
        $this->actingAs($other)->delete(route('account.addresses.destroy', $first))->assertNotFound();
    }

    public function test_wishlist_toggle(): void
    {
        $user = $this->customer();

        $this->actingAs($user)->postJson(route('account.wishlist.toggle', 'maths-grade-3'))->assertJson(['saved' => true]);
        $this->get(route('account.wishlist'))->assertOk()->assertSee('Mathematics');
        $this->postJson(route('account.wishlist.toggle', 'maths-grade-3'))->assertJson(['saved' => false]);
        $this->postJson(route('account.wishlist.toggle', 'no-such-book'))->assertNotFound();
    }

    public function test_profile_and_password_change(): void
    {
        $user = $this->customer();

        $this->actingAs($user)->put(route('account.profile.update'), ['name' => 'New Name', 'email' => 'new@example.com', 'phone' => '9111111111'])
            ->assertSessionHasNoErrors();
        $this->assertSame('New Name', $user->fresh()->name);

        $this->put(route('account.password.change'), ['current_password' => 'wrong', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertSessionHasErrorsIn('password', 'current_password');
        $this->put(route('account.password.change'), ['current_password' => 'password', 'password' => 'newpass123', 'password_confirmation' => 'newpass123'])
            ->assertSessionHasNoErrors();
    }

    public function test_password_reset_link_is_sent(): void
    {
        \Illuminate\Support\Facades\Notification::fake();
        $user = $this->customer();

        $this->post('/forgot-password', ['email' => $user->email])->assertSessionHas('status');

        \Illuminate\Support\Facades\Notification::assertSentTo($user, \Illuminate\Auth\Notifications\ResetPassword::class);
    }

    /* ---------------- Razorpay ---------------- */

    private function onlineOrder(?User $user = null): Order
    {
        config(['services.razorpay.key' => 'rzp_test_x', 'services.razorpay.secret' => 'sec', 'services.razorpay.webhook_secret' => 'whsec']);

        $order = Order::create($this->checkoutData(['payment_method' => 'online']) + [
            'user_id' => $user?->id, 'number' => 'SP-26-DDDDDD', 'subtotal' => 600, 'shipping' => 0, 'total' => 600,
            'status' => 'awaiting_payment', 'razorpay_order_id' => 'order_123',
        ]);
        $order->items()->create(['slug' => 'maths-grade-3', 'name' => 'Maths', 'price' => 300, 'qty' => 2, 'line_total' => 600]);

        return $order;
    }

    public function test_payment_callback_with_valid_signature_marks_paid(): void
    {
        $user = $this->customer();
        $order = $this->onlineOrder($user);
        $signature = hash_hmac('sha256', 'order_123|pay_1', 'sec');
        Http::fake(['api.razorpay.com/v1/payments/pay_1' => Http::response(['id' => 'pay_1', 'order_id' => 'order_123', 'amount' => 60000, 'currency' => 'INR', 'status' => 'captured'])]);

        $this->actingAs($user)->post(route('checkout.verify', $order->number), [
            'razorpay_payment_id' => 'pay_1', 'razorpay_order_id' => 'order_123', 'razorpay_signature' => $signature,
        ])->assertRedirect(route('account.orders.show', ['number' => $order->number, 'placed' => 1]));

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('placed', $order->status);
        $this->assertNotNull($order->paid_at);
    }

    public function test_payment_callback_with_bad_signature_is_refused(): void
    {
        $user = $this->customer();
        $order = $this->onlineOrder($user);

        $this->actingAs($user)->post(route('checkout.verify', $order->number), [
            'razorpay_payment_id' => 'pay_1', 'razorpay_order_id' => 'order_123', 'razorpay_signature' => 'forged',
        ])->assertRedirect(route('checkout.pay', $order->number));

        $this->assertSame('failed', $order->fresh()->payment_status);
    }

    public function test_webhook_marks_paid_once_and_rejects_bad_signature(): void
    {
        $order = $this->onlineOrder();
        $body = json_encode(['event' => 'payment.captured', 'payload' => ['payment' => ['entity' => ['id' => 'pay_9', 'order_id' => 'order_123', 'amount' => 60000]]]]);

        $this->call('POST', '/webhooks/razorpay', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => 'bad'], $body)->assertStatus(400);
        $this->assertSame('pending', $order->fresh()->payment_status);

        $headers = ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'whsec')];
        $this->call('POST', '/webhooks/razorpay', [], [], [], $headers, $body)->assertOk();
        $this->call('POST', '/webhooks/razorpay', [], [], [], $headers, $body)->assertOk();

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('pay_9', $order->razorpay_payment_id);
    }

    public function test_cancelling_paid_order_refunds_through_razorpay(): void
    {
        Http::fake(['api.razorpay.com/v1/payments/pay_1/refund' => Http::response(['id' => 'rfnd_1'])]);
        $user = $this->customer();
        $order = $this->onlineOrder($user);
        $order->update(['payment_status' => 'paid', 'status' => 'placed', 'razorpay_payment_id' => 'pay_1']);

        $this->actingAs($user)->post(route('account.orders.cancel', $order->number), ['reason' => 'Ordered by mistake']);

        $order->refresh();
        $this->assertSame('cancelled', $order->status);
        $this->assertSame('refunded', $order->payment_status);
        $this->assertSame('rfnd_1', $order->razorpay_refund_id);
        Http::assertSent(fn ($r) => $r['amount'] === 60000);
    }

    public function test_unpaid_order_can_switch_to_cod(): void
    {
        $user = $this->customer();
        $order = $this->onlineOrder($user);

        $this->actingAs($user)->post(route('checkout.cod', $order->number));

        $order->refresh();
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame('placed', $order->status);
        $this->assertSame(649, $order->total);
    }

    public function test_expire_command_cancels_stale_unpaid_orders(): void
    {
        $order = $this->onlineOrder();
        $order->forceFill(['created_at' => now()->subHours(7)])->save();

        $this->artisan('orders:expire-unpaid')->assertSuccessful();

        $this->assertSame('cancelled', $order->fresh()->status);
    }
}
