{{-- Admin week board. $week = App\Support\WeekView, $branches = branch list for the super-admin (empty otherwise), $picker = the open "+ Assign" spot or null,
     $branch + $links = the phone bottom menu (same as the admin home).
     V14 (S5a): each service is a column card (x-card look="app"), seats are pill chips, buttons are full pills.
     Phone (below md): header with week arrows, service chips that jump to a column, the columns in a sideways snap scroller,
     a sticky Copy / Send bar above the bottom menu. md+: the service grid and header buttons as before.
     Tapping an empty seat opens ?pick= (same route as before); the picker then opens in an x-sheet (bottom sheet on phones,
     dialog on bigger screens) with the same assign / guest forms. No drag-and-drop: candidates are worked out per seat by the server.
     Every number comes from WeekBoard. --}}
@php
    $tz = config('app.timezone');
    $isSuper = auth()->user()->hasRole('super-admin');
    $boardUrl = fn (array $extra = []) => route('roster.board', array_filter(['week' => $week->monday->toDateString(), 'branch' => $isSuper ? $week->branch->id : null] + $extra));
    $short = fn ($at) => $at->timezone($tz)->format($at->timezone($tz)->minute ? 'D g:iA' : 'D gA');
    $clock = fn ($at) => $at->timezone($tz)->format($at->timezone($tz)->minute ? 'g:i A' : 'g A');
    $weekHidden = ['week' => $week->monday->toDateString()] + ($isSuper ? ['branch' => $week->branch->id] : []);

    // Phone: which service card shows first. The open picker's service, else the first that needs someone, else the first.
    $selected = $picker
        ? $week->cards->search(fn (array $card) => $card['event']->id === $picker['event']->id)
        : $week->cards->search(fn (array $card) => $card['seats']->contains(fn ($seat) => $seat->needsSomeone()));
    $selected = $selected === false ? 0 : $selected;

    $seatWord = fn ($seat) => match ($seat->state) {
        \App\Support\Seat::YES => [__('terms.board.seat_yes'), 'text-primary-dark dark:text-primary'],
        \App\Support\Seat::DECLINED => [__('terms.board.seat_declined'), 'font-semibold text-text'],
        \App\Support\Seat::EMPTY => [__('terms.board.seat_empty'), 'text-muted'],
        default => [$seat->assignment?->status === \App\Enums\DutyStatus::SwapRequested ? __('terms.board.seat_cover') : __('terms.board.seat_waiting'), 'text-muted'],
    };

    // Fill bar per service (same look as "Services this week" on the admin home): one segment per seat,
    // blue = someone is on it, orange = a cover waits for your OK, grey = still empty. Count in mono: blue when full, orange when short.
    $coverAssignments = $week->covers->pluck('duty_assignment_id');
    $fill = function (array $card) use ($coverAssignments): array {
        $segments = $card['seats']->map(fn ($seat) => match (true) {
            $seat->needsSomeone() => 'bg-border dark:bg-control',
            $seat->assignment && $coverAssignments->contains($seat->assignment->id) => 'bg-warn-bar',
            default => 'bg-primary',
        });
        $filled = $card['seats']->reject(fn ($seat) => $seat->needsSomeone())->count();
        $total = $card['seats']->count();
        $short = $filled < $total || $segments->contains('bg-warn-bar');

        return [$segments, $filled, $total, $short ? 'text-warn' : 'text-primary-dark dark:text-primary'];
    };
@endphp

