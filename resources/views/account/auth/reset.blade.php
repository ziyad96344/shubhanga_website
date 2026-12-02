@extends('layouts.app', ['title' => 'Set a new password | '.config('site.full_name'), 'noindex' => true])

@section('content')
    @include('partials.page-head', [
        'crumbs' => ['Sign in' => route('login'), 'New password' => null],
        'eyebrow' => 'Your account',
        'title' => 'Set a new <em>password</em>',
    ])

    <section class="wrap narrow-page">
        <div class="form-card">
            <form method="post" action="{{ route('password.update') }}" class="form-grid" novalidate>
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <div class="field field--wide {{ $errors->has('email') ? 'has-error' : '' }}">
                    <label for="n-email">Email</label>
                    <input id="n-email" type="email" name="email" value="{{ old('email', $email) }}" class="field-input" required autocomplete="email">
                    @error('email')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <div class="field {{ $errors->has('password') ? 'has-error' : '' }}">
                    <label for="n-password">New password</label>
                    <input id="n-password" type="password" name="password" class="field-input" required minlength="8" autocomplete="new-password" autofocus>
                    @error('password')<span class="field-error">{{ $message }}</span>@else<span class="field-hint">At least 8 characters.</span>@enderror
                </div>
                <div class="field">
                    <label for="n-password2">Confirm new password</label>
                    <input id="n-password2" type="password" name="password_confirmation" class="field-input" required autocomplete="new-password">
                </div>
                <div class="field--wide form-actions">
                    <button type="submit" class="btn">Save password</button>
                </div>
            </form>
        </div>
    </section>
@endsection
