@extends('account.layout', [
    'pageTitle' => $address->exists ? 'Edit address' : 'New address',
    'crumbs' => ['Addresses' => route('account.addresses'), ($address->exists ? 'Edit' : 'New') => null],
    'eyebrow' => 'Address book',
    'heading' => $address->exists ? 'Edit <em>address</em>' : 'New <em>address</em>',
])

@section('account')
    <form method="post" action="{{ $address->exists ? route('account.addresses.update', $address) : route('account.addresses.store') }}" class="form-card form-grid" novalidate>
        @csrf
        @if ($address->exists) @method('put') @endif
        @if (request('return') === 'checkout')<input type="hidden" name="return" value="checkout">@endif

        <div class="field field--wide">
            <span class="field-label">Save as</span>
            <div class="label-picks">
                @foreach (\App\Models\Address::LABELS as $label)
                    <label class="label-pick"><input type="radio" name="label" value="{{ $label }}" @checked(old('label', $address->label) === $label)><span>{{ $label }}</span></label>
                @endforeach
            </div>
        </div>

        @foreach ([
            ['name', 'Full name', 'autocomplete="name"', false, true],
            ['phone', 'Mobile number', 'autocomplete="tel-national" inputmode="numeric" maxlength="10"', false, true],
            ['address_line1', 'House, street, area', 'autocomplete="address-line1"', true, true],
            ['address_line2', 'Landmark (optional)', 'autocomplete="address-line2"', true, false],
            ['city', 'City', 'autocomplete="address-level2"', false, true],
            ['pincode', 'PIN code', 'inputmode="numeric" maxlength="6" autocomplete="postal-code"', false, true],
        ] as [$name, $label, $attrs, $wide, $req])
            <div class="field {{ $wide ? 'field--wide' : '' }} {{ $errors->has($name) ? 'has-error' : '' }}">
                <label for="ad-{{ $name }}">{{ $label }}@if ($req)<span aria-hidden="true"> *</span>@endif</label>
                <input id="ad-{{ $name }}" name="{{ $name }}" value="{{ old($name, $address->$name) }}" class="field-input" @if ($req) required @endif {!! $attrs !!}>
                @error($name)<span class="field-error">{{ $message }}</span>@enderror
            </div>
        @endforeach

        <div class="field field--wide {{ $errors->has('state') ? 'has-error' : '' }}">
            <label for="ad-state">State<span aria-hidden="true"> *</span></label>
            <select id="ad-state" name="state" class="select" required autocomplete="address-level1">
                <option value="" disabled @selected(! old('state', $address->state))>Choose your state</option>
                @foreach ($states as $state)
                    <option @selected(old('state', $address->state) === $state)>{{ $state }}</option>
                @endforeach
            </select>
            @error('state')<span class="field-error">{{ $message }}</span>@enderror
        </div>

        <label class="check field--wide"><input type="checkbox" name="is_default" value="1" @checked(old('is_default', $address->is_default))> <span>Use as my default address</span></label>

        <div class="field--wide form-actions">
            <button type="submit" class="btn">Save address</button>
            <a href="{{ request('return') === 'checkout' ? route('checkout.show') : route('account.addresses') }}" class="auth-link">Cancel</a>
        </div>
    </form>
@endsection
