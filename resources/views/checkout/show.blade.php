@extends('layouts.app', ['title' => 'Checkout | '.config('site.full_name'), 'noindex' => true])

@php
    $method = old('payment_method', $onlineEnabled ? 'online' : 'cod');
    $shipping = $quotes[$method === 'online' && $onlineEnabled ? 'online' : 'cod']['fee'];
    $addressChoice = (string) old('address_id', $addresses->first()?->id ?? 'new');
@endphp

@section('content')
    @include('partials.page-head', [
        'crumbs' => ['Cart' => route('cart.show'), 'Checkout' => null],
        'eyebrow' => 'Almost done',
        'title' => '<em>Checkout</em>',
    ])

    <form method="post" action="{{ route('checkout.store') }}" class="wrap checkout" novalidate data-validate data-checkout
          data-quotes='@json($quotes)' data-quote-url="{{ route('checkout.quote') }}">
        @csrf
        <input type="hidden" name="seen_total" value="{{ $cart['subtotal'] - ($cart['discount'] ?? 0) + $shipping }}">
        <div class="checkout-main">
            @if (session('payment_error'))
                <div class="form-alert" role="alert">{{ session('payment_error') }}</div>
            @elseif ($errors->any())
                <div class="form-alert" role="alert">Please check the highlighted fields and try again.</div>
            @endif

            @guest
                <div class="checkout-signin">
                    <p><strong>Have an account?</strong> Sign in to use saved addresses and keep this order in your history.</p>
                    <a href="{{ route('login', ['next' => '/checkout']) }}" class="btn btn--ghost">Sign in</a>
                </div>
            @endguest

            <fieldset class="checkout-step">
                <legend><span>1</span> Contact</legend>
                <div class="form-grid">
                    @foreach ([['name', 'Full name', 'text', 'autocomplete="name"'], ['phone', 'Mobile number', 'tel', 'autocomplete="tel-national" inputmode="numeric" maxlength="10"'], ['email', 'Email', 'email', 'autocomplete="email"']] as [$name, $label, $type, $attrs])
                        <div class="field {{ $name === 'email' ? 'field--wide' : '' }} {{ $errors->has($name) ? 'has-error' : '' }}" data-check="{{ $name }}">
                            <label for="c-{{ $name }}">{{ $label }}<span aria-hidden="true"> *</span></label>
                            <input id="c-{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $prefill[$name] ?? '') }}" class="field-input" required {!! $attrs !!} @error($name) aria-invalid="true" aria-describedby="c-{{ $name }}-error" @enderror>
                            @error($name)<span class="field-error" id="c-{{ $name }}-error">{{ $message }}</span>@enderror
                            @if ($name === 'email' && ! $errors->has('email'))<span class="field-hint">We send the order confirmation here.</span>@endif
                        </div>
                    @endforeach
                </div>
            </fieldset>

            <fieldset class="checkout-step">
                <legend><span>2</span> Delivery address</legend>
                @if ($addresses->isNotEmpty())
                    <div class="saved-addresses" data-address-picker>
                        @foreach ($addresses as $address)
                            <label class="saved-address">
                                <input type="radio" name="address_id" value="{{ $address->id }}" @checked($addressChoice === (string) $address->id)>
                                <span class="saved-address-body">
                                    <strong>{{ $address->name }} <span class="chip">{{ $address->label }}</span></strong>
                                    <small>{{ $address->oneLine() }} · {{ $address->phone }}</small>
                                </span>
                            </label>
                        @endforeach
                        <label class="saved-address">
                            <input type="radio" name="address_id" value="new" @checked($addressChoice === 'new')>
                            <span class="saved-address-body"><strong>Deliver to a new address</strong></span>
                        </label>
                    </div>
                @endif
                <div class="form-grid" data-new-address @if ($addresses->isNotEmpty() && $addressChoice !== 'new') hidden @endif>
                    @foreach ([['address_line1', 'House, street, area', true, 'autocomplete="address-line1"'], ['address_line2', 'Landmark (optional)', false, 'autocomplete="address-line2"']] as [$name, $label, $req, $attrs])
                        <div class="field field--wide {{ $errors->has($name) ? 'has-error' : '' }}" @if ($req) data-check="address" @endif>
                            <label for="c-{{ $name }}">{{ $label }}@if ($req)<span aria-hidden="true"> *</span>@endif</label>
                            <input id="c-{{ $name }}" type="text" name="{{ $name }}" value="{{ old($name) }}" class="field-input" @if ($req) required @endif {!! $attrs !!}>
                            @error($name)<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                    @endforeach
                    <div class="field {{ $errors->has('city') ? 'has-error' : '' }}" data-check="city">
                        <label for="c-city">City<span aria-hidden="true"> *</span></label>
                        <input id="c-city" type="text" name="city" value="{{ old('city') }}" class="field-input" required autocomplete="address-level2">
                        @error('city')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field {{ $errors->has('pincode') ? 'has-error' : '' }}" data-check="pincode">
                        <label for="c-pincode">PIN code<span aria-hidden="true"> *</span></label>
                        <input id="c-pincode" type="text" name="pincode" value="{{ old('pincode') }}" class="field-input" required inputmode="numeric" maxlength="6" autocomplete="postal-code">
                        @error('pincode')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                    <div class="field field--wide {{ $errors->has('state') ? 'has-error' : '' }}">
                        <label for="c-state">State<span aria-hidden="true"> *</span></label>
                        <select id="c-state" name="state" class="select" required autocomplete="address-level1">
                            <option value="" disabled @selected(! old('state'))>Choose your state</option>
                            @foreach ($states as $state)
                                <option @selected(old('state') === $state)>{{ $state }}</option>
                            @endforeach
                        </select>
                        @error('state')<span class="field-error">{{ $message }}</span>@enderror
                    </div>
                    @auth
                        <label class="check field--wide"><input type="checkbox" name="save_address" value="1" @checked(old('save_address', true))> <span>Save this address to my account</span></label>
                    @endauth
                </div>
                <div class="form-grid" style="margin-top: 26px">
                    <div class="field field--wide">
                        <label for="c-notes">Delivery notes (optional)</label>
                        <textarea id="c-notes" name="notes" rows="2" class="field-input">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </fieldset>

            <fieldset class="checkout-step">
                <legend><span>3</span> Payment</legend>
                <div class="pay-options">
                    @if ($onlineEnabled)
                        <label class="pay-option">
                            <input type="radio" name="payment_method" value="online" @checked($method === 'online')>
                            <span class="pay-body">
                                <strong>Pay online</strong>
                                <small>UPI, cards and net banking through Razorpay. <span data-quote="online">{{ $quotes['online']['text'] }}</span></small>
                            </span>
                        </label>
                    @endif
                    @if ($codEnabled)
                        <label class="pay-option">
                            <input type="radio" name="payment_method" value="cod" @checked($method === 'cod' || ! $onlineEnabled)>
                            <span class="pay-body">
                                <strong>Cash on delivery</strong>
                                <small>Pay when the books arrive. <span data-quote="cod">{{ $quotes['cod']['text'] }}</span></small>
                            </span>
                        </label>
                    @endif
                </div>
                @unless ($onlineEnabled)
                    <p class="field-hint" style="margin-top: 12px">Online payment will appear here once Razorpay keys are added.</p>
                @endunless
                @error('payment_method')<span class="field-error">{{ $message }}</span>@enderror
            </fieldset>
        </div>

        <div class="checkout-side">
            @include('checkout.partials.summary', [
                'cart' => $cart,
                'shipping' => $shipping,
                'showItems' => true,
                'checkout' => true,
            ])
            <button type="submit" class="btn checkout-submit">Place order
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
            </button>
            <p class="form-note">By placing the order you agree to our <a href="{{ route('policy', 'terms') }}">terms</a> and <a href="{{ route('policy', 'returns') }}">returns policy</a>.</p>
        </div>
    </form>
@endsection
