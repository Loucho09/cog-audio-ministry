{{-- "Who does Mix man?" picker (roster export S5). Server-rendered when the board has ?pick=eventId-roleId; opens on load in a bare
     x-sheet (bottom sheet on phones). Alpine data rosterPicker (resources/js/roster-board.js): search, filters (Everyone / Free that day /
     Serving that day), multi-select up to the open spots; the footer button posts user_ids[] to roster.assign (all-or-nothing on the
     server). Away and "said no" people are shown struck and cannot be picked. Guests: the inline form posts to roster.guest.
     People come from WeekBoard::candidates (least busy first). Needs from the board: $picker, $week, $weekHidden, $tz. --}}
@php
    $pEvent = $picker['event'];
    $pRole = $picker['role'];
    $pAt = $pEvent->starts_at->timezone($tz);
    $hidden = $weekHidden + ['event_id' => $pEvent->id, 'duty_role_id' => $pRole->id];
    $rows = $picker['candidates'];
    $open = max(1, $week->cards
        ->flatMap(fn (array $card) => $card['seats'])
        ->filter(fn ($seat) => $seat->needsSomeone() && $seat->event->id === $pEvent->id && $seat->role->id === $pRole->id)
        ->count());
    $initials = fn (string $name) => mb_strtoupper(collect(preg_split('/\s+/', trim($name)) ?: [])->filter()->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('')) ?: '?';
    $kind = fn (array $row) => $row['state'] !== 'free' ? 'away' : ($row['also'] !== [] ? 'serving' : 'free');
    $counts = [
        'all' => $rows->count(),
        'free' => $rows->filter(fn ($row) => $kind($row) === 'free')->count(),
        'serving' => $rows->filter(fn ($row) => $row['also'] !== [])->count(),
    ];
    $filters = ['all' => __('roster.ui.everyone'), 'free' => __('roster.ui.free_day'), 'serving' => __('roster.ui.serving_day')];
    $pickerConfig = [
        'spots' => $open,
        't' => [
            'pick' => __('roster.ui.pick'),
            'addOne' => __('roster.ui.add_name', ['name' => ':name']),
            'addMany' => __('roster.ui.add_people', ['count' => ':count']),
        ],
    ];
@endphp

