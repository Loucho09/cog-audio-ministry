{{-- One service on the week board (roster export S4): date tile, start time, name, fill ring, tags (cover / need someone / all filled,
     kind, preacher), the slot label after the name, the seat rows (x-seat-chip) and the "Select for download" toggle (Alpine store rosterSel).
     Needs from the board: $card (event + seats), $week, $picker, $boardUrl, $short, $tz. --}}
@php
    $event = $card['event'];
    $at = $event->starts_at->timezone($tz);
    $seats = $card['seats'];
    $total = $seats->count();
    $empty = $seats->filter(fn ($seat) => $seat->needsSomeone())->count();
    $filled = $total - $empty;
    $coverCount = $week->covers->filter(fn ($cover) => $cover->assignment->event_id === $event->id)->count();
    $when = $short($event->starts_at);
    $circ = 2 * M_PI * 17;
    $offset = $total > 0 ? $circ * (1 - $filled / $total) : $circ;
    $kindLabel = $event->kindLabel();
@endphp
<li data-board-event="{{ $event->id }}" data-board-column data-filled="{{ $filled }}" data-seats="{{ $total }}" data-enter
    @class(['rx-card rx-ev min-w-0', 'is-full' => $empty === 0])
    x-bind:class="$store.rosterSel.has({{ $event->id }}) && 'is-sel'">
    <div class="rx-ev-head">
        <span class="rx-dtile" aria-hidden="true"><small>{{ $at->format('D') }}</small><b>{{ $at->format('j') }}</b><small>{{ $at->format('M') }}</small></span>
        <div class="rx-ev-title">
            <h2 id="event-{{ $event->id }}"><span class="sr-only">{{ $at->format('l, F j') }}, </span>{{ $at->format('g:i A') }}</h2>
            <p title="{{ $event->name }}{{ filled($event->slot_label) ? ' · '.$event->slot_label : '' }}">{{ $event->name }}@if (filled($event->slot_label))<span data-slot-label> · <span class="sr-only">{{ __('roster.ui.slot') }}:</span>{{ $event->slot_label }}</span>@endif</p>
        </div>
        <span @class(['rx-fill', 'is-full' => $total > 0 && $empty === 0]) role="img" aria-label="{{ __('terms.board.filled_of', ['filled' => $filled, 'total' => $total]) }}" data-fill-ring>
            <svg width="44" height="44" viewBox="0 0 44 44" aria-hidden="true">
                <circle cx="22" cy="22" r="17" class="rx-trk" />
                <circle cx="22" cy="22" r="17" class="rx-val" stroke-dasharray="{{ round($circ, 2) }}" stroke-dashoffset="{{ round($offset, 2) }}" />
            </svg>
            <b aria-hidden="true">{{ $filled }}<small>/{{ $total }}</small></b>
        </span>
    </div>

    <div class="rx-tags">
        {{-- Red tag = a cover waits; blue tag = spots need someone; plain check = all filled. --}}
        @if ($coverCount > 0)
            <span data-column-tag="cover" class="rx-tag is-cover text-live">{{ trans_choice('terms.board.cover_short', $coverCount, ['count' => $coverCount]) }}</span>
        @endif
        @if ($empty > 0)
            <span data-column-tag="empty" class="rx-tag is-need">{{ trans_choice('terms.board.need_someone', $empty, ['count' => $empty]) }}</span>
        @elseif ($total > 0)
            <span data-column-tag="full" class="rx-tag is-full"><x-tabler-icon name="check" class="h-3 w-3" />{{ __('terms.board.all_filled_tag') }}</span>
        @endif
        @if (filled($kindLabel))
            <span data-kind-badge="{{ $event->kind->value }}" class="rx-tag is-special">{{ $kindLabel }}</span>
        @endif
        @if (filled($event->preacher))
            <span data-preacher class="rx-tag"><x-tabler-icon name="microphone" class="h-3 w-3" /><span class="sr-only">{{ __('roster.ui.preacher') }}:</span>{{ $event->preacher }}</span>
        @endif
    </div>

    <ul class="rx-seats" aria-labelledby="event-{{ $event->id }}">
        @foreach ($seats as $seat)
            <li>
                <x-seat-chip :seat="$seat" :when="$when" :openable="! $event->hasStarted()"
                    :href="$seat->needsSomeone() && ! $event->hasStarted() ? $boardUrl(['pick' => $event->id.'-'.$seat->role->id]).'#picker' : null"
                    :selected="$picker && $picker['event']->id === $event->id && $picker['role']->id === $seat->role->id" />
            </li>
        @endforeach
    </ul>

    <div class="rx-ev-foot">
        <label class="rx-pickme" data-select-event="{{ $event->id }}">
            <input type="checkbox" aria-label="{{ __('roster.ui.select_aria', ['when' => $when.' '.$event->name]) }}"
                x-bind:checked="$store.rosterSel.has({{ $event->id }})"
                x-on:change="$store.rosterSel.toggle({{ $event->id }}, @js($at->toDateString()), $event.target.checked)">
            <span x-text="$store.rosterSel.has({{ $event->id }}) ? @js(__('roster.ui.selected')) : @js(__('roster.ui.select'))">{{ __('roster.ui.select') }}</span>
        </label>
    </div>
</li>
