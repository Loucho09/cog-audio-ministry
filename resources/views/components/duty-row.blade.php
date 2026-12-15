{{-- One duty card of "My upcoming duties": date block, service, time and branch, small tags (role, status) and its buttons.
     Waiting for an answer ($answerUrl set): role and "Reply needed" tags, then "Can't make it" and "Accept" side by side (the same forms
     as x-duty-card). Answered: the status on the right. Accepted: "Ask someone to cover" opens the cover form
     under the row (Alpine, UI state only). Accepted automatically: "I can't" opens the same panel as the card (x-duty-cant). A live cover request shows its steps. $coverPeople = free teammates, null = cannot ask for cover.
     Look: .mh-duty-item in resources/css/member-home.css. --}}
@props(['duty', 'coverPeople' => null, 'answerUrl' => null])

@php
    $event = $duty->event;
    $start = $event->starts_at->copy()->timezone(config('app.timezone'));
    $canDecline = $duty->isAutoAccepted() && ! $event->hasStarted() && $coverPeople !== null;
    $canAsk = $duty->status === \App\Enums\DutyStatus::Accepted && ! $event->hasStarted() && $coverPeople !== null;
    $swap = $duty->status === \App\Enums\DutyStatus::SwapRequested ? $duty->swaps->sortByDesc('id')->first() : null;
    $what = $event->name.', '.$start->format('D, M j');
@endphp

<div x-data="{
    open: false, step: 'ask', who: 'everyone', reason: '',
    go(step, focus) { this.step = step; this.$nextTick(() => this.$refs[focus].focus()) },
}" data-duty-row="{{ $duty->id }}" @class(['mh-duty-item', 'mh-duty-reply' => $answerUrl])>
    <time datetime="{{ $event->starts_at->toIso8601String() }}" class="mh-dateblock" aria-hidden="true"><span>{{ $start->format('M') }}</span><b>{{ $start->format('j') }}</b><span>{{ $start->format('D') }}</span></time>
    <div class="ov-row-text">
        <p class="ov-row-title">{{ $event->name }}</p>
        <p class="ov-row-hint"><span class="sr-only">{{ $start->format('D, M j') }} · </span>{{ $start->format('g:i A') }} · {{ $event->branch->name }}</p>
        @if ($answerUrl)
            <p class="mh-tags">
                <span class="mh-tag">{{ $duty->dutyRole->name }}</span>
                <span class="mh-tag mh-tag-warn" data-duty-status="{{ $duty->status->value }}">{{ __('terms.home.reply_needed') }}</span>
                <x-event-kind-badge :event="$event" />
            </p>
        @else
            <p class="sr-only">{{ $duty->dutyRole->name }}</p>
            <x-event-kind-badge :event="$event" class="mt-1" />
        @endif
    </div>
    @unless ($answerUrl)
        <x-duty-status-pill :status="$duty->status" class="mh-duty-pill" />
    @endunless

    @if ($answerUrl)
        {{-- Same as x-duty-card: Yes posts accept; I can't opens x-duty-cant under the card. --}}
        <div x-show="step === 'ask'" class="mh-duty-acts mh-two">
            <button type="button" x-ref="cant" x-on:click="go('cant', 'sorry')" x-bind:aria-expanded="(step !== 'ask').toString()" aria-expanded="false" aria-label="{{ __('terms.duty_card.cant_make_it') }}: {{ $what }}" class="ov-btn">{{ __('terms.duty_card.cant_make_it') }}</button>
            <form method="POST" action="{{ route('duties.accept', $duty) }}" data-submit-guard>
                @csrf
                <button type="submit" aria-label="{{ __('terms.duty_card.accept') }}: {{ $what }}" class="group ov-btn ov-btn-main"><x-loading-label :loading-text="__('Saving…')">{{ __('terms.duty_card.accept') }}</x-loading-label></button>
            </form>
        </div>
        <x-duty-cant :duty="$duty" :cover-people="$coverPeople ?? collect()" id-prefix="cover-person-row" />
    @elseif ($canDecline)
        <div class="mh-duty-acts">
            <button type="button" x-ref="cant" x-on:click="step === 'ask' ? go('cant', 'sorry') : step = 'ask'" x-bind:aria-expanded="(step !== 'ask').toString()" aria-expanded="false" aria-label="{{ __('terms.duty_card.cant') }}: {{ $what }}" class="ov-btn mh-ask">{{ __('terms.duty_card.cant') }}</button>
        </div>
        <x-duty-cant :duty="$duty" :cover-people="$coverPeople" id-prefix="cover-person-row" />
    @elseif ($canAsk)
        <div class="mh-duty-acts">
            <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open.toString()" aria-expanded="false" aria-controls="cover-{{ $duty->id }}" aria-label="{{ __('terms.duty_card.ask_cover') }}: {{ $what }}" class="ov-btn mh-ask">{{ __('terms.duty_card.ask_cover') }}</button>
        </div>
        <div id="cover-{{ $duty->id }}" x-show="open" x-cloak class="mh-panel">
            <p class="mh-panel-title">{{ __('terms.duty_card.cover_title', ['when' => $start->format('D g:i A'), 'role' => $duty->dutyRole->name]) }}</p>
            <x-cover-form :duty="$duty" :people="$coverPeople" />
        </div>
    @endif

    @if ($swap)
        <x-cover-tracker :swap="$swap" class="mh-panel" />
    @elseif ($duty->status === \App\Enums\DutyStatus::SwapRequested)
        <p class="ov-note mh-panel">{{ __("No one could cover in time. You're still on this duty.") }}</p>
    @endif
</div>
