{{-- Admin week board. $week = App\Support\WeekView, $branches = branch list for the super-admin (empty otherwise). --}}
@php
    $tz = config('app.timezone');
    $isSuper = auth()->user()->hasRole('super-admin');
    $boardUrl = fn (array $extra = []) => route('roster.board', array_filter(['week' => $week->monday->toDateString(), 'branch' => $isSuper ? $week->branch->id : null] + $extra));
    $short = fn ($at) => $at->timezone($tz)->format($at->timezone($tz)->minute ? 'D g:iA' : 'D gA');
@endphp

<x-app-layout :title="__('terms.board.week_board')">
    @if (! session('undo_id'))
        <x-auth-session-status class="mb-4" :status="session('status')" />
    @endif
    @if (session('error'))
        <p role="alert" class="mb-4 rounded-console border border-accent-text/40 bg-accent/10 px-3 py-2 text-sm text-accent-text">{{ session('error') }}</p>
    @endif

    <section aria-labelledby="board-heading" class="space-y-5">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <p class="t-label">{{ __('terms.board.label') }} · {{ $week->branch->name }}</p>
                <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-2">
                    <h1 id="board-heading" class="text-2xl font-bold tracking-tight text-text">{{ __('terms.board.week_of', ['date' => $week->monday->format('M j')]) }}</h1>
                    @if ($week->needsSomeone > 0)
                        <x-status-pill tone="needs-you" :label="trans_choice('terms.board.spots_empty', $week->needsSomeone, ['count' => $week->needsSomeone])" />
                    @else
                        <x-status-pill tone="done" :label="__('terms.board.all_filled')" />
                    @endif
                </div>
            </div>

            <div class="flex w-full flex-col gap-3 sm:w-auto sm:flex-row">
                <form method="POST" action="{{ route('roster.copy') }}" data-submit-guard class="sm:w-auto">
                    @csrf
                    <input type="hidden" name="week" value="{{ $week->monday->toDateString() }}">
                    @if ($isSuper) <input type="hidden" name="branch" value="{{ $week->branch->id }}"> @endif
                    <x-ux-button type="submit" class="w-full">
                        <x-tabler-icon name="copy" class="h-4 w-4" />{{ __('terms.board.copy_last_week') }}
                    </x-ux-button>
                </form>
                <form method="POST" action="{{ route('roster.send') }}" data-submit-guard class="sm:w-auto">
                    @csrf
                    <input type="hidden" name="week" value="{{ $week->monday->toDateString() }}">
                    @if ($isSuper) <input type="hidden" name="branch" value="{{ $week->branch->id }}"> @endif
                    <x-ux-button type="submit" :variant="$week->unsent > 0 ? 'primary' : 'ghost'" class="w-full" :disabled="$week->unsent === 0">
                        <x-tabler-icon name="send" class="h-4 w-4" />{{ $week->unsent > 0 ? __('terms.board.send_count', ['count' => $week->unsent]) : __('terms.board.send') }}
                    </x-ux-button>
                </form>
            </div>
        </div>

        {{-- Week and branch picker: plain links and one GET form, no script. --}}
        <nav aria-label="{{ __('terms.board.week_board') }}" class="flex flex-wrap items-center gap-3">
            <x-ux-button :href="$boardUrl(['week' => $week->monday->subWeek()->toDateString()])">{{ __('terms.board.prev_week') }}</x-ux-button>
            <x-ux-button :href="route('roster.board', array_filter(['branch' => $isSuper ? $week->branch->id : null]))">{{ __('terms.board.this_week') }}</x-ux-button>
            <x-ux-button :href="$boardUrl(['week' => $week->monday->addWeek()->toDateString()])">{{ __('terms.board.next_week') }}</x-ux-button>

            @if ($isSuper && $branches->count() > 1)
                <form method="GET" action="{{ route('roster.board') }}" class="flex items-center gap-2">
                    <input type="hidden" name="week" value="{{ $week->monday->toDateString() }}">
                    <label for="board-branch" class="t-label">{{ __('terms.board.branch') }}</label>
                    <select id="board-branch" name="branch" class="min-h-11 rounded-console border border-control bg-surface px-3 text-sm text-text focus:border-primary focus:outline-none focus:ring-2 focus:ring-signal">
                        @foreach ($branches as $option)
                            <option value="{{ $option->id }}" @selected($option->id === $week->branch->id)>{{ $option->name }}</option>
                        @endforeach
                    </select>
                    <x-ux-button type="submit">{{ __('terms.board.show') }}</x-ux-button>
                </form>
            @endif
        </nav>

        @if ($week->covers->isNotEmpty())
            <section id="covers" aria-labelledby="covers-heading" class="rounded-console border border-accent/40 bg-surface p-4">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 id="covers-heading" class="text-base font-semibold text-text">{{ __('terms.board.covers_title') }}</h2>
                    <x-status-pill tone="needs-you" size="sm" :label="__('terms.swap.claimed')" />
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
                                    <x-ux-button type="submit" variant="primary" class="w-full" aria-label="{{ __('terms.board.approve') }}: {{ $cover->offeredBy->name }} → {{ $cover->claimedBy?->name }}">{{ __('terms.board.approve') }}</x-ux-button>
                                </form>
                                <form method="POST" action="{{ route('swaps.reject', $cover) }}" data-submit-guard class="flex-1 sm:flex-none">
                                    @csrf
                                    @if ($isSuper) <input type="hidden" name="branch" value="{{ $week->branch->id }}"> @endif
                                    <x-ux-button type="submit" class="w-full" aria-label="{{ __('terms.board.not_this_time') }}: {{ $cover->offeredBy->name }} → {{ $cover->claimedBy?->name }}">{{ __('terms.board.not_this_time') }}</x-ux-button>
                                </form>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($week->cards->isEmpty())
            <p class="rounded-console border border-dashed border-muted p-5 text-sm text-text">{{ __('terms.board.no_services') }}</p>
        @else
            <div x-data="{ tab: 0 }" class="space-y-4">
            {{-- Phones: one service at a time. Without script every service stays visible. --}}
            <div x-cloak role="group" aria-label="{{ __('terms.board.tabs') }}" class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 sm:hidden">
                @foreach ($week->cards as $card)
                    <button type="button" x-on:click="tab = {{ $loop->index }}" x-bind:aria-pressed="(tab === {{ $loop->index }}).toString()" aria-pressed="{{ $loop->first ? 'true' : 'false' }}" x-bind:class="tab === {{ $loop->index }} ? 'border-primary bg-primary/10 text-text' : 'border-control text-muted'" class="inline-flex min-h-11 shrink-0 items-center rounded-console border px-4 text-sm font-semibold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">{{ $card['event']->starts_at->timezone($tz)->format('D g:i A') }}</button>
                @endforeach
            </div>
            <ul class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($week->cards as $card)
                    @php $event = $card['event']; @endphp
                    <li class="min-w-0" data-board-event="{{ $event->id }}" x-bind:class="tab !== {{ $loop->index }} ? 'hidden sm:block' : ''">
                        <article class="h-full rounded-console border border-border bg-surface p-4">
                            <h2 class="text-lg font-semibold leading-snug text-text">{{ $short($event->starts_at) }}</h2>
                            <p class="text-sm text-muted">{{ $event->name }}</p>
                            <ul class="mt-3 space-y-2">
                                @foreach ($card['seats'] as $seat)
                                    <li>
                                        <x-seat-chip :seat="$seat" :href="$seat->needsSomeone() && ! $event->hasStarted() ? $boardUrl(['pick' => $event->id.'-'.$seat->role->id]).'#picker' : null" />
                                    </li>
                                @endforeach
                            </ul>
                        </article>
                    </li>
                @endforeach
            </ul>
            </div>
        @endif

        @if (session('undo_id'))
            <div x-data="{ open: true, paused: false, timer: null, start() { clearTimeout(this.timer); this.timer = setTimeout(() => { if (! this.paused) this.open = false }, 8000) } }" x-init="start()" x-on:mouseenter="paused = true" x-on:mouseleave="paused = false; start()" x-on:focusin="paused = true" x-on:focusout="paused = false; start()" x-show="open" role="status" aria-live="polite" class="fixed inset-x-3 bottom-4 z-50 mx-auto flex max-w-md items-center justify-between gap-3 rounded-console border border-border bg-surface px-4 py-2 text-sm text-text shadow-lg">
                <span class="min-w-0">{{ __('terms.board.undo_toast', ['name' => session('undo_name')]) }}</span>
                <form method="POST" action="{{ route('roster.undo', session('undo_id')) }}" data-submit-guard>
                    @csrf
                    @method('DELETE')
                    <input type="hidden" name="week" value="{{ $week->monday->toDateString() }}">
                    @if ($isSuper) <input type="hidden" name="branch" value="{{ $week->branch->id }}"> @endif
                    <button type="submit" class="inline-flex min-h-11 items-center rounded-console border border-control px-4 font-semibold text-primary hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">{{ __('terms.board.undo') }}</button>
                </form>
            </div>
        @endif

        @if ($picker)
            @php
                $spot = $short($picker['event']->starts_at).' · '.$picker['role']->name;
                $hidden = ['week' => $week->monday->toDateString(), 'event_id' => $picker['event']->id, 'duty_role_id' => $picker['role']->id] + ($isSuper ? ['branch' => $week->branch->id] : []);
            @endphp
            <section id="picker" aria-labelledby="picker-heading" tabindex="-1" class="rounded-console border border-primary/40 bg-surface p-4" x-data="{ guest: false }">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <h2 id="picker-heading" class="text-base font-semibold text-text">{{ __('terms.board.pick_title', ['spot' => $spot]) }}</h2>
                    <x-ux-button :href="$boardUrl()">{{ __('terms.board.close') }}</x-ux-button>
                </div>
                <p class="mt-1 text-sm text-muted">{{ __('terms.board.pick_hint') }}</p>

                <form method="POST" action="{{ route('roster.assign') }}" data-submit-guard class="mt-3">
                    @csrf
                    @foreach ($hidden as $name => $value)
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endforeach
                    <ul class="flex flex-wrap gap-2">
                        @foreach ($picker['candidates'] as $row)
                            <li>
                                @if ($row['state'] === 'free')
                                    <button type="submit" name="user_id" value="{{ $row['user']->id }}" class="inline-flex min-h-11 items-center rounded-console border border-control px-4 text-sm text-text transition-colors hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">{{ $row['user']->name }} · {{ __('terms.board.free') }}</button>
                                @else
                                    <span class="inline-flex min-h-11 items-center rounded-console border border-border px-4 text-sm text-muted line-through" aria-disabled="true" aria-label="{{ $row['user']->name }}, {{ __('terms.board.'.$row['state']) }}">{{ $row['user']->name }} · {{ __('terms.board.'.$row['state']) }}</span>
                                @endif
                            </li>
                        @endforeach
                        <li>
                            <button type="button" x-on:click="guest = ! guest" x-bind:aria-expanded="guest.toString()" aria-expanded="false" class="inline-flex min-h-11 items-center rounded-console border border-control px-4 text-sm text-text transition-colors hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">{{ __('terms.board.guest') }}</button>
                        </li>
                    </ul>
                </form>

                <form method="POST" action="{{ route('roster.guest') }}" data-submit-guard x-show="guest" x-cloak class="mt-3 flex flex-wrap items-end gap-3">
                    @csrf
                    @foreach ($hidden as $name => $value)
                        @continue($name === 'user_id')
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endforeach
                    <div class="min-w-0 flex-1">
                        <label for="guest-name" class="t-label">{{ __('terms.board.guest_label') }}</label>
                        <input id="guest-name" name="guest_name" type="text" maxlength="100" autocomplete="off" required class="mt-1 block min-h-11 w-full rounded-console border border-control bg-surface px-3 text-sm text-text focus:border-primary focus:outline-none focus:ring-2 focus:ring-signal">
                    </div>
                    <x-ux-button type="submit" variant="primary">{{ __('terms.board.guest_add') }}</x-ux-button>
                </form>
            </section>
        @endif

        <p class="font-mono text-xs text-muted">{{ __('terms.board.legend') }}</p>
    </section>
</x-app-layout>
