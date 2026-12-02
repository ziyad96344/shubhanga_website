@extends('layouts.app', ['title' => 'Forgot password | '.config('site.full_name'), 'noindex' => true])

@section('content')
    @include('partials.page-head', [
        'crumbs' => ['Sign in' => route('login'), 'Forgot password' => null],
        'eyebrow' => 'Your account',
        'title' => 'Reset your <em>password</em>',
        'intro' => 'Enter the email on your account. We will send a link to set a new password.',
    ])

    <section class="wrap narrow-page">
        <div class="form-card">
            @if (session('status'))
                <div class="form-ok" role="status">{{ session('status') }}</div>
            @endif
            <form method="post" action="{{ route('password.email') }}" class="form-grid" novalidate>
                @csrf
                <div class="field field--wide {{ $errors->has('email') ? 'has-error' : '' }}">
                    <label for="f-email">Email</label>
                    <input id="f-email" type="email" name="email" value="{{ old('email') }}" class="field-input" required autocomplete="email" autofocus>
                    @error('email')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field--wide form-actions">
                    <button type="submit" class="btn">Send reset link</button>
                    <a href="{{ route('login') }}" class="auth-link">Back to sign in</a>
                </div>
            </form>
        </div>
    </section>
@endsection
