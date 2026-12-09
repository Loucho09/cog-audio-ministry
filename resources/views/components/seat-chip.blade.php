{{--
    One seat on the week board, in one of three looks (simple roster, slice D). State is never colour alone: each look has an icon or a word.
      said yes       = filled blue pill with a check (bg-button: white text passes AA in both themes)
      waiting        = outlined pill with a small word: "Waiting" (told), "Not sent" (not told yet) or "Looking for cover"
      needs someone  = dashed orange (warn) "+ Add" button, "(Name can't)" when a member said no. Without href (started event) it is a plain box with no "+ Add".
    Red stays for covers only (brain/Decisions/admin-red-only-covers.md). No green, no amber.
    Props: seat (App\Support\Seat), href (opens the picker), selected, showRole (false on phones, where the role is the row label), when (for the "+ Add" label),
    openable (slice E: a filled seat is a button that fills and opens the one shared "seat" sheet on the board; false for started events).
    Class names are written out in full so Tailwind keeps them (brain/Decisions/tailwind-literal-class-names.md).
--}}
@props(['seat', 'href' => null, 'selected' => false, 'showRole' => true, 'when' => null, 'openable' => false])

@php
    $who = $seat->name();
    $role = $seat->role->name;
    $ring = $selected ? 'ring-2 ring-primary' : '';
    $needs = $seat->needsSomeone();
    $cant = $seat->state === \App\Support\Seat::DECLINED && filled($who) ? $who : null;

    if ($needs) {
        $addLabel = $cant
            ? __('terms.board.add_spot_cant', ['role' => $role, 'when' => $when ?? $seat->event->name, 'name' => $cant])
            : __('terms.board.add_spot', ['role' => $role, 'when' => $when ?? $seat->event->name]);
    } else {
        $assignment = $seat->assignment;
        [$boxClasses, $icon, $wordClasses, $word] = match (true) {
            $seat->state === \App\Support\Seat::YES => ['border border-button bg-button text-white', 'check', 'text-white/90', __('terms.board.seat_yes')],
            $assignment?->status === \App\Enums\DutyStatus::SwapRequested => ['border border-muted bg-surface text-text', 'clock', 'text-muted', __('terms.board.seat_cover')],
            $assignment && $assignment->user_id && ! $assignment->notified_at => ['border border-muted bg-surface text-text', 'clock', 'text-muted', __('terms.board.seat_not_sent')],
            default => ['border border-muted bg-surface text-text', 'clock', 'text-muted', __('terms.board.seat_waiting')],
        };
        $nameClasses = $seat->state === \App\Support\Seat::YES ? 'text-white' : 'text-text';
        $line = $showRole ? $who.' · '.$role : $who;
        $openable = $openable && $assignment !== null;

        if ($openable) {
            $sheetLine = match (true) {
                $seat->state === \App\Support\Seat::YES => __('roster.seat.said_yes'),
                $assignment->status === \App\Enums\DutyStatus::SwapRequested => __('roster.seat.cover'),
                $assignment->user_id !== null && ! $assignment->notified_at => __('roster.seat.not_told'),
                default => __('roster.seat.waiting'),
            };
        }
    }
@endphp

@if ($needs)
    @if (filled($href))
        <a href="{{ $href }}" data-assign="{{ $seat->event->id }}-{{ $seat->role->id }}" data-seat-look="needs" aria-label="{{ $addLabel }}" @if ($selected) aria-current="true" @endif
            class="flex min-h-11 w-full items-center justify-between gap-2 rounded-full border border-dashed border-warn bg-warn-tint px-4 py-2 text-left text-warn transition-colors hover:bg-warn-tint/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal {{ $ring }}">
            @if ($showRole)<span class="min-w-0 break-words text-sm font-semibold leading-snug text-text">{{ $role }}</span>@endif
            <span class="min-w-0 {{ $showRole ? 'text-right' : 'w-full text-center' }}">
                <span class="block text-sm font-bold leading-snug">{{ __('terms.board.add') }}</span>
                @if ($cant)<span class="block truncate text-xs leading-snug">{{ __('terms.board.add_cant', ['name' => $cant]) }}</span>@endif
            </span>
        </a>
    @else
        {{-- Started event: nothing to add any more, just say the spot stayed open. --}}
        <div data-seat-look="needs" class="flex min-h-11 w-full items-center justify-between gap-2 rounded-full border border-dashed border-muted px-4 py-2 text-muted">
            @if ($showRole)<span class="min-w-0 break-words text-sm font-semibold leading-snug text-text">{{ $role }}</span>@endif
            <span class="min-w-0 truncate text-xs">{{ $cant ? __('terms.board.cant_short', ['name' => $cant]) : __('terms.board.nobody') }}</span>
        </div>
    @endif
@elseif ($openable)
    {{-- Filled seat: opens the shared seat sheet (Remove / Change person). The sheet reads these data attributes. --}}
    <button type="button" x-data x-on:click="$dispatch('seat-open', $el)" aria-haspopup="dialog" aria-controls="seat"
        aria-label="{{ __('roster.seat.open', ['name' => $who, 'role' => $role]) }}"
        data-seat-open="{{ $assignment->id }}" data-seat-look="{{ $seat->state === \App\Support\Seat::YES ? 'yes' : 'waiting' }}"
        data-name="{{ $assignment->user_id ? $who : $assignment->guest_name }}" data-guest="{{ $assignment->user_id ? '' : __('roster.seat.guest') }}"
        data-spot="{{ $seat->event->name }} · {{ $role }}" data-line="{{ $sheetLine }}" data-told="{{ $assignment->memberWasTold() ? '1' : '' }}"
        class="flex min-h-11 w-full items-center gap-2 rounded-full px-4 py-2 text-left transition-[filter] hover:brightness-105 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal focus-visible:ring-offset-2 focus-visible:ring-offset-background {{ $boxClasses }} {{ $ring }}">
        <x-tabler-icon :name="$icon" class="h-4 w-4 shrink-0 {{ $wordClasses }}" />
        <span class="min-w-0">
            <span class="block break-words text-sm font-semibold leading-snug {{ $nameClasses }}">{{ $line }}</span>
            <span class="block font-mono text-[0.6875rem] uppercase tracking-[0.08em] {{ $wordClasses }}">{{ $word }}</span>
        </span>
    </button>
@else
    <div data-seat-look="{{ $seat->state === \App\Support\Seat::YES ? 'yes' : 'waiting' }}" class="flex min-h-11 w-full items-center gap-2 rounded-full px-4 py-2 text-left {{ $boxClasses }} {{ $ring }}">
        <x-tabler-icon :name="$icon" class="h-4 w-4 shrink-0 {{ $wordClasses }}" />
        <span class="min-w-0">
            <span class="block break-words text-sm font-semibold leading-snug {{ $nameClasses }}">{{ $line }}</span>
            <span class="block font-mono text-[0.6875rem] uppercase tracking-[0.08em] {{ $wordClasses }}">{{ $word }}</span>
        </span>
    </div>
@endif
