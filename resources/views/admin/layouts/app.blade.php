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
    // Each link: route, icon, label, waiting count, active route (or content kind), area a staff account needs.
    $content = fn (string $kind, string $area = 'content') => [['admin.content.index', $kind], 'pages', \App\Models\Content::KINDS[$kind][0], null, $kind, $area];
    $groups = [
        ['Dashboard', 'dashboard', [['admin.dashboard', 'dashboard', 'Dashboard', null, 'admin.dashboard', null]]],
        ['Sales', 'orders', [
            ['admin.orders.index', 'orders', 'Orders', $newOrders, 'admin.orders.*', 'orders'],
            ['admin.returns.index', 'returns', 'Returns', $newReturns, 'admin.returns.*', 'orders'],
            ['admin.coupons.index', 'coupons', 'Coupons', null, 'admin.coupons.*', 'marketing'],
            ['admin.reports.sales', 'reports', 'Sales report', null, 'admin.reports.*', 'reports'],
        ]],
        ['Books', 'books', [
            ['admin.books.index', 'books', 'All books', null, 'admin.books.*', 'books'],
            ['admin.categories.index', 'categories', 'Categories', null, 'admin.categories.*', 'books'],
            ['admin.reviews.index', 'reviews', 'Reviews', $newReviews, 'admin.reviews.*', 'books'],
        ]],
        ['Customers', 'customers', [
            ['admin.customers.index', 'customers', 'All customers', null, 'admin.customers.*', 'customers'],
            ['admin.enquiries.index', 'enquiries', 'Enquiries', $newEnquiries, 'admin.enquiries.*', 'customers'],
        ]],
        ['Website', 'slides', [
            ['admin.slides.index', 'slides', 'Home slider', null, 'admin.slides.*', 'content'],
            ['admin.titles', 'titles', 'Titles and SEO', null, 'admin.titles', 'content'],
            $content('menu'), $content('testimonial'), $content('desk'),
        ]],
        ['Pages', 'pages', [
            $content('page'), $content('post'), $content('faq'), $content('value'), $content('milestone'), $content('download'),
        ]],
        ['Settings', 'settings', [
            ['admin.settings', 'settings', 'Store settings', null, 'admin.settings*', 'settings'],
            ['admin.courier', 'truck', 'Courier partner', null, 'admin.courier', 'settings'],
            $content('zone', 'settings'),
            ['admin.code', 'code', 'Header and footer code', null, 'admin.code', 'owner'],
            ['admin.staff.index', 'staff', 'Staff accounts', null, 'admin.staff.*', 'owner'],
            ['admin.activity', 'activity', 'Activity log', null, 'admin.activity', 'owner'],
        ]],
    ];
    $allowed = fn ($item) => ! $item[5] || ($item[5] === 'owner' ? $user->isAdmin() : $user->canManage($item[5]));
    $isActive = fn ($item) => is_array($item[0]) ? request()->routeIs('admin.content.*') && request()->route('kind') === $item[4] : request()->routeIs($item[4]);
    $href = fn ($item) => is_array($item[0]) ? route(...$item[0]) : route($item[0]);
@endphp
<div class="a-shell">
    <aside class="a-side" data-side>
        <a href="{{ route('admin.dashboard') }}" class="a-brand">
            <img src="{{ asset('images/brand/shubhanga-icon.png') }}" alt="">
            <span><strong>{{ config('site.name') }}</strong><span>Admin panel</span></span>
        </a>
        <nav class="a-nav" aria-label="Admin">
            @foreach ($groups as [$label, $icon, $items])
                @php
                    $items = array_values(array_filter($items, $allowed));
                    $waiting = array_sum(array_column($items, 3));
                    $open = (bool) array_filter($items, $isActive);
                @endphp
                @if (count($items) === 1)
                    <a href="{{ $href($items[0]) }}" class="{{ $open ? 'is-active' : '' }}" @if ($open) aria-current="page" @endif>
                        <x-admin.icon :name="$items[0][1]" />
                        <span>{{ $items[0][2] }}</span>
                        @if ($waiting)<span class="a-count">{{ $waiting }}</span>@endif
                    </a>
                @elseif ($items)
                    {{-- The shared name lets only one group be open at a time, so the menu always fits the screen. --}}
                    <details class="a-group" name="admin-menu" @if ($open) open @endif>
                        <summary>
                            <x-admin.icon :name="$icon" />
                            <span>{{ $label }}</span>
                            @if ($waiting)<span class="a-count">{{ $waiting }}</span>@endif
                            <x-admin.icon name="chevron" size="15" />
                        </summary>
                        @foreach ($items as $item)
                            <a href="{{ $href($item) }}" class="{{ $isActive($item) ? 'is-active' : '' }}" @if ($isActive($item)) aria-current="page" @endif>
                                <span>{{ $item[2] }}</span>
                                @if ($item[3])<span class="a-count">{{ $item[3] }}</span>@endif
                            </a>
                        @endforeach
                    </details>
                @endif
            @endforeach
        </nav>
        <div class="a-side-foot">
            <a href="{{ route('admin.profile') }}" title="My account and password"><x-admin.icon name="user" size="16" /> Account</a>
            <a href="{{ route('home') }}" target="_blank" rel="noopener" title="View website"><x-admin.icon name="external" size="16" /> Website</a>
            <form method="post" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit"><x-admin.icon name="logout" size="16" /> Sign out</button>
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
