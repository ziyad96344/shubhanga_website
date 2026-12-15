@extends('admin.layouts.app')

@php
    $editing = $order->exists;
    $withItems = ! $editing || $order->canChangeItems();
@endphp
@section('title', $editing ? 'Change order' : 'New order')
@section('crumb', 'Orders')
@section('heading'){!! $editing ? 'Change <em>'.e($order->number).'</em>' : 'New <em>order</em>' !!}@endsection
@section('actions')
    <a href="{{ $editing ? route('admin.orders.show', $order) : route('admin.orders.index') }}" class="btn btn--ghost btn--sm"><x-admin.icon name="arrow-left" size="14" /> Back</a>
@endsection

@section('content')
    <form method="post" action="{{ $editing ? route('admin.orders.change', $order) : route('admin.orders.store') }}" class="grid grid-form">
        @csrf
        @if ($editing) @method('put') @endif
        <div class="grid">
            @if ($withItems)
                <section class="card card-pad form">
                    @php($picked = old('books') ? \App\Models\Book::whereIn('id', array_keys(old('books')))->get() : $books)
                    <x-admin.book-picker name="books" :books="$picked" :quantities="$quantities" label="Books and copies" help="New books use today's price. Stock changes when you save." />
                    @error('books.*')<span class="field-error">{{ $message }}</span>@enderror
                </section>
            @else
                <p class="flash flash--err">This order was paid online, so its books and total cannot change here. You can correct the address, or refund part of it from the order page.</p>
            @endif
            <section class="card card-pad form">
                <div class="form-row">
                    @foreach ([['name', 'Name', 'text'], ['phone', 'Mobile number', 'tel'], ['email', 'Email (optional)', 'email'], ['address_line1', 'House, street, area', 'text'], ['address_line2', 'Landmark (optional)', 'text'], ['city', 'City', 'text'], ['pincode', 'PIN code', 'text']] as [$name, $label, $type])
                        <div class="field">
                            <label for="{{ $name }}">{{ $label }}</label>
                            <input id="{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $order->$name) }}" class="input" @required(! str_contains($label, 'optional'))>
                            @error($name)<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                    @endforeach
                    <div class="field">
                        <label for="state">State</label>
                        <select id="state" name="state" class="select">
                            @foreach (\App\Http\Controllers\CheckoutController::STATES as $state)
                                <option @selected(old('state', $order->state) === $state)>{{ $state }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="field">
                    <label for="notes">Delivery notes</label>
                    <textarea id="notes" name="notes" class="textarea" style="min-height: 70px;">{{ old('notes', $order->notes) }}</textarea>
                </div>
            </section>
        </div>
        <div class="sticky-side">
            <section class="card card-pad form">
                @if ($withItems)
                    <div class="field">
                        <label for="discount">Discount (₹)</label>
                        <input id="discount" type="number" min="0" name="discount" value="{{ old('discount', $order->discount) }}" class="input" placeholder="0">
                    </div>
                    <div class="field">
                        <label for="shipping">Delivery charge (₹)</label>
                        <input id="shipping" type="number" min="0" name="shipping" value="{{ old('shipping', $order->shipping) }}" class="input" placeholder="Worked out from the address">
                        @error('shipping')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                @endif
                @unless ($editing)
                    <div class="field">
                        <label for="pay">Payment</label>
                        <select id="pay" name="pay" class="select">
                            @foreach (['cod' => 'Cash on delivery', 'paid' => 'Already paid (cash, UPI or bank)', 'later' => 'Will pay later'] as $value => $label)
                                <option value="{{ $value }}" @selected(old('pay') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <label class="switch"><span>Email the customer<small>Sends the order confirmation.</small></span><input type="checkbox" name="notify" value="1" @checked(old('notify', true))></label>
                @endunless
                <button type="submit" class="btn"><x-admin.icon name="check" size="15" /> {{ $editing ? 'Save changes' : 'Add order' }}</button>
            </section>
        </div>
    </form>
@endsection
