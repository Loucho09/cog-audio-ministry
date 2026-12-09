<x-guest-layout :title="__('security.setup.title')">
    @include('security.partials.steps', ['current' => 2])

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <h2 class="t-h2 text-text">{{ __('security.recovery.heading') }}</h2>
    <p class="mt-2 text-sm text-body">{{ __('security.recovery.intro') }}</p>
    @if ($user->isAdminRole())
        <p class="mt-2 text-sm text-body">{{ __('security.recovery.admin_note') }}</p>
    @endif

    <form method="POST" action="{{ route('security.setup.recovery') }}" class="mt-6 space-y-5" data-submit-guard>
        @csrf
        <div>
            <x-input-label for="recovery_email" :value="__('security.recovery.label')" />
            <x-text-input id="recovery_email" name="recovery_email" type="email" inputmode="email" autocomplete="email"
                :value="old('recovery_email', $user->pending_recovery_email)" required autofocus maxlength="255" aria-describedby="recovery-hint" />
            <p id="recovery-hint" class="mt-1 text-sm text-body">{{ __('security.recovery.hint') }}</p>
            <x-input-error :messages="$errors->get('recovery_email')" class="mt-2" aria-live="polite" />
        </div>

        @if ($needsPassword)
            <div>
                <x-input-label for="current_password" :value="__('security.recovery.current_password')" />
                <x-text-input id="current_password" name="current_password" type="password" autocomplete="current-password" required aria-describedby="current-password-hint" />
                <p id="current-password-hint" class="mt-1 text-sm text-body">{{ __('security.recovery.current_password_hint') }}</p>
                <x-input-error :messages="$errors->get('current_password')" class="mt-2" aria-live="polite" />
            </div>
        @endif

        <div data-sticky-save class="sticky bottom-0 z-10 -mx-6 flex flex-col-reverse items-stretch gap-3 border-t border-border bg-surface px-6 pb-[calc(0.75rem+env(safe-area-inset-bottom))] pt-3 sm:static sm:mx-0 sm:flex-row sm:items-center sm:justify-between sm:border-0 sm:p-0 sm:pt-2">
            @include('security.partials.logout')
            <x-button look="app" type="submit" class="w-full disabled:cursor-wait disabled:opacity-70 sm:w-auto">
                <x-loading-label :loading-text="__('security.setup.sending')">{{ __('security.recovery.send') }}</x-loading-label>
            </x-button>
        </div>
    </form>

    @if ($canSkip)
        <form method="POST" action="{{ route('security.setup.skip') }}" class="mt-4 text-center" data-submit-guard>
            @csrf
            <button type="submit" class="inline-flex min-h-11 items-center justify-center rounded-full px-3 text-sm text-text/70 underline hover:text-text focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                {{ __('security.recovery.skip') }}
            </button>
        </form>
    @endif
</x-guest-layout>
