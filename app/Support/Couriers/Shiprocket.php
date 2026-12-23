<?php

namespace App\Support\Couriers;

use App\Models\Order;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use RuntimeException;

/** https://apidocs.shiprocket.in. There is no test mode: an AWB is charged to the wallet. */
class Shiprocket extends Courier
{
    public const API = 'https://apiv2.shiprocket.in/v1/external';

    private const TOKEN = 'shiprocket_token';

    /** Their shipment status numbers that move the order for the customer. */
    private const STAGES = [6 => 'shipped', 18 => 'shipped', 38 => 'shipped', 42 => 'shipped', 17 => 'out_for_delivery', 7 => 'delivered'];

    /** Coming back, lost, damaged, refused, cancelled: staff must look. */
    private const TROUBLE = [8, 9, 10, 12, 13, 14, 20, 21, 23, 24, 25, 39, 40, 41, 44, 45, 46, 74, 76, 77, 78];

    public static function forgetToken(): void
    {
        Cache::forget(self::TOKEN);
    }

    public function name(): string
    {
        return 'Shiprocket';
    }

    public function configured(): bool
    {
        return filled(config('services.courier.shiprocket_email')) && filled(config('services.courier.shiprocket_password')) && filled(config('services.courier.shiprocket_pickup'));
    }

    public function check(): void
    {
        Cache::forget(self::TOKEN);
        $response = $this->send('get', '/settings/company/pickup');

        if ($response->failed()) {
            $this->fail($response, $response->json('message'), 'The sign-in worked, but the pickup addresses could not be read.');
        }

        $names = collect($response->json('data.shipping_address', []))->pluck('pickup_location')->filter();

        if ($names->isNotEmpty() && ! $names->contains(config('services.courier.shiprocket_pickup'))) {
            throw new RuntimeException('Shiprocket has no pickup address called "'.config('services.courier.shiprocket_pickup').'". Yours are: '.$names->implode(', ').'.');
        }
    }

    public function book(Order $order, array $parcel): void
    {
        if (blank($order->courier_shipment_id)) {
            $this->createOrder($order, $parcel);
        }

        if (blank($order->tracking_number)) {
            $this->assignAwb($order);
        }
    }

    protected function createOrder(Order $order, array $parcel): void
    {
        [$first, $last] = array_pad(explode(' ', $this->clean($order->name, 80), 2), 2, '');
        $paid = $order->subtotal > 0 ? ($order->subtotal - $order->discount) / $order->subtotal : 1;

        $response = $this->send('post', '/orders/create/adhoc', [
            'order_id' => $this->reference($order),
            'order_date' => $order->created_at->format('Y-m-d H:i'),
            'pickup_location' => config('services.courier.shiprocket_pickup'),
            'billing_customer_name' => $first,
            'billing_last_name' => $last,
            'billing_address' => $this->clean(implode(', ', array_filter([$order->address_line1, $order->address_line2])), 190),
            'billing_city' => $this->clean($order->city, 30),
            'billing_pincode' => $order->pincode,
            'billing_state' => $order->state,
            'billing_country' => 'India',
            'billing_email' => $order->email ?: config('site.contact.email'),
            'billing_phone' => $this->phone($order),
            'shipping_is_billing' => true,
            'order_items' => $order->items->map(fn ($i) => array_filter([
                'name' => $this->clean($i->name.' '.$i->meta, 200),
                // One per line of the order, so it is never sent twice.
                'sku' => 'SP-'.$i->id,
                'units' => $i->qty,
                'selling_price' => round($i->price * $paid, 2),
                'hsn' => preg_replace('/\D/', '', (string) config('site.invoice.hsn')) ?: null,
            ], fn ($v) => $v !== null))->values()->all(),
            'payment_method' => $this->toCollect($order) > 0 ? 'COD' : 'Prepaid',
            // Shiprocket adds nothing up by itself: this is what a COD parcel collects, delivery included.
            'sub_total' => $order->total,
            'length' => $parcel['length'],
            'breadth' => $parcel['breadth'],
            'height' => $parcel['height'],
            'weight' => round($parcel['weight'] / 1000, 3),
        ]);

        if ($response->failed() || blank($response->json('shipment_id'))) {
            $this->fail($response, $this->reason($response), 'The order was not accepted.');
        }

        $order->update([
            'courier_order_id' => (string) $response->json('order_id'),
            'courier_shipment_id' => (string) $response->json('shipment_id'),
        ]);

        // Accounts with automatic courier choice answer with the AWB straight away.
        if (filled($response->json('awb_code'))) {
            $this->saveAwb($order, $response->json('awb_code'), $response->json('courier_name'));
        }
    }

