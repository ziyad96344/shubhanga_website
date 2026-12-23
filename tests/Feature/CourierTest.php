<?php

namespace Tests\Feature;

use App\Mail\OrderInvoice;
use App\Mail\OrderPlaced;
use App\Mail\OrderStatusUpdated;
use App\Models\Book;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use App\Support\Orders;
use App\Support\Shipments;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as Sent;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Shiprocket and Delhivery parcels, the status rules and the PDF invoice. No request leaves the machine. */
class CourierTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private Book $book;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Http::preventStrayRequests();
        Cache::flush();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->book = Book::create(['slug' => 'maths-3', 'title' => 'Maths', 'subject_filter' => 'Maths', 'class' => '3', 'section' => 'Primary', 'boards' => ['CBSE'],
            'image' => '/images/x.webp', 'mrp' => 400, 'price' => 300, 'stock' => 10, 'weight' => 250, 'is_active' => true]);
    }

    private function connect(string $partner): void
    {
        config(['services.courier' => ['provider' => $partner, 'shiprocket_email' => 'api@shop.test', 'shiprocket_password' => 'pw', 'shiprocket_pickup' => 'Store',
            'delhivery_token' => 'tok', 'delhivery_pickup' => 'Store', 'delhivery_test' => false] + config('services.courier')]);
    }

    private function order(array $more = []): Order
    {
        $order = Order::create($more + ['number' => Order::newNumber(), 'name' => 'Asha Rao', 'email' => 'asha@example.com', 'phone' => '9876543210',
            'address_line1' => '12 Lake Road; #4 & 5', 'city' => 'Hyderabad', 'state' => 'Telangana', 'pincode' => '500032',
            'subtotal' => 600, 'shipping' => 49, 'discount' => 60, 'total' => 589, 'payment_method' => 'cod', 'payment_status' => 'pending', 'status' => 'placed']);
        $order->items()->create(['slug' => 'maths-3', 'name' => 'Maths', 'meta' => 'Grade 3', 'price' => 300, 'qty' => 2, 'line_total' => 600]);

        return $order;
    }

    private function book(Order $order, string $partner, array $more = [])
    {
        return $this->actingAs($this->admin)->post(route('admin.orders.parcel', $order), $more + ['partner' => $partner, 'weight' => 600, 'length' => 30, 'breadth' => 24, 'height' => 6, 'pickup_date' => now()->addDay()->toDateString()]);
    }

    public function test_the_partner_is_set_up_in_settings_and_secrets_stay_hidden(): void
    {
        $order = $this->order();
        $this->actingAs($this->admin)->get(route('admin.orders.show', $order))->assertOk()->assertDontSee('p-partner')->assertSee('connect Shiprocket or Delhivery');

        $box = ['courier_packing_grams' => 100, 'courier_length' => 30, 'courier_breadth' => 24, 'courier_height' => 6];
        $this->put(route('admin.courier.update'), $box + ['courier_provider' => 'delhivery'])->assertSessionHasErrors(['delhivery_token', 'delhivery_pickup'])->assertSessionDoesntHaveErrors('shiprocket_email');
        // A mistake elsewhere on the form must not leave the token in the session.
        $this->put(route('admin.courier.update'), $box + ['courier_provider' => 'delhivery', 'delhivery_token' => 'very-secret'])->assertSessionHasErrors('delhivery_pickup');
        $this->assertArrayNotHasKey('delhivery_token', session()->getOldInput());
        $this->assertContains('razorpay_secret', Setting::secrets());
        $good = $box + ['courier_provider' => 'delhivery', 'delhivery_token' => 'very-secret', 'delhivery_pickup' => 'Store'];
        $this->put(route('admin.courier.update'), $good)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('settings', ['value' => 'very-secret']);

        Setting::applyToConfig();
        $this->assertSame(['delhivery' => 'Delhivery'], Shipments::available());
        $this->get(route('admin.courier'))->assertOk()->assertDontSee('very-secret')->assertSee(route('webhooks.courier'));
        // Saved already, so the empty secret field is fine.
        $this->put(route('admin.courier.update'), ['delhivery_token' => ''] + $good)->assertSessionHasNoErrors();
        // Two books of 250 g and 100 g of packing.
        $this->get(route('admin.orders.show', $order))->assertSee('p-partner')->assertSee('value="600"', false);

        $this->book->update(['weight' => null]);
        $this->assertNull(Shipments::weight($order->load('items')));

        $staff = User::factory()->create(['role' => 'staff', 'permissions' => ['orders']]);
        $this->actingAs($staff)->get(route('admin.courier'))->assertForbidden();
    }

    public function test_shiprocket_carries_on_after_a_failure_and_cancels(): void
    {
        $this->connect('shiprocket');
        $order = $this->order();
        $wallet = true;
        Http::fake([
            '*/auth/login' => Http::response(['token' => 'jwt']),
            '*/orders/create/adhoc' => Http::response(['order_id' => 11, 'shipment_id' => 22, 'awb_code' => null]),
            '*/courier/assign/awb' => function () use (&$wallet) {
                return $wallet ? Http::response(['status_code' => 350, 'message' => 'Recharge']) : Http::response(['awb_assign_status' => 1, 'response' => ['data' => ['awb_code' => 'SR99', 'courier_name' => 'Xpressbees']]]);
            },
            '*/courier/track/shipment/*' => Http::response(['tracking_data' => ['track_status' => 0]]),
            '*/courier/generate/pickup' => Http::response(['pickup_status' => 1]),
            '*/courier/generate/label' => Http::response(['label_created' => 1, 'label_url' => 'https://files.example/label.pdf']),
            '*/orders/cancel' => Http::response(['status_code' => 200]),
        ]);

        $this->book($order, 'shiprocket')->assertSessionHas('error', fn ($e) => str_contains($e, 'wallet'));
        $this->assertSame(['22', null, 'placed'], [$order->refresh()->courier_shipment_id, $order->tracking_number, $order->status]);
        $this->get(route('admin.orders.show', $order))->assertSee('Try again');

        $wallet = false;
        $this->book($order, 'shiprocket')->assertSessionHas('success');
        $this->assertSame(['SR99', 'Xpressbees', 'packed'], [$order->refresh()->tracking_number, $order->courier, $order->status]);
        $this->assertCount(1, Http::recorded(fn (Sent $r) => str_ends_with($r->url(), '/orders/create/adhoc')));
        // Rupees as they are, never paise.
        Http::assertSent(fn (Sent $r) => str_ends_with($r->url(), '/orders/create/adhoc') && $r['payment_method'] === 'COD' && $r['sub_total'] == 589
            && $r['order_items'][0]['selling_price'] == 270 && $r['weight'] == 0.6 && $r['billing_phone'] === '9876543210');

        $this->assertStringNotContainsString('jwt', (string) Cache::get('shiprocket_token'));
        $this->assertCount(1, Http::recorded(fn (Sent $r) => str_ends_with($r->url(), '/auth/login')));

        $this->get(route('admin.orders.edit', $order))->assertForbidden();
        $this->get(route('admin.orders.show', $order))->assertOk()->assertSee('SR99');
        $this->get(route('admin.orders.parcel.label', $order))->assertRedirect('https://files.example/label.pdf');
        $this->delete(route('admin.orders.parcel.cancel', $order))->assertSessionHas('success');
        $this->assertSame([null, null, 1], [$order->refresh()->tracking_number, $order->courier_provider, $order->courier_attempt]);
    }

    public function test_delhivery_tracking_moves_the_order_to_delivered_and_paid(): void
    {
        $this->connect('delhivery');
        $order = $this->order();
        $status = ['Status' => 'In Transit', 'StatusType' => 'UD'];
        Http::fake([
            '*/api/cmu/create.json' => Http::response(['success' => true, 'packages' => [['waybill' => 'DL1', 'status' => 'Success', 'remarks' => ['']]]]),
            '*/fm/request/new/' => Http::response(['pickup_id' => 5]),
            '*/api/v1/packages/json/*' => function () use (&$status) {
                return Http::response(['ShipmentData' => [['Shipment' => ['AWB' => 'DL1', 'Status' => $status]]]]);
            },
        ]);

        $this->book($order, 'delhivery')->assertSessionHas('success');
        Http::assertSent(function (Sent $r) {
            if (! str_ends_with($r->url(), 'create.json')) {
                return false;
            }
            $parcel = json_decode(substr($r->body(), strlen('format=json&data=')), true)['shipments'][0];

            return $parcel['cod_amount'] === '589' && $parcel['payment_mode'] === 'COD' && ! preg_match('/[&#%;\\\\]/', $parcel['add']) && $r->hasHeader('Authorization', 'Token tok');
        });

        // Typing over the courier's own numbers does nothing.
        $this->patch(route('admin.orders.update', $order), ['status' => 'packed', 'tracking_number' => 'X']);
        $this->assertSame('DL1', $order->refresh()->tracking_number);

        $this->postJson('/webhooks/courier', ['Shipment' => ['AWB' => 'DL1']])->assertUnauthorized();
        $hook = fn () => $this->postJson('/webhooks/courier', ['Shipment' => ['AWB' => 'DL1', 'Status' => ['Status' => 'Delivered']]], ['x-api-key' => Shipments::webhookToken()])->assertOk();

        // The message says delivered, the partner's API says in transit: the API counts.
        $hook();
        $this->assertSame('shipped', $order->refresh()->status);
        $status = ['Status' => 'Dispatched', 'StatusType' => 'UD'];
        $hook();
        $this->assertSame('out_for_delivery', $order->refresh()->status);
        Mail::assertSent(OrderStatusUpdated::class, fn ($m) => str_contains($m->line, '₹589 ready'));
        // Coming back: staff are told, the order stays.
        $status = ['Status' => 'In Transit', 'StatusType' => 'RT'];
        $hook();
        $this->assertSame('out_for_delivery', $order->refresh()->status);
        $this->assertTrue($order->events()->where('text', 'like', 'Courier:%')->exists());

        // The half-hourly command does the same as the webhook.
        $status = ['Status' => 'Delivered', 'StatusType' => 'DL'];
        $this->travel(31)->minutes();
        $this->artisan('orders:sync-parcels')->assertSuccessful();
        $this->assertSame(['delivered', 'paid'], [$order->refresh()->status, $order->payment_status]);
        $this->postJson('/webhooks/courier', ['awb' => '123456'], ['x-api-key' => Shipments::webhookToken()])->assertOk();
    }

    public function test_a_refused_parcel_leaves_the_order_as_it_was_and_unpaid_orders_are_not_booked(): void
    {
        $this->connect('delhivery');
        Http::fake(['*/api/cmu/create.json' => Http::response(['success' => false, 'packages' => [['waybill' => '', 'status' => 'Fail', 'remarks' => ['Pincode not serviceable']]]])]);
        $order = $this->order(['courier' => 'DTDC']);
        $this->book($order, 'delhivery')->assertSessionHas('error', fn ($e) => str_contains($e, 'Pincode not serviceable'));
        $this->assertSame([null, 'placed', 'DTDC'], [$order->refresh()->courier_provider, $order->status, $order->courier]);

        $this->book($this->order(['payment_method' => 'online', 'status' => 'awaiting_payment']), 'delhivery')->assertSessionHas('error');
        Http::assertSentCount(1);
    }

    public function test_cancelling_an_order_cancels_its_parcel_or_says_that_it_could_not(): void
    {
        $this->connect('delhivery');
        $refuse = false;
        Http::fake([
            '*/api/cmu/create.json' => Http::response(['packages' => [['waybill' => 'DL2', 'status' => 'Success']]]),
            '*/api/p/edit' => function () use (&$refuse) {
                return Http::response($refuse ? ['status' => false, 'remark' => 'Already picked up'] : ['status' => true]);
            },
        ]);
        foreach ([false, true] as $refuse) {
            $order = $this->order();
            $this->book($order, 'delhivery', ['pickup_date' => null])->assertSessionHas('success');
            $this->patch(route('admin.orders.update', $order), ['status' => 'cancelled'])->assertSessionHas('success');
            $this->assertSame(['cancelled', $refuse ? 'DL2' : null], [$order->refresh()->status, $order->tracking_number]);
            $this->assertSame($refuse, $order->events()->where('text', 'like', 'Parcel NOT cancelled%')->exists());
        }
    }

    public function test_a_customer_cancelling_during_the_booking_wins(): void
    {
        $this->connect('delhivery');
        $order = $this->order();
        Http::fake([
            '*/api/cmu/create.json' => function () use ($order) {
                Orders::cancel(Order::find($order->id), 'Ordered by mistake');

                return Http::response(['packages' => [['waybill' => 'DL3', 'status' => 'Success']]]);
            },
            '*/api/p/edit' => Http::response(['status' => true]),
        ]);

        $this->book($order, 'delhivery')->assertSessionHas('error', fn ($e) => str_contains($e, 'cancelled while'));
        $this->assertSame(['cancelled', null], [$order->refresh()->status, $order->tracking_number]);
        Http::assertSent(fn (Sent $r) => str_ends_with($r->url(), '/api/p/edit'));
        Http::assertNotSent(fn (Sent $r) => str_ends_with($r->url(), '/fm/request/new/'));

        // An old copy of the order cannot bring it back either.
        $stale = $this->order();
        Order::find($stale->id)->update(['status' => 'cancelled']);
        $this->assertNotNull(Orders::setStatus($stale, 'packed'));
        $this->assertSame('cancelled', $stale->fresh()->status);
    }

    public function test_a_refusal_is_logged_without_the_customers_details(): void
    {
        $this->connect('delhivery');
        Log::spy();
        Http::fake(['*/api/cmu/create.json' => Http::response(['packages' => [['status' => 'Fail', 'remarks' => ['Bad phone 9876543210 for asha@example.com'], 'name' => 'Asha Rao']]])]);
        $this->book($this->order(), 'delhivery')->assertSessionHas('error');
        Log::shouldHaveReceived('warning')->withArgs(fn ($message, $context) => str_contains($context['reason'], 'Bad phone')
            && ! preg_match('/9876543210|asha@|Asha Rao/', json_encode($context)))->once();
    }

    public function test_an_order_only_moves_forwards(): void
    {
        $order = $this->order();
        $this->actingAs($this->admin)->get('/admin/orders')->assertOk()->assertSee('data-status-open', false);
        $this->patch(route('admin.orders.update', $order), ['status' => 'out_for_delivery'])->assertSessionHas('success');
        $this->assertNotNull($order->refresh()->shipped_at);
        $this->patch(route('admin.orders.update', $order), ['status' => 'packed', 'admin_notes' => 'x'])->assertSessionHas('error');
        $this->assertSame(['out_for_delivery', null], [$order->refresh()->status, $order->admin_notes]);
        $this->post('/admin/orders/bulk', ['ids' => [$order->id], 'action' => 'shipped'])->assertSessionHas('error');

        $this->post('/track-order', ['number' => $order->number, 'phone' => $order->phone])->assertOk()->assertSee('Out for delivery');
        $this->post('/cbse/track', ['number' => $order->number, 'phone' => $order->phone])->assertOk()->assertSee('Out for delivery');
        $this->patch(route('admin.orders.update', $order), ['status' => 'delivered'])->assertSessionHas('success');
        $this->patch(route('admin.orders.update', $order), ['status' => 'cancelled'])->assertSessionHas('error');
    }

    public function test_the_invoice_is_a_pdf_and_goes_with_the_emails(): void
    {
        $order = $this->order();
        $html = view('pdf.invoice', ['orders' => collect([$order])])->render();
        foreach ([$order->number, 'Maths', '₹589', 'Pay on delivery'] as $text) {
            $this->assertStringContainsString($text, $html);
        }

        $pdf = $this->actingAs($this->admin)->get('/admin/orders/print/invoice?ids='.$order->id)->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $pdf->getContent());

        $this->assertSame('Invoice-'.$order->number.'.pdf', (new OrderPlaced($order))->attachments()[0]->as);
        $this->assertSame([], (new OrderStatusUpdated($order, ''))->attachments());
        $order->status = 'delivered';
        $this->assertCount(1, (new OrderStatusUpdated($order, ''))->attachments());
        $order->refresh();

        $this->post(route('admin.orders.invoice.email', $order))->assertSessionHas('success');
        Mail::assertSent(OrderInvoice::class, fn ($m) => $m->hasTo('asha@example.com') && count($m->attachments()) === 1);
    }
}
