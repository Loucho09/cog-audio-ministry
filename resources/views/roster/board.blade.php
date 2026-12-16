{{-- Admin week board. $week = App\Support\WeekView, $branches = branch list for the super-admin (empty otherwise), $picker = the open "+ Add" spot or null,
     $addEvent = RosterEvents::choices (null when the admin may not add events), $nav = the admin shell.
     Roster export S4-S6 (docs/design/roster-export/roster-brand.html, owner approved 2026-12-10): the page CONTENT has the Clean Platinum
     look (resources/css/roster.css, scoped under .roster-ui); the admin shell is unchanged.
       Header (kicker, "Week of", range + counts), toolbar (week pill, branch pill, Select week), three step cards (same Add / Copy / Send
       forms and routes as before), one event card per service (date tile, time, fill ring, tags, seat rows, "Select for download"),
       the add-event tile or the empty-week panel, the legend.
       Selection for download lives in the browser (Alpine store rosterSel, localStorage per branch, resources/js/roster-board.js);
       the bottom bar opens the Preview + download sheet (roster/partials/export-sheet).
     Tapping an empty seat opens ?pick= (same route as before); the picker opens in a sheet (roster/partials/picker-sheet).
     A filled seat (not started) opens the shared seat sheet (roster/partials/seat-sheet). Every number comes from WeekBoard. --}}
@php
    $tz = config('app.timezone');
    $isSuper = auth()->user()->hasRole('super-admin');
    $boardUrl = fn (array $extra = []) => route('roster.board', array_filter($extra + ['week' => $week->monday->toDateString(), 'branch' => $isSuper ? $week->branch->id : null]));
    $short = fn ($at) => $at->timezone($tz)->format($at->timezone($tz)->minute ? 'D g:iA' : 'D gA');
    $weekHidden = ['week' => $week->monday->toDateString()] + ($isSuper ? ['branch' => $week->branch->id] : []);
    $sunday = $week->monday->addDays(6);

    // The three steps. Done = nothing left to do there; the first step not done is "now" (highlighted).
    $eventCount = $week->cards->count();
    $stepDone = [
        1 => $eventCount > 0,
        2 => $eventCount > 0 && $week->needsSomeone === 0,
        3 => $week->filledSeats() > 0 && $week->unsent === 0,
    ];
    $stepNow = collect($stepDone)->search(false);
    $stepState = fn (int $n) => $stepDone[$n] ? 'done' : ($stepNow === $n ? 'now' : 'todo');
    $pct = $week->totalSeats > 0 ? (int) round($week->filledSeats() / $week->totalSeats * 100) : 0;
    $confirmed = $week->cards->sum(fn (array $card) => $card['seats']->where('state', \App\Support\Seat::YES)->count());

    // Range line: "Dec 21 – Dec 27, 2026 · 4 services · 15 of 25 confirmed".
    $range = $week->monday->format('M j').' – '.$sunday->format('M j').', '.$sunday->format('Y');

    // Selection for download: this week's events (id + local date) for the browser store.
    $weekEvents = $week->cards->map(fn (array $card) => ['id' => $card['event']->id, 'date' => $card['event']->starts_at->timezone($tz)->toDateString()])->values();

    // Empty week: the branch's regular services that "Create this month's services" would add for this week.
    $regular = collect($addEvent['services'] ?? [])
        ->map(function (array $service) use ($week, $tz) {
            $date = $week->monday->addDays(($service['day'] + 6) % 7)->toDateString();

            return $service + ['at' => \Carbon\CarbonImmutable::parse($date.' '.$service['time'], $tz), 'spots' => array_sum($service['slots'])];
        })
        ->sortBy('at')
        ->values();
    $needSpots = $regular->where('spots', 0)->count();
    $roleNames = array_column($addEvent['roles'] ?? [], 'name', 'id');

    // Spots sheet (ServiceSpotsController): reopen it after a mistake. When its service is not listed anymore, the message goes on top.
    $spotsFailed = old('service_spots') && $errors->any();
    $spotsReopen = $spotsFailed && $week->cards->isEmpty() && $regular->contains('id', (int) old('service_id'));
    $boardError = session('error') ?? ($spotsFailed && ! $spotsReopen ? $errors->first() : null);
    $spotsSaved = (array) session('spots_saved', []);

    $boardConfig = [
        'branch' => $week->branch->id,
        'week' => $weekEvents,
        't' => ['cleared' => __('roster.ui.cleared')],
    ];
