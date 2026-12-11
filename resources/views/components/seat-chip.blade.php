{{--
    One seat row on the week board (roster export S4, Clean Platinum look, styles in resources/css/roster.css; only inside .roster-ui).
    State is never colour alone: each look has initials or an icon plus a word.
      said yes       = solid initials, check + "Said yes"; a regular who was accepted automatically says "Accepted"
      waiting        = blue-ringed initials, clock + "Waiting" / "Looking for cover"; "Not sent" (not told yet) has dashed initials
      needs someone  = blue dashed row, role name + "Needs someone" (or "Dina can't") + a solid "+ Add" pill. Without href (started event)
                       it is a plain dashed row that says nobody came.
    No orange or amber (brain/Decisions/roster-export-decisions.md #4).
    Props: seat (App\Support\Seat), href (opens the picker), selected (the seat the picker is open on), when (for the "+ Add" label),
    openable (a filled seat is a button that fills and opens the shared "seat" sheet; false for started events). showRole is kept for
    callers but the role is always the small line now.
--}}
@props(['seat', 'href' => null, 'selected' => false, 'showRole' => true, 'when' => null, 'openable' => false])

@php
    $who = $seat->name();
    $role = $seat->role->name;
    $needs = $seat->needsSomeone();
    $cant = $seat->state === \App\Support\Seat::DECLINED && filled($who) ? $who : null;
    $picked = $selected ? ' is-picked' : '';
    $initials = fn (string $name) => mb_strtoupper(collect(preg_split('/\s+/', trim($name)) ?: [])->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('')) ?: '?';

    if ($needs) {
        $addLabel = $cant
            ? __('terms.board.add_spot_cant', ['role' => $role, 'when' => $when ?? $seat->event->name, 'name' => $cant])
            : __('terms.board.add_spot', ['role' => $role, 'when' => $when ?? $seat->event->name]);
    } else {
        $assignment = $seat->assignment;
        $isGuest = $assignment?->isGuest() ?? false;
        $auto = $assignment?->isAutoAccepted() ?? false;
        [$look, $icon, $word] = match (true) {
            $seat->state === \App\Support\Seat::YES => ['is-yes', 'check', $auto ? __('terms.board.seat_accepted') : __('terms.board.seat_yes')],
            $assignment?->status === \App\Enums\DutyStatus::SwapRequested => ['is-wait', 'clock', __('terms.board.seat_cover')],
            $assignment && $assignment->user_id && ! $assignment->notified_at => ['is-new', null, __('terms.board.seat_not_sent')],
            default => ['is-wait', 'clock', __('terms.board.seat_waiting')],
        };
        $openable = $openable && $assignment !== null;

        if ($openable) {
            $sheetLine = match (true) {
                $auto => __('roster.seat.auto').($assignment->notified_at ? '' : ' '.__('roster.seat.not_told')),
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
            class="rx-seat is-empty{{ $picked }}">
            <span class="rx-av" aria-hidden="true"><x-tabler-icon name="plus" class="h-3.5 w-3.5" /></span>
            <span class="rx-who"><b>{{ $role }}</b><small>{{ $cant ? __('terms.board.add_cant', ['name' => $cant]) : __('roster.ui.needs') }}</small></span>
            <em aria-hidden="true">{{ __('terms.board.add') }}</em>
        </a>
    @else
        {{-- Started event: nothing to add any more, just say the spot stayed open. --}}
        <div data-seat-look="needs" class="rx-seat is-closed">
            <span class="rx-av" aria-hidden="true">–</span>
            <span class="rx-who"><b>{{ $role }}</b><small>{{ $cant ? __('terms.board.cant_short', ['name' => $cant]) : __('terms.board.nobody') }}</small></span>
            <span></span>
        </div>
    @endif
@elseif ($openable)
    {{-- Filled seat: opens the shared seat sheet (Remove / Change person). The sheet reads these data attributes. --}}
    <button type="button" x-data x-on:click="$dispatch('seat-open', $el)" aria-haspopup="dialog" aria-controls="seat"
        aria-label="{{ __('roster.seat.open', ['name' => $who, 'role' => $role]) }}. {{ $word }}"
        data-seat-open="{{ $assignment->id }}" data-seat-look="{{ $seat->state === \App\Support\Seat::YES ? 'yes' : 'waiting' }}"
        data-name="{{ $assignment->user_id ? $who : $assignment->guest_name }}" data-guest="{{ $assignment->user_id ? '' : __('roster.seat.guest') }}"
        data-spot="{{ $seat->event->name }} · {{ $role }}" data-line="{{ $sheetLine }}" data-told="{{ $assignment->memberWasTold() ? '1' : '' }}"
        class="rx-seat {{ $look }}{{ $picked }}">
        <span class="rx-av" aria-hidden="true">{{ $initials((string) $who) }}</span>
        <span class="rx-who"><b>{{ $who }}</b><small>{{ $role }}@if ($isGuest) · {{ __('roster.ui.guest') }}@endif</small></span>
        <span class="rx-st">@if ($icon)<x-tabler-icon :name="$icon" class="h-3.5 w-3.5" />@endif<span>{{ $word }}</span></span>
    </button>
@else
    <div data-seat-look="{{ $seat->state === \App\Support\Seat::YES ? 'yes' : 'waiting' }}" class="rx-seat {{ $look }}">
        <span class="rx-av" aria-hidden="true">{{ $initials((string) $who) }}</span>
        <span class="rx-who"><b>{{ $who }}</b><small>{{ $role }}@if ($isGuest) · {{ __('roster.ui.guest') }}@endif</small></span>
        <span class="rx-st">@if ($icon)<x-tabler-icon :name="$icon" class="h-3.5 w-3.5" />@endif<span>{{ $word }}</span></span>
    </div>
@endif
