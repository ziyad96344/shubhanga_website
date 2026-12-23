<x-mail::message>
# Thank you, {{ strtok($order->name, ' ') }}!

Your order **{{ $order->number }}** is confirmed. Books are dispatched from Hyderabad within 2 working days, and we email you when they ship. Your invoice is attached.

@include('emails.orders._summary')

<x-mail::button :url="$url">
{{ $order->user_id ? 'View your order' : 'Track your order' }}
</x-mail::button>

Questions about this order? Reply to this email or call {{ config('site.contact.phones.1.number') }} with your order number.

Regards,<br>
{{ config('site.full_name') }}
</x-mail::message>
