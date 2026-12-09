<x-mail::message>
# Order {{ $order->number }}: {{ $order->statusLabel() }}

Hello {{ strtok($order->name, ' ') }},

{{ $line }}

<x-mail::button :url="$url">
{{ $order->user_id ? 'View your order' : 'Track your order' }}
</x-mail::button>

Regards,<br>
{{ config('site.full_name') }}
</x-mail::message>
