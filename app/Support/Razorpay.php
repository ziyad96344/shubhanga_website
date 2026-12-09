<?php

namespace App\Support;

use App\Models\Order;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Thin wrapper around the Razorpay REST API (orders, payments, refunds)
 * and its signature checks. Amounts on our side are whole rupees.
 */
class Razorpay
{
    private const API = 'https://api.razorpay.com/v1/';

    public static function enabled(): bool
    {
        return filled(config('services.razorpay.key')) && filled(config('services.razorpay.secret'));
    }

    public static function key(): ?string
    {
        return config('services.razorpay.key');
    }

    private static function http(): PendingRequest
    {
        return Http::withBasicAuth(config('services.razorpay.key'), config('services.razorpay.secret'))
            ->acceptJson()->timeout(20)->baseUrl(self::API);
    }

    /** Creates the Razorpay order for one of ours; returns its id or null. */
    public static function createOrder(Order $order): ?string
    {
        $response = static::http()->post('orders', [
            'amount' => $order->total * 100, // paise
            'currency' => 'INR',
            'receipt' => $order->number,
            'notes' => ['order_number' => $order->number],
        ]);

        if ($response->failed()) {
            Log::error('Razorpay order failed', ['order' => $order->number, 'body' => $response->body()]);

            return null;
        }

        return $response->json('id');
    }

    /**
     * Asks Razorpay itself about a payment and checks it belongs to this order,
     * for its full amount in rupees. An authorised payment is captured here.
     * Returns 'ok', 'mismatch' (wrong order, amount or state) or 'unreachable'.
     */
    public static function confirmPayment(Order $order, string $paymentId): string
    {
        $response = static::http()->get('payments/'.rawurlencode($paymentId));
        if ($response->failed()) {
            Log::warning('Razorpay payment lookup failed', ['order' => $order->number, 'status' => $response->status()]);

            return $response->status() >= 400 && $response->status() < 500 ? 'mismatch' : 'unreachable';
        }

        $payment = $response->json();
        $amount = $order->total * 100;
        $belongs = ($payment['order_id'] ?? null) === $order->razorpay_order_id
            && (int) ($payment['amount'] ?? 0) === $amount
            && ($payment['currency'] ?? null) === 'INR';

        if (! $belongs) {
            Log::warning('Razorpay payment does not match the order', ['order' => $order->number, 'payment' => $paymentId]);

            return 'mismatch';
        }

        if (($payment['status'] ?? null) === 'authorized') {
            $capture = static::http()->post('payments/'.rawurlencode($paymentId).'/capture', ['amount' => $amount, 'currency' => 'INR']);

            return $capture->successful() && $capture->json('status') === 'captured' ? 'ok' : 'unreachable';
        }

        return ($payment['status'] ?? null) === 'captured' ? 'ok' : 'mismatch';
    }

    /** Signature sent back by Checkout after a successful payment. */
    public static function checkPaymentSignature(string $razorpayOrderId, string $paymentId, string $signature): bool
    {
        $expected = hash_hmac('sha256', $razorpayOrderId.'|'.$paymentId, (string) config('services.razorpay.secret'));

        return hash_equals($expected, $signature);
    }

    /** Signature on webhook calls, made with the separate webhook secret. */
    public static function checkWebhookSignature(string $body, ?string $signature): bool
    {
        $secret = (string) config('services.razorpay.webhook_secret');
        if ($secret === '' || ! $signature) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $body, $secret), $signature);
    }

    /**
     * Refunds a captured payment in full (or the given rupee amount).
     * Returns the refund id, or null when Razorpay refused it.
     */
    public static function refund(Order $order, ?int $amount = null): ?string
    {
        if (! static::enabled() || ! $order->razorpay_payment_id) {
            return null;
        }

        $response = static::http()->post('payments/'.$order->razorpay_payment_id.'/refund', [
            'amount' => ($amount ?? $order->total) * 100,
            'notes' => ['order_number' => $order->number],
        ]);

        if ($response->failed()) {
            Log::error('Razorpay refund failed', ['order' => $order->number, 'body' => $response->body()]);

            return null;
        }

        return $response->json('id');
    }
}