{{-- Opened on load: the dialog is still hidden when sheet.js first tries to focus it, so focus is set again once it shows. --}}
<x-sheet id="picker" bare size="l" :title="__('terms.board.assign_title', ['role' => $pRole->name])"
    x-init="$nextTick(() => { show(); setTimeout(() => { if (open && ! panel()?.contains(document.activeElement)) document.getElementById('picker-title')?.focus() }, 120) })">
    <div data-picker x-data="rosterPicker(@js($pickerConfig))" class="flex min-h-0 flex-1 flex-col">
        <span class="rx-grab" aria-hidden="true"></span>
        <header class="rx-mh is-flat">
            <div class="rx-mh-l">
                <span class="rx-dtile is-sm" aria-hidden="true"><small>{{ $pAt->format('D') }}</small><b>{{ $pAt->format('j') }}</b><small>{{ $pAt->format('M') }}</small></span>
                <div class="min-w-0">
                    {{-- First focus lands here, not in the search box, so the phone keyboard does not cover the list. --}}
                    <h2 id="picker-title" tabindex="-1" autofocus class="focus:outline-none">{{ __('terms.board.assign_title', ['role' => $pRole->name]) }}</h2>
                    <p class="rx-mh-sub is-accent">{{ $pAt->format('D, M j') }} · {{ $pAt->format('g:i A') }} · {{ $pEvent->name }}</p>
                </div>
            </div>
            <button type="button" class="rx-x" x-on:click="hide()" aria-label="{{ __('terms.sheet.close') }}"><x-tabler-icon name="x" class="h-[18px] w-[18px]" /></button>
        </header>

        <div class="rx-pick-top">
            <div class="rx-slots" aria-live="polite" data-picker-slots>
                <span><b x-text="picked.length">0</b> {{ trans_choice('roster.ui.picked_of', $open, ['count' => $open]) }}</span>
                <span class="rx-dots" aria-hidden="true">
                    @for ($i = 0; $i < $open; $i++)<i x-bind:class="picked.length > {{ $i }} && 'is-on'"></i>@endfor
                </span>
                <span class="rx-hint">{{ __('roster.ui.same_day_ok') }}</span>
            </div>
            @if ($rows->isNotEmpty())
                <div class="rx-field">
                    <x-tabler-icon name="search" class="h-[18px] w-[18px]" />
                    <label for="picker-search" class="sr-only">{{ __('terms.board.search') }}</label>
                    <input id="picker-search" type="search" x-model="q" autocomplete="off" placeholder="{{ __('terms.board.search_placeholder') }}" class="rx-input">
                </div>
                <div class="rx-filters" role="radiogroup" aria-label="{{ __('roster.ui.show') }}" data-picker-filters>
                    @foreach ($filters as $key => $label)
                        <button type="button" role="radio" data-filter-option="{{ $key }}" x-on:click="filter = @js($key)"
                            x-bind:aria-checked="(filter === @js($key)).toString()" aria-checked="{{ $key === 'all' ? 'true' : 'false' }}"
                            x-bind:tabindex="filter === @js($key) ? 0 : -1" tabindex="{{ $key === 'all' ? 0 : -1 }}"
                            x-on:keydown.right.prevent="$el.nextElementSibling?.click(); $el.nextElementSibling?.focus()"
                            x-on:keydown.left.prevent="$el.previousElementSibling?.click(); $el.previousElementSibling?.focus()">
                            {{ $label }}<span>{{ $counts[$key] }}</span>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="rx-mb" data-sheet-body>
            @if ($rows->isEmpty())
                <p class="rx-none">{{ __('terms.board.no_members') }}</p>
            @else
                <form method="POST" action="{{ route('roster.assign') }}" data-submit-guard id="picker-form">
                    @csrf
                    @foreach ($hidden as $name => $value)
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endforeach
                    <ul class="rx-people" aria-label="{{ __('terms.board.assign_title', ['role' => $pRole->name]) }}">
                        @foreach ($rows as $row)
                            @php
                                $user = $row['user'];
                                $type = $kind($row);
                                $off = $type === 'away';
                                $line = match (true) {
                                    $row['state'] === 'away' => __('roster.ui.away_day'),
                                    $row['state'] === 'declined' => __('roster.ui.said_no'),
                                    $row['also'] !== [] => __('terms.board.also_serving', ['list' => implode(', ', $row['also'])]),
                                    $row['weekLoad'] > 0 => trans_choice('roster.ui.week_load', $row['weekLoad'], ['count' => $row['weekLoad']]),
                                    default => __('roster.ui.free_week'),
                                };
                                $person = ['id' => $user->id, 'name' => $user->name];
                            @endphp
                            <li data-person data-name="{{ mb_strtolower($user->name) }}" data-filter="{{ $type }}{{ $row['also'] !== [] && $type !== 'serving' ? ' serving' : '' }}"
                                data-state="{{ $row['state'] }}" data-week-load="{{ $row['weekLoad'] }}" x-show="shows($el)">
                                <label @class(['rx-pc', 'is-off' => $off])
                                    @unless ($off) x-bind:class="isOn({{ $user->id }}) ? 'is-on' : (full ? 'is-dim' : '')" @endunless>
                                    <input type="checkbox" name="user_ids[]" value="{{ $user->id }}" aria-label="{{ $user->name }}, {{ $line }}"
                                        @if ($off) disabled @else x-on:change="toggle($event, @js($person))" x-bind:disabled="! isOn({{ $user->id }}) && full" @endif>
                                    <span class="rx-av" aria-hidden="true">{{ $initials($user->name) }}<i><x-tabler-icon name="check" class="h-[11px] w-[11px]" /></i></span>
                                    <span class="rx-pn"><b>{{ $user->name }}</b><small @class(['is-blue' => ! $off && $row['also'] !== []]) @if ($row['also'] !== []) data-also @endif>{{ $line }}</small>
                                    @if (($row['training'] ?? null) !== null)
                                        @php($level = $row['training'])
                                        <small data-training="{{ $level ? $level->value : 'none' }}" @class(['is-warn' => ! $level || $level !== \App\Enums\TrainingLevel::Solo])>
                                            {{ $level ? $level->label() : __('roster.ui.training_none') }}@if (! $level || $level !== \App\Enums\TrainingLevel::Solo) · {{ __('roster.ui.training_pair') }}@endif
                                        </small>
                                    @endif
                                </span>
                                    @if ($off)<span class="rx-badge" data-state-badge="{{ $row['state'] }}">{{ $row['state'] === 'away' ? __('roster.ui.badge_away') : __('roster.ui.badge_no') }}</span>@endif
                                </label>
                            </li>
                        @endforeach
                    </ul>
                    <p x-show="none" x-cloak role="status" class="rx-none mt-2">{{ __('roster.ui.no_match') }}</p>
                </form>
            @endif

            <form method="POST" action="{{ route('roster.guest') }}" data-submit-guard class="rx-guest" data-guest-form>
                @csrf
                @foreach ($hidden as $name => $value)
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endforeach
                <label for="guest-name" class="rx-hint">{{ __('roster.ui.guest_q') }}</label>
                <input id="guest-name" name="guest_name" type="text" maxlength="100" autocomplete="off" required placeholder="{{ __('roster.ui.guest_placeholder') }}" aria-label="{{ __('terms.board.guest_label') }}">
                <button type="submit" class="rx-btn rx-btn-sm"><x-tabler-icon name="plus" class="h-4 w-4" />{{ __('roster.ui.guest_add') }}</button>
            </form>
        </div>

        @if ($rows->isNotEmpty())
            <footer class="rx-mf">
                <div class="rx-tray" aria-live="polite">
                    <span class="rx-stack" x-show="picked.length" x-cloak>
                        <template x-for="p in picked.slice(0, 4)" x-bind:key="p.id">
                            <span class="rx-av" x-text="p.name.split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0]).join('').toUpperCase()"></span>
                        </template>
                    </span>
                    <span class="rx-tn" x-show="picked.length" x-cloak x-text="names"></span>
                    <span class="rx-hint" x-show="! picked.length">{{ __('roster.ui.tray_hint') }}</span>
                </div>
                <button type="submit" form="picker-form" class="rx-btn rx-btn-primary rx-btn-lg" data-add-selected x-bind:disabled="! picked.length" disabled>
                    <x-tabler-icon name="check" class="h-4 w-4" /><span x-text="goLabel">{{ __('roster.ui.pick') }}</span>
                </button>
            </footer>
        @endif
    </div>
</x-sheet>
