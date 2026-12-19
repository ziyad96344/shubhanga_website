{{--
    The deal countdown. The script picks an end about 1 day 14 hours away,
    keeps it in the browser so a refresh does not reset it, and starts a
    fresh one when it runs out.
--}}
@php($dark = $dark ?? false)
<div class="flex items-center gap-1.5 sm:gap-2" role="timer" aria-label="Time left on the deal" data-timer>
    @foreach (['d' => 'Days', 'h' => 'Hours', 'm' => 'Mins', 's' => 'Secs'] as $unit => $label)
        <span class="grid min-w-[3.6rem] justify-items-center rounded-xl px-2 py-2 sm:min-w-16 {{ $dark ? 'bg-white/10 text-white' : 'bg-ink text-white' }}">
            <span class="font-mono text-2xl font-bold leading-none tabular-nums sm:text-3xl" data-t="{{ $unit }}">{{ ['d' => '01', 'h' => '14', 'm' => '00', 's' => '00'][$unit] }}</span>
            <span class="mt-1 text-[10px] font-semibold uppercase tracking-[.16em] text-white/60">{{ $label }}</span>
        </span>
        @unless ($loop->last)<span class="font-bold {{ $dark ? 'text-white/40' : 'text-ink/30' }}" aria-hidden="true">:</span>@endunless
    @endforeach
</div>
