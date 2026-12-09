<x-guest-layout :title="__('security.setup.title')">
    @include('security.partials.steps', ['current' => 2])

    <h2 class="t-h2 text-text">{{ __('security.recovery.inbox_heading') }}</h2>
    <p class="mt-2 text-sm text-body">
        {{ __('security.recovery.inbox_intro', ['email' => $user->pending_recovery_email, 'minutes' => \App\Services\AccountSecurity::LINK_MINUTES]) }}
    </p>
    <p class="mt-2 text-sm text-body">{{ __('security.recovery.inbox_spam') }}</p>

    <div class="mt-4" aria-live="polite">
        <x-auth-session-status :status="session('status')" />
        <x-input-error :messages="$errors->get('resend')" />
    </div>

    {{-- Resend: disabled with a countdown while the 1-per-minute limit is active (server enforces it too). --}}
    <form method="POST" action="{{ route('security.setup.resend') }}" class="mt-6" data-submit-guard
        x-data="{ wait: {{ (int) $waitSeconds }} }"
        x-init="if (wait > 0) { const t = setInterval(() => { wait--; if (wait <= 0) clearInterval(t); }, 1000) }">
        @csrf
        <x-button look="app" type="submit" class="w-full disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto" x-bind:disabled="wait > 0">
            <x-loading-label :loading-text="__('security.setup.sending')">{{ __('security.recovery.resend') }}</x-loading-label>
        </x-button>
        <p class="t-label mt-2 text-body" x-show="wait > 0" x-cloak>
            <span x-text="@js(__('security.recovery.resend_wait', ['seconds' => '__S__'])).replace('__S__', wait)"></span>
        </p>
    </form>

    <div class="mt-6 flex flex-col items-stretch gap-2 border-t border-border pt-4 sm:flex-row sm:items-center sm:justify-between">
        <a href="{{ route('security.setup', ['change' => 1]) }}" class="inline-flex min-h-11 items-center justify-center rounded-full px-3 text-sm text-text/70 underline hover:text-text focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
            {{ __('security.recovery.different') }}
        </a>
        @if ($canSkip)
            <form method="POST" action="{{ route('security.setup.skip') }}" data-submit-guard>
                @csrf
                <button type="submit" class="inline-flex min-h-11 w-full items-center justify-center rounded-full px-3 text-sm text-text/70 underline hover:text-text focus:outline-none focus-visible:ring-2 focus-visible:ring-primary">
                    {{ __('security.recovery.skip') }}
                </button>
            </form>
        @endif
        @include('security.partials.logout')
    </div>
</x-guest-layout>
