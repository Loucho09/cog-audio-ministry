{{-- The "I can't" panel: optional reason chips, then "Ask someone to cover" (x-cover-form) or "Just decline" (posts decline with the
     reason). Back returns to the button that opened it. Used by x-duty-card and x-duty-row.
     Needs an Alpine parent with step ('ask' | 'cant' | 'cover'), reason, who, go(step, ref) and the opening button as x-ref="cant".
     Props: duty (event and dutyRole loaded), coverPeople (Collection<User> free teammates), idPrefix (when the same duty is on the page twice). --}}
@props(['duty', 'coverPeople', 'idPrefix' => 'cover-person'])

@php
    $event = $duty->event;
    $start = $event->starts_at->copy()->timezone(config('app.timezone'));
@endphp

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
    <x-cover-form :duty="$duty" :people="$coverPeople" :id-prefix="$idPrefix" />
    <button type="button" x-on:click="go('cant', 'sorry')" class="ov-link mh-back">{{ __('terms.duty_card.back') }}</button>
</div>
