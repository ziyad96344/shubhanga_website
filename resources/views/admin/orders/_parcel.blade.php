{{-- Booking with Shiprocket or Delhivery (Admin, Settings, Courier partner). --}}
@if ($order->hasParcel())
    <section class="card card-pad form">
        <h2 style="font-family: var(--display); font-size: 1.35rem;">Parcel with <em style="color: var(--brand);">{{ \App\Support\Shipments::partner($order->courier_provider)->name() }}</em></h2>
        <dl class="dl">
            <div><dt>Courier</dt><dd>{{ $order->courier }}</dd></div>
            <div><dt>AWB</dt><dd><a href="{{ $order->tracking_url }}" target="_blank" rel="noopener" class="link">{{ $order->tracking_number }}</a></dd></div>
            <div><dt>Courier says</dt><dd>{{ $order->courier_status ?? 'No news yet' }}</dd></div>
            @if ($order->courier_pickup_at)<div><dt>Pickup</dt><dd>{{ $order->courier_pickup_at->format('D, j M') }}</dd></div>@endif
            @if ($order->expected_delivery_at && $order->isTravelling())<div><dt>Expected</dt><dd>{{ $order->expected_delivery_at->format('D, j M') }}</dd></div>@endif
            @if ($order->courier_synced_at)<div><dt>Checked</dt><dd>{{ $order->courier_synced_at->diffForHumans() }}</dd></div>@endif
        </dl>
        <div style="display: flex; flex-wrap: wrap; gap: 8px;">
            <a href="{{ route('admin.orders.parcel.label', $order) }}" target="_blank" class="btn btn--sm">Courier label</a>
            @if ($order->isTravelling())
                <form method="post" action="{{ route('admin.orders.parcel.sync', $order) }}">@csrf<button type="submit" class="btn btn--ghost btn--sm">Check tracking</button></form>
                @if (in_array($order->status, ['placed', 'packed'], true))
                    <form method="post" action="{{ route('admin.orders.parcel.cancel', $order) }}" data-confirm="Cancel this parcel with the courier? The order itself stays.">@csrf @method('delete')<button type="submit" class="btn btn--ghost btn--sm">Cancel parcel</button></form>
                @endif
            @endif
        </div>
    </section>
@elseif ($order->canBeShipped() && $partners)
    <form method="post" action="{{ route('admin.orders.parcel', $order) }}" class="card card-pad form" data-once="Booking…">
        @csrf
        <h2 style="font-family: var(--display); font-size: 1.35rem;">Book a <em style="color: var(--brand);">parcel</em></h2>
        <div class="field">
            <label for="p-partner">Courier partner</label>
            <select id="p-partner" name="partner" class="select">
                @foreach ($partners as $key => $name)<option value="{{ $key }}" @selected(old('partner', $order->courier_provider) === $key)>{{ $name }}</option>@endforeach
            </select>
            @error('partner')<span class="field-error">{{ $message }}</span>@enderror
        </div>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
            @foreach (['weight' => ['Weight (g)', $weight, 50000, 1], 'length' => ['Length (cm)', config('services.courier.length'), 200, 0.1], 'breadth' => ['Width (cm)', config('services.courier.breadth'), 200, 0.1], 'height' => ['Height (cm)', config('services.courier.height'), 200, 0.1]] as $name => [$label, $value, $max, $step])
                <div class="field">
                    <label for="p-{{ $name }}">{{ $label }}</label>
                    <input id="p-{{ $name }}" type="number" name="{{ $name }}" min="1" max="{{ $max }}" step="{{ $step }}" value="{{ old($name, $value) }}" class="input" required>
                    @error($name)<span class="field-error">{{ $message }}</span>@enderror
                </div>
            @endforeach
        </div>
        @if ($weight === null)<small class="muted">Some books here have no weight filled in, so weigh the packed parcel.</small>@endif
        <div class="field">
            <label for="p-pickup">Pickup day</label>
            <input id="p-pickup" type="date" name="pickup_date" min="{{ now()->toDateString() }}" max="{{ now()->addDays(7)->toDateString() }}" value="{{ old('pickup_date', \App\Support\Shipments::nextPickup()) }}" class="input">
            <small>Empty: no pickup, you hand it over yourself.</small>
            @error('pickup_date')<span class="field-error">{{ $message }}</span>@enderror
        </div>
        <small class="muted">{{ $order->payment_method === 'cod' && ! $order->isPaid() ? 'The courier collects ₹'.number_format($order->total).' in cash.' : 'Nothing to collect at the door.' }} Booking is charged to your courier account.</small>
        <button type="submit" class="btn"><x-admin.icon name="truck" size="15" /> {{ $order->courier_shipment_id ? 'Try again' : 'Book parcel' }}</button>
        @if ($order->courier_shipment_id)<button type="submit" form="drop-parcel" class="btn btn--ghost btn--sm">Drop this booking</button>@endif
    </form>
    @if ($order->courier_shipment_id)
        <form method="post" id="drop-parcel" action="{{ route('admin.orders.parcel.cancel', $order) }}" data-confirm="Cancel the half-made booking with the courier? The order itself stays.">@csrf @method('delete')</form>
    @endif
@elseif ($order->canBeShipped() && auth()->user()->canManage('settings'))
    <p class="card card-pad muted">Book parcels from here: connect Shiprocket or Delhivery under <a href="{{ route('admin.courier') }}" class="link">Courier partner</a>.</p>
@endif
