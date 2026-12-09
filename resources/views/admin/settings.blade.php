@extends('admin.layouts.app')

@section('title', 'Settings')
@section('crumb', 'Store')
@section('heading')Store <em>settings</em>@endsection

@section('content')
    <form method="post" action="{{ route('admin.settings.update') }}" class="grid" style="max-width: 900px;" autocomplete="off">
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

                <div class="form-row">
                    @foreach ($settings[$group] ?? [] as $setting)
                        <div class="field" @if ($setting->type === 'textarea') style="grid-column: 1 / -1;" @endif>
                            <label for="s-{{ $setting->key }}">{{ $setting->label }}</label>
                            @if ($setting->type === 'textarea')
                                <textarea id="s-{{ $setting->key }}" name="{{ $setting->key }}" class="textarea" style="min-height: 80px;">{{ old($setting->key, $setting->value) }}</textarea>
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
                            @error($setting->key)<span class="field-error">{{ $message }}</span>@enderror
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach

        <div class="form-actions">
            <button type="submit" class="btn"><x-admin.icon name="check" size="15" /> Save settings</button>
            <span class="muted">Changes show on the website straight away. Passwords and secrets are stored encrypted.</span>
        </div>
    </form>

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
@endsection
