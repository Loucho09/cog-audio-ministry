{{-- Immersive password field (login, reset password): pill input, show/hide eye button (appears once typing starts),
     Caps Lock warning in a live region, and the field's errors. Styles: the "Login page" block in resources/css/immersive.css.
     messages: the field's validation errors. hint: optional helper text under the field. describedby: extra element ids
     (e.g. a note passed in the slot). Hint, errors and extra ids are linked with aria-describedby.
     Extra attributes (required, autofocus, x-model, ...) go on the <input>.
     motion: the password motion (login and set password; resources/js/immersive/password-motion.js): a line under the field that fills as
     you type. Log in: the dots curl into a spinning circle and a check; after a wrong password (failed) the red line sags
     and throws the dots off the page. Set password: ticks and the weak-save string. Off for reduced motion. --}}
@props([
    'id',
    'name',
    'label',
    'autocomplete' => 'new-password',
    'messages' => [],
    'describedby' => null,
    'hint' => null,
    'capsId' => null,
    'motion' => false,
    'failed' => false,
])

@php
    $capsId ??= $id.'-caps';
    $errorId = $id.'-error';
    $hintId = $id.'-hint';
    $describedBy = collect([filled($hint) ? $hintId : null, $describedby, $messages ? $errorId : null])->filter()->values()->all();
@endphp

<div x-data="{ show: false, filled: false, capsLock: false }">
    <label for="{{ $id }}" class="imm-login-label">{{ $label }}</label>
    <div class="imm-login-field" @if ($motion) data-pw-motion @if ($failed) data-pw-failed @endif @endif>
        <input
            id="{{ $id }}"
            type="password"
            name="{{ $name }}"
            autocomplete="{{ $autocomplete }}"
            class="imm-login-input imm-login-input-eye"
            x-bind:type="show ? 'text' : 'password'"
            x-init="filled = $el.value.length > 0"
            x-on:input="filled = $el.value.length > 0; if (!filled) { show = false; }"
            @if ($messages) aria-invalid="true" @endif
            @if ($describedBy) aria-describedby="{{ implode(' ', $describedBy) }}" @endif
            x-bind:aria-describedby="[capsLock ? '{{ $capsId }}' : '', ...@js($describedBy)].filter(Boolean).join(' ') || null"
            x-on:keydown="capsLock = $event.getModifierState('CapsLock')"
            x-on:keyup="capsLock = $event.getModifierState('CapsLock')"
            x-on:blur="capsLock = false"
            {{ $attributes }}
        >
        <button
            type="button"
            x-cloak
            class="imm-login-eye"
            x-bind:class="filled ? '' : 'imm-login-eye-off'"
            x-bind:disabled="!filled"
            x-bind:tabindex="filled ? 0 : -1"
            x-on:click="show = !show"
            x-bind:aria-label="show ? @js(__('Hide password')) : @js(__('Show password'))"
            x-bind:aria-pressed="show.toString()"
            aria-controls="{{ $id }}"
        >
            <svg x-show="!show" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
            </svg>
            <svg x-show="show" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
            </svg>
        </button>
        @if ($motion)
            <span class="imm-pw-line" aria-hidden="true"></span>
            <span class="imm-pw-dots" aria-hidden="true"></span>
        @endif
    </div>

    @if (filled($hint))
        <p id="{{ $hintId }}" class="imm-login-hint">{{ $hint }}</p>
    @endif

    <!-- Caps Lock warning: the live region stays in the DOM so screen readers announce changes -->
    <div aria-live="polite">
        <p id="{{ $capsId }}" x-show="capsLock" x-cloak class="imm-login-error">{{ __('auth.login.caps_lock') }}</p>
    </div>

    @if ($messages)
        <ul id="{{ $errorId }}" class="imm-login-error">
            @foreach ($messages as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    @endif

    {{-- Extra content under the field (e.g. the "passwords match" note). --}}
    {{ $slot }}
</div>
