{{--
    One seat on the week board: icon + who + a state word, so state is never colour alone. V14: a full pill (rounded-full).
    States (App\Support\Seat): yes = blue (said yes), waiting = grey outline, declined and empty = blue dashed (needs someone),
    like the phone board's Assign spot. Red is for covers only (brain/Decisions/admin-red-only-covers.md). Tones are the brand-only set (no green, no amber). With href it is a 44px+ link (used to open the picker), otherwise a box.
    Class names are written out in full so Tailwind keeps them (brain/Decisions/tailwind-literal-class-names.md).
--}}
@props(['seat', 'href' => null, 'selected' => false])

@php
    $swapOffered = $seat->assignment?->status === \App\Enums\DutyStatus::SwapRequested;

    $look = match ($seat->state) {
        \App\Support\Seat::YES => ['border border-primary/40 bg-primary/10', 'circle-check', 'text-primary-dark dark:text-primary', __('terms.board.seat_yes')],
        \App\Support\Seat::DECLINED => ['border border-dashed border-primary bg-primary/5', 'alert-circle', 'text-primary-dark dark:text-primary', __('terms.board.seat_declined')],
        \App\Support\Seat::EMPTY => ['border border-dashed border-primary bg-primary/5', 'plus', 'text-primary-dark dark:text-primary', __('terms.board.seat_empty')],
        default => ['border border-muted bg-transparent', 'clock', 'text-muted', $swapOffered ? __('terms.board.seat_cover') : __('terms.board.seat_waiting')],
    };
    [$boxClasses, $icon, $wordClasses, $word] = $look;

    $who = $seat->name();
    $label = $who ? $who.' · '.$seat->role->name : $seat->role->name;
    $ring = $selected ? 'ring-2 ring-primary' : '';
    $base = 'flex min-h-11 w-full items-center gap-2 rounded-full px-4 py-2 text-left '.$boxClasses.' '.$ring;
@endphp

@if (filled($href))
    <a href="{{ $href }}" aria-label="{{ $label }}: {{ $word }}" @if ($selected) aria-current="true" @endif class="{{ $base }} transition-colors hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">
        <x-tabler-icon :name="$icon" class="h-4 w-4 shrink-0 {{ $wordClasses }}" />
        <span class="min-w-0">
            <span class="block break-words text-sm font-semibold leading-snug text-text">{{ $label }}</span>
            <span class="block font-mono text-xs uppercase tracking-[0.12em] {{ $wordClasses }}">{{ $word }}</span>
        </span>
    </a>
@else
    <div class="{{ $base }}">
        <x-tabler-icon :name="$icon" class="h-4 w-4 shrink-0 {{ $wordClasses }}" />
        <span class="min-w-0">
            <span class="block break-words text-sm font-semibold leading-snug text-text">{{ $label }}</span>
            <span class="block font-mono text-xs uppercase tracking-[0.12em] {{ $wordClasses }}">{{ $word }}</span>
        </span>
    </div>
@endif
