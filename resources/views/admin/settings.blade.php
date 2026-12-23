@extends('admin.layouts.app')

@section('title', $pageTitle)
@section('crumb', isset($groups['store']) || isset($groups['code']) || isset($groups['courier']) ? 'Store' : 'Website')
@section('heading'){{ $pageTitle }}@endsection

@php
    $hints = [
        'courier_provider' => 'Both accounts can be saved. This one is offered first when you book a parcel.',
        'shiprocket_email' => 'Shiprocket panel: Settings, API, add an API user. It needs a different email from your own login.',
        'shiprocket_pickup' => 'The nickname of your pickup address in Shiprocket.',
        'delhivery_token' => 'Delhivery gives you the token and the pickup name.',
        'delhivery_pickup' => 'Must match theirs letter for letter, capitals too.',
        'delhivery_test' => 'The test account has its own token. Off for real parcels.',
        'courier_packing_grams' => 'Added to the weight of the books.',
        'courier_length' => 'Filled in for you when booking; you can change it for each parcel.',
        'cod_enabled' => 'Off: customers can only pay online.',
        'announcement_on' => 'A thin line at the top of every page.',
        'low_stock_email' => 'One email each morning with the books about to run out.',
        'cart_reminder' => 'One email to signed-in customers, a day after they leave books in the cart.',
        'maintenance' => 'Visitors see the message below. People signed in to the admin panel still see the website.',
        'shipping_per_kg' => 'Needs the weight filled in on each book. 0 for a flat fee.',
        'return_days' => '0 turns return requests off.',
        'invoice_gstin' => 'Printed on every invoice when filled.',
        'google_verify' => 'Only the code inside content="...".',
        'bing_verify' => 'Only the code inside content="...".',
        'code_head' => 'Google Tag Manager, verification tags, chat widgets and most other tools go here.',
        'code_body' => 'For tools that ask for it, such as the <noscript> part of Google Tag Manager.',
        'code_footer' => 'For scripts that should load last.',
        'cbse_coupon' => 'A code from Coupons. Its discount shows in the CBSE page banner and as a suggestion at checkout, and the code works only on the CBSE page, not on the main website. Empty, or a coupon that is off or expired, hides the offer.',
        'ga_id' => 'G-... for Analytics, AW-... for Ads. Visits by staff are not counted.',
    ];
