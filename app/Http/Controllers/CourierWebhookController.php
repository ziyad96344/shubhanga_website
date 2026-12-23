<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Support\Shipments;
use Illuminate\Http\Request;

use function Illuminate\Support\defer;

/**
 * "Something changed" from Shiprocket or Delhivery. Only the AWB is taken from the message;
 * what happened is then read from the partner's own API, after answering, because Shiprocket
 * gives us 5 seconds. Shiprocket refuses addresses with its own name in them, so there is one
 * address for both.
 */
class CourierWebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        $sent = (string) ($request->header('x-api-key') ?? preg_replace('/^(Bearer|Token)\s+/i', '', (string) $request->header('Authorization')));
        if (! hash_equals(Shipments::webhookToken(), $sent)) {
            return response()->json(['ok' => false], 401);
        }

        $awb = $request->input('awb') ?? $request->input('Shipment.AWB');
        if (is_scalar($awb) && filled($awb)
            && $order = Order::whereNotNull('courier_provider')->where('tracking_number', (string) $awb)->first()) {
            defer(fn () => rescue(fn () => Shipments::sync($order)));
        }

        // A parcel we do not know (their test message uses AWB 123456) is not an error.
        return response()->json(['ok' => true]);
    }
}
