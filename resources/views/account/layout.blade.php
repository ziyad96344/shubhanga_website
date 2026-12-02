{{-- Shell for every /account page: page head, side navigation, flash messages. --}}
@extends('layouts.app', ['title' => ($pageTitle ?? 'My account').' | '.config('site.full_name'), 'noindex' => true])

@php
    $user = auth()->user();
    $nav = [
        'account.dashboard' => ['Overview', 'M3 12 12 4l9 8M5 10v10h14V10'],
        'account.orders' => ['Orders', 'M5 7h14l-1.2 12.1a2 2 0 0 1-2 1.9H8.2a2 2 0 0 1-2-1.9zM9 10V6a3 3 0 0 1 6 0v4'],
        'account.wishlist' => ['Wishlist', 'M12 20s-7-4.4-7-10a4 4 0 0 1 7-2.6A4 4 0 0 1 19 10c0 5.6-7 10-7 10Z'],
        'account.addresses' => ['Addresses', 'M12 21s7-6.2 7-11.5A7 7 0 0 0 5 9.5C5 14.8 12 21 12 21ZM12 12a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5Z'],
        'account.profile' => ['Profile & password', 'M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM4 21c0-4 4-6 8-6s8 2 8 6'],
    ];
@endphp

@section('content')
    @include('partials.page-head', [
        'crumbs' => array_merge(['My account' => route('account.dashboard')], $crumbs ?? []),
        'eyebrow' => $eyebrow ?? 'Hello, '.$user->firstName(),
        'title' => $heading ?? 'My <em>account</em>',
    ])

    <div class="wrap account">
        <nav class="account-nav" aria-label="Account">
            <ul>
                @foreach ($nav as $route => [$label, $icon])
                    @php($active = request()->routeIs($route) || request()->routeIs($route.'.*'))
                    <li>
                        <a href="{{ route($route) }}" @if ($active) aria-current="page" class="is-active" @endif>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $icon }}"/></svg>
                            {{ $label }}
                        </a>
                    </li>
                @endforeach
            </ul>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="account-signout">Sign out</button>
            </form>
        </nav>

        <div class="account-body">
            @if (session('status'))
                <div class="form-ok" role="status">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="form-alert" role="alert">{{ session('error') }}</div>
            @endif

            @yield('account')
        </div>
    </div>
@endsection
