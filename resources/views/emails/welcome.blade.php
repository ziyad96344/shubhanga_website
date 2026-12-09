<x-mail::message>
# Welcome, {{ $user->firstName() }}!

Your {{ config('site.full_name') }} account is ready.

**Sign in with:** {{ $user->email }}{{ $user->phone ? ' or '.$user->phone : '' }}

@if ($setPasswordUrl)
We made this account for you when you placed your order, so you can track it and reorder in one click. Choose a password to sign in next time:

<x-mail::button :url="$setPasswordUrl">
Choose your password
</x-mail::button>

This link works for 60 minutes. After that, use "Forgot password" on the [sign-in page]({{ $loginUrl }}).
@else
From your account you can track orders, save addresses for a faster checkout and keep a wishlist.

<x-mail::button :url="$accountUrl">
Go to my account
</x-mail::button>
@endif

Regards,<br>
{{ config('site.full_name') }}
</x-mail::message>
