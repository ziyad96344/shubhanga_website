<?php

namespace App\Support\Couriers;

use App\Models\Order;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;

/** Delhivery Express (https://delhivery-express-api-doc.readme.io). The test account has its own address and token. */
class Delhivery extends Courier
{
    public const LIVE = 'https://track.delhivery.com';

    public const TEST = 'https://staging-express.delhivery.com';

    private const PICKUP_TIME = '14:00:00';

    public function name(): string
    {
        return 'Delhivery';
    }

    public function configured(): bool
    {
        return filled(config('services.courier.delhivery_token')) && filled(config('services.courier.delhivery_pickup'));
    }

    protected function base(): string
    {
        return config('services.courier.delhivery_test') ? self::TEST : self::LIVE;
    }

    protected function api(): PendingRequest
    {
        return $this->http()->withHeaders(['Authorization' => 'Token '.config('services.courier.delhivery_token')]);
    }

    public function check(): void
    {
        $response = $this->call(fn () => $this->api()->get($this->base().'/c/api/pin-codes/json/', ['filter_codes' => '110001']));

        if ($response->failed() || ! is_array($response->json('delivery_codes'))) {
            $this->fail($response, null, $this->refused($response) ?? 'The account could not be checked.');
        }
    }

    public function book(Order $order, array $parcel): void
    {
        if (filled($order->tracking_number)) {
            return;
        }

        $collect = $this->toCollect($order);
        $body = [
            'pickup_location' => ['name' => config('services.courier.delhivery_pickup')],
            'shipments' => [array_filter([
                'name' => $this->clean($order->name, 80),
                'add' => $this->clean(implode(', ', array_filter([$order->address_line1, $order->address_line2])), 250),
                'pin' => $order->pincode,
                'city' => $this->clean($order->city, 50),
                'state' => $this->clean($order->state, 50),
                'country' => 'India',
                'phone' => $this->phone($order),
                'order' => $this->reference($order),
                'order_date' => $order->created_at->format('Y-m-d H:i:s'),
                'payment_mode' => $collect > 0 ? 'COD' : 'Prepaid',
                'cod_amount' => (string) $collect,
                'total_amount' => (string) ($order->total),
                'products_desc' => $this->clean($order->items->map(fn ($i) => $i->qty.' x '.$i->name.' '.$i->meta)->implode(', '), 250),
                'hsn_code' => preg_replace('/\D/', '', (string) config('site.invoice.hsn')),
                'quantity' => (string) $order->items->sum('qty'),
                'weight' => (string) $parcel['weight'],
                'shipment_length' => (string) $parcel['length'],
                'shipment_width' => (string) $parcel['breadth'],
                'shipment_height' => (string) $parcel['height'],
                'seller_name' => $this->clean(config('site.full_name'), 100),
                'seller_gst_tin' => strtoupper((string) config('site.invoice.gstin')),
                'seller_inv' => $order->number,
            ], fn ($v) => filled($v))],
        ];

        // They read the body as it is, not decoded, hence clean() above and no escaping here.
        $response = $this->call(fn () => $this->api()
            ->withBody('format=json&data='.json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'application/json')
            ->post($this->base().'/api/cmu/create.json'));

        $package = $response->json('packages.0') ?? [];
        $awb = $package['waybill'] ?? null;

        if ($response->failed() || blank($awb) || strtolower((string) ($package['status'] ?? '')) === 'fail') {
            $remarks = $package['remarks'] ?? null;
            $reason = (is_array($remarks) ? implode(' ', array_filter($remarks, 'is_string')) : $remarks) ?: $response->json('rmk');

            // The last try did book it, but its answer never reached us.
            $awb = str_contains(strtolower((string) $reason), 'duplicate') ? $this->findByReference($order) : null;

            if (! $awb) {
                $this->fail($response, $this->refused($response) ?? $reason, 'The parcel was not accepted. Check the address, the pincode and the pickup name in Settings.');
            }
        }

        $order->update(['tracking_number' => $awb, 'courier' => 'Delhivery', 'tracking_url' => $this->trackingUrl($awb), 'courier_order_id' => $this->reference($order)]);
    }

