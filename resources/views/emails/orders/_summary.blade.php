<x-mail::table>
| Book | Qty | Amount |
|:-----|:---:|-------:|
@foreach ($order->items as $item)
| {{ $item->name }}<br><small>{{ $item->meta }}</small> | {{ $item->qty }} | ₹{{ number_format($item->line_total) }} |
@endforeach
| Subtotal | | ₹{{ number_format($order->subtotal) }} |
@if ($order->discount)
| {{ $order->coupon_code ? 'Coupon '.$order->coupon_code : 'Discount' }} | | −₹{{ number_format($order->discount) }} |
@endif
| Shipping | | {{ $order->shipping ? '₹'.number_format($order->shipping) : 'Free' }} |
| **Total** | | **₹{{ number_format($order->total) }}** |
</x-mail::table>

**Payment:** {{ $order->paymentLabel() }}

**Delivery address**<br>
{{ $order->name }}, {{ $order->phone }}<br>
{{ $order->address_line1 }}@if ($order->address_line2), {{ $order->address_line2 }}@endif<br>
{{ $order->city }}, {{ $order->state }} {{ $order->pincode }}