@endphp

@push('head')
    @vite('resources/css/roster.css')
@endpush

<x-admin-layout :title="__('terms.board.week_board')" :nav="$nav">
    <div class="roster-ui" x-data="rosterBoard(@js($boardConfig))" x-bind:class="$store.rosterSel.count > 0 && 'rx-has-sel'" data-roster-ui>
        @if (! session('undo_id') && ! session('event_undo_id') && $spotsSaved === [] && session('status'))
            <p role="status" class="rx-flash" data-board-status><x-tabler-icon name="circle-check" class="h-5 w-5" />{{ session('status') }}</p>
        @endif
        @if ($boardError)
            <p role="alert" class="rx-flash is-error"><x-tabler-icon name="alert-circle" class="h-5 w-5" />{{ $boardError }}</p>
        @endif

        <section aria-labelledby="board-heading">
            {{-- Header: kicker, big week title, range line; toolbar with the week pill, branch pill and Select week. --}}
            <header data-enter class="rx-head" data-board-header>
                <div>
                    <p class="rx-kick" data-board-kicker>{{ __('roster.ui.kicker', ['branch' => $week->branch->name]) }}</p>
                    <h1 id="board-heading"><span>{{ __('roster.ui.week_of') }}</span> {{ $week->monday->format('M j') }}</h1>
                    <p class="rx-range" data-board-readout>
                        {{ $range }} · {{ trans_choice('roster.ui.services', $eventCount, ['count' => $eventCount]) }}@if ($week->totalSeats > 0) · {{ __('roster.ui.confirmed', ['yes' => $confirmed, 'total' => $week->totalSeats]) }}@endif
                        @if ($week->covers->isNotEmpty())
                            · <a href="#covers" data-readout-cover class="font-semibold text-live underline-offset-4 hover:underline">{{ trans_choice('terms.board.cover_short', $week->covers->count(), ['count' => $week->covers->count()]) }}</a>
                        @endif
                    </p>
                </div>

                <div class="rx-tools">
                    <nav class="rx-segnav" aria-label="{{ __('roster.ui.change_week') }}">
                        <a class="rx-btn rx-btn-icon" href="{{ $boardUrl(['week' => $week->monday->subWeek()->toDateString()]) }}" aria-label="{{ __('terms.board.prev_week') }}" data-week-prev>
                            <x-tabler-icon name="chevron-left" class="h-[18px] w-[18px]" />
                        </a>
                        <a class="rx-btn" href="{{ route('roster.board', array_filter(['branch' => $isSuper ? $week->branch->id : null])) }}">{{ __('terms.board.this_week') }}</a>
                        <a class="rx-btn rx-btn-icon" href="{{ $boardUrl(['week' => $week->monday->addWeek()->toDateString()]) }}" aria-label="{{ __('terms.board.next_week') }}" data-week-next>
                            <x-tabler-icon name="chevron-right" class="h-[18px] w-[18px]" />
                        </a>
                    </nav>

                    @if ($isSuper && $branches->count() > 1)
                        <form method="GET" action="{{ route('roster.board') }}" class="rx-branch">
                            <input type="hidden" name="week" value="{{ $week->monday->toDateString() }}">
                            <x-tabler-icon name="map-pin" class="h-4 w-4" />
                            <label for="board-branch" class="sr-only">{{ __('terms.board.branch') }}</label>
                            <select id="board-branch" name="branch" x-on:change="$el.form.requestSubmit()">
                                @foreach ($branches as $option)
                                    <option value="{{ $option->id }}" @selected($option->id === $week->branch->id)>{{ $option->name }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="sr-only focus:not-sr-only focus:px-2 focus:text-sm focus:font-bold">{{ __('terms.board.show') }}</button>
                        </form>
                    @endif

                    @if ($addEvent)
                        {{-- Was on the old Events page: the weekly services for a month (or up to 3), regulars filled in. --}}
                        <button type="button" class="rx-btn" x-on:click="$dispatch('open-sheet', 'create-month')" aria-haspopup="dialog" aria-controls="create-month"
                            aria-label="{{ __('terms.board.create_month') }}" data-month-open>
                            <x-tabler-icon name="calendar-plus" class="h-4 w-4" /><span class="rx-l-long">{{ __('terms.board.create_month') }}</span><span class="rx-l-short" aria-hidden="true">{{ __('roster.month.short') }}</span>
                        </button>
                    @endif

                    <button type="button" class="rx-btn rx-selweek" data-select-week x-on:click="$store.rosterSel.toggleWeek()"
                        x-bind:aria-pressed="$store.rosterSel.allWeek.toString()" aria-pressed="false" @disabled($eventCount === 0)>
                        <x-tabler-icon name="square-check" class="h-4 w-4" />
                        <span x-text="$store.rosterSel.allWeek ? @js(__('roster.ui.unselect_week')) : @js(__('roster.ui.select_week'))">{{ __('roster.ui.select_week') }}</span>
                    </button>
                </div>
            </header>

            {{-- The week in three steps. Same Add event sheet, Copy and Send forms as before. --}}
            <ol aria-label="{{ __('terms.board.steps') }}" data-board-steps data-enter class="rx-steps">
                @foreach ([1, 2, 3] as $n)
                    @php $state = $stepState($n); @endphp
                    <li data-step="{{ $n }}" data-step-state="{{ $state }}" @if ($state === 'now') aria-current="step" @endif class="rx-card rx-step is-{{ $state }}">
                        <span class="rx-n" aria-hidden="true">
                            @if ($state === 'done')
                                <x-tabler-icon name="check" class="h-4 w-4" />
                            @else
                                <x-tabler-icon :name="match ($n) { 1 => 'calendar', 2 => 'users', default => 'send' }" class="h-[18px] w-[18px]" />
                            @endif
                        </span>
                        <div class="min-w-0">
                            <p class="rx-t">
                                <span class="rx-num" aria-hidden="true">0{{ $n }}</span>{{ match ($n) { 1 => __('roster.ui.step_events'), 2 => __('roster.ui.step_fill'), default => __('roster.ui.step_tell') } }}
                                @if ($state !== 'todo')<span class="sr-only">({{ $state === 'done' ? __('terms.board.step_done') : __('terms.board.step_now') }})</span>@endif
                            </p>
                            <p class="rx-s" data-step-summary>
                                @if ($n === 1)
                                    {{ __('terms.board.events_count', ['count' => $eventCount]) }}
                                @elseif ($n === 2)
                                    @if ($eventCount === 0)
                                        {{ __('terms.board.no_spots') }}
                                    @else
                                        {{ __('terms.board.filled_count', ['filled' => $week->filledSeats(), 'total' => $week->totalSeats]) }}@if ($week->needsSomeone > 0) · <strong data-step-need>{{ trans_choice('terms.board.need_someone', $week->needsSomeone, ['count' => $week->needsSomeone]) }}</strong>@endif
                                    @endif
                                @else
                                    @if ($week->unsent > 0)
                                        <strong>{{ __('terms.board.not_told', ['count' => $week->unsent]) }}</strong>
                                    @else
                                        {{ $week->filledSeats() > 0 ? __('terms.board.all_told') : __('terms.board.nobody_to_tell') }}
                                    @endif
                                @endif
                            </p>
                            @if ($n === 2 && $eventCount > 0)
                                <span class="rx-meter" role="img" aria-label="{{ __('roster.ui.filled_pct', ['pct' => $pct]) }}" data-step-meter><i style="width: {{ $pct }}%"></i></span>
                            @endif
                        </div>
                        @if ($n === 1)
                            @if ($addEvent)
                                <button type="button" class="rx-btn rx-act" x-on:click="$dispatch('open-sheet', 'add-event')" aria-haspopup="dialog" aria-controls="add-event" aria-label="{{ __('roster.sheet.open') }}" data-add-event-open>
                                    <x-tabler-icon name="plus" class="h-4 w-4" />{{ __('roster.ui.add') }}
                                </button>
                            @else
                                <span></span>
                            @endif
                        @elseif ($n === 2)
                            @if ($week->needsSomeone > 0)
                                <form method="POST" action="{{ route('roster.copy') }}" data-submit-guard data-board-action="copy">
                                    @csrf
                                    @foreach ($weekHidden as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach
                                    <button type="submit" class="rx-btn rx-act" aria-label="{{ __('terms.board.use_last_week') }}">
                                        <x-tabler-icon name="copy" class="h-4 w-4" /><span class="rx-l-long">{{ __('terms.board.use_last_week') }}</span><span class="rx-l-short" aria-hidden="true">{{ __('roster.ui.copy') }}</span>
                                    </button>
                                </form>
                            @else
                                <button type="button" class="rx-btn rx-act" disabled aria-label="{{ __('terms.board.use_last_week') }}">
                                    <x-tabler-icon name="copy" class="h-4 w-4" /><span class="rx-l-long">{{ __('terms.board.use_last_week') }}</span><span class="rx-l-short" aria-hidden="true">{{ __('roster.ui.copy') }}</span>
                                </button>
                            @endif
                        @else
                            <form method="POST" action="{{ route('roster.send') }}" data-submit-guard data-board-action="send">
                                @csrf
                                @foreach ($weekHidden as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach
                                <button type="submit" @class(['rx-btn rx-act', 'rx-btn-primary' => $week->unsent > 0]) @disabled($week->unsent === 0)>
                                    <x-tabler-icon name="send" class="h-4 w-4" />{{ $week->unsent > 0 ? __('terms.board.send_short_count', ['count' => $week->unsent]) : __('terms.board.send_short') }}
                                </button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ol>

            @if ($week->covers->isNotEmpty())
                <section id="covers" aria-labelledby="covers-heading" data-enter class="rx-card rx-covers">
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 id="covers-heading" class="text-base font-bold">{{ __('terms.board.covers_title') }}</h2>
                        <span class="rx-tag">{{ __('terms.swap.claimed') }}</span>
                    </div>
                    <ul class="mt-3 divide-y divide-border">
                        @foreach ($week->covers as $cover)
                            @php $coverEvent = $cover->assignment->event; @endphp
                            <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3 py-3 first:pt-0 last:pb-0">
                                <p class="min-w-0 text-sm">
                                    <strong class="font-semibold">{{ $cover->offeredBy->name }}</strong> →
                                    <strong class="font-semibold">{{ $cover->claimedBy?->name ?? __('terms.board.cover_anyone') }}</strong>
                                    · {{ $short($coverEvent->starts_at) }} {{ $cover->assignment->dutyRole->name }}
                                </p>
                                <div class="flex w-full gap-3 sm:w-auto">
                                    <form method="POST" action="{{ route('swaps.approve', $cover) }}" data-submit-guard class="flex-1 sm:flex-none">
                                        @csrf
                                        @if ($isSuper) <input type="hidden" name="branch" value="{{ $week->branch->id }}"> @endif
                                        <button type="submit" class="rx-btn rx-btn-primary w-full" aria-label="{{ __('terms.board.approve') }}: {{ $cover->offeredBy->name }} → {{ $cover->claimedBy?->name }}">{{ __('terms.board.approve') }}</button>
                                    </form>
                                    <form method="POST" action="{{ route('swaps.reject', $cover) }}" data-submit-guard class="flex-1 sm:flex-none">
                                        @csrf
                                        @if ($isSuper) <input type="hidden" name="branch" value="{{ $week->branch->id }}"> @endif
                                        <button type="submit" class="rx-btn w-full" aria-label="{{ __('terms.board.not_this_time') }}: {{ $cover->offeredBy->name }} → {{ $cover->claimedBy?->name }}">{{ __('terms.board.not_this_time') }}</button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            @if ($week->cards->isEmpty())
                <section data-board-empty data-enter aria-labelledby="board-empty-title" @class(['rx-card rx-empty', 'is-solo' => $regular->isEmpty(), 'is-top' => $regular->isNotEmpty()])>
                    <div>
                        <span class="rx-empty-icon" aria-hidden="true"><x-tabler-icon name="calendar-plus" class="h-[26px] w-[26px]" /></span>
                        <h2 id="board-empty-title">{{ __('roster.ui.empty_title') }}</h2>
                        <p>{{ __('roster.ui.empty_text') }}</p>
                        <div class="rx-empty-actions">
                            {{-- Opens the "Create this month's services" sheet on this page (this week's branch). --}}
                            @if ($addEvent)
                                <button type="button" x-on:click="$dispatch('open-sheet', 'create-month')" aria-haspopup="dialog" aria-controls="create-month" data-create-month class="rx-btn rx-btn-primary rx-btn-lg">
                                    <x-tabler-icon name="calendar-plus" class="h-[18px] w-[18px]" />{{ __('terms.board.create_month') }}
                                </button>
                            @endif
                            @if ($addEvent)
                                <button type="button" class="rx-btn rx-btn-lg" x-on:click="$dispatch('open-sheet', 'add-event')" aria-haspopup="dialog" aria-controls="add-event" data-add-event-tile>
                                    <x-tabler-icon name="plus" class="h-[18px] w-[18px]" />{{ __('roster.ui.add_one') }}
                                </button>
                            @endif
                        </div>
                    </div>
                    @if ($regular->isNotEmpty())
                        <div class="rx-empty-list" data-empty-services>
                            <p class="rx-mono" id="board-empty-list">{{ __('roster.ui.empty_list') }}</p>
                            <p class="rx-need-line" data-spots-need>
                                @if ($needSpots > 0)
                                    <b>{{ trans_choice('roster.ui.services', $needSpots, ['count' => $needSpots]) }}</b> {{ trans_choice('roster.spots.need', $needSpots) }}
                                @else
                                    {{ __('roster.spots.need_none') }}
                                @endif
                            </p>
                            {{-- Just saved services keep a ring as long as the toast is up. --}}
                            <ol class="rx-empty-rows" aria-labelledby="board-empty-list" @if ($spotsSaved !== []) x-data="{ fresh: true }" x-init="setTimeout(() => fresh = false, 8000)" @endif>
                                @foreach ($regular as $service)
                                    @php
                                        $has = $service['spots'] > 0;
                                        $fresh = in_array($service['id'], $spotsSaved, true);
                                        $when = $service['name'].', '.$service['at']->format('D g:i A');
                                    @endphp
                                    <li id="service-{{ $service['id'] }}" @if ($fresh) class="is-saved" x-bind:class="{ 'is-saved': fresh }" @endif>
                                        <span class="rx-dt"><small>{{ $service['at']->format('D') }}</small><b>{{ $service['at']->format('j') }}</b></span>
                                        <span class="rx-nm"><b>{{ $service['name'] }}</b><small>{{ $service['at']->format('g:i A') }} · {{ $has ? trans_choice('roster.ui.spots', $service['spots'], ['count' => $service['spots']]) : __('roster.spots.none') }}</small>
                                            @if ($has)
                                                <small>{{ collect($roleNames)->intersectByKeys($service['slots'])->map(fn (string $role, int $id) => $role.' '.$service['slots'][$id])->join(', ') }}</small>
                                            @endif
                                        </span>
                                        <button type="button" @class(['rx-btn rx-spot-btn', 'is-need' => ! $has]) x-on:click="$dispatch('open-spots', {{ $service['id'] }})"
                                            aria-haspopup="dialog" aria-controls="service-spots" aria-label="{{ __($has ? 'roster.spots.edit_aria' : 'roster.spots.add_aria', ['service' => $when]) }}">
                                            <span class="rx-l-long">{{ __($has ? 'roster.spots.edit' : 'roster.spots.add') }}</span><span class="rx-l-short">{{ __($has ? 'roster.spots.edit_short' : 'roster.spots.add_short') }}</span>
                                        </button>
                                    </li>
                                @endforeach
                            </ol>
                        </div>
                    @endif
                </section>
            @else
                {{-- Every service as a card, in week order: one column on phones, two on tablets, a grid on PC. --}}
                <ul class="rx-board" data-board-columns aria-label="{{ __('terms.board.tabs') }}">
                    @foreach ($week->cards as $card)
                        @include('roster.partials.event-card', ['card' => $card])
                    @endforeach
                    @if ($addEvent)
                        <li class="min-w-0">
                            <button type="button" class="rx-add-ev" x-on:click="$dispatch('open-sheet', 'add-event')" aria-haspopup="dialog" aria-controls="add-event" data-add-event-tile>
                                <span class="rx-plus" aria-hidden="true"><x-tabler-icon name="plus" class="h-[22px] w-[22px]" /></span>
                                <b>{{ __('roster.ui.add_tile') }}</b>
                                <span>{{ __('roster.sheet.tile_hint') }}</span>
                            </button>
                        </li>
                    @endif
                </ul>
            @endif

            {{-- Legend: the seat looks as small marks. --}}
            <div role="group" aria-label="{{ __('terms.board.legend_label') }}" data-board-legend class="rx-legend">
                <span><i class="rx-lg is-yes" aria-hidden="true"><x-tabler-icon name="check" class="h-3 w-3" /></i>{{ __('terms.board.legend_yes') }}</span>
                <span><i class="rx-lg is-wait" aria-hidden="true"><x-tabler-icon name="clock" class="h-3 w-3" /></i>{{ __('terms.board.legend_waiting') }}</span>
                <span><i class="rx-lg is-new" aria-hidden="true"></i>{{ __('roster.ui.legend_not_sent') }}</span>
                <span><i class="rx-lg is-need" aria-hidden="true">+</i>{{ __('terms.board.legend_needs') }}</span>
                <span class="rx-tip">{{ __('roster.ui.legend_tip') }}</span>
            </div>
        </section>

        {{-- Selection bar (bottom): N selected · range · from other weeks, Clear (with undo), Preview. Above the phone menu. --}}
        <template x-teleport="body">
            <div class="roster-ui rx-selbar" x-show="$store.rosterSel.count > 0" x-cloak style="display: none" role="region" aria-label="{{ __('roster.ui.selection') }}" data-selection-bar>
                <span class="rx-seltext" aria-live="polite">
                    <b x-text="@js(__('roster.ui.selected_count', ['count' => '__N__'])).replace('__N__', $store.rosterSel.count)"></b>
                    <small><span x-text="$store.rosterSel.range"></span><span x-show="$store.rosterSel.otherWeeks > 0" x-text="' · ' + @js(__('roster.ui.other_weeks', ['count' => '__N__'])).replace('__N__', $store.rosterSel.otherWeeks)"></span></small>
                </span>
                <button type="button" class="rx-btn rx-btn-sm" x-on:click="clearSelection()" data-selection-clear>{{ __('roster.ui.clear') }}</button>
                <button type="button" class="rx-btn rx-btn-primary" x-on:click="openExport($el)" aria-haspopup="dialog" aria-controls="export" data-selection-preview>
                    <x-tabler-icon name="download" class="h-4 w-4" />{{ __('roster.ui.preview') }}
                </button>
            </div>
        </template>

        {{-- Client toast (selection cleared + Undo, services dropped from the selection). --}}
        <template x-teleport="body">
            <div class="roster-ui rx-toast" x-show="$store.rosterSel.toast" x-cloak style="display: none" x-bind:class="$store.rosterSel.count > 0 && 'is-up'" role="status" aria-live="polite" data-client-toast>
                <span x-text="$store.rosterSel.toast?.text"></span>
                <button type="button" x-show="$store.rosterSel.toast?.undo" x-on:click="$store.rosterSel.undoToast()">{{ __('terms.board.undo') }}</button>
            </div>
        </template>
    </div>

    @if (session('event_undo_id'))
        {{-- Just added an event from the sheet: the message plus Undo (removes it while nobody is on it). --}}
        <div x-data="{ open: true, paused: false, timer: null, start() { clearTimeout(this.timer); this.timer = setTimeout(() => { if (! this.paused) this.open = false }, 10000) } }" x-init="start()" x-on:mouseenter="paused = true" x-on:mouseleave="paused = false; start()" x-on:focusin="paused = true" x-on:focusout="paused = false; start()" x-show="open" role="status" aria-live="polite" data-event-undo class="roster-ui rx-toast">
            <span>{{ session('status') }}</span>
            <form method="POST" action="{{ route('roster.events.destroy', session('event_undo_id')) }}" data-submit-guard>
                @csrf
                @method('DELETE')
                @foreach ($weekHidden as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach
                <button type="submit">{{ __('terms.board.undo') }}</button>
            </form>
        </div>
    @endif

    @if ($spotsSaved !== [])
        {{-- Just saved spots from the sheet: the message plus Undo (the session remembers what to put back). --}}
        <div x-data="{ open: true, paused: false, timer: null, start() { clearTimeout(this.timer); this.timer = setTimeout(() => { if (! this.paused) this.open = false }, 8000) } }" x-init="start()" x-on:mouseenter="paused = true" x-on:mouseleave="paused = false; start()" x-on:focusin="paused = true" x-on:focusout="paused = false; start()" x-show="open" x-bind:class="$store.rosterSel.count > 0 && 'is-up'" role="status" aria-live="polite" data-spots-undo class="roster-ui rx-toast is-spots">
            <span>{{ session('status') }}</span>
            <form method="POST" action="{{ route('roster.service-spots.undo') }}" data-submit-guard>
                @csrf
                @foreach ($weekHidden as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach
                <button type="submit">{{ __('terms.board.undo') }}</button>
            </form>
        </div>
    @endif

    @if (session('undo_id'))
        <div x-data="{ open: true, paused: false, timer: null, start() { clearTimeout(this.timer); this.timer = setTimeout(() => { if (! this.paused) this.open = false }, 8000) } }" x-init="start()" x-on:mouseenter="paused = true" x-on:mouseleave="paused = false; start()" x-on:focusin="paused = true" x-on:focusout="paused = false; start()" x-show="open" role="status" aria-live="polite" data-seat-undo class="roster-ui rx-toast">
            <span>{{ __('terms.board.undo_toast', ['name' => session('undo_name'), 'role' => session('undo_role')]) }}</span>
            <form method="POST" action="{{ route('roster.undo', session('undo_id')) }}" data-submit-guard>
                @csrf
                @method('DELETE')
                @foreach ($weekHidden as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach
                <button type="submit">{{ __('terms.board.undo') }}</button>
            </form>
        </div>
    @endif

    @if ($picker)
        @include('roster.partials.picker-sheet')
    @endif

    @if ($addEvent)
        @include('roster.partials.add-event-sheet')
        @include('roster.partials.month-sheet')
    @endif

    {{-- One shared sheet for the spots of every regular service (empty week). --}}
    @if ($week->cards->isEmpty() && $regular->isNotEmpty())
        @include('roster.partials.spots-sheet')
    @endif

    {{-- One shared sheet for every filled seat (Remove / Change person). --}}
    @if ($week->cards->isNotEmpty())
        @include('roster.partials.seat-sheet')
    @endif

    @include('roster.partials.export-sheet')
</x-admin-layout>
