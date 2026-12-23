<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $type === 'label' ? 'Shipping labels' : 'Packing slips' }} | {{ config('site.full_name') }}</title>
    @vite(['resources/css/app.css'])
</head>
<body class="bg-white text-ink">
    <p class="p-6 text-right print:hidden"><button type="button" onclick="window.print()" class="cursor-pointer rounded-full bg-brand px-6 py-2.5 text-sm font-semibold !text-white">Print or save as PDF</button></p>
    @foreach ($orders as $order)
        @if ($type === 'label')
            <section class="mx-auto mb-6 w-full max-w-md break-inside-avoid border-2 border-black p-5 text-black">
                <div class="flex items-start justify-between border-b border-black pb-3">
                    <p class="text-lg font-bold">{{ config('site.full_name') }}</p>
                    <p class="text-right text-sm font-semibold">{{ $order->number }}<br><span class="font-normal">{{ $order->created_at->format('j M Y') }}</span></p>
                </div>
                <p class="mt-3 text-xs uppercase">Deliver to</p>
                <p class="text-xl leading-snug font-bold">{{ $order->name }}</p>
                <p class="text-base leading-snug">{{ $order->address_line1 }}@if ($order->address_line2)<br>{{ $order->address_line2 }}@endif<br>{{ $order->city }}, {{ $order->state }}</p>
                <p class="mt-1 text-2xl font-bold tracking-widest">{{ $order->pincode }}</p>
                <p class="text-base">Phone: {{ $order->phone }}</p>
                <div class="mt-3 flex items-end justify-between border-t border-black pt-3">
                    <p class="text-lg font-bold">{{ $order->payment_method === 'cod' && ! $order->isPaid() ? 'COLLECT ₹'.number_format($order->total) : ($order->isPaid() ? 'PREPAID' : 'PAYMENT DUE TO STORE') }}</p>
                    <p class="text-right text-sm">{{ $order->items->sum('qty') }} {{ Str::plural('book', $order->items->sum('qty')) }}@if ($order->tracking_number)<br>{{ $order->courier }} {{ $order->tracking_number }}@endif</p>
                </div>
                @isset($barcode)<img src="{{ $barcode }}" alt="{{ $order->tracking_number }}" class="mx-auto mt-3 h-24">@endisset
                <p class="mt-3 text-xs">If not delivered, return to: {{ config('site.full_name') }}, {{ config('site.contact.address') }}. {{ config('site.contact.phones.1.number') }}</p>
            </section>
        @else
            <section class="mx-auto max-w-3xl break-after-page p-8 text-black last:break-after-auto">
                <div class="flex items-start justify-between border-b-2 border-black pb-4">
                    <div><p class="text-2xl font-bold">Packing slip</p><p>{{ config('site.full_name') }}</p></div>
                    <p class="text-right">Order <strong>{{ $order->number }}</strong><br>{{ $order->created_at->format('j M Y, g:i a') }}</p>
                </div>
                <p class="mt-4"><strong>{{ $order->name }}</strong>, {{ $order->phone }}<br>{{ $order->address_line1 }}@if ($order->address_line2), {{ $order->address_line2 }}@endif, {{ $order->city }}, {{ $order->state }} {{ $order->pincode }}</p>
                @if ($order->notes)<p class="mt-2">Note: {{ $order->notes }}</p>@endif
                <table class="mt-5 w-full border-collapse text-left">
                    <thead><tr class="border-b border-black"><th class="w-12 py-2">Packed</th><th class="py-2">Book</th><th class="py-2 text-right">Copies</th></tr></thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr class="border-b border-black/20 align-top">
                                <td class="py-3"><span class="inline-block size-5 border border-black"></span></td>
                                <td class="py-3"><strong>{{ $item->name }}</strong><br><span class="text-sm">{{ $item->meta }}</span>
                                    @if ($item->bundle)
                                        <span class="mt-1 block text-sm">Contains: {{ \App\Models\Book::whereIn('id', $item->bundle)->get()->map->displayName()->implode(', ') }}</span>
                                    @endif
                                </td>
                                <td class="py-3 text-right text-xl font-bold">{{ $item->qty }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <p class="mt-3 text-right font-semibold">{{ $order->items->sum('qty') }} in all</p>
            </section>
        @endif
    @endforeach
</body>
</html>
