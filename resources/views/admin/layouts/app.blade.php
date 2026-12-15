<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Dashboard') | {{ config('site.name') }} Admin</title>
    <link rel="icon" type="image/png" href="{{ asset('images/brand/favicon-192.png') }}">
    @fonts
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body>
@php
    $user = auth()->user();
    $newOrders = \App\Models\Order::where('status', 'placed')->count();
    $newEnquiries = \App\Models\Enquiry::where('status', 'new')->count();
    $newReturns = \App\Models\OrderReturn::where('status', 'requested')->count();
    $newReviews = \App\Models\Review::where('status', 'pending')->count();
    // The sixth value is the area a staff account needs to see the link.
    $nav = [
        ['admin.dashboard', 'dashboard', 'Dashboard', null, 'admin.dashboard', null],
        ['admin.orders.index', 'orders', 'Orders', $newOrders, 'admin.orders.*', 'orders'],
        ['admin.returns.index', 'returns', 'Returns', $newReturns, 'admin.returns.*', 'orders'],
        ['admin.books.index', 'books', 'Books', null, 'admin.books.*', 'books'],
        ['admin.categories.index', 'categories', 'Categories', null, 'admin.categories.*', 'books'],
        ['admin.reviews.index', 'reviews', 'Reviews', $newReviews, 'admin.reviews.*', 'books'],
        ['admin.customers.index', 'customers', 'Customers', null, 'admin.customers.*', 'customers'],
        ['admin.coupons.index', 'coupons', 'Coupons', null, 'admin.coupons.*', 'marketing'],
        ['admin.enquiries.index', 'enquiries', 'Enquiries', $newEnquiries, 'admin.enquiries.*', 'customers'],
        'Website',
        ['admin.slides.index', 'slides', 'Home slider', null, 'admin.slides.*', 'content'],
        ['admin.titles', 'titles', 'Titles and SEO', null, 'admin.titles', 'content'],
        ...collect(\App\Models\Content::KINDS)->reject(fn ($k, $key) => $key === 'zone')->map(fn ($k, $key) => [['admin.content.index', $key], 'pages', $k[0], null, $key, 'content'])->values(),
        'Store',
        ['admin.reports.sales', 'reports', 'Sales report', null, 'admin.reports.*', 'reports'],
        [['admin.content.index', 'zone'], 'truck', \App\Models\Content::KINDS['zone'][0], null, 'zone', 'settings'],
        ['admin.settings', 'settings', 'Settings', null, 'admin.settings*', 'settings'],
        ['admin.staff.index', 'staff', 'Staff accounts', null, 'admin.staff.*', 'owner'],
        ['admin.activity', 'activity', 'Activity log', null, 'admin.activity', 'owner'],
    ];
    $allowed = fn ($item) => is_string($item) || ! $item[5] || ($item[5] === 'owner' ? $user->isAdmin() : $user->canManage($item[5]));
    $nav = array_values(array_filter($nav, $allowed));
    // A heading with no links under it goes too.
    $nav = array_filter($nav, fn ($item, $i) => ! is_string($item) || is_array($nav[$i + 1] ?? null), ARRAY_FILTER_USE_BOTH);
@endphp
<div class="a-shell">
    <aside class="a-side" data-side>
        <a href="{{ route('admin.dashboard') }}" class="a-brand">
            <img src="{{ asset('images/brand/shubhanga-icon.png') }}" alt="">
            <span><strong>{{ config('site.name') }}</strong><span>Admin panel</span></span>
        </a>
        <nav class="a-nav" aria-label="Admin">
            @foreach ($nav as $item)
                @if (is_string($item))
                    <p class="a-nav-label">{{ $item }}</p>
                @else
                    @php
                        [$route, $icon, $label, $count, $pattern] = $item;
                        $active = is_array($route) ? request()->routeIs('admin.content.*') && request()->route('kind') === $pattern : request()->routeIs($pattern);
                    @endphp
                    <a href="{{ is_array($route) ? route(...$route) : route($route) }}" class="{{ $active ? 'is-active' : '' }}">
                        <x-admin.icon :name="$icon" />
                        <span>{{ $label }}</span>
                        @if ($count)<span class="a-count">{{ $count }}</span>@endif
                    </a>
                @endif
            @endforeach
        </nav>
        <div class="a-side-foot">
            <a href="{{ route('admin.profile') }}"><x-admin.icon name="user" size="15" /> My account and password</a>
            <a href="{{ route('home') }}" target="_blank" rel="noopener"><x-admin.icon name="external" size="15" /> View website</a>
            <form method="post" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" style="all: unset; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; color: rgba(255,255,255,.7);"><x-admin.icon name="logout" size="15" /> Sign out</button>
            </form>
        </div>
    </aside>
    <div class="a-backdrop" data-backdrop></div>

    <div class="a-main">
        <header class="a-top">
            <div style="display: flex; align-items: center; gap: 12px;">
                <button type="button" class="icon-btn a-menu" aria-label="Open menu" data-menu><x-admin.icon name="menu" /></button>
                <div>
                    @hasSection('crumb')<p class="a-crumb">@yield('crumb')</p>@endif
                    <h1>@yield('heading', 'Dashboard')</h1>
                </div>
            </div>
            <div class="a-top-right">
                @yield('actions')
                <a href="{{ route('admin.profile') }}" class="a-user" title="My account and password">
                    <span>{{ $user?->name }}</span>
                    <span class="a-avatar" style="display: grid;">{{ strtoupper(mb_substr($user?->name ?? 'A', 0, 1)) }}</span>
                </a>
            </div>
        </header>

        <main class="a-content">
            @if (session('success'))
                <div class="flash flash--ok" role="status" data-flash><x-admin.icon name="check" /> {{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="flash flash--err" role="alert"><x-admin.icon name="alert" /> {{ session('error') }}</div>
            @endif
            @if (in_array(config('mail.default'), ['log', 'array'], true) && ! request()->routeIs('admin.settings'))
                <div class="flash flash--err" role="alert"><x-admin.icon name="alert" /> Emails are not being sent: customers get no order or account emails and you get no enquiry alerts. @if ($user->canManage('settings'))<a href="{{ route('admin.settings') }}#settings-mail" class="link">Set up SMTP in Settings</a>@endif</div>
            @endif
            @if ($errors->any() && ! View::hasSection('inline_errors'))
                <div class="flash flash--err" role="alert"><x-admin.icon name="alert" /> Please check the highlighted fields.</div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
