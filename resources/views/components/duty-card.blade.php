{{--
    One duty the member can still answer: what and when, then two equal buttons.
    "Yes, I'll serve" posts accept. "I can't" opens the panel under it (x-duty-cant; Alpine, UI state only).
    A duty that was accepted automatically (DutyAssignment::isAutoAccepted) has no "Yes": the slot is shown beside "I can't" instead.
    All rules (who may answer, started events, admins told) live in DutyRosterService / DutySwapService.
    Props: duty (DutyAssignment with event.branch and dutyRole loaded), coverPeople (Collection<User> free teammates),
    lead (true = the big date of the "Next duty" card, false = a row of the to-do list).
--}}
@props(['duty', 'coverPeople', 'lead' => false])

@php
    $event = $duty->event;
    $start = $event->starts_at->copy()->timezone(config('app.timezone'));
    $arrive = $start->copy()->subMinutes((int) config('ministry.duty_arrive_minutes_before', 30));
@endphp

<article x-data="{
    step: 'ask', reason: '', who: 'everyone',
    go(step, focus) { this.step = step; this.$nextTick(() => this.$refs[focus].focus()) },
}" data-duty-card="{{ $duty->id }}" @class(['mh-duty', 'mh-duty-row' => ! $lead]) aria-label="{{ $event->name }}, {{ $start->format('D, M j · g:i A') }}">
    @if ($lead)
        <x-duty-when :duty="$duty" />
    @else
        <div class="ov-row-text">
            <p class="ov-row-title"><time datetime="{{ $event->starts_at->toIso8601String() }}">{{ $start->format('D, M j · g:i A') }}</time></p>
            <p class="ov-row-hint">{{ $event->name }} · {{ $duty->dutyRole->name }}</p>
            <p class="ov-row-hint">{{ ucfirst(\App\Support\DutyDay::away($event->starts_at)) }} · {{ __('terms.duty_card.arrive', ['time' => $arrive->format('g:i A')]) }} · {{ $event->branch->name }}</p>
            <x-event-kind-badge :event="$event" class="mt-1" />
        </div>
    @endif

    <div x-show="step === 'ask'" class="mh-actions mh-answer">
        @unless ($duty->isAutoAccepted())
            <form method="POST" action="{{ route('duties.accept', $duty) }}" data-submit-guard>
                @csrf
                <button type="submit" aria-label="{{ __('terms.duty_card.yes') }}: {{ $event->name }}" @class(['group ov-btn ov-btn-main', 'ov-btn-arrow' => $lead])><x-loading-label :loading-text="__('Saving…')">{{ __('terms.duty_card.yes') }}</x-loading-label></button>
            </form>
        @endunless
        <button type="button" x-ref="cant" x-on:click="go('cant', 'sorry')" x-bind:aria-expanded="(step !== 'ask').toString()" aria-expanded="false" aria-label="{{ __('terms.duty_card.cant') }}: {{ $event->name }}" class="ov-btn">{{ __('terms.duty_card.cant') }}</button>
        {{ $slot }}
    </div>

    <x-duty-cant :duty="$duty" :cover-people="$coverPeople" />
</article>
