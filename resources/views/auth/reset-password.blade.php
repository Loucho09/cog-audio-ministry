@php
    // Same text the controller sends for a bad or expired token, so we can show a friendlier box instead.
    $expiredText = __('This link has expired or was replaced by a newer one. Please request a new link, or ask your admin.');
    $emailErrors = collect($errors->get('email'));
    $linkExpired = $emailErrors->contains($expiredText);
    $otherEmailErrors = $emailErrors->reject(fn ($message) => $message === $expiredText)->values()->all();
    $title = $isInvite ? __('Set your password') : __('auth.reset.heading');
@endphp

{{-- Immersive reset / set password (same look as the login): the panel content. Wordmark, verse, background and top bar
     come from layouts/guest-immersive. Styles: the "Login page" block in resources/css/immersive.css. --}}
<x-guest-layout :title="$title" :immersive="true">
    <h1 id="page-title" class="imm-login-h1">{{ $title }}</h1>
    <p class="imm-login-lead">
        @if ($isInvite)
            @if ($firstName)
                {{ __('Hi :name, your application was approved. Choose a password to finish setting up your member account.', ['name' => $firstName]) }}
            @else
                {{ __('Your application was approved. Choose a password to finish setting up your member account.') }}
            @endif
        @else
            {{ __('auth.reset.lead') }}
        @endif
        {{ __('auth.why_own_password') }}
    </p>

    @if ($linkExpired)
        <div role="alert" class="imm-login-alert imm-login-alert-error">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
            </svg>
            <div>
                <p>
                    @if ($isInvite)
                        {{ __('This link has expired or was already used. Ask your admin to send a new one, or use Forgot password.') }}
                    @else
                        {{ __('This link has expired or was already used.') }}
                    @endif
                </p>
                @if (Route::has('password.request'))
                    <a class="imm-login-link" href="{{ route('password.request') }}">
                        {{ $isInvite ? __('Forgot password') : __('Request a new reset link') }}
                    </a>
                @endif
            </div>
        </div>
    @endif

    <form method="POST" action="{{ route('password.store') }}" class="imm-login-form" data-submit-guard x-data="{
        pw: '',
        confirm: '',
        weakTip: '',
        min: @js((int) config('ministry.password_min')),
        get checks() { return [this.pw.length >= this.min, /\p{L}/u.test(this.pw), /\p{N}/u.test(this.pw)]; },
        get level() { return this.pw === '' ? 0 : Math.max(1, this.checks.filter(Boolean).length); },
        get tip() {
            if (this.pw === '') return '';
            const [long, letter, number] = this.checks;
            if (! long) return @js(__('terms.password_strength.min', ['min' => config('ministry.password_min')]));
            if (! letter) return @js(__('terms.password_strength.letter'));
            if (! number) return @js(__('terms.password_strength.number'));
            return @js(__('terms.password_strength.good'));
        },
        get word() { return [@js(__('auth.strength.weak')), @js(__('auth.strength.weak')), @js(__('auth.strength.medium')), @js(__('auth.strength.strong'))][this.level]; },
    }">
        @csrf

        <!-- Password Reset Token -->
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <!-- Email Address: comes from the link, so it is read-only (still submitted) -->
        <div>
            <label for="email" class="imm-login-label">{{ __('Email') }}</label>
            <input
                id="email" class="imm-login-input" type="email" name="email" value="{{ old('email', $request->email) }}" required readonly autocomplete="username"
                @if ($otherEmailErrors) aria-invalid="true" aria-describedby="email-note email-error" @else aria-describedby="email-note" @endif
            >
            <p id="email-note" class="imm-login-hint">{{ __('auth.reset.email_note') }}</p>
            @if ($otherEmailErrors)
                <ul id="email-error" class="imm-login-error">
                    @foreach ($otherEmailErrors as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        <!-- New password -->
        <x-immersive.password-field
            id="password"
            name="password"
            :label="$isInvite ? __('Password') : __('New password')"
            :hint="__('auth.rules', ['min' => config('ministry.password_min')]).' '.__('auth.rules_example')"
            :messages="$errors->get('password')"
            required
            autofocus
            x-model="pw"
            :motion="true"
            :failed="$errors->has('password')"
            x-bind:data-level="level"
            x-on:pw-weak="weakTip = tip"
            x-on:beforeinput="weakTip = ''"
        >
            {{-- Strength: the motion line under the field takes the colour of the level (immersive.css "Set password
                 strength"); a weak password on submit slides off it (password-motion.js) and its tip stays here. --}}
            <div class="imm-pw-strength" x-bind:data-level="level || (weakTip ? 1 : 0)">
                <p id="pw-strength-text" class="imm-pw-strength-text" aria-live="polite">
                    <template x-for="line in (level ? [word + ' · ' + tip] : (weakTip ? [weakTip] : []))" :key="line">
                        <span><b x-text="level ? word : @js(__('auth.strength.weak'))"></b> <span x-text="'· ' + (level ? tip : weakTip)"></span></span>
                    </template>
                </p>
            </div>
        </x-immersive.password-field>

        <!-- Confirm password -->
        <x-immersive.password-field
            id="password_confirmation"
            name="password_confirmation"
            :label="__('Confirm password')"
            describedby="match-hint"
            :messages="$errors->get('password_confirmation')"
            required
            x-model="confirm"
        >
            <p id="match-hint" aria-live="polite" class="imm-login-hint">
                <span x-show="confirm.length > 0 && pw === confirm" x-cloak>{{ __('Passwords match') }}</span>
                <span x-show="confirm.length > 0 && pw !== confirm" x-cloak class="imm-login-hint-bad">{{ __("Passwords don't match yet") }}</span>
            </p>
        </x-immersive.password-field>

        <button type="submit" class="imm-login-submit group">
            <x-loading-label :loading-text="__('auth.reset.saving')">
                <span class="imm-login-submit-label">
                    {{ $isInvite ? __('Save password and continue') : __('auth.reset.save') }}
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
                </span>
            </x-loading-label>
        </button>
    </form>

    <p class="imm-login-foot">
        <a href="{{ route('login') }}"><span aria-hidden="true">&larr;</span> {{ __('auth.login.back') }}</a>
    </p>
</x-guest-layout>
