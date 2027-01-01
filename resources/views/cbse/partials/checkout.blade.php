{{--
    The short CBSE checkout: the books (one, the set, or the cart), coupon and delivery details.
    The landing page shows it in a popup on wider screens; phones open it as
    its own page (cbse/checkout), where $asPage drops the close buttons.
--}}
@php($asPage = $asPage ?? false)
@php($field = 'w-full min-w-0 rounded-xl border border-ink/15 bg-white px-4 py-3 outline-none transition placeholder:text-ink-soft/50 focus:border-ink focus:ring-4 focus:ring-ink/5 aria-invalid:border-brand aria-invalid:bg-brand/[.03] aria-invalid:focus:ring-brand/10')
<form method="post" action="{{ route('cbse.order') }}" class="grid md:grid-cols-[.85fr_1.15fr] {{ $asPage ? 'bg-white md:overflow-hidden md:rounded-3xl md:shadow-xl' : '' }}" data-checkout-form novalidate>
    @csrf
    <div hidden data-co-items></div>
    <input type="hidden" name="coupon_code" data-co-coupon-input>
    <input type="hidden" name="seen_total" data-co-seen>

    <div class="grid content-start gap-5 bg-cream p-6 md:p-8">
        <div class="flex items-center justify-between">
            <p class="text-xs font-semibold uppercase tracking-[.2em] text-ink-soft">Your order</p>
            @unless ($asPage)
            <button type="button" class="grid size-9 place-items-center rounded-full bg-white md:hidden" data-close aria-label="Close">✕</button>
        @endunless
        </div>
        {{-- One line per book being bought; the script fills it --}}
        <ul class="grid gap-3" data-co-lines></ul>
        <template data-co-line>
            <li class="flex gap-3 rounded-2xl bg-white p-3">
                <img src="" alt="" width="60" height="80" class="h-20 w-[3.75rem] shrink-0 rounded-sm object-cover shadow-[0_10px_18px_-10px_rgba(34,21,24,.5)]" data-l-image>
                <div class="grid flex-1 content-start gap-1">
                    <p class="text-[11px] font-semibold uppercase tracking-[.14em] text-ink-soft" data-l-meta></p>
                    <p class="text-sm font-semibold leading-snug" data-l-name></p>
                    <div class="mt-1 flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1 rounded-full border border-ink/15 p-0.5">
                            <button type="button" class="grid size-8 place-items-center rounded-full text-lg hover:bg-cream disabled:opacity-30" data-l-step="-1" aria-label="One less">−</button>
                            <output class="w-7 text-center text-sm font-semibold" data-l-qty></output>
                            <button type="button" class="grid size-8 place-items-center rounded-full text-lg hover:bg-cream disabled:opacity-30" data-l-step="1" aria-label="One more">+</button>
                        </div>
                        <span class="text-sm font-bold" data-l-total></span>
                    </div>
                    <button type="button" class="w-fit text-xs text-ink-soft underline underline-offset-4 hover:text-brand" data-l-remove>Remove</button>
                </div>
            </li>
        </template>

        {{-- Coupon --}}
        <div class="grid gap-2" data-coupon>
            <label for="co-coupon" class="text-sm font-medium">Coupon code</label>
            <div class="flex gap-2">
                <input id="co-coupon" type="text" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="40" placeholder="Enter code"
                       class="w-full min-w-0 rounded-xl border border-ink/15 bg-white px-4 py-2.5 font-mono uppercase tracking-[.08em] outline-none transition placeholder:font-body placeholder:normal-case placeholder:tracking-normal placeholder:text-ink-soft/50 focus:border-ink focus:ring-4 focus:ring-ink/5" data-coupon-input>
                <button type="button" class="shrink-0 rounded-xl bg-ink px-4 text-sm font-semibold text-white transition hover:bg-brand disabled:opacity-50" data-coupon-apply>Apply</button>
            </div>
            <p class="hidden text-sm" role="status" data-coupon-msg></p>
            @if ($offer)
                <button type="button" class="flex items-center gap-3 rounded-xl border border-dashed border-brand/50 bg-white p-3 text-left transition hover:border-brand hover:bg-brand/5" data-coupon-suggest="{{ $offer['code'] }}">
                    <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-brand text-white">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0l-7.2-7.2V4h9.4l7.2 7.2a1.6 1.6 0 0 1 0 2.2Z"/><circle cx="8" cy="8" r="1.4" fill="currentColor"/></svg>
                    </span>
                    <span class="grid flex-1 leading-tight">
                        <span class="text-sm font-semibold">{{ $offer['label'] }} on CBSE books</span>
                        <span class="text-xs text-ink-soft">Use code <strong class="font-mono tracking-[.08em] text-ink">{{ $offer['code'] }}</strong></span>
                    </span>
                    <span class="text-sm font-semibold text-brand">Apply</span>
                </button>
            @endif
        </div>

        <dl class="grid gap-2 border-t border-ink/10 pt-4 text-sm">
            <div class="flex justify-between"><dt class="text-ink-soft">Books <span class="hidden" data-co-mrp-note>at MRP</span></dt><dd data-co-sub></dd></div>
            <div class="hidden justify-between font-semibold text-leaf" data-co-sale-row><dt>{{ \App\Support\BoardSale::on() ? \App\Support\BoardSale::NAME.' applied' : 'Discount' }}</dt><dd data-co-sale></dd></div>
            <div class="hidden justify-between text-leaf" data-co-discount-row><dt>Coupon <span class="font-mono" data-co-code></span></dt><dd data-co-discount></dd></div>
            <div class="flex justify-between gap-4"><dt class="text-ink-soft">Delivery</dt><dd class="text-right" data-co-ship>Add your state and PIN code</dd></div>
            <div class="flex justify-between border-t border-ink/10 pt-3 text-base font-bold"><dt>Total</dt><dd data-co-total></dd></div>
        </dl>
    </div>

    <div class="relative grid content-start gap-4 p-6 md:p-8">
        @unless ($asPage)
            <button type="button" class="absolute top-6 right-6 hidden size-9 place-items-center rounded-full bg-cream hover:bg-sand md:grid" data-close aria-label="Close">✕</button>
        @endunless
        <h2 id="checkout-title" class="font-display text-4xl uppercase leading-none">Delivery <em class="normal-case text-brand">details</em></h2>
        <p class="-mt-1 text-sm text-ink-soft">We send the order confirmation and tracking link to your email.</p>

        @if (session('payment_error') || $errors->any())
            <div class="rounded-xl bg-brand/8 p-3 text-sm text-brand-deep" role="alert">
                {{ session('payment_error') ?: ($errors->first('coupon_code') ?: 'Please check the details marked below.') }}
            </div>
        @endif

        {{-- Each field checks itself as the customer types; the server checks the same rules again. --}}
        @php($err = fn ($key) => $errors->first($key) ?: ($key === 'address' ? $errors->first('address_line1') : ''))
        @foreach ([
            ['name', 'Full name', 'text', 'name', 'Parent or student name', 'maxlength=120'],
            ['phone', 'Mobile number', 'tel', 'tel', '10 digit mobile number', 'inputmode=tel maxlength=16'],
            ['email', 'Email', 'email', 'email', 'you@example.com', 'maxlength=160 inputmode=email autocapitalize=off spellcheck=false'],
        ] as [$name, $label, $type, $auto, $hint, $extra])
            <div class="grid gap-1.5" data-field="{{ $name }}">
                <label for="co-{{ $name }}" class="text-sm font-medium">{{ $label }}</label>
                <input id="co-{{ $name }}" name="{{ $name }}" type="{{ $type }}" autocomplete="{{ $auto }}" placeholder="{{ $hint }}" required value="{{ old($name) }}"
                       {!! collect(explode(' ', $extra))->map(fn ($a) => str_replace('=', '="', $a).'"')->implode(' ') !!}
                       aria-describedby="co-{{ $name }}-error" @if ($err($name)) aria-invalid="true" @endif class="{{ $field }}">
                <span id="co-{{ $name }}-error" class="text-xs text-brand empty:hidden" data-error>{{ $err($name) }}</span>
            </div>
        @endforeach

        <div class="grid gap-1.5" data-field="address">
            <label for="co-address" class="text-sm font-medium">Delivery address</label>
            <textarea id="co-address" name="address" rows="2" autocomplete="street-address" placeholder="House number, street, area, landmark" required maxlength="200"
                      aria-describedby="co-address-error" @if ($err('address')) aria-invalid="true" @endif class="{{ $field }} resize-none">{{ old('address') }}</textarea>
            <span id="co-address-error" class="text-xs text-brand empty:hidden" data-error>{{ $err('address') }}</span>
        </div>
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="grid content-start gap-1.5" data-field="city">
                <label for="co-city" class="text-sm font-medium">City</label>
                <input id="co-city" name="city" autocomplete="address-level2" placeholder="Hyderabad" required maxlength="80" value="{{ old('city') }}"
                       aria-describedby="co-city-error" @if ($err('city')) aria-invalid="true" @endif class="{{ $field }}">
                <span id="co-city-error" class="text-xs text-brand empty:hidden" data-error>{{ $err('city') }}</span>
            </div>
            <div class="grid content-start gap-1.5" data-field="state">
                <label for="co-state" class="text-sm font-medium">State</label>
                <span class="relative">
                    <select id="co-state" name="state" autocomplete="address-level1" required aria-describedby="co-state-error" @if ($err('state')) aria-invalid="true" @endif class="{{ $field }} appearance-none pr-9" data-co-state>
                        <option value="">Choose</option>
                        @foreach ($states as $state)
                            <option @selected(old('state') === $state)>{{ $state }}</option>
                        @endforeach
                    </select>
                    <svg class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-ink-soft" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </span>
                <span id="co-state-error" class="text-xs text-brand empty:hidden" data-error>{{ $err('state') }}</span>
            </div>
            <div class="grid content-start gap-1.5" data-field="pincode">
                <label for="co-pincode" class="text-sm font-medium">PIN code</label>
                <input id="co-pincode" name="pincode" inputmode="numeric" maxlength="6" autocomplete="postal-code" placeholder="500001" required value="{{ old('pincode') }}"
                       aria-describedby="co-pincode-error" @if ($err('pincode')) aria-invalid="true" @endif class="{{ $field }}" data-co-pin>
                <span id="co-pincode-error" class="text-xs text-brand empty:hidden" data-error>{{ $err('pincode') }}</span>
            </div>
        </div>

        <button type="submit" class="mt-2 flex items-center justify-center gap-2 rounded-full bg-brand px-6 py-4 font-semibold text-white transition hover:bg-brand-deep disabled:cursor-wait disabled:opacity-60" data-co-pay>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
            @if ($online) Pay <span data-co-total></span> securely @else Place order · <span data-co-total></span> @endif
        </button>
        <p class="text-center text-xs text-ink-soft">
            @if ($online) Secured by Razorpay · UPI, cards, net banking @else Pay cash when the books arrive @endif
        </p>
    </div>
</form>
