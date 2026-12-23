<x-guest-layout :title="__('security.setup.title')" :immersive="true">
    <h1 id="page-title" class="imm-login-h1">{{ __('security.setup.title') }}</h1>

    <div class="mt-6">
        @include('security.partials.steps', ['current' => 1])
    </div>

    <h2 class="imm-login-h2">{{ __('security.password.heading') }}</h2>
    <p class="imm-login-lead">{{ __('security.password.intro') }}</p>
    <p class="imm-login-lead font-semibold">{{ __('auth.why_own_password_forced') }}</p>

    <form method="POST" action="{{ route('security.setup.password') }}" class="imm-login-form" data-submit-guard>
        @csrf
        {{-- Hidden username so password managers know which account this password is for (no name: not submitted). --}}
        <input type="text" autocomplete="username" value="{{ $user->email }}" hidden readonly>

        <x-immersive.password-field
            id="current_password"
            name="current_password"
            :label="__('security.password.current')"
            :messages="$errors->get('current_password')"
            autocomplete="current-password" required autofocus
        />

        {{-- Strength hint while typing (Alpine). Visual only, never blocks the submit; the server rules decide. --}}
        @php($min = (int) config('ministry.password_min'))
        <div
            x-data="{
                pw: '',
                min: {{ $min }},
                get checks() { return [this.pw.length >= this.min, /[a-z]/.test(this.pw) && /[A-Z]/.test(this.pw), /[0-9]/.test(this.pw)]; },
                get met() { return this.checks.filter(Boolean).length; },
                get hint() {
                    if (this.pw === '') return '';
                    if (! this.checks[0]) return @js(__('terms.password_strength.min', ['min' => $min]));
                    if (! this.checks[1]) return @js(__('security.password.mixed'));
                    if (! this.checks[2]) return @js(__('terms.password_strength.number'));
                    return @js(__('terms.password_strength.good'));
                },
            }"
            x-on:input="if ($event.target.id === 'password') pw = $event.target.value"
        >
            <x-immersive.password-field
                id="password"
                name="password"
                :label="__('security.password.new')"
                describedby="password-hint password-strength-text"
                :messages="$errors->get('password')"
                autocomplete="new-password" required
            >
                <p id="password-hint" class="imm-login-hint">{{ __('security.password.rules', ['min' => $min]) }}</p>
                <div data-password-strength class="mt-2">
                    <span class="sr-only">{{ __('terms.password_strength.label') }}</span>
                    <div aria-hidden="true" class="grid grid-cols-3 gap-1.5">
                        @foreach ([1, 2, 3] as $step)
                            <span class="h-1.5 rounded-full bg-text/10 transition-colors duration-fast motion-reduce:transition-none" x-bind:class="met >= {{ $step }} && pw !== '' ? '!bg-primary' : ''"></span>
                        @endforeach
                    </div>
                    <p id="password-strength-text" class="mt-1.5 min-h-5 font-mono text-xs text-body" aria-live="polite" x-text="hint"></p>
                </div>
            </x-immersive.password-field>
        </div>

        <x-immersive.password-field
            id="password_confirmation"
            name="password_confirmation"
            :label="__('security.password.confirm')"
            :messages="$errors->get('password_confirmation')"
            autocomplete="new-password" required
        />

        {{-- Primary action sticks to the bottom on phones (inside the form so the keyboard never hides it). --}}
        <div data-sticky-save class="imm-login-sticky">
            @include('security.partials.logout')
            <button type="submit" class="imm-login-submit group">
                <x-loading-label :loading-text="__('security.setup.saving')">
                    <span class="imm-login-submit-label">{{ __('security.password.save') }}</span>
                </x-loading-label>
            </button>
        </div>
    </form>
</x-guest-layout>
