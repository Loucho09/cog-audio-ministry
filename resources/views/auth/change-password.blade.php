<x-guest-layout :title="__('Change your password')">
    <div class="mb-5 rounded-inner border border-border bg-background p-4 text-sm text-body">
        <p class="font-medium text-text">{{ __('auth.why_own_password_forced') }}</p>
        <p class="mt-1">{{ __('You are using a temporary password from your admin. You will not need it again after this.') }}</p>
    </div>

    <form method="POST" action="{{ route('password.change.store') }}" class="space-y-5" data-submit-guard>
        @csrf
        {{-- Hidden username so password managers know which account this password is for (no name: not submitted). --}}
        <input type="text" autocomplete="username" value="{{ auth()->user()->email }}" hidden readonly>

        <div>
            <x-input-label for="current_password" :value="__('Temporary password from your admin')" />
            <x-password-input id="current_password" name="current_password" autocomplete="current-password" required autofocus />
            <x-input-error :messages="$errors->get('current_password')" class="mt-2" />
        </div>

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
            <x-input-label for="password" :value="__('New password')" />
            <x-password-input id="password" name="password" required aria-describedby="password-hint password-strength-text" />
            <p id="password-hint" class="mt-1 text-sm text-body">{{ __('auth.rules', ['min' => $min]) }} {{ __('auth.rules_example') }}</p>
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
            <x-input-label for="password_confirmation" :value="__('Confirm new password')" />
            <x-password-input id="password_confirmation" name="password_confirmation" required />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        {{-- Save: sticks to the bottom of the screen on phone (sticky inside the form, so the keyboard never hides it). --}}
        <div data-sticky-save class="sticky bottom-0 z-10 -mx-6 flex flex-col-reverse items-stretch gap-3 border-t border-border bg-surface px-6 pb-[calc(0.75rem+env(safe-area-inset-bottom))] pt-3 sm:static sm:mx-0 sm:flex-row sm:items-center sm:justify-between sm:border-0 sm:p-0 sm:pt-2">
            <button type="submit" form="logout-form" class="group inline-flex min-h-11 items-center justify-center rounded-full px-3 text-sm text-text/70 underline hover:text-text focus:outline-none focus-visible:ring-2 focus-visible:ring-primary disabled:cursor-wait disabled:opacity-70">
                <x-loading-label :loading-text="__('Logging out…')">{{ __('Log out') }}</x-loading-label>
            </button>
            <x-button look="app" type="submit" class="w-full disabled:cursor-wait disabled:opacity-70 sm:w-auto">
                <x-loading-label :loading-text="__('Saving…')">{{ __('Save my password') }}</x-loading-label>
            </x-button>
        </div>
    </form>

    <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden" data-submit-guard>
        @csrf
    </form>
</x-guest-layout>
