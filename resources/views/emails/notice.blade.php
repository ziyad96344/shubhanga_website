<x-mail::message>
# {{ $about }}

@foreach ($lines as $line)
{{ $line }}

@endforeach
@foreach ($list as $row)
- {{ $row }}
@endforeach

@if ($button)
<x-mail::button :url="$link">
{{ $button }}
</x-mail::button>
@endif

Regards,<br>
{{ config('site.full_name') }}
</x-mail::message>
