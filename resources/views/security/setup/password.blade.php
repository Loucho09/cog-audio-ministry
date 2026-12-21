<x-guest-layout :title="__('security.setup.title')">
    @include('security.partials.steps', ['current' => 1])

    <h2 class="t-h2 text-text">{{ __('security.password.heading') }}</h2>
    <p class="mt-2 text-sm text-body">{{ __('security.password.intro') }}</p>
    <p class="mt-1 text-sm font-medium text-text">{{ __('auth.why_own_password_forced') }}</p>

    <form method="POST" action="{{ route('security.setup.password') }}" class="mt-6 space-y-5" data-submit-guard>
        @csrf
        {{-- Hidden username so password managers know which account this password is for (no name: not submitted). --}}
        <input type="text" autocomplete="username" value="{{ $user->email }}" hidden readonly>

        <div>
            <x-input-label for="current_password" :value="__('security.password.current')" />
            <x-password-input id="current_password" name="current_password" autocomplete="current-password" required autofocus />
            <x-input-error :messages="$errors->get('current_password')" class="mt-2" />
        </div>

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
            <x-input-label for="password" :value="__('security.password.new')" />
            <x-password-input id="password" name="password" autocomplete="new-password" required aria-describedby="password-hint password-strength-text" />
            <p id="password-hint" class="mt-1 text-sm text-body">{{ __('security.password.rules', ['min' => $min]) }}</p>
            <div data-password-strength class="mt-2">
                <span class="sr-only">{{ __('terms.password_strength.label') }}</span>
                <div aria-hidden="true" class="grid grid-cols-3 gap-1.5">
                    @foreach ([1, 2, 3] as $step)
                        <span class="h-1.5 rounded-full bg-text/10 transition-colors duration-fast motion-reduce:transition-none" x-bind:class="met >= {{ $step }} && pw !== '' ? '!bg-primary' : ''"></span>
                    @endforeach
                </div>
                <p id="password-strength-text" class="mt-1.5 min-h-5 font-mono text-xs text-body" aria-live="polite" x-text="hint"></p>
            </div>
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" :value="__('security.password.confirm')" />
            <x-password-input id="password_confirmation" name="password_confirmation" autocomplete="new-password" required />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        {{-- Primary action sticks to the bottom on phones (inside the form so the keyboard never hides it). --}}
        <div data-sticky-save class="sticky bottom-0 z-10 -mx-6 flex flex-col-reverse items-stretch gap-3 border-t border-border bg-surface px-6 pb-[calc(0.75rem+env(safe-area-inset-bottom))] pt-3 sm:static sm:mx-0 sm:flex-row sm:items-center sm:justify-between sm:border-0 sm:p-0 sm:pt-2">
            @include('security.partials.logout')
            <x-button look="app" type="submit" class="w-full disabled:cursor-wait disabled:opacity-70 sm:w-auto">
                <x-loading-label :loading-text="__('security.setup.saving')">{{ __('security.password.save') }}</x-loading-label>
            </x-button>
        </div>
    </form>
</x-guest-layout>
