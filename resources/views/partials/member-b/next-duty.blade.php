{{-- V14 "Next duty": the member's next duty that is not declined, big mono date and time, event, role and status.
     The answer buttons stay where they are (to-do card, "Needs your reply", "My upcoming duties"); this card links to them.
     Uses $needsReply and $upcomingDuties from DashboardController (already eager loaded with event and dutyRole). --}}
@php
    $nextDuty = $needsReply->concat($upcomingDuties)
        ->sortBy(fn ($duty) => $duty->event->starts_at->getTimestamp())
        ->first();
@endphp
<section aria-labelledby="next-duty-heading" data-next-duty class="app-lift flex flex-col gap-4 rounded-card border border-border bg-surface p-5 shadow-card sm:p-6">
    <h2 id="next-duty-heading" class="font-mono text-[0.6875rem] font-medium uppercase tracking-[0.08em] text-muted">{{ __('terms.home.next_duty') }}</h2>

    @if ($nextDuty)
        @php
            $start = $nextDuty->event->starts_at->copy()->timezone(config('app.timezone'));
            $needsAnswer = $nextDuty->status === \App\Enums\DutyStatus::Assigned;
        @endphp
        <p class="font-mono leading-none text-text">
            <time datetime="{{ $nextDuty->event->starts_at->toIso8601String() }}">
                <span class="block text-[2rem] font-semibold tracking-tight sm:text-4xl">{{ $start->format('D, M j') }}</span>
                <span class="mt-2 block text-xl font-medium text-primary-dark dark:text-primary">{{ $start->format('g:i A') }}</span>
            </time>
        </p>
        <div class="min-w-0">
            <p class="break-words text-lg font-semibold text-text">{{ $nextDuty->event->name }}</p>
            <p class="mt-0.5 break-words text-[0.9375rem] text-body">{{ $nextDuty->dutyRole->name }}</p>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-duty-status-pill :status="$nextDuty->status" />
            <a href="{{ $needsAnswer ? '#reply-heading' : '#duties-heading' }}" class="inline-flex min-h-11 items-center rounded-full border border-control px-4 text-sm font-semibold text-text hover:bg-text/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark">{{ $needsAnswer ? __('terms.home.next_duty_answer') : __('terms.home.next_duty_all') }}</a>
        </div>
    @else
        <p class="text-sm text-body">{{ __('terms.home.next_duty_empty') }}</p>
    @endif
</section>