<x-admin-layout :title="__('terms.board.week_board')" :nav="$nav">
    @if (! session('undo_id'))
        <x-auth-session-status class="mb-4" :status="session('status')" />
    @endif
    @if (session('error'))
        <p role="alert" class="mb-4 rounded-card border border-accent-text/40 bg-accent/10 px-3 py-2 text-sm text-accent-text">{{ session('error') }}</p>
    @endif

    <section aria-labelledby="board-heading" class="space-y-5 pb-[5.5rem] md:pb-0">
        {{-- Phone header: label, week arrows, range and the empty / cover readout. --}}
        <header data-enter class="flex flex-col gap-3 md:hidden" data-board-phone-header>
            <p class="t-label text-muted">{{ __('terms.board.phone_label', ['branch' => $week->branch->name]) }}</p>
            <div class="flex items-center justify-between gap-3">
                <a href="{{ $boardUrl(['week' => $week->monday->subWeek()->toDateString()]) }}" aria-label="{{ __('terms.board.prev_week') }}" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-control bg-surface text-text hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 18l-6-6 6-6"></path></svg>
                </a>
                <div class="flex min-w-0 flex-col items-center text-center">
                    <h1 class="text-xl font-bold text-text">{{ $week->monday->format('M j') }} – {{ $week->monday->addDays(6)->format('M j') }}</h1>
                    {{-- Red only for the cover count; empty spots use the primary blue. --}}
                    <p class="t-label text-muted" data-board-readout>
                        @if ($week->cards->isEmpty())
                            {{-- No services this week: no readout (an empty week is not "all filled"). --}}
                        @elseif ($week->needsSomeone === 0 && $week->covers->isEmpty())
                            {{ __('terms.board.all_filled') }}
                        @else
                            <span data-readout-empty class="{{ $week->needsSomeone > 0 ? 'font-semibold text-primary-dark dark:text-primary' : '' }}">{{ __('terms.board.empty_short', ['count' => $week->needsSomeone]) }}</span> · <span data-readout-cover class="{{ $week->covers->isNotEmpty() ? 'font-semibold text-live' : '' }}">{{ trans_choice('terms.board.cover_short', $week->covers->count(), ['count' => $week->covers->count()]) }}</span>
                        @endif
                    </p>
                </div>
                <a href="{{ $boardUrl(['week' => $week->monday->addWeek()->toDateString()]) }}" aria-label="{{ __('terms.board.next_week') }}" class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-control bg-surface text-text hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 18l6-6-6-6"></path></svg>
                </a>
            </div>
        </header>

        {{-- PC and tablet header. --}}
        <div data-enter class="hidden flex-wrap items-start justify-between gap-4 md:flex">
            <div class="min-w-0">
                <p class="t-label text-muted">{{ __('terms.board.label') }} · {{ $week->branch->name }}</p>
                <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-2">
                    <h1 id="board-heading" class="text-[1.875rem] font-bold leading-tight tracking-tight text-text">{{ __('terms.board.week_of', ['date' => $week->monday->format('M j')]) }}</h1>
                    @if ($week->needsSomeone > 0)
                        {{-- Orange = needs action (design lock: "Empty spots" tag). --}}
                        <span data-board-empty-pill class="rounded-full bg-warn-tint px-2.5 py-1 font-mono text-[0.6875rem] uppercase tracking-[0.06em] text-warn">{{ trans_choice('terms.board.spots_empty', $week->needsSomeone, ['count' => $week->needsSomeone]) }}</span>
                    @elseif ($week->cards->isNotEmpty())
                        <x-status-pill tone="done" :label="__('terms.board.all_filled')" />
                    @endif
                </div>
            </div>

            <div class="flex w-auto flex-row gap-3">
                <form method="POST" action="{{ route('roster.copy') }}" data-submit-guard data-board-action="copy">
                    @csrf
                    @foreach ($weekHidden as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach
                    <x-ux-button type="submit" class="w-full !rounded-full">
                        <x-tabler-icon name="copy" class="h-4 w-4" />{{ __('terms.board.copy_last_week') }}
                    </x-ux-button>
                </form>
                <form method="POST" action="{{ route('roster.send') }}" data-submit-guard data-board-action="send">
                    @csrf
                    @foreach ($weekHidden as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach
                    <x-ux-button type="submit" :variant="$week->unsent > 0 ? 'primary' : 'ghost'" class="w-full !rounded-full" :disabled="$week->unsent === 0">
                        <x-tabler-icon name="send" class="h-4 w-4" />{{ $week->unsent > 0 ? __('terms.board.send_count', ['count' => $week->unsent]) : __('terms.board.send') }}
                    </x-ux-button>
                </form>
            </div>
        </div>

        {{-- Week and branch picker: plain links and one GET form, no script. Phones use the arrows above; the branch picker shows on every size. --}}
        <nav aria-label="{{ __('terms.board.week_board') }}" class="flex flex-wrap items-center gap-3">
            <div class="hidden flex-wrap items-center gap-3 md:flex">
                <x-ux-button class="!rounded-full" :href="$boardUrl(['week' => $week->monday->subWeek()->toDateString()])">{{ __('terms.board.prev_week') }}</x-ux-button>
                <x-ux-button class="!rounded-full" :href="route('roster.board', array_filter(['branch' => $isSuper ? $week->branch->id : null]))">{{ __('terms.board.this_week') }}</x-ux-button>
                <x-ux-button class="!rounded-full" :href="$boardUrl(['week' => $week->monday->addWeek()->toDateString()])">{{ __('terms.board.next_week') }}</x-ux-button>
            </div>

            @if ($isSuper && $branches->count() > 1)
                <form method="GET" action="{{ route('roster.board') }}" class="flex w-full items-center gap-2 md:w-auto">
                    <input type="hidden" name="week" value="{{ $week->monday->toDateString() }}">
                    <label for="board-branch" class="t-label">{{ __('terms.board.branch') }}</label>
                    <select id="board-branch" name="branch" class="min-h-11 min-w-0 flex-1 rounded-full border border-control bg-surface px-4 text-base text-text md:text-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-signal md:flex-none">
                        @foreach ($branches as $option)
                            <option value="{{ $option->id }}" @selected($option->id === $week->branch->id)>{{ $option->name }}</option>
                        @endforeach
                    </select>
                    <x-ux-button type="submit" class="!rounded-full">{{ __('terms.board.show') }}</x-ux-button>
                </form>
            @endif
        </nav>

        @if ($week->covers->isNotEmpty())
            <section id="covers" aria-labelledby="covers-heading" data-enter class="rounded-card border border-border bg-surface p-5 shadow-card dark:border-control">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 id="covers-heading" class="text-base font-semibold text-text">{{ __('terms.board.covers_title') }}</h2>
                    <span class="rounded-full bg-warn-tint px-2.5 py-1 text-xs font-semibold text-warn">{{ __('terms.swap.claimed') }}</span>
                </div>
                <ul class="mt-3 divide-y divide-border">
                    @foreach ($week->covers as $cover)
                        @php $coverEvent = $cover->assignment->event; @endphp
                        <li class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3 py-3 first:pt-0 last:pb-0">
                            <p class="min-w-0 text-sm text-text">
                                <strong class="font-semibold">{{ $cover->offeredBy->name }}</strong> →
                                <strong class="font-semibold">{{ $cover->claimedBy?->name ?? __('terms.board.cover_anyone') }}</strong>
                                · {{ $short($coverEvent->starts_at) }} {{ $cover->assignment->dutyRole->name }}
                            </p>
                            <div class="flex w-full gap-3 sm:w-auto">
                                <form method="POST" action="{{ route('swaps.approve', $cover) }}" data-submit-guard class="flex-1 sm:flex-none">
                                    @csrf
                                    @if ($isSuper) <input type="hidden" name="branch" value="{{ $week->branch->id }}"> @endif
                                    <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-full border border-primary bg-transparent px-4 py-2 text-sm font-semibold leading-tight text-primary-dark hover:bg-primary/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal focus-visible:ring-offset-2 focus-visible:ring-offset-background dark:text-primary" aria-label="{{ __('terms.board.approve') }}: {{ $cover->offeredBy->name }} → {{ $cover->claimedBy?->name }}">{{ __('terms.board.approve') }}</button>
                                </form>
                                <form method="POST" action="{{ route('swaps.reject', $cover) }}" data-submit-guard class="flex-1 sm:flex-none">
                                    @csrf
                                    @if ($isSuper) <input type="hidden" name="branch" value="{{ $week->branch->id }}"> @endif
                                    <x-ux-button type="submit" class="w-full !rounded-full" aria-label="{{ __('terms.board.not_this_time') }}: {{ $cover->offeredBy->name }} → {{ $cover->claimedBy?->name }}">{{ __('terms.board.not_this_time') }}</x-ux-button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($week->cards->isEmpty())
            <div data-board-empty data-enter class="flex flex-col items-start gap-3 rounded-card border border-dashed border-muted bg-surface p-5">
                <p class="text-sm text-text">{{ __('terms.board.no_services') }}</p>
                {{-- Opens Events > "Generate events" with this month filled in (Filament's ?action=generate). --}}
                <a href="{{ \App\Filament\Resources\Events\EventResource::getUrl('index', ['action' => 'generate'] + ($isSuper ? ['actionArguments' => ['branch' => $week->branch->id]] : [])) }}" data-create-month class="inline-flex min-h-11 items-center justify-center rounded-full bg-button px-4 text-sm font-semibold text-white hover:brightness-110 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark focus-visible:ring-offset-2">{{ __('terms.board.create_month') }}</a>
            </div>
        @else
            {{-- Phone: service chips that jump to a column, then every service as a column in a sideways snap scroller.
                 tab follows the column in view (scroll) and the chip tapped; reduced motion jumps without smooth scroll. --}}
            @php $coverEvents = $week->covers->map(fn ($cover) => $cover->assignment->event_id)->unique(); @endphp
            <div x-data="{
                    tab: {{ $selected }},
                    cols() { return [...this.$refs.scroller.children] },
                    go(i) {
                        this.tab = i;
                        const col = this.cols()[i];
                        if (! col) return;
                        const smooth = ! window.matchMedia('(prefers-reduced-motion: reduce)').matches;
                        this.$refs.scroller.scrollTo({ left: col.offsetLeft - this.$refs.scroller.offsetLeft, behavior: smooth ? 'smooth' : 'auto' });
                    },
                    near() {
                        const x = this.$refs.scroller.scrollLeft + this.$refs.scroller.offsetLeft;
                        let best = 0;
                        this.cols().forEach((col, i) => { if (Math.abs(col.offsetLeft - x) < Math.abs(this.cols()[best].offsetLeft - x)) best = i });
                        this.tab = best;
                    },
                }"
                x-init="$nextTick(() => { const col = cols()[tab]; if (col) $refs.scroller.scrollLeft = col.offsetLeft - $refs.scroller.offsetLeft })"
                class="min-w-0 space-y-4 md:hidden" data-board-phone>
                <div role="group" aria-label="{{ __('terms.board.pick_service') }}" class="flex flex-wrap gap-2">
                    @foreach ($week->cards as $card)
                        @php
                            $chip = $card['event']->starts_at->timezone($tz)->format('D').' · '.$clock($card['event']->starts_at);
                            $empty = $card['seats']->filter(fn ($seat) => $seat->needsSomeone())->count();
                            $on = $loop->index === $selected;
                            // Red edge only when this service has a cover request; empty spots get a blue edge.
                            $offLook = match (true) {
                                $coverEvents->contains($card['event']->id) => 'border-live-dot bg-surface text-text',
                                $empty > 0 => 'border-primary/60 bg-surface text-text',
                                default => 'border-border bg-surface text-text dark:border-control',
                            };
                        @endphp
                        <button type="button" data-service-chip="{{ $card['event']->id }}" data-chip-look="{{ $coverEvents->contains($card['event']->id) ? 'cover' : ($empty > 0 ? 'empty' : 'full') }}"
                            x-on:click="go({{ $loop->index }})"
                            x-bind:aria-pressed="(tab === {{ $loop->index }}).toString()" aria-pressed="{{ $on ? 'true' : 'false' }}"
                            x-bind:class="tab === {{ $loop->index }} ? 'border-button bg-button text-white dark:border-primary' : '{{ $offLook }}'"
                            @if ($empty > 0) aria-label="{{ trans_choice('terms.board.chip_needs', $empty, ['service' => $chip, 'count' => $empty]) }}" @endif
                            class="inline-flex min-h-11 items-center rounded-full border px-4 text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">{{ $chip }}</button>
                    @endforeach
                </div>

                <div x-ref="scroller" x-on:scroll.debounce.120ms="near()" data-week-scroller
                    class="flex snap-x snap-mandatory gap-3 overflow-x-auto overscroll-x-contain pb-3 [scrollbar-width:thin]">
                    @foreach ($week->cards as $card)
                        @php
                            $event = $card['event'];
                            $filled = $card['seats']->reject(fn ($seat) => $seat->needsSomeone())->count();
                            $when = $short($event->starts_at);
                        @endphp
                        <section aria-labelledby="phone-card-{{ $event->id }}" data-phone-card="{{ $event->id }}" data-filled="{{ $filled }}" data-seats="{{ $card['seats']->count() }}"
                            class="w-[86%] max-w-[22rem] shrink-0 snap-start rounded-card border border-border bg-surface shadow-card dark:border-control">
                            <div class="border-b border-border p-4">
                                <h2 id="phone-card-{{ $event->id }}" class="break-words text-lg font-bold leading-snug text-text">{{ $event->name }}</h2>
                                <p class="t-label mt-0.5 text-muted">{{ $event->starts_at->timezone($tz)->format('D d') }} · {{ $clock($event->starts_at) }} · {{ __('terms.board.filled_of', ['filled' => $filled, 'total' => $card['seats']->count()]) }}</p>
                                @php [$segments] = $fill($card); @endphp
                                <span aria-hidden="true" data-fill-bar class="mt-2.5 flex h-2 gap-[3px]">
                                    @foreach ($segments as $segment)<span class="flex-1 rounded-full {{ $segment }}"></span>@endforeach
                                </span>
                            </div>
                            <ul>
                                @foreach ($card['seats'] as $seat)
                                    @php [$word, $wordClass] = $seatWord($seat); @endphp
                                    <li class="flex items-center justify-between gap-3 border-b border-border px-4 py-3 last:border-b-0">
                                        <span class="min-w-0 flex-1 break-words text-sm font-semibold text-text">{{ $seat->role->name }}</span>
                                        <div class="w-[9.5rem] shrink-0">
                                            @if ($seat->needsSomeone() && ! $event->hasStarted())
                                                @if ($seat->state === \App\Support\Seat::DECLINED && $seat->name())
                                                    <p class="mb-1 truncate font-mono text-[0.6875rem] uppercase tracking-[0.08em] text-body">{{ $seat->name() }} · {{ $word }}</p>
                                                @endif
                                                <a href="{{ $boardUrl(['pick' => $event->id.'-'.$seat->role->id]) }}#picker" data-assign="{{ $event->id }}-{{ $seat->role->id }}"
                                                    aria-label="{{ __('terms.board.assign_spot', ['role' => $seat->role->name, 'when' => $when]) }}"
                                                    class="flex min-h-11 w-full items-center justify-center rounded-full border border-dashed border-primary bg-primary/5 px-3 text-sm font-semibold text-primary-dark hover:bg-primary/10 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal dark:text-primary">{{ __('terms.board.assign') }}</a>
                                            @else
                                                <div class="flex min-h-11 flex-col justify-center rounded-full border border-border px-4 py-1 dark:border-control">
                                                    <span class="truncate text-sm text-text">{{ $seat->name() ?? __('terms.board.nobody') }}</span>
                                                    <span class="font-mono text-[0.6875rem] uppercase tracking-[0.08em] {{ $wordClass }}">{{ $word }}</span>
                                                </div>
                                            @endif
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>
            </div>

            {{-- Tablet and PC: every service at once, one app card per service, in week order. --}}
            <ul class="hidden gap-4 md:grid md:grid-cols-2 xl:grid-cols-4" data-board-columns>
                @foreach ($week->cards as $card)
                    @php
                        $event = $card['event'];
                        $emptySeats = $card['seats']->filter(fn ($seat) => $seat->needsSomeone())->count();
                        $coverCount = $week->covers->filter(fn ($cover) => $cover->assignment->event_id === $event->id)->count();
                        $hasCover = $coverCount > 0;
                    @endphp
                    <li class="min-w-0" data-board-event="{{ $event->id }}" data-enter>
                        <x-card look="app" class="!p-5" data-board-column>
                            @php [$segments, $filledSeats, $totalSeats, $countClass] = $fill($card); @endphp
                            <div class="flex items-start justify-between gap-2">
                                <h2 class="text-lg font-bold leading-snug text-text">{{ $short($event->starts_at) }}</h2>
                                {{-- Red tag = a cover waits; orange tag = open seats. A full service shows only its blue count. --}}
                                @if ($hasCover)
                                    <span data-column-tag="cover" class="shrink-0 rounded-full bg-live-tint px-2.5 py-1 font-mono text-[0.6875rem] uppercase tracking-[0.06em] text-live">{{ trans_choice('terms.board.cover_short', $coverCount, ['count' => $coverCount]) }}</span>
                                @elseif ($emptySeats > 0)
                                    <span data-column-tag="empty" class="shrink-0 rounded-full bg-warn-tint px-2.5 py-1 font-mono text-[0.6875rem] uppercase tracking-[0.06em] text-warn">{{ __('terms.board.empty_short', ['count' => $emptySeats]) }}</span>
                                @endif
                            </div>
                            <p class="text-sm text-muted">{{ $event->name }}</p>
                            <div class="mt-3 flex items-center gap-3">
                                <span role="img" data-fill-bar aria-label="{{ __('terms.board.filled_of', ['filled' => $filledSeats, 'total' => $totalSeats]) }}" class="flex h-2 flex-1 gap-[3px]">
                                    @foreach ($segments as $segment)<span class="flex-1 rounded-full {{ $segment }}"></span>@endforeach
                                </span>
                                <span class="font-mono text-[0.6875rem] tracking-[0.06em] {{ $countClass }}">{{ $filledSeats }}/{{ $totalSeats }}</span>
                            </div>
                            <ul class="mt-3 space-y-2">
                                @foreach ($card['seats'] as $seat)
                                    <li>
                                        <x-seat-chip :seat="$seat" :href="$seat->needsSomeone() && ! $event->hasStarted() ? $boardUrl(['pick' => $event->id.'-'.$seat->role->id]).'#picker' : null"
                                            :selected="$picker && $picker['event']->id === $event->id && $picker['role']->id === $seat->role->id" />
                                    </li>
                                @endforeach
                            </ul>
                        </x-card>
                    </li>
                @endforeach
            </ul>
        @endif

        @if (session('undo_id'))
            <div x-data="{ open: true, paused: false, timer: null, start() { clearTimeout(this.timer); this.timer = setTimeout(() => { if (! this.paused) this.open = false }, 8000) } }" x-init="start()" x-on:mouseenter="paused = true" x-on:mouseleave="paused = false; start()" x-on:focusin="paused = true" x-on:focusout="paused = false; start()" x-show="open" role="status" aria-live="polite" class="fixed inset-x-3 bottom-[calc(11.5rem+env(safe-area-inset-bottom))] z-50 mx-auto flex max-w-md items-center justify-between gap-3 rounded-full border border-border bg-surface py-1.5 pl-5 pr-1.5 text-sm text-text shadow-lift md:bottom-4">
                <span class="min-w-0">{{ __('terms.board.undo_toast', ['name' => session('undo_name')]) }}</span>
                <form method="POST" action="{{ route('roster.undo', session('undo_id')) }}" data-submit-guard>
                    @csrf
                    @method('DELETE')
                    @foreach ($weekHidden as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach
                    <button type="submit" class="inline-flex min-h-11 items-center rounded-full border border-control px-4 font-semibold text-primary-dark hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal dark:text-primary">{{ __('terms.board.undo') }}</button>
                </form>
            </div>
        @endif

        @if ($picker)
            @php
                $spot = $short($picker['event']->starts_at).' · '.$picker['role']->name;
                $hidden = $weekHidden + ['event_id' => $picker['event']->id, 'duty_role_id' => $picker['role']->id];
                [$free, $blocked] = $picker['candidates']->partition(fn (array $row) => $row['state'] === 'free');
            @endphp
            {{-- The picker: an x-sheet that opens on load (bottom sheet on phones, dialog on bigger screens). Same assign and guest
                 forms, routes and fields as before; closing it just hides it (the board under it is already up to date).
                 Opened on load, the dialog is still hidden when sheet.js first tries to focus it, so focus is set again once it shows. --}}
            <x-sheet id="picker" :title="__('terms.board.assign_title', ['role' => $picker['role']->name])" x-init="$nextTick(() => { show(); setTimeout(() => { if (open && ! panel()?.contains(document.activeElement)) document.getElementById('picker-heading')?.focus() }, 120) })">
                <div data-picker
                    x-data="{ guest: false, q: '', shows(name) { return name.includes(this.q.trim().toLowerCase()) }, get none() { return this.q.trim() !== '' && ! [...this.$root.querySelectorAll('[data-name]')].some(el => this.shows(el.dataset.name)) } }">
                    {{-- First focus lands here, not in the search box, so the phone keyboard does not cover the list. --}}
                    <p id="picker-heading" tabindex="-1" autofocus class="t-label text-muted focus:outline-none">{{ $spot }} · {{ $picker['event']->name }}</p>
                    <p class="mt-2 text-sm text-muted">{{ __('terms.board.pick_hint') }}</p>

                    @if ($picker['candidates']->isEmpty())
                        <p class="mt-3 rounded-card border border-dashed border-muted p-4 text-sm text-text">{{ __('terms.board.no_members') }}</p>
                    @else
                        <label for="picker-search" class="mt-3 block text-sm text-body">{{ __('terms.board.search') }}</label>
                        <input id="picker-search" type="search" x-model="q" autocomplete="off" placeholder="{{ __('terms.board.search_placeholder') }}" class="mt-1 block min-h-11 w-full rounded-full border border-control bg-surface px-4 text-base text-text focus:border-primary focus:outline-none focus:ring-2 focus:ring-signal">

                        <form method="POST" action="{{ route('roster.assign') }}" data-submit-guard class="mt-3">
                            @csrf
                            @foreach ($hidden as $name => $value)
                                <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                            @endforeach
                            @if ($free->isNotEmpty())
                                <p class="t-label text-muted">{{ __('terms.board.free_that_day') }}</p>
                                <ul class="mt-2 flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                                    @foreach ($free as $row)
                                        <li data-name="{{ mb_strtolower($row['user']->name) }}" x-show="shows($el.dataset.name)">
                                            <button type="submit" name="user_id" value="{{ $row['user']->id }}" aria-label="{{ $row['user']->name }}, {{ __('terms.board.free') }}" class="flex min-h-11 w-full items-center justify-between gap-3 rounded-full border border-border bg-surface px-4 text-left text-[0.9375rem] text-text transition-colors hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal sm:w-auto">
                                                <span class="min-w-0 break-words">{{ $row['user']->name }}</span>
                                                <span class="font-mono text-[0.6875rem] uppercase tracking-[0.08em] text-primary-dark dark:text-primary">{{ __('terms.board.free') }}</span>
                                            </button>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                            @if ($blocked->isNotEmpty())
                                <p class="t-label mt-4 text-muted">{{ __('terms.board.not_free') }}</p>
                                <ul class="mt-2 flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                                    @foreach ($blocked as $row)
                                        <li data-name="{{ mb_strtolower($row['user']->name) }}" x-show="shows($el.dataset.name)">
                                            <span aria-disabled="true" aria-label="{{ $row['user']->name }}, {{ __('terms.board.'.$row['state']) }}" class="flex min-h-11 w-full items-center justify-between gap-3 rounded-full border border-border px-4 text-[0.9375rem] text-muted sm:w-auto">
                                                <span class="min-w-0 break-words line-through">{{ $row['user']->name }}</span>
                                                <span class="font-mono text-[0.6875rem] uppercase tracking-[0.08em]" data-state="{{ $row['state'] }}">{{ __('terms.board.'.$row['state']) }}</span>
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                            <p x-show="none" x-cloak role="status" aria-live="polite" class="mt-3 text-sm text-muted">{{ __('terms.board.no_match') }}</p>
                        </form>
                    @endif

                    <button type="button" x-on:click="guest = ! guest" x-bind:aria-expanded="guest.toString()" aria-expanded="false" class="mt-4 inline-flex min-h-11 items-center rounded-full border border-control px-4 text-sm text-text transition-colors hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">{{ __('terms.board.guest') }}</button>

                    <form method="POST" action="{{ route('roster.guest') }}" data-submit-guard x-show="guest" x-cloak class="mt-3 flex flex-wrap items-end gap-3">
                        @csrf
                        @foreach ($hidden as $name => $value)
                            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                        @endforeach
                        <div class="min-w-0 flex-1">
                            <label for="guest-name" class="t-label">{{ __('terms.board.guest_label') }}</label>
                            <input id="guest-name" name="guest_name" type="text" maxlength="100" autocomplete="off" required class="mt-1 block min-h-11 w-full rounded-full border border-control bg-surface px-4 text-base text-text focus:border-primary focus:outline-none focus:ring-2 focus:ring-signal">
                        </div>
                        <x-ux-button type="submit" variant="primary" class="!rounded-full">{{ __('terms.board.guest_add') }}</x-ux-button>
                    </form>
                </div>
            </x-sheet>
        @endif

        <p class="font-mono text-xs text-muted">{{ __('terms.board.legend') }}</p>
    </section>

    {{-- Phone: Copy / Send stay one tap away, just above the bottom menu. Same forms and rules as the header buttons on bigger screens. --}}
    <div role="group" aria-label="{{ __('terms.board.week_actions') }}" data-board-bar class="fixed inset-x-0 bottom-[calc(6.5rem+env(safe-area-inset-bottom))] z-40 grid grid-cols-2 gap-2.5 border-t border-border bg-surface px-5 py-3 md:hidden">
        <form method="POST" action="{{ route('roster.copy') }}" data-submit-guard data-board-action="copy" class="min-w-0">
            @csrf
            @foreach ($weekHidden as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach
            <button type="submit" class="flex min-h-12 w-full items-center justify-center rounded-full border border-control bg-surface px-2 text-center text-sm font-semibold leading-tight text-text hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">{{ __('terms.board.copy_last_week') }}</button>
        </form>
        <form method="POST" action="{{ route('roster.send') }}" data-submit-guard data-board-action="send" class="min-w-0">
            @csrf
            @foreach ($weekHidden as $name => $value) <input type="hidden" name="{{ $name }}" value="{{ $value }}"> @endforeach
            <button type="submit" @disabled($week->unsent === 0) class="flex min-h-12 w-full items-center justify-center rounded-full border px-2 text-center text-sm font-semibold leading-tight focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal disabled:cursor-not-allowed {{ $week->unsent > 0 ? 'border-button bg-button text-white hover:bg-button/90' : 'border-border bg-surface text-muted' }}">{{ $week->unsent > 0 ? __('terms.board.send_count', ['count' => $week->unsent]) : __('terms.board.send') }}</button>
        </form>
    </div>

</x-admin-layout>
