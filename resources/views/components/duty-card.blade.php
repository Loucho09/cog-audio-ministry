{{--
    Member duty card: the next duty that needs an answer, two big buttons.
    "Yes, I'll serve" posts accept. "I can't" opens a small panel (Alpine, UI state only): optional reason chips, then
    "Just decline" (posts decline with the reason) or, when the member passes $coverPeople, "Ask someone to cover".
    All rules (who may answer, started events, admins told) live in DutyRosterService / DutySwapService.
    Props: first (false labels it "Duty" instead of "Your next duty"), duty (DutyAssignment with event.branch and dutyRole loaded), coverPeople (Collection<User> free teammates, optional).
    Tones are the brand-only set; the chips show selection with a check icon as well as colour.
--}}
@props(['duty', 'coverPeople' => null, 'first' => true])

@php
    $tz = config('app.timezone');
    $event = $duty->event;
    $start = $event->starts_at->copy()->timezone($tz);
    $days = (int) now($tz)->startOfDay()->diffInDays($start->copy()->startOfDay(), false);
    $in = match (true) {
        $days <= 0 => __('terms.duty_card.today'),
        $days === 1 => __('terms.duty_card.tomorrow'),
        default => trans_choice('terms.duty_card.in_days', $days, ['count' => $days]),
    };
    $arrive = $start->copy()->subMinutes((int) config('ministry.duty_arrive_minutes_before', 30))->format('g:i A');
    $reasons = \App\Services\DutyRosterService::DECLINE_REASONS;
    $canCover = $coverPeople !== null;
    $when = $start->format('D g:i A');
@endphp

<article x-data="{ step: 'ask', reason: '', who: 'everyone' }" data-duty-card="{{ $duty->id }}" aria-labelledby="duty-card-{{ $duty->id }}" class="rounded-console border border-primary/40 bg-surface p-4 sm:p-5">
    <div x-show="step === 'ask'">
        <p class="t-label">{{ $first ? __('terms.duty_card.next') : __('terms.things.duty') }} · {{ $in }}</p>
        <h3 id="duty-card-{{ $duty->id }}" class="mt-1 text-xl font-bold tracking-tight text-text">
            <time datetime="{{ $event->starts_at->toIso8601String() }}">{{ $start->format('D M j · g:i A') }}</time>
        </h3>
        <x-event-kind-badge :event="$event" class="mt-1" />
        <p class="mt-1 text-sm text-text">{{ $event->name }} ·{{ $duty->dutyRole->name }} · {{ __('terms.duty_card.arrive', ['time' => $arrive]) }}</p>
        <p class="mt-0.5 font-mono text-xs uppercase tracking-[0.12em] text-muted">{{ $event->branch->name }}</p>

        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            <form method="POST" action="{{ route('duties.accept', $duty) }}" data-submit-guard class="contents">
                @csrf
                <x-ux-button type="submit" variant="primary" class="min-h-14 w-full text-base" aria-label="{{ __('terms.duty_card.yes') }}: {{ $event->name }}">{{ __('terms.duty_card.yes') }}</x-ux-button>
            </form>
            <x-ux-button x-on:click="step = 'cant'" class="min-h-14 w-full text-base" aria-label="{{ __('terms.duty_card.cant') }}: {{ $event->name }}">{{ __('terms.duty_card.cant') }}</x-ux-button>
        </div>
    </div>

    <div x-show="step === 'cant'" x-cloak>
        <h3 class="text-lg font-semibold leading-snug text-text">{{ __('terms.duty_card.sorry') }}</h3>

        <ul class="mt-3 flex flex-wrap gap-2">
            @foreach ($reasons as $key)
                <li>
                    <button type="button" x-on:click="reason = reason === '{{ $key }}' ? '' : '{{ $key }}'" x-bind:aria-pressed="(reason === '{{ $key }}').toString()" aria-pressed="false"
                        x-bind:class="reason === '{{ $key }}' ? 'border-primary bg-primary/10' : 'border-control'"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-console border px-4 text-sm text-text transition-colors hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">
                        <x-tabler-icon name="check" class="h-4 w-4 text-primary-dark dark:text-primary" x-show="reason === '{{ $key }}'" x-cloak />
                        {{ __('terms.duty_card.reason.'.$key) }}
                    </button>
                </li>
            @endforeach
        </ul>

        <p class="mt-3 text-sm text-text">{{ __('terms.duty_card.told') }}</p>

        <div class="mt-4 grid gap-3 sm:grid-cols-2">
            @if ($canCover)
                <x-ux-button x-on:click="step = 'cover'" class="min-h-14 w-full">{{ __('terms.duty_card.ask_cover') }}</x-ux-button>
            @endif
            <form method="POST" action="{{ route('duties.decline', $duty) }}" data-submit-guard class="contents">
                @csrf
                <input type="hidden" name="reason" x-bind:value="reason">
                <x-ux-button type="submit" class="min-h-14 w-full" aria-label="{{ __('terms.duty_card.just_decline') }}: {{ $event->name }}">{{ __('terms.duty_card.just_decline') }}</x-ux-button>
            </form>
        </div>
        <button type="button" x-on:click="step = 'ask'" class="mt-3 inline-flex min-h-11 items-center text-sm text-muted underline underline-offset-4 hover:text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">{{ __('terms.duty_card.back') }}</button>
    </div>

    @if ($canCover)
        <div x-show="step === 'cover'" x-cloak>
            <h3 class="text-lg font-semibold leading-snug text-text">{{ __('terms.duty_card.cover_title', ['when' => $when, 'role' => $duty->dutyRole->name]) }}</h3>

            <x-cover-form :duty="$duty" :people="$coverPeople" class="mt-3 space-y-3" />
            <button type="button" x-on:click="step = 'cant'" class="mt-3 inline-flex min-h-11 items-center text-sm text-muted underline underline-offset-4 hover:text-text focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">{{ __('terms.duty_card.back') }}</button>
        </div>
    @endif
</article>
