{{-- Google and Meta tags. Their ids are set in Admin > Settings and checked there. --}}
@php($tracking = config('site.tracking'))
@if ($tracking['google_verify'] ?? null)<meta name="google-site-verification" content="{{ $tracking['google_verify'] }}">@endif
@if ($tracking['bing_verify'] ?? null)<meta name="msvalidate.01" content="{{ $tracking['bing_verify'] }}">@endif
@unless (auth()->user()?->isStaff())
    @if ($tracking['ga'] ?? null)
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $tracking['ga'] }}"></script>
        <script>window.dataLayer = window.dataLayer || []; function gtag(){dataLayer.push(arguments);} gtag('js', new Date()); gtag('config', @json($tracking['ga']));</script>
    @endif
    @if ($tracking['pixel'] ?? null)
        <script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init', @json($tracking['pixel']));fbq('track', 'PageView');</script>
    @endif
@endunless
