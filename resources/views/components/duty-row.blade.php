{{-- One row of "My upcoming duties": ring, service and date, role, time, outline status and at most one button.
     Waiting for an answer: "Answer" goes to the card with Yes / I can't ($answerUrl). Accepted: "Ask someone to cover" opens the cover form
     under the row (Alpine, UI state only). Accepted automatically: "I can't" opens the same panel as the card (x-duty-cant). A live cover request shows its steps. $coverPeople = free teammates, null = cannot ask for cover.
     .mh-narrow = phone and tablet, .mh-wide = PC columns (resources/css/member-home.css). --}}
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
}" data-duty-row="{{ $duty->id }}" class="mh-duty-item">
    @include('partials.admin-home.ring', ['name' => 'heroicon-o-calendar'])
    <div class="ov-row-text">
        <p class="ov-row-title">{{ $event->name }}</p>
        <p class="ov-row-hint"><time datetime="{{ $event->starts_at->toIso8601String() }}">{{ $start->format('D, M j') }}<span class="mh-narrow"> · {{ $start->format('g:i A') }}</span></time></p>
        <p class="ov-row-hint mh-narrow">{{ $duty->dutyRole->name }} · {{ $event->branch->name }}</p>
        <x-event-kind-badge :event="$event" class="mt-1" />
    </div>
    <p class="mh-wide">{{ $duty->dutyRole->name }}<span class="ov-note mh-wide">{{ $event->branch->name }}</span></p>
    <p class="mh-wide">{{ $start->format('g:i A') }}</p>
    {{-- The status and its one button share a line on phones (wrapping when they don't fit); on tablet and PC the wrapper steps aside
         (display: contents) so both keep their own column. --}}
    <div class="mh-duty-acts">
    <x-duty-status-pill :status="$duty->status" :needs-reply="$answerUrl !== null" />

    @if ($answerUrl)
        <a href="{{ $answerUrl }}" aria-label="{{ __('terms.home.answer') }}: {{ $what }}" class="ov-btn ov-btn-main mh-ask">{{ __('terms.home.answer') }}</a>
    @elseif ($canDecline)
        <button type="button" x-ref="cant" x-on:click="step === 'ask' ? go('cant', 'sorry') : step = 'ask'" x-bind:aria-expanded="(step !== 'ask').toString()" aria-expanded="false" aria-label="{{ __('terms.duty_card.cant') }}: {{ $what }}" class="ov-btn mh-ask">{{ __('terms.duty_card.cant') }}</button>
    @elseif ($canAsk)
        <button type="button" x-on:click="open = !open" x-bind:aria-expanded="open.toString()" aria-expanded="false" aria-controls="cover-{{ $duty->id }}" aria-label="{{ __('terms.duty_card.ask_cover') }}: {{ $what }}" class="ov-btn mh-ask">{{ __('terms.duty_card.ask_cover') }}</button>
    @endif
    </div>

    @if ($canDecline && ! $answerUrl)
        <x-duty-cant :duty="$duty" :cover-people="$coverPeople" id-prefix="cover-person-row" />
    @elseif ($canAsk && ! $answerUrl && ! $canDecline)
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
