<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Back soon | {{ config('site.full_name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/brand/favicon-192.png') }}">
    @fonts
    @vite(['resources/css/app.css'])
</head>
<body class="grid min-h-dvh place-items-center bg-white px-6 text-center text-ink">
    <main class="grid max-w-lg justify-items-center gap-6">
        <img src="{{ asset(config('site.logo')) }}" alt="{{ config('site.full_name') }}" class="h-24 w-auto">
        <h1 class="font-display text-5xl">Back soon</h1>
        <p class="text-lg text-ink/70">{{ config('site.maintenance_text') }}</p>
        <p class="text-ink/70">Need books now? Call <a href="tel:{{ preg_replace('/\s+/', '', config('site.contact.phones.1.number')) }}" class="font-semibold text-brand">{{ config('site.contact.phones.1.number') }}</a></p>
    </main>
</body>
</html>
