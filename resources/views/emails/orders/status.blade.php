<x-mail::message>
# Order {{ $order->number }}: {{ $order->statusLabel() }}

Hello {{ strtok($order->name, ' ') }},

{{ $line }}

@if (in_array($order->status, ['shipped', 'out_for_delivery'], true) && $order->tracking_url)
Follow the parcel{{ $order->courier ? ' with '.$order->courier : '' }}: {{ $order->tracking_url }}

@endif
<x-mail::button :url="$url">
{{ $order->user_id ? 'View your order' : 'Track your order' }}
</x-mail::button>

Regards,<br>
{{ config('site.full_name') }}
</x-mail::message>
