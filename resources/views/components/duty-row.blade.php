{{-- One duty with its status pill and the actions allowed for its status. --}}
@props(['duty', 'coverPeople' => null])

@php
    $event = $duty->event;
    $open = ! $event->hasStarted();
@endphp

<div>
    <div class="flex flex-wrap items-start justify-between gap-x-3 gap-y-1">
        <p class="min-w-0 break-words font-medium text-text">{{ $event->name }} <x-event-kind-badge :event="$event" class="ml-1 align-middle" /></p>
        <x-duty-status-pill :status="$duty->status" />
    </div>
    <p class="mt-1 text-sm text-text/70">
        <time datetime="{{ $event->starts_at->toIso8601String() }}">{{ $event->starts_at->timezone(config('app.timezone'))->format('D, M j · g:i A') }}</time>
    </p>
    <p class="mt-0.5 text-sm text-text/70">{{ $event->branch->name }} &middot; {{ $duty->dutyRole->name }}</p>

    @if ($duty->status === \App\Enums\DutyStatus::Assigned && $open)
        <div class="mt-3 flex flex-wrap gap-3">
            <form method="POST" action="{{ route('duties.accept', $duty) }}" data-submit-guard>
                @csrf
                <x-primary-button class="!rounded-full" aria-label="{{ __('Accept :event duty', ['event' => $event->name]) }}">{{ __('Accept') }}</x-primary-button>
            </form>
            <form method="POST" action="{{ route('duties.decline', $duty) }}" data-submit-guard onsubmit="return confirm(@js(__("Decline this duty? You won't be able to take it back.")))">
                @csrf
                <x-secondary-button type="submit" class="!rounded-full !border-text/20 !text-text/80" aria-label="{{ __('Decline :event duty', ['event' => $event->name]) }}">{{ __('Decline') }}</x-secondary-button>
            </form>
        </div>
    @endif

    @if ($duty->status === \App\Enums\DutyStatus::Accepted && $open)
        @if ($coverPeople !== null)
            <details x-data="{ who: 'everyone', reason: '' }" class="mt-3">
                <summary class="inline-flex min-h-11 cursor-pointer items-center rounded-full border border-control px-4 text-sm font-semibold text-text hover:border-primary focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-signal">{{ __('terms.duty_card.ask_cover') }}</summary>
                <h4 class="mt-3 text-base font-semibold text-text">{{ __('terms.duty_card.cover_title', ['when' => $event->starts_at->timezone(config('app.timezone'))->format('D g:i A'), 'role' => $duty->dutyRole->name]) }}</h4>
                <x-cover-form :duty="$duty" :people="$coverPeople" class="mt-3 space-y-3" />
            </details>
        @endif
    @endif

    @if ($duty->status === \App\Enums\DutyStatus::SwapRequested && ($swap = $duty->swaps->sortByDesc('id')->first()))
        <x-cover-tracker :swap="$swap" class="mt-3" />
    @endif

    @if ($duty->status === \App\Enums\DutyStatus::SwapRequested && $duty->swaps->isEmpty())
        <p class="mt-2 text-sm text-text/70">{{ __("No one could cover in time. You're still on this duty.") }}</p>
    @endif
</div>
