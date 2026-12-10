{{-- One form box on an account page: label, white pill box, hint, error. Errors and hints are tied to the box for screen readers.
     type="password" adds the show / hide eye. Extra attributes (autocomplete, required, maxlength) go to the box.
     Look: .mh-label, .mh-field, .mh-error in resources/css/member-home.css. --}}
@props(['id', 'name', 'label', 'type' => 'text', 'value' => null, 'hint' => null, 'messages' => []])

@php
    $describedBy = implode(' ', array_filter([filled($hint) ? $id.'-hint' : null, $messages ? $id.'-error' : null])) ?: null;
    $box = $attributes->class('mh-field')->merge(['aria-describedby' => $describedBy, 'aria-invalid' => $messages ? 'true' : null]);
@endphp
<div class="ac-field">
    <label for="{{ $id }}" class="mh-label">{{ $label }}</label>
    @if ($type === 'password')
        <x-password-input :id="$id" :name="$name" :attributes="$box" />
    @else
        <x-text-input :id="$id" :name="$name" :type="$type" :value="$value" :attributes="$box" />
    @endif
    @if (filled($hint))
        <p id="{{ $id }}-hint" class="ov-note ac-hint">{{ $hint }}</p>
    @endif
    @if ($messages)
        <div id="{{ $id }}-error" role="alert" class="mh-error">
            @foreach ((array) $messages as $message)
                <p>{{ $message }}</p>
            @endforeach
        </div>
    @endif
</div>
