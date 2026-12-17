{{-- Racket string password field (resources/js/immersive/racket-field.js; brain/Features/racket-string-login.md).
     Goes inside a card with x-data="racketField(...)" (position: relative). Draws the string, the dots, the success
     ring and check over the whole card, plus the full-screen reveal. The hint line is aria-live. Without JavaScript it
     is a normal password input. Extra attributes (required, autofocus, ...) go on the <input>. --}}
@props([
    'id',
    'name',
    'label',
    'autocomplete' => 'new-password',
    'messages' => [],
    'capsId' => null,
    'hint' => '',
])

@php
    $capsId ??= $id.'-caps';
    $errorId = $id.'-error';
    $hintId = $id.'-hint';
    $describedBy = collect([$hintId, $messages ? $errorId : null])->filter()->implode(' ');
@endphp

<svg class="rk-svg" x-ref="svg" aria-hidden="true" focusable="false">
    <path class="rk-string" x-ref="string" x-bind:class="stringClass()" pathLength="1" d="" />
    <circle class="rk-ring" x-ref="ring" r="60" pathLength="1" />
    <path class="rk-check" x-ref="check" d="M-25,1 L-8,18 L26,-17" pathLength="1" />
    <g x-ref="dots"></g>
</svg>
<div class="rk-reveal" x-ref="reveal" hidden aria-hidden="true"></div>

<div>
    <label for="{{ $id }}" class="imm-login-label rk-fade">{{ $label }}</label>
    <div class="imm-login-field">
        <input
            id="{{ $id }}"
            type="password"
            name="{{ $name }}"
            autocomplete="{{ $autocomplete }}"
            x-ref="pw"
            class="imm-login-input imm-login-input-eye rk-input"
            x-bind:class="show && 'rk-visible'"
            x-bind:type="show ? 'text' : 'password'"
            x-on:input="sync(); if (password === '') show = false"
            x-on:keydown="capsLock = $event.getModifierState('CapsLock')"
            x-on:keyup="capsLock = $event.getModifierState('CapsLock')"
            x-on:blur="capsLock = false"
            aria-describedby="{{ $describedBy }}"
            x-bind:aria-describedby="[capsLock ? '{{ $capsId }}' : '', @js($describedBy)].filter(Boolean).join(' ')"
            @if ($messages) aria-invalid="true" @endif
            {{ $attributes }}
        >
        <button
            type="button"
            x-cloak
            class="imm-login-eye rk-fade"
            x-bind:class="password === '' ? 'imm-login-eye-off' : ''"
            x-bind:disabled="password === ''"
            x-bind:tabindex="password === '' ? -1 : 0"
            x-on:click="show = !show; $nextTick(() => $refs.pw.focus())"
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
    </div>

    <p id="{{ $hintId }}" class="rk-hint rk-fade" x-bind:class="tone && 'is-' + tone" aria-live="polite" x-text="hint">{{ $hint }}</p>

    <div aria-live="polite">
        <p id="{{ $capsId }}" x-show="capsLock" x-cloak class="imm-login-error">{{ __('auth.login.caps_lock') }}</p>
    </div>

    @if ($messages)
        <ul id="{{ $errorId }}" class="imm-login-error rk-fade">
            @foreach ($messages as $message)
                <li>{{ $message }}</li>
            @endforeach
        </ul>
    @endif
</div>
