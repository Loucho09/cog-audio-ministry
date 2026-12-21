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

{{-- Racket string login (brain/Features/racket-string-login.md): one card, centred on a blurred photo of the app
     (layouts/guest-immersive, racket). The password field and its animations: components/immersive/racket-password and
     resources/js/immersive/racket-field.js. Styles: the "Racket string" block in resources/css/immersive.css. --}}
<x-guest-layout :title="__('Log in')" :description="__('Log in to the COG Audio Ministry member area to see your duties and schedule.')" :immersive="true" :racket="true">
    <div
        class="rk-card"
        data-racket
        x-ignore
        x-data="racketField({ mode: 'login', text: @js(['done' => __('auth.racket.welcome'), 'failed' => __('auth.failed')]) })"
    >
        <header class="rk-head rk-fade">
            <span class="rk-tile"><x-site.logo /></span>
            <div>
                <h1 id="page-title" class="rk-title">{{ __('auth.racket.login_title', ['name' => config('ministry.name')]) }}</h1>
                <p class="rk-sub">{{ __('auth.login.lead') }}</p>
            </div>
        </header>

        <!-- Session Status (success alert) -->
        @if (session('status'))
            <div role="status" class="imm-login-alert rk-fade">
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
                class="imm-login-alert imm-login-alert-error rk-fade"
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

        <form method="POST" action="{{ route('login') }}" class="rk-form" data-submit-guard x-on:submit="submit($event)">
            @csrf

            <!-- Email Address -->
            <div class="rk-fade">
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

            <!-- Password: the racket string (failed logins show their reason in the hint line) -->
            <x-immersive.racket-password
                id="password"
                name="password"
                :label="__('Password')"
                autocomplete="current-password"
                caps-id="caps-lock-warning"
                :messages="$passwordErrors"
                required
            />

            <!-- Remember me + forgot password. Ticked by default (owner, 2026-12-13): people stay signed in, in the app too,
                 until they log out. Someone on a shared computer can untick it. After a failed try it keeps their choice. -->
            <div class="imm-login-row rk-fade">
                <label for="remember_me" class="imm-login-check">
                    <input id="remember_me" type="checkbox" name="remember" @checked(session()->hasOldInput() ? old('remember') : true)>
                    <span>{{ __('Remember me') }}</span>
                </label>
                @if (Route::has('password.request'))
                    <a class="imm-login-link" href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
                @endif
            </div>

            <button type="submit" class="rk-submit group">
                <span x-show="state !== 'done'">
                    <x-loading-label :loading-text="__('Signing in…')">{{ __('Log in') }}</x-loading-label>
                </span>
                <span x-show="state === 'done'" x-cloak>{{ __('auth.racket.welcome') }}</span>
            </button>
        </form>

        <p class="rk-foot rk-fade">
            {{ __('auth.login.not_member') }}
            <a href="{{ route('join.create') }}">{{ __('auth.login.apply') }}</a>
            {{-- Hidden inside the Android and iPhone apps (partials/app-shell-detect). --}}
            <span class="imm-login-app" data-app-hide><a href="{{ route('app.get') }}">{{ __('auth.login.get_app') }}</a></span>
        </p>
    </div>

    {{-- Inside the app only, after "Always" was ticked on the link choice (partials/app-link-choice): undo it. --}}
    <p class="imm-app-choice-reset" data-app-choice-reset hidden>
        <button type="button">{{ __('auth.app_choice.reset') }}</button>
        <span role="status"></span>
    </p>
    <script>
    (function () {
        var p = document.querySelector('[data-app-choice-reset]');
        var saved = null;
        try { saved = localStorage.getItem('cog-link-choice'); } catch (e) {}
        if (!p || !saved || !document.documentElement.classList.contains('in-app')) { return; }
        p.hidden = false;
        p.querySelector('button').addEventListener('click', function () {
            try { localStorage.removeItem('cog-link-choice'); } catch (e) {}
            this.hidden = true;
            p.querySelector('[role=status]').textContent = @js(__('auth.app_choice.reset_done'));
        });
    })();
    </script>
</x-guest-layout>
