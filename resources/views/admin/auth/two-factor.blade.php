<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Two-step sign-in | {{ config('site.name') }} Admin</title>
    <link rel="icon" type="image/png" href="{{ asset('images/brand/favicon-192.png') }}">
    @fonts
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body>
<div class="login-page">
    <div class="login-art">
        <div class="a-brand">
            <img src="{{ asset('images/brand/shubhanga-icon.png') }}" alt="">
            <span><strong>{{ config('site.name') }}</strong><span>Admin panel</span></span>
        </div>
    </div>
    <div class="login-panel">
        <div class="login-card form">
            <form method="post" action="{{ route('admin.two-factor.check') }}" class="form">
                @csrf
                <div>
                    <h2>One more <em>step</em></h2>
                    <p style="margin-top: 8px; color: var(--ink-soft); font-size: .92rem;">Type the code from your authenticator app, or a recovery code.</p>
                </div>
                <div class="field">
                    <label for="code">Code</label>
                    <input id="code" name="code" class="input" required autofocus autocomplete="one-time-code">
                    @error('code')<span class="field-error">{{ $message }}</span>@enderror
                </div>
                <button type="submit" class="btn">Continue</button>
            </form>
            <form method="post" action="{{ route('admin.logout') }}">@csrf<button type="submit" class="btn btn--ghost btn--sm">Sign out</button></form>
        </div>
    </div>
</div>
</body>
</html>
