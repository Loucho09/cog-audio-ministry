{{--
    Return form: an optional note, then three equal buttons, one tap each (Good / Missing a part / Damaged = report a problem).
    Good is the main button. Every button has its own icon and word, so the choice never depends on color.
    Uses from the parent view: $item, $conditions. Pass $heading to change the title.
--}}
@php
    $looks = ['ok' => 'ov-btn-main', 'missing_parts' => '', 'damaged' => 'ac-btn-danger'];
    $icons = ['ok' => 'heroicon-o-check', 'missing_parts' => 'heroicon-o-puzzle-piece', 'damaged' => 'heroicon-o-exclamation-triangle'];
    // On a gear item that someone else has, the reason above is the card's title.
    $under = isset($heading);
@endphp

<form method="POST" action="{{ route('equipment.return', $item) }}" x-data="{ busy: false, condition: '' }" @submit="setTimeout(() => busy = true, 0)" @pageshow.window="busy = false" class="ac-form">
    @csrf
    {{-- Disabled buttons are not sent, so the chosen condition travels in a hidden input set on click. --}}
    <input type="hidden" name="condition" x-bind:value="condition">
    <div>
        @if ($under)
            <h3 class="mh-panel-title">{{ $heading }}</h3>
        @else
            <h2 id="action-heading" class="ov-title">{{ __('terms.gear.how_is_it') }}</h2>
        @endif
        <p class="ov-note ac-hint">{{ __('terms.gear.tap_one') }}</p>
    </div>

    <div>
        <label for="note" class="mh-label">{{ __('terms.gear.note_label') }}</label>
        <textarea id="note" name="note" rows="2" maxlength="500" placeholder="{{ __('terms.gear.note_hint') }}" class="mh-field">{{ old('note') }}</textarea>
    </div>

    <div class="ac-conditions">
        @foreach (collect($conditions)->sortBy(fn ($c) => array_search($c->value, ['ok', 'missing_parts', 'damaged']))->values() as $condition)
            <button type="submit" name="condition" value="{{ $condition->value }}" @click="condition = '{{ $condition->value }}'" x-bind:disabled="busy" class="ov-btn {{ $looks[$condition->value] }}">{{ svg($icons[$condition->value], '', ['aria-hidden' => 'true']) }}{{ $condition->label() }}</button>
        @endforeach
    </div>
    <p x-show="busy" x-cloak role="status" class="ov-note">{{ __('terms.gear.saving') }}</p>
</form>
