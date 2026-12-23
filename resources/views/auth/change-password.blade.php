<x-guest-layout :title="__('Change your password')" :immersive="true">
    <h1 id="page-title" class="imm-login-h1">{{ __('Change your password') }}</h1>
    <div class="imm-login-alert">
        <div>
            <p>{{ __('auth.why_own_password_forced') }}</p>
            <p class="mt-1">{{ __('You are using a temporary password from your admin. You will not need it again after this.') }}</p>
        </div>
    </div>

    <form method="POST" action="{{ route('password.change.store') }}" class="imm-login-form" data-submit-guard>
        @csrf
        {{-- Hidden username so password managers know which account this password is for (no name: not submitted). --}}
        <input type="text" autocomplete="username" value="{{ auth()->user()->email }}" hidden readonly>

        <x-immersive.password-field
            id="current_password"
            name="current_password"
            :label="__('Temporary password from your admin')"
            :messages="$errors->get('current_password')"
            autocomplete="current-password" required autofocus
        />

        {{-- Strength hint: plain words while typing (Alpine). Visual only, never blocks the submit; the server rules decide. --}}
        @php($min = (int) config('ministry.password_min'))
        <div
            x-data="{
                pw: '',
                min: {{ $min }},
                get checks() { return [this.pw.length >= this.min, /[A-Za-z]/.test(this.pw), /[0-9]/.test(this.pw)]; },
                get met() { return this.checks.filter(Boolean).length; },
                get hint() {
                    if (this.pw === '') return '';
                    if (! this.checks[0]) return @js(__('terms.password_strength.min', ['min' => $min]));
                    if (! this.checks[1]) return @js(__('terms.password_strength.letter'));
                    if (! this.checks[2]) return @js(__('terms.password_strength.number'));
                    return @js(__('terms.password_strength.good'));
                },
            }"
            x-on:input="if ($event.target.id === 'password') pw = $event.target.value"
        >
            <x-immersive.password-field
                id="password"
                name="password"
                :label="__('New password')"
                describedby="password-hint password-strength-text"
                :messages="$errors->get('password')"
                required
            >
            <p id="password-hint" class="imm-login-hint">{{ __('auth.rules', ['min' => $min]) }} {{ __('auth.rules_example') }}</p>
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
            :label="__('Confirm new password')"
            :messages="$errors->get('password_confirmation')"
            required
        />

        {{-- Save: sticks to the bottom of the screen on phone (sticky inside the form, so the keyboard never hides it). --}}
        <div data-sticky-save class="imm-login-sticky">
            <button type="submit" form="logout-form" class="imm-login-link group justify-center disabled:cursor-wait disabled:opacity-70">
                <x-loading-label :loading-text="__('Logging out…')">{{ __('Log out') }}</x-loading-label>
            </button>
            <button type="submit" class="imm-login-submit group">
                <x-loading-label :loading-text="__('Saving…')">
                    <span class="imm-login-submit-label">{{ __('Save my password') }}</span>
                </x-loading-label>
            </button>
        </div>
    </form>

    <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden" data-submit-guard>
        @csrf
    </form>
</x-guest-layout>
