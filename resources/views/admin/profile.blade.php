@extends('admin.layouts.app')

@section('title', 'My account')
@section('crumb', 'Admin')
@section('heading')My <em>account</em>@endsection
@section('inline_errors', '1')

@section('content')
    <div class="grid" style="max-width: 820px;">
        <form method="post" action="{{ route('admin.profile.password') }}" class="card card-pad form" id="password">
            @csrf @method('put')
            <div class="card-head" style="margin: -26px -26px 4px; padding-inline: 26px;"><h2>Change <em>password</em></h2></div>
            <input type="email" name="username" value="{{ $user->email }}" autocomplete="username" hidden>
            @foreach ([['current_password', 'Current password', 'current-password'], ['password', 'New password', 'new-password'], ['password_confirmation', 'New password again', 'new-password']] as [$name, $label, $auto])
                <div class="field">
                    <label for="{{ $name }}">{{ $label }}</label>
                    <input id="{{ $name }}" type="password" name="{{ $name }}" class="input" required autocomplete="{{ $auto }}" @if ($name !== 'current_password') minlength="8" @endif>
                    @if ($name === 'password')<small>At least 8 characters.</small>@endif
                    @error($name, 'password')<span class="field-error">{{ $message }}</span>@enderror
                </div>
            @endforeach
            <div class="form-actions"><button type="submit" class="btn">Change password</button><span class="muted">Other devices are signed out.</span></div>
        </form>

        <form method="post" action="{{ route('admin.profile.update') }}" class="card card-pad form">
            @csrf @method('put')
            <div class="card-head" style="margin: -26px -26px 4px; padding-inline: 26px;"><h2>Name and <em>email</em></h2></div>
            <div class="form-row">
                <div class="field"><label for="name">Name</label><input id="name" name="name" value="{{ old('name', $user->name) }}" class="input" required>@error('name', 'profile')<span class="field-error">{{ $message }}</span>@enderror</div>
                <div class="field"><label for="email">Email you sign in with</label><input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" class="input" required>@error('email', 'profile')<span class="field-error">{{ $message }}</span>@enderror</div>
            </div>
            <div class="field">
                <label for="your_password">Your password</label>
                <input id="your_password" type="password" name="your_password" class="input" autocomplete="current-password">
                <small>Only needed to change the email.</small>
                @error('your_password', 'profile')<span class="field-error">{{ $message }}</span>@enderror
            </div>
            <div class="form-actions"><button type="submit" class="btn">Save</button></div>
        </form>

        <section class="card card-pad form" id="two-factor">
            <div class="card-head" style="margin: -26px -26px 4px; padding-inline: 26px;">
                <h2>Two-step <em>sign-in</em></h2>
                <span class="badge {{ $user->two_factor_secret ? 'badge--ok' : 'badge--muted' }}">{{ $user->two_factor_secret ? 'On' : 'Off' }}</span>
            </div>
            @if (session('recovery_codes'))
                <p><strong>Save these recovery codes now.</strong> Each one signs you in once if you lose your phone. They are not shown again.</p>
                <p style="font-family: ui-monospace, monospace; columns: 2; line-height: 2;">@foreach (session('recovery_codes') as $code){{ $code }}<br>@endforeach</p>
            @endif
            @if ($user->two_factor_secret)
                <p class="muted">A code from your authenticator app is asked after your password.</p>
                <form method="post" action="{{ route('admin.profile.two-factor.off') }}" class="filters">
                    @csrf @method('delete')
                    <input type="password" name="your_password" class="input" placeholder="Your password" required autocomplete="current-password" aria-label="Your password">
                    <button type="submit" class="btn btn--ghost btn--sm">Turn off</button>
                </form>
            @else
                <p class="muted">With this on, a stolen password alone cannot open the admin panel. Install an authenticator app (Google Authenticator, Microsoft Authenticator), choose “Enter a setup key”, and type this key:</p>
                <p style="font-family: ui-monospace, monospace; font-size: 1.1rem; letter-spacing: .08em; overflow-wrap: anywhere;">{{ trim(chunk_split($secret, 4, ' ')) }}</p>
                <form method="post" action="{{ route('admin.profile.two-factor') }}" class="filters">
                    @csrf
                    <input name="code" class="input" inputmode="numeric" maxlength="7" placeholder="6-digit code" required autocomplete="one-time-code" aria-label="6-digit code">
                    <button type="submit" class="btn btn--sm">Turn on</button>
                </form>
            @endif
            @foreach ($errors->two->all() as $message)<span class="field-error">{{ $message }}</span>@endforeach
        </section>
    </div>
@endsection
