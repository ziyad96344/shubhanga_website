<?php

namespace App\Support\Couriers;

use App\Models\Order;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * A courier partner with an API. Account details come from Admin > Settings > Courier
 * partner. Every method throws a RuntimeException whose message is written for the admin.
 */
abstract class Courier
{
    abstract public function name(): string;

    /** Whether the settings hold everything it needs. */
    abstract public function configured(): bool;

    /** Proves the account works, without booking anything. */
    abstract public function check(): void;

    /**
     * Books the parcel and writes the numbers it gets on the order as soon as it has them, so
     * trying again after a failure carries on instead of booking twice.
     *
     * @param  array{weight: int, length: float, breadth: float, height: float}  $parcel  grams and centimetres
     */
    abstract public function book(Order $order, array $parcel): void;

    /** Asks for the parcel to be collected on that day (Y-m-d). */
    abstract public function pickup(Order $order, string $date): void;

    /**
     * @return ?array{stage: ?string, label: string, location: ?string, trouble: bool, expected: ?string} stage is an
     *                                                                                                    Order status, or null while nothing changed for the customer. Null: no scans yet.
     */
    abstract public function track(Order $order): ?array;

    abstract public function cancel(Order $order): void;

    /** @return array{url: ?string, barcode: ?string} a PDF to open, or a barcode for our own label */
    abstract public function label(Order $order): array;

    abstract public function trackingUrl(string $awb): string;

    protected function http(): PendingRequest
    {
        return Http::timeout(25)->connectTimeout(10)->acceptJson();
    }

    /** Runs a request; a partner that cannot be reached becomes a message instead of an error page. */
    protected function call(callable $request): Response
    {
        try {
            return $request();
        } catch (ConnectionException $e) {
            Log::warning($this->name().' could not be reached', ['error' => $e->getMessage()]);

            throw new RuntimeException($this->name().' did not answer. Please try again in a minute.');
        }
    }

    protected function fail(Response $response, ?string $reason, string $fallback): never
    {
        // Their answer can repeat the customer's address, so only the reason is kept, without phone numbers and emails.
        $masked = preg_replace(['/[^\s@]+@[^\s@]+/', '/\d{10,}/'], ['[email]', '[number]'], (string) $reason);
        Log::warning($this->name().' refused a request', ['status' => $response->status(), 'path' => $response->effectiveUri()?->getPath(), 'reason' => mb_substr($masked, 0, 300)]);

        throw new RuntimeException($this->name().': '.(filled($reason) ? mb_substr(strip_tags($reason), 0, 300) : $fallback));
    }

    /** What the courier collects at the door, in rupees. */
    protected function toCollect(Order $order): float
    {
        return $order->payment_method === 'cod' && ! $order->isPaid() ? $order->total : 0;
    }

    /** The number the partner knows the order by. A cancelled one cannot be used again, so the next try gets -2, -3… */
    protected function reference(Order $order): string
    {
        return $order->number.($order->courier_attempt > 0 ? '-'.($order->courier_attempt + 1) : '');
    }

    /** One line, without the characters the partners refuse. */
    protected function clean(?string $text, int $max): string
    {
        return trim(mb_substr(trim(preg_replace('/[&#%;"\\\\<>\s]+/u', ' ', (string) $text)), 0, $max));
    }

    protected function phone(Order $order): string
    {
        return substr(preg_replace('/\D/', '', (string) ($order->phone)), -10);
    }
}
