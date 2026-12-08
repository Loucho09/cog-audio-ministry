@php
    // Laravel's LoginRequest sends the throttle text under the "email" key. Find it by matching the
    // auth.throttle translation (placeholders become \d+), so the message text source is unchanged.
    $emailErrors = collect($errors->get('email'));
    $throttleTemplate = __('auth.throttle', ['seconds' => '__S__', 'minutes' => '__M__']);
    $throttlePattern = '/^'.str_replace(['__S__', '__M__'], ['\d+', '\d+'], preg_quote($throttleTemplate, '/')).'$/u';
    $throttleMessage = $emailErrors->first(fn ($message) => preg_match($throttlePattern, $message));
    $retrySeconds = ($throttleMessage && preg_match('/\d+/', $throttleMessage, $matches)) ? (int) $matches[0] : 0;
    $emailFieldErrors = $emailErrors->reject(fn ($message) => $message === $throttleMessage)->values()->all();
    $passwordErrors = $errors->get('password');
@endphp

{{-- Immersive login (brain/Features/login-immersive.md): the panel content. Wordmark, verse, background and top bar
     come from layouts/guest-immersive. Styles: the "Login page" block in resources/css/immersive.css. --}}
<x-guest-layout :title="__('Log in')" :description="__('Log in to the COG Audio Ministry member area to see your duties and schedule.')" :immersive="true">
    <h1 id="page-title" class="imm-login-h1">{{ __('auth.login.heading') }}</h1>
    <p class="imm-login-lead">{{ __('auth.login.lead') }}</p>

    <!-- Session Status (success alert) -->
    @if (session('status'))
        <div role="status" class="imm-login-alert">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </svg>
            <span>{{ session('status') }}</span>
        </div>
    @endif

    <!-- Throttle alert: shown above the form instead of under the email field -->
    @if ($throttleMessage)
        <div
            role="alert"
            class="imm-login-alert imm-login-alert-error"
            x-data="{ remaining: {{ $retrySeconds }}, timer: null }"
            x-init="timer = setInterval(() => { if (remaining > 0) { remaining--; } if (remaining <= 0) { clearInterval(timer); } }, 1000)"
        >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
            </svg>
            <div>
                <p>{{ $throttleMessage }}</p>
                @if ($retrySeconds > 0)
                    <p class="imm-login-timer imm-mono" x-show="remaining > 0" x-cloak>
                        {{ __('auth.login.time_left') }} <span x-text="remaining">{{ $retrySeconds }}</span>s
                    </p>
                @endif
            </div>
        </div>
    @endif

    <form
        method="POST"
        action="{{ route('login') }}"
        class="imm-login-form"
        x-data="{ showPassword: false, hasPassword: false, capsLock: false }"
        data-submit-guard
    >
        @csrf

        <!-- Email Address -->
        <div>
            <label for="email" class="imm-login-label">{{ __('Email') }}</label>
            <input
                id="email" class="imm-login-input" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                @if ($emailFieldErrors) aria-invalid="true" aria-describedby="email-error" @endif
            >
            @if ($emailFieldErrors)
                <ul id="email-error" class="imm-login-error">
                    @foreach ($emailFieldErrors as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        <!-- Password -->
        <div>
            <label for="password" class="imm-login-label">{{ __('Password') }}</label>
            <div class="imm-login-field">
                <input
                    id="password"
                    type="password"
                    name="password"
                    required
                    autocomplete="current-password"
                    class="imm-login-input imm-login-input-eye"
                    x-bind:type="showPassword ? 'text' : 'password'"
                    x-init="hasPassword = $el.value.length > 0"
                    x-on:input="hasPassword = $el.value.length > 0; if (!hasPassword) { showPassword = false; }"
                    @if ($passwordErrors) aria-invalid="true" @endif
                    x-bind:aria-describedby="[capsLock ? 'caps-lock-warning' : '', {{ $passwordErrors ? 'true' : 'false' }} ? 'password-error' : ''].filter(Boolean).join(' ') || null"
                    x-on:keydown="capsLock = $event.getModifierState('CapsLock')"
                    x-on:keyup="capsLock = $event.getModifierState('CapsLock')"
                    x-on:blur="capsLock = false"
                >
                <button
                    type="button"
                    x-cloak
                    class="imm-login-eye"
                    x-bind:class="hasPassword ? '' : 'imm-login-eye-off'"
                    x-bind:disabled="!hasPassword"
                    x-bind:tabindex="hasPassword ? 0 : -1"
                    x-on:click="showPassword = !showPassword"
                    x-bind:aria-label="showPassword ? 'Hide password' : 'Show password'"
                    x-bind:aria-pressed="showPassword.toString()"
                >
                    <svg x-show="!showPassword" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                    </svg>
                    <svg x-show="showPassword" x-cloak viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                    </svg>
                </button>
            </div>

            <!-- Caps Lock warning: the live region stays in the DOM so screen readers announce changes -->
            <div aria-live="polite">
                <p id="caps-lock-warning" x-show="capsLock" x-cloak class="imm-login-error">{{ __('auth.login.caps_lock') }}</p>
            </div>
            @if ($passwordErrors)
                <ul id="password-error" class="imm-login-error">
                    @foreach ($passwordErrors as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        <!-- Remember me + forgot password -->
        <div class="imm-login-row">
            <label for="remember_me" class="imm-login-check">
                <input id="remember_me" type="checkbox" name="remember">
                <span>{{ __('Remember me') }}</span>
            </label>
            @if (Route::has('password.request'))
                <a class="imm-login-link" href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
            @endif
        </div>

        <button type="submit" class="imm-login-submit group">
            <x-loading-label :loading-text="__('Signing in…')">
                <span class="imm-login-submit-label">
                    {{ __('Log in') }}
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
                </span>
            </x-loading-label>
        </button>
    </form>

    <p class="imm-login-foot">
        {{ __('auth.login.not_member') }}
        <a href="{{ route('home') }}#join">{{ __('auth.login.apply') }}</a>
    </p>
</x-guest-layout>
