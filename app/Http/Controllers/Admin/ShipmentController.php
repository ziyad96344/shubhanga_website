<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Support\Shipments;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

/** The courier partner buttons on the order page. */
class ShipmentController extends Controller
{
    public function store(Request $request, Order $order)
    {
        $data = $request->validate([
            'partner' => ['required', Rule::in(array_keys(Shipments::available()))],
            'weight' => ['required', 'integer', 'min:1', 'max:50000'],
            'length' => ['required', 'numeric', 'min:1', 'max:200'],
            'breadth' => ['required', 'numeric', 'min:1', 'max:200'],
            'height' => ['required', 'numeric', 'min:1', 'max:200'],
            'pickup_date' => ['nullable', 'date', 'after_or_equal:today', 'before:+8 days'],
        ], ['partner.in' => 'Choose a courier partner that is set up.', 'weight.required' => 'Weigh the parcel and type the grams.', 'pickup_date.*' => 'Choose a pickup day in the next 7 days.']);

        try {
            $warning = Shipments::create($order, $data['partner'], [
                'weight' => (int) $data['weight'], 'length' => (float) $data['length'], 'breadth' => (float) $data['breadth'], 'height' => (float) $data['height'],
            ], $data['pickup_date'] ?? null);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $back = back()->with('success', "Parcel booked with {$order->courier}, AWB {$order->tracking_number}.");

        return $warning ? $back->with('error', $warning) : $back;
    }

    public function sync(Order $order)
    {
        try {
            Shipments::sync($order);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Tracking checked. '.($order->courier_status ? 'The courier says: '.$order->courier_status.'.' : 'No news yet.'));
    }

    public function label(Order $order)
    {
        abort_unless($order->hasParcel(), 404);

        try {
            $label = Shipments::partner($order->courier_provider)->label($order);
        } catch (RuntimeException $e) {
            return redirect()->route('admin.orders.show', $order)->with('error', $e->getMessage());
        }

        return $label['url']
            ? redirect()->away($label['url'])
            : view('admin.orders.print', ['orders' => collect([$order->load('items')]), 'type' => 'label', 'barcode' => $label['barcode']]);
    }

    public function destroy(Order $order)
    {
        abort_if(in_array($order->status, ['shipped', 'out_for_delivery', 'delivered'], true), 403, 'This parcel has already left.');

        try {
            Shipments::cancel($order);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Parcel cancelled. You can book a new one.');
    }
}
