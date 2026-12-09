<x-mail::message>
# New order {{ $order->number }}

**₹{{ number_format($order->total) }}** · {{ $order->paymentLabel() }} · placed {{ $order->created_at->format('j M Y, g:i a') }}

**Customer:** {{ $order->name }}, {{ $order->phone }}, {{ $order->email }}

@include('emails.orders._summary')

@if ($order->notes)
**Note from the customer:** {{ $order->notes }}
@endif

<x-mail::button :url="$url">
Open in the admin panel
</x-mail::button>
</x-mail::message>
