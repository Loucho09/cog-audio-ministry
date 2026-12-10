{{--
    One duty that waits for the member's answer: what and when, then two equal buttons.
    "Yes, I'll serve" posts accept. "I can't" opens a panel under it (Alpine, UI state only): optional reason chips, then
    "Ask someone to cover" (x-cover-form) or "Just decline" (posts decline with the reason). Back returns to the two buttons.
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
        <form method="POST" action="{{ route('duties.accept', $duty) }}" data-submit-guard>
            @csrf
            <button type="submit" aria-label="{{ __('terms.duty_card.yes') }}: {{ $event->name }}" @class(['group ov-btn ov-btn-main', 'ov-btn-arrow' => $lead])><x-loading-label :loading-text="__('Saving…')">{{ __('terms.duty_card.yes') }}</x-loading-label></button>
        </form>
        <button type="button" x-ref="cant" x-on:click="go('cant', 'sorry')" x-bind:aria-expanded="(step !== 'ask').toString()" aria-expanded="false" aria-label="{{ __('terms.duty_card.cant') }}: {{ $event->name }}" class="ov-btn">{{ __('terms.duty_card.cant') }}</button>
    </div>

    <div x-show="step === 'cant'" x-cloak class="mh-panel">
        <p x-ref="sorry" tabindex="-1" class="mh-panel-title">{{ __('terms.duty_card.sorry') }}</p>

        <ul class="mh-chips">
            @foreach (\App\Services\DutyRosterService::DECLINE_REASONS as $key)
                <li>
                    <button type="button" x-on:click="reason = reason === '{{ $key }}' ? '' : '{{ $key }}'" x-bind:aria-pressed="(reason === '{{ $key }}').toString()" aria-pressed="false" class="ov-btn mh-chip">{{ svg('heroicon-o-check', '', ['aria-hidden' => 'true']) }}{{ __('terms.duty_card.reason.'.$key) }}</button>
                </li>
            @endforeach
        </ul>

        <p class="ov-note">{{ __('terms.duty_card.told') }}</p>

        <div class="mh-actions">
            <button type="button" x-on:click="go('cover', 'cover')" class="ov-btn">{{ __('terms.duty_card.ask_cover') }}</button>
            <form method="POST" action="{{ route('duties.decline', $duty) }}" data-submit-guard>
                @csrf
                <input type="hidden" name="reason" x-bind:value="reason">
                <button type="submit" aria-label="{{ __('terms.duty_card.just_decline') }}: {{ $event->name }}" class="group ov-btn"><x-loading-label :loading-text="__('Saving…')">{{ __('terms.duty_card.just_decline') }}</x-loading-label></button>
            </form>
        </div>
        <button type="button" x-on:click="go('ask', 'cant')" class="ov-link mh-back">{{ __('terms.duty_card.back') }}</button>
    </div>

    <div x-show="step === 'cover'" x-cloak class="mh-panel">
        <p x-ref="cover" tabindex="-1" class="mh-panel-title">{{ __('terms.duty_card.cover_title', ['when' => $start->format('D g:i A'), 'role' => $duty->dutyRole->name]) }}</p>
        <x-cover-form :duty="$duty" :people="$coverPeople" />
        <button type="button" x-on:click="go('cant', 'sorry')" class="ov-link mh-back">{{ __('terms.duty_card.back') }}</button>
    </div>
</article>
