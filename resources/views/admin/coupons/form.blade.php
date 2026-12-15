@extends('admin.layouts.app')

@php

    $editing = $coupon->exists;

@endphp
@section('title', $editing ? 'Edit coupon' : 'New coupon')
@section('crumb', 'Coupons')
@section('heading'){!! $editing ? 'Edit <em>'.e($coupon->code).'</em>' : 'New <em>coupon</em>' !!}@endsection
@section('actions')
    <a href="{{ route('admin.coupons.index') }}" class="btn btn--ghost btn--sm"><x-admin.icon name="arrow-left" size="14" /> All coupons</a>
@endsection

@section('content')
    <form method="post" action="{{ $editing ? route('admin.coupons.update', $coupon) : route('admin.coupons.store') }}" class="card card-pad form" style="max-width: 760px;">
        @csrf
        @if ($editing) @method('put') @endif

        <div class="form-row">
            <div class="field">
                <label for="code">Code</label>
                <input id="code" name="code" value="{{ old('code', $coupon->code) }}" class="input" required placeholder="e.g. SCHOOL10" style="text-transform: uppercase;">
                @error('code')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="type">Discount type</label>
                <select id="type" name="type" class="select">
                    <option value="percent" @selected(old('type', $coupon->type) === 'percent')>Percentage off</option>
                    <option value="flat" @selected(old('type', $coupon->type) === 'flat')>Flat amount off (₹)</option>
                </select>
            </div>
        </div>
        <div class="form-row">
            <div class="field">
                <label for="value">Value</label>
                <input id="value" type="number" min="0" name="value" value="{{ old('value', $coupon->value) }}" class="input" required>
                <small>10 means 10% or ₹10, depending on the type. Can be 0 for a coupon that only gives free delivery.</small>
                @error('value')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="field">
                <label for="min_cart_value">Minimum cart value (₹)</label>
                <input id="min_cart_value" type="number" min="0" name="min_cart_value" value="{{ old('min_cart_value', $coupon->min_cart_value) }}" class="input" placeholder="No minimum">
            </div>
        </div>
        <div class="form-row">
            <div class="field">
                <label for="max_uses">Total uses allowed</label>
                <input id="max_uses" type="number" min="1" name="max_uses" value="{{ old('max_uses', $coupon->max_uses) }}" class="input" placeholder="Unlimited">
                @if ($editing)<small>Used {{ $coupon->used_count }} times so far.</small>@endif
            </div>
            <div class="field">
                <label for="per_customer">Uses per customer</label>
                <input id="per_customer" type="number" min="1" name="per_customer" value="{{ old('per_customer', $coupon->per_customer) }}" class="input" placeholder="Unlimited">
                <small>Counted by account, email and mobile number.</small>
            </div>
            <div class="field">
                <label for="max_discount">Largest discount (₹)</label>
                <input id="max_discount" type="number" min="1" name="max_discount" value="{{ old('max_discount', $coupon->max_discount) }}" class="input" placeholder="No limit">
                <small>For percentage coupons, for example 20% off up to ₹200.</small>
            </div>
            <div class="field">
                <label for="starts_at">Starts on</label>
                <input id="starts_at" type="date" name="starts_at" value="{{ old('starts_at', $coupon->starts_at?->format('Y-m-d')) }}" class="input">
            </div>
            <div class="field">
                <label for="expires_at">Expires on</label>
                <input id="expires_at" type="date" name="expires_at" value="{{ old('expires_at', $coupon->expires_at?->format('Y-m-d')) }}" class="input">
                @error('expires_at')<span class="field-error">{{ $message }}</span>@enderror
            </div>
        </div>
        @php
            $kind = old('applies_kind', $coupon->applies_kind);
            $chosen = fn ($k) => array_map('strval', old("applies.$k", $coupon->applies_kind === $k ? ($coupon->applies_to ?? []) : []));
        @endphp
        <div class="field">
            <label for="applies_kind">Works on</label>
            <select id="applies_kind" name="applies_kind" class="select" data-show-for>
                <option value="">Every book</option>
                @foreach (\App\Models\Coupon::LIMITS as $key => $label)<option value="{{ $key }}" @selected($kind === $key)>{{ $label }}</option>@endforeach
            </select>
            @error('applies_kind')<span class="field-error">{{ $message }}</span>@enderror
        </div>
        @foreach ($choices as $key => $values)
            <div data-for="{{ $key }}" @if ($kind !== $key) hidden @endif><div class="checks">
                @foreach ($values as $value)
                    <label class="check"><input type="checkbox" name="applies[{{ $key }}][]" value="{{ $value }}" @checked(in_array($value, $chosen($key), true))> {{ $key === 'class' ? \App\Support\Catalog::classLabel($value) : \App\Support\Catalog::label($key, $value) }}</label>
                @endforeach
            </div></div>
        @endforeach
        <div data-for="books" @if ($kind !== 'books') hidden @endif><x-admin.book-picker name="applies[books]" :books="$books" label="Books" /></div>
        <label class="switch">
            <span>Free delivery<small>Takes off the delivery charge as well.</small></span>
            <input type="checkbox" name="free_shipping" value="1" @checked($errors->any() ? old('free_shipping') : $coupon->free_shipping)>
        </label>
        <label class="switch">
            <span>First order only<small>For customers who have not ordered before.</small></span>
            <input type="checkbox" name="first_order" value="1" @checked($errors->any() ? old('first_order') : $coupon->first_order)>
        </label>
        <label class="switch">
            <span>Automatic offer<small>Goes on by itself when the cart fits. No code to type; the best one is used.</small></span>
            <input type="checkbox" name="automatic" value="1" @checked($errors->any() ? old('automatic') : $coupon->automatic)>
        </label>
        <label class="switch">
            <span>Active<small>Customers can use it.</small></span>
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $coupon->is_active))>
        </label>
        <div class="form-actions">
            <button type="submit" class="btn"><x-admin.icon name="check" size="15" /> {{ $editing ? 'Save coupon' : 'Create coupon' }}</button>
            <a href="{{ route('admin.coupons.index') }}" class="btn btn--ghost">Cancel</a>
        </div>
    </form>
@endsection