@endphp
@section('content')
    <form method="post" action="{{ $saveTo }}" enctype="multipart/form-data" class="grid" style="max-width: 900px;" autocomplete="off">
        @csrf @method('put')

        @foreach ($groups as $group => $title)
            <section class="card card-pad form" id="settings-{{ $group }}">
                <div class="card-head" style="margin: -26px -26px 4px; padding-inline: 26px;">
                    <h2>{{ $title }}</h2>
                    @if ($group === 'mail')
                        <span class="badge {{ $mailer === 'log' ? '' : 'badge--ok' }}">{{ $mailer === 'log' ? 'Not sending: no SMTP set' : 'Sending through '.strtoupper($mailer) }}</span>
                    @elseif ($group === 'payments')
                        <span class="badge {{ $razorpayOn ? 'badge--ok' : '' }}">{{ $razorpayOn ? 'Online payment on ('.$razorpayMode.' keys)' : 'Online payment off: cash on delivery only' }}</span>
                    @endif
                </div>

                @if ($group === 'mail')
                    <p class="muted">Enquiries from every website form are saved under <a href="{{ route('admin.enquiries.index') }}" class="link">Enquiries</a> and emailed to the address below. Order confirmations and password reset emails also use this SMTP account. For Gmail use host <code>smtp.gmail.com</code>, port 587, TLS and an app password.</p>
                @elseif ($group === 'payments')
                    <p class="muted">Copy the keys from the Razorpay dashboard (Account and settings, API keys). Test keys start with <code>rzp_test_</code>, live keys with <code>rzp_live_</code>. In Razorpay webhooks add <code>{{ route('webhooks.razorpay') }}</code> with the events payment.captured, payment.failed, order.paid and refund.processed, and paste the webhook secret here.</p>
                @endif

                @if ($group === 'store' && $codForced)
                    <div class="flash flash--err" role="alert"><x-admin.icon name="alert" /> Cash on delivery is switched off, but customers still see it because Razorpay keys are not set. Without it they could not pay at all. It goes away as soon as online payment works.</div>
                @elseif ($group === 'seo')
                    <p class="muted">Google shows about 60 characters of a title and 155 of a description. SEO for a single book is on its edit page, and for a board, section, grade or subject under <a href="{{ route('admin.categories.index') }}" class="link">Categories</a>.</p>
                @elseif ($group === 'home')
                    <p class="muted">Put words between *stars* to show them in the highlight style. An empty field goes back to the standard text. The big banner at the top is under <a href="{{ route('admin.slides.index') }}" class="link">Home slider</a>.</p>
                @elseif ($group === 'tracking')
                    <p class="muted">Leave these empty to load no Google or Meta code at all. A confirmed order is reported as a purchase, without the customer's details. Mention these tools on your privacy page.</p>
                @elseif ($group === 'code')
                    <p class="muted">Paste the code exactly as the tool gives it, with its &lt;script&gt; or &lt;meta&gt; tags. It runs on every page of the website except the password reset pages, and never in this admin panel, so you can always come back here and remove it.</p>
                    <div class="flash flash--err" role="alert"><x-admin.icon name="alert" /> Only paste code from a company you trust. It can see what customers type on the website, checkout included.</div>
                    <p class="muted">For Google Analytics, Meta Pixel and Search Console you only need the ID, under <a href="{{ route('admin.settings') }}#settings-tracking" class="link">Store settings</a>. Do not add the same tool in both places, or every visit counts twice.</p>
                @elseif ($group === 'courier')
                    <p class="muted">Connect your courier account and book parcels from the order page. The tracking then moves the order to shipped, out for delivery and delivered by itself, and the customer gets the usual emails.</p>
                @elseif ($group === 'sections')
                    <p class="muted">Turn off any part of the home page you do not need.</p>
                @endif

                <div class="form-row">
                    @foreach ($settings[$group] ?? [] as $setting)
                        @if ($setting->type === 'toggle')
                            <div class="field">
                                <input type="hidden" name="{{ $setting->key }}" value="0">
                                <label class="switch" style="letter-spacing: 0; text-transform: none;">
                                    <span>{{ $setting->label }}<small>{{ $hints[$setting->key] ?? '' }}</small></span>
                                    <input type="checkbox" name="{{ $setting->key }}" value="1" @checked(old($setting->key, $setting->value) === '1')>
                                </label>
                            </div>
                            @continue
                        @endif
                        <div class="field" @if (in_array($setting->type, ['textarea', 'code'], true)) style="grid-column: 1 / -1;" @endif>
                            <label for="s-{{ $setting->key }}">{{ $setting->label }}</label>
                            @if ($setting->type === 'textarea')
                                <textarea id="s-{{ $setting->key }}" name="{{ $setting->key }}" class="textarea" style="min-height: 80px;">{{ old($setting->key, $setting->value) }}</textarea>
                            @elseif ($setting->type === 'code')
                                <textarea id="s-{{ $setting->key }}" name="{{ $setting->key }}" class="textarea" rows="8" maxlength="15000" spellcheck="false" autocapitalize="off" style="font-family: ui-monospace, Consolas, monospace; font-size: .84rem;">{{ old($setting->key, $setting->value) }}</textarea>
                            @elseif ($setting->type === 'image')
                                @if ($setting->value)<img src="{{ asset($setting->value) }}" alt="" style="max-width: 220px; max-height: 120px; object-fit: contain;">@endif
                                <input id="s-{{ $setting->key }}" type="file" name="{{ $setting->key }}" accept="image/jpeg,image/png,image/webp">
                            @elseif ($setting->type === 'select')
                                <select id="s-{{ $setting->key }}" name="{{ $setting->key }}" class="select">
                                    @foreach ($options[$setting->key] ?? [] as $value => $label)
                                        <option value="{{ $value }}" @selected(old($setting->key, $setting->value ?: array_key_first($options[$setting->key])) === $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            @elseif ($setting->type === 'secret')
                                <input id="s-{{ $setting->key }}" type="password" name="{{ $setting->key }}" value="" class="input" autocomplete="new-password"
                                       placeholder="{{ filled($setting->value) ? 'Saved. Leave empty to keep it' : 'Not set' }}">
                                @if (filled($setting->value))
                                    <label class="check" style="margin-top: 6px;"><input type="checkbox" name="clear_{{ $setting->key }}" value="1"> <span>Remove the saved value</span></label>
                                @endif
                            @else
                                <input id="s-{{ $setting->key }}" type="{{ $setting->type }}" name="{{ $setting->key }}" value="{{ old($setting->key, $setting->value) }}" class="input"
                                       @if ($setting->key === 'mail_notify_to') placeholder="{{ config('site.contact.email') }}" @endif
                                       @if ($setting->key === 'razorpay_key') placeholder="rzp_test_..." @endif>
                            @endif
                            @isset($hints[$setting->key])<small>{{ $hints[$setting->key] }}</small>@endisset
                            @if ($setting->key === 'announcement')<small>Write {free_shipping} where the free shipping amount should appear.</small>@endif
                            @if ($setting->key === 'cbse_coupon')
                                @php([$cbseCoupon, $cbseProblem] = \App\Http\Controllers\CbseController::offerCoupon())
                                <span class="badge {{ $cbseProblem ? 'badge--warn' : 'badge--ok' }}" style="justify-self: start; margin-top: 6px; white-space: normal;">
                                    {{ $cbseProblem ?: 'Showing now: '.$cbseCoupon->code.', '.$cbseCoupon->label().'. Works only on the CBSE page.' }}
                                </span>
                            @endif
                            @error($setting->key)<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach

        <div class="form-actions">
            <button type="submit" class="btn"><x-admin.icon name="check" size="15" /> Save settings</button>
            <span class="muted">Changes show on the website straight away.@isset($groups['mail']) Passwords and secrets are stored encrypted.@endisset</span>
        </div>
    </form>

    @isset($groups['courier'])
    <form method="post" action="{{ route('admin.courier.test') }}" class="card card-pad form" style="max-width: 900px;">
        @csrf
        <div class="card-head" style="margin: -26px -26px 4px; padding-inline: 26px;"><h2>Test the <em>connection</em></h2></div>
        <p class="muted">Save first, then check that the website can sign in to your courier account. Nothing is booked.</p>
        <div><button type="submit" class="btn btn--ghost btn--sm"><x-admin.icon name="truck" size="14" /> Test connection</button></div>
    </form>
    <section class="card card-pad form" style="max-width: 900px;">
        <div class="card-head" style="margin: -26px -26px 4px; padding-inline: 26px;"><h2>Faster updates <em>(webhook)</em></h2></div>
        <p class="muted">Optional. Without it the website reads the tracking every half hour. With it the courier tells the website at once. In Shiprocket add this under Settings, API, Webhooks; for Delhivery, send both to your account manager.</p>
        <dl class="dl">
            <div><dt>Address</dt><dd><code>{{ route('webhooks.courier') }}</code></dd></div>
            <div><dt>x-api-key</dt><dd><code>{{ \App\Support\Shipments::webhookToken() }}</code></dd></div>
        </dl>
    </section>
    @endisset

    @isset($groups['mail'])
    <form method="post" action="{{ route('admin.settings.test-mail') }}" class="card card-pad form" style="max-width: 900px;">
        @csrf
        <div class="card-head" style="margin: -26px -26px 4px; padding-inline: 26px;"><h2>Send a test <em>email</em></h2></div>
        <p class="muted">Save the SMTP settings first, then send a test to check that emails arrive.</p>
        <div class="filters">
            <input type="email" name="to" value="{{ old('to', $notifyTo) }}" class="input" required aria-label="Send the test email to">
            <button type="submit" class="btn btn--ghost btn--sm"><x-admin.icon name="enquiries" size="14" /> Send test email</button>
        </div>
        @error('to')<span class="field-error">{{ $message }}</span>@enderror
    </form>
    @endisset
@endsection
