@extends('layouts.app', ['title' => 'Create account | '.config('site.full_name'), 'noindex' => true])

@section('content')
    @include('partials.page-head', [
        'crumbs' => ['Create account' => null],
        'eyebrow' => 'Your account',
        'title' => 'Create an <em>account</em>',
        'intro' => 'For parents, students and teachers who order more than once a year.',
    ])

    <section class="wrap auth-page">
        <div class="form-card auth-card">
            <form method="post" action="{{ route('register.post') }}" class="form-grid auth-form" novalidate>
                @csrf
                @foreach ([
                    ['name', 'Full name', 'text', 'autocomplete="name" autofocus', true],
                    ['phone', 'Mobile number', 'tel', 'autocomplete="tel-national" inputmode="numeric" maxlength="10"', false],
                    ['email', 'Email', 'email', 'autocomplete="email"', false],
                ] as [$name, $label, $type, $attrs, $wide])
                    <div class="field {{ $wide ? 'field--wide' : '' }} {{ $errors->has($name) ? 'has-error' : '' }}">
                        <label for="r-{{ $name }}">{{ $label }}<span aria-hidden="true"> *</span></label>
                        <input id="r-{{ $name }}" type="{{ $type }}" name="{{ $name }}" value="{{ old($name) }}" class="field-input" required {!! $attrs !!} @error($name) aria-invalid="true" aria-describedby="r-{{ $name }}-error" @enderror>
                        @error($name)<span class="field-error" id="r-{{ $name }}-error">{{ $message }}</span>@enderror
                    </div>
                @endforeach
                <div class="field {{ $errors->has('password') ? 'has-error' : '' }}">
                    <label for="r-password">Password<span aria-hidden="true"> *</span></label>
                    <div class="password-wrap">
                        <input id="r-password" type="password" name="password" class="field-input" required minlength="8" autocomplete="new-password">
                        <button type="button" class="password-toggle" data-password-toggle aria-label="Show password">Show</button>
                    </div>
                    @error('password')<span class="field-error">{{ $message }}</span>@else<span class="field-hint">At least 8 characters.</span>@enderror
                </div>
                <div class="field">
                    <label for="r-password2">Confirm password<span aria-hidden="true"> *</span></label>
                    <input id="r-password2" type="password" name="password_confirmation" class="field-input" required autocomplete="new-password">
                </div>
                <div class="field--wide">
                    <button type="submit" class="btn auth-submit">Create account
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </button>
                    <p class="form-note" style="margin-top: 14px">By creating an account you agree to our <a href="{{ route('policy', 'terms') }}">terms</a> and <a href="{{ route('policy', 'privacy') }}">privacy policy</a>.</p>
                </div>
            </form>
        </div>

        <aside class="auth-aside">
            <p class="eyebrow">Already with us?</p>
            <h2>Sign in <em>instead</em></h2>
            <p class="aside-muted">Use the email or mobile number you registered with.</p>
            <a href="{{ route('login') }}" class="btn btn--ghost">Sign in</a>
        </aside>
    </section>
@endsection
