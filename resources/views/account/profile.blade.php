@extends('account.layout', [
    'pageTitle' => 'Profile',
    'crumbs' => ['Profile' => null],
    'eyebrow' => 'Your details',
    'heading' => 'Profile & <em>password</em>',
])

@section('account')
    <section class="account-section">
        <h2 class="account-h2">Your <em>details</em></h2>
        <form method="post" action="{{ route('account.profile.update') }}" class="form-card form-grid" novalidate>
            @csrf @method('put')
            @foreach ([
                ['name', 'Full name', 'text', 'autocomplete="name"'],
                ['phone', 'Mobile number', 'tel', 'autocomplete="tel-national" inputmode="numeric" maxlength="10"'],
                ['email', 'Email', 'email', 'autocomplete="email"'],
            ] as [$name, $label, $type, $attrs])
                <div class="field {{ $name !== 'phone' ? 'field--wide' : '' }} {{ $errors->has($name) ? 'has-error' : '' }}">
                    <label for="p-{{ $name }}">{{ $label }}</label>
                    <input id="p-{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($name, $user->$name) }}" class="field-input" required {!! $attrs !!}>
                    @error($name)<span class="field-error">{{ $message }}</span>@enderror
                </div>
            @endforeach
            <div class="field--wide form-actions"><button type="submit" class="btn">Save details</button></div>
        </form>
    </section>

    <section class="account-section">
        <h2 class="account-h2">Change <em>password</em></h2>
        <form method="post" action="{{ route('account.password.change') }}" class="form-card form-grid" novalidate>
            @csrf @method('put')
            <div class="field field--wide {{ $errors->password->has('current_password') ? 'has-error' : '' }}">
                <label for="p-current">Current password</label>
                <input id="p-current" type="password" name="current_password" class="field-input" required autocomplete="current-password">
                @if ($errors->password->has('current_password'))<span class="field-error">{{ $errors->password->first('current_password') }}</span>@endif
            </div>
            <div class="field {{ $errors->password->has('password') ? 'has-error' : '' }}">
                <label for="p-new">New password</label>
                <input id="p-new" type="password" name="password" class="field-input" required minlength="8" autocomplete="new-password">
                @if ($errors->password->has('password'))<span class="field-error">{{ $errors->password->first('password') }}</span>@else<span class="field-hint">At least 8 characters.</span>@endif
            </div>
            <div class="field">
                <label for="p-new2">Confirm new password</label>
                <input id="p-new2" type="password" name="password_confirmation" class="field-input" required autocomplete="new-password">
            </div>
            <div class="field--wide form-actions"><button type="submit" class="btn">Change password</button></div>
        </form>
    </section>
@endsection
