@php($main = $main ?? 'https://'.config('site.domain'))
<footer class="border-t border-ink/10 py-10 text-sm text-ink-soft">
    <div class="mx-auto flex w-[min(1280px,100%-2rem)] flex-wrap items-center justify-between gap-4">
        <p>© {{ date('Y') }} {{ config('site.full_name') }}, Hyderabad</p>
        <nav class="flex flex-wrap gap-x-6 gap-y-2">
            <a href="{{ $main }}" class="hover:text-ink">{{ config('site.domain') }}</a>
            <a href="{{ route('cbse.track') }}" class="hover:text-ink">Track order</a>
            <a href="{{ route('policy', 'shipping-policy') }}" class="hover:text-ink">Shipping</a>
            <a href="{{ route('policy', 'refund-policy') }}" class="hover:text-ink">Returns</a>
            <a href="mailto:{{ config('site.contact.order_email') }}" class="hover:text-ink">{{ config('site.contact.order_email') }}</a>
        </nav>
    </div>
</footer>
