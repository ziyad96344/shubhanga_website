@extends('layouts.app', ['title' => 'Sign in | '.config('site.full_name'), 'noindex' => true])

@section('content')
    @include('partials.page-head', [
        'crumbs' => ['Sign in' => null],
        'eyebrow' => 'Your account',
        'title' => 'Welcome <em>back</em>',
        'intro' => 'Sign in to see your orders, reorder in one tap and check out faster with saved addresses.',
    ])

    <section class="wrap auth-page">
        <div class="form-card auth-card">
            @if (session('status'))
                <div class="form-ok" role="status">{{ session('status') }}</div>
            @endif

            <form method="post" action="{{ route('login.post') }}" class="form-grid auth-form" novalidate>
                @csrf
                <div class="field field--wide {{ $errors->has('login') ? 'has-error' : '' }}">
                    <label for="a-login">Email or mobile number</label>
                    <input id="a-login" name="login" value="{{ old('login') }}" class="field-input" required autocomplete="username" autofocus @error('login') aria-invalid="true" aria-describedby="a-login-error" @enderror>
                    @error('login')<span class="field-error" id="a-login-error">{{ $message }}</span>@enderror
                </div>
                <div class="field field--wide {{ $errors->has('password') ? 'has-error' : '' }}">
                    <label for="a-password">Password</label>
                    <div class="password-wrap">
                        <input id="a-password" type="password" name="password" class="field-input" required autocomplete="current-password">
                        <button type="button" class="password-toggle" data-password-toggle aria-label="Show password">Show</button>
                    </div>
                    @error('password')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field--wide auth-row">
                    <label class="check"><input type="checkbox" name="remember" value="1" checked> <span>Keep me signed in</span></label>
                    <a href="{{ route('password.request') }}" class="auth-link">Forgot password?</a>
                </div>
                <div class="field--wide">
                    <button type="submit" class="btn auth-submit">Sign in
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                    </button>
                </div>
            </form>
        </div>

        <aside class="auth-aside">
            <p class="eyebrow">New here?</p>
            <h2>Make an <em>account</em> in a minute</h2>
            <ul class="auth-perks">
                <li>Every order and its delivery status in one place</li>
                <li>Saved addresses for home and school</li>
                <li>A wishlist for next term's books</li>
                <li>Reorder a full class set in one tap</li>
            </ul>
            <a href="{{ route('register') }}" class="btn btn--ghost">Create account</a>
            <p class="aside-muted">You can still check out as a guest. <a href="{{ route('orders.track') }}" class="auth-link">Track a guest order</a></p>
        </aside>
    </section>
@endsection