    protected function assignAwb(Order $order): void
    {
        $response = $this->send('post', '/courier/assign/awb', ['shipment_id' => (int) $order->courier_shipment_id]);
        $data = $response->json('response.data') ?? [];

        if ((int) $response->json('awb_assign_status') === 1 && filled($data['awb_code'] ?? null)) {
            $this->saveAwb($order, $data['awb_code'], $data['courier_name'] ?? null);

            return;
        }

        // The last try did get an AWB, but its answer never reached us.
        $known = $this->send('get', '/courier/track/shipment/'.$order->courier_shipment_id);
        $row = $known->json('tracking_data.shipment_track.0') ?? [];

        if ($known->successful() && filled($row['awb_code'] ?? null)) {
            $this->saveAwb($order, $row['awb_code'], $row['courier_name'] ?? null);

            return;
        }

        if ((int) $response->json('status_code') === 350) {
            $this->fail($response, 'your wallet balance is too low. Recharge it in the Shiprocket panel, then press the button again.', '');
        }

        $this->fail($response, $data['awb_assign_error'] ?? $this->reason($response), 'No courier could be assigned. Check the pincode and weight, or assign one in the Shiprocket panel.');
    }

    protected function saveAwb(Order $order, string $awb, ?string $courier): void
    {
        $order->update(['tracking_number' => $awb, 'courier' => filled($courier) ? mb_substr($courier, 0, 60) : 'Shiprocket', 'tracking_url' => $this->trackingUrl($awb)]);
    }

    public function pickup(Order $order, string $date): void
    {
        $response = $this->send('post', '/courier/generate/pickup', ['shipment_id' => [(int) $order->courier_shipment_id], 'pickup_date' => [$date]]);

        if ($response->failed() && ! str_contains(strtolower((string) $this->reason($response)), 'already in pickup')) {
            $this->fail($response, $this->reason($response), 'The pickup was not booked.');
        }
    }

    public function track(Order $order): ?array
    {
        $response = $this->send('get', '/courier/track/awb/'.rawurlencode((string) $order->tracking_number));
        $data = $response->json('tracking_data');

        if ($response->failed()) {
            $this->fail($response, $this->reason($response), 'The tracking could not be read.');
        }

        if (! is_array($data) || (int) ($data['track_status'] ?? 0) !== 1) {
            return null;
        }

        $status = (int) ($data['shipment_status'] ?? 0);

        return [
            'stage' => self::STAGES[$status] ?? null,
            'label' => ucfirst(strtolower((string) ($data['shipment_track'][0]['current_status'] ?? 'Booked'))),
            'location' => $data['shipment_track_activities'][0]['location'] ?? null,
            'trouble' => in_array($status, self::TROUBLE, true),
            'expected' => $data['etd'] ?? $data['shipment_track'][0]['edd'] ?? null,
        ];
    }

    public function cancel(Order $order): void
    {
        $response = $this->send('post', '/orders/cancel', ['ids' => [(int) $order->courier_order_id]]);

        if ($response->failed()) {
            $this->fail($response, $this->reason($response), 'It was not cancelled.');
        }
    }

    public function label(Order $order): array
    {
        $response = $this->send('post', '/courier/generate/label', ['shipment_id' => [(int) $order->courier_shipment_id]]);
        $url = $response->json('label_url');

        if ($response->failed() || ! is_string($url) || ! str_starts_with($url, 'https://')) {
            $this->fail($response, $this->reason($response), 'The label is not ready yet. Try again in a minute.');
        }

        return ['url' => $url, 'barcode' => null];
    }

    public function trackingUrl(string $awb): string
    {
        return 'https://shiprocket.co/tracking/'.rawurlencode($awb);
    }

    /** The token lasts 10 days; one that stopped working is replaced once. */
    protected function send(string $method, string $path, array $data = []): Response
    {
        $go = fn () => $this->call(fn () => $this->http()->withToken($this->token())->{$method}(self::API.$path, $data));
        $response = $go();

        if ($response->status() === 401) {
            Cache::forget(self::TOKEN);
            $response = $go();
        }

        return $response;
    }

    protected function token(): string
    {
        // Encrypted like the password it came from: the cache is a plain table or file.
        $saved = Cache::get(self::TOKEN);
        $token = $saved ? rescue(fn () => Crypt::decryptString($saved), null, report: false) : null;

        if (! $token) {
            $response = $this->call(fn () => $this->http()->post(self::API.'/auth/login', [
                'email' => config('services.courier.shiprocket_email'), 'password' => config('services.courier.shiprocket_password'),
            ]));

            if ($response->failed() || blank($response->json('token'))) {
                $this->fail($response, null, 'The sign-in was refused. In the Shiprocket panel make an API user (Settings, API) and type that email and password in Settings, Courier partner.');
            }

            $token = (string) $response->json('token');
            Cache::put(self::TOKEN, Crypt::encryptString($token), now()->addDays(8));
        }

        return $token;
    }

    protected function reason(Response $response): ?string
    {
        $errors = $response->json('errors');
        $first = is_array($errors) ? collect($errors)->flatten()->filter(fn ($e) => is_string($e))->first() : null;
        $message = $response->json('message');

        return $first ?? (is_string($message) ? $message : null);
    }
}
