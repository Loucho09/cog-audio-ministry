@php
    // The broker's throttle text (passwords.throttled) is shown as an alert above the form, like the login page.
    $emailErrors = collect($errors->get('email'));
    $throttleMessage = $emailErrors->first(fn ($message) => $message === __('passwords.throttled'));
    $emailFieldErrors = $emailErrors->reject(fn ($message) => $message === $throttleMessage)->values()->all();
    $sent = filled(session('status'));
@endphp

{{-- Immersive forgot password (same look as the login): the panel content. Wordmark, verse, background and top bar
     come from layouts/guest-immersive. Styles: the "Login page" block in resources/css/immersive.css. --}}
<x-guest-layout :title="__('Forgot password')" :description="__('Reset your COG Audio Ministry password by email.')" :immersive="true">
    <h1 id="page-title" class="imm-login-h1">{{ __('auth.forgot.heading') }}</h1>
    <p class="imm-login-lead">{{ __('auth.forgot.lead') }}</p>

    <!-- Success state: the link was sent (same answer for every email) -->
    @if ($sent)
        <div role="status" class="imm-login-alert">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
            </svg>
            <div>
                <h2 class="imm-login-alert-title">{{ __('auth.forgot.sent_heading') }}</h2>
                <p>{{ session('status') }}</p>
            </div>
        </div>
    @endif

    <!-- Throttle alert: shown above the form instead of under the email field -->
    @if ($throttleMessage)
        <div role="alert" class="imm-login-alert imm-login-alert-error">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
            </svg>
            <p>{{ $throttleMessage }}</p>
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="imm-login-form" data-submit-guard>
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

        <button type="submit" class="imm-login-submit group">
            <x-loading-label :loading-text="__('auth.forgot.sending')">
                <span class="imm-login-submit-label">
                    {{ $sent ? __('auth.forgot.send_again') : __('auth.forgot.send') }}
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
                </span>
            </x-loading-label>
        </button>
    </form>

    <p class="imm-login-foot">
        <a href="{{ route('login') }}"><span aria-hidden="true">&larr;</span> {{ __('auth.login.back') }}</a>
    </p>
</x-guest-layout>