    protected function findByReference(Order $order): ?string
    {
        $response = $this->call(fn () => $this->api()->get($this->base().'/api/v1/packages/json/', ['waybill' => '', 'ref_ids' => $this->reference($order)]));

        return $response->json('ShipmentData.0.Shipment.AWB');
    }

    /** One pickup a day collects everything that is ready, so a second request for the day is fine. */
    public function pickup(Order $order, string $date): void
    {
        $response = $this->call(fn () => $this->api()->post($this->base().'/fm/request/new/', [
            'pickup_time' => self::PICKUP_TIME,
            'pickup_date' => $date,
            'pickup_location' => config('services.courier.delhivery_pickup'),
            'expected_package_count' => 1,
        ]));

        if ($response->failed() && ! str_contains(strtolower($response->body()), 'already exist')) {
            $this->fail($response, null, $this->refused($response) ?? 'The pickup was not booked. Ask for it in the Delhivery panel.');
        }
    }

    public function track(Order $order): ?array
    {
        $response = $this->call(fn () => $this->api()->get($this->base().'/api/v1/packages/json/', ['waybill' => $order->tracking_number]));

        if ($response->failed()) {
            $this->fail($response, $this->refused($response), 'The tracking could not be read.');
        }

        $shipment = $response->json('ShipmentData.0.Shipment');
        $status = $shipment['Status'] ?? null;

        if (! is_array($status) || blank($status['Status'] ?? null)) {
            return null;
        }

        $name = strtolower($status['Status']);
        // UD: on its way to the customer, DL: finished, RT: coming back, CN: cancelled.
        $type = strtoupper((string) ($status['StatusType'] ?? 'UD'));

        return [
            'stage' => match (true) {
                $type === 'DL' && $name === 'delivered' => 'delivered',
                $type !== 'UD' => null,
                $name === 'dispatched' => 'out_for_delivery',
                in_array($name, ['in transit', 'pending'], true) => 'shipped',
                default => null,
            },
            'label' => $status['Status'].($type === 'RT' ? ' (coming back)' : ''),
            'location' => $status['StatusLocation'] ?? null,
            'trouble' => in_array($type, ['RT', 'CN', 'LT'], true) || ($type === 'DL' && $name !== 'delivered'),
            'expected' => $shipment['ExpectedDeliveryDate'] ?? null,
        ];
    }

    public function cancel(Order $order): void
    {
        $response = $this->call(fn () => $this->api()->post($this->base().'/api/p/edit', ['waybill' => $order->tracking_number, 'cancellation' => 'true']));

        if ($response->failed() || ! filter_var($response->json('status'), FILTER_VALIDATE_BOOLEAN)) {
            $reason = $response->json('remark') ?? $response->json('error');
            $this->fail($response, is_string($reason) ? $reason : null, $this->refused($response) ?? 'It was not cancelled.');
        }
    }

    public function label(Order $order): array
    {
        $response = $this->call(fn () => $this->api()->get($this->base().'/api/p/packing_slip', ['wbns' => $order->tracking_number, 'pdf' => 'true']));
        $package = $response->json('packages.0') ?? [];
        $url = $package['pdf_download_link'] ?? null;
        $barcode = $package['barcode'] ?? null;

        if (is_string($url) && str_starts_with($url, 'https://')) {
            return ['url' => $url, 'barcode' => null];
        }

        if (is_string($barcode) && preg_match('#^data:image/(png|jpeg);base64,[A-Za-z0-9+/=]+$#', $barcode)) {
            return ['url' => null, 'barcode' => $barcode];
        }

        $this->fail($response, $this->refused($response), 'The label is not ready yet. Try again in a minute, or print it from the Delhivery panel.');
    }

    public function trackingUrl(string $awb): string
    {
        return 'https://www.delhivery.com/track-v2/package/'.rawurlencode($awb);
    }

    protected function refused(Response $response): ?string
    {
        return in_array($response->status(), [401, 403], true)
            ? 'The API token was refused. Check it in Settings, Courier partner'.(config('services.courier.delhivery_test') ? ' (the test account is on, and it has its own token).' : '.')
            : null;
    }
}
