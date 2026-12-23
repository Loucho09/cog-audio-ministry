<x-guest-layout :title="__('security.setup.title')" :immersive="true">
    <h1 id="page-title" class="imm-login-h1">{{ __('security.setup.title') }}</h1>

    <div class="mt-6">
        @include('security.partials.steps', ['current' => 2])
    </div>

    <h2 class="imm-login-h2">{{ __('security.recovery.inbox_heading') }}</h2>
    <p class="imm-login-lead break-words">
        {{ __('security.recovery.inbox_intro', ['email' => $user->pending_recovery_email, 'minutes' => \App\Services\AccountSecurity::LINK_MINUTES]) }}
    </p>
    <p class="imm-login-lead">{{ __('security.recovery.inbox_spam') }}</p>

    <div class="mt-4" aria-live="polite">
        @if (session('status'))
            <div role="status" class="imm-login-alert">{{ session('status') }}</div>
        @endif
        @if ($errors->has('resend'))
            <ul class="imm-login-error">
                @foreach ($errors->get('resend') as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        @endif
    </div>

    {{-- Resend: disabled with a countdown while the 1-per-minute limit is active (server enforces it too). --}}
    <form method="POST" action="{{ route('security.setup.resend') }}" class="mt-6" data-submit-guard
        x-data="{ wait: {{ (int) $waitSeconds }} }"
        x-init="if (wait > 0) { const t = setInterval(() => { wait--; if (wait <= 0) clearInterval(t); }, 1000) }">
        @csrf
        <button type="submit" class="imm-login-submit imm-login-submit-wait group" x-bind:disabled="wait > 0">
            <x-loading-label :loading-text="__('security.setup.sending')">
                <span class="imm-login-submit-label">{{ __('security.recovery.resend') }}</span>
            </x-loading-label>
        </button>
        <p class="imm-login-hint" x-show="wait > 0" x-cloak>
            <span x-text="@js(__('security.recovery.resend_wait', ['seconds' => '__S__'])).replace('__S__', wait)"></span>
        </p>
    </form>

    <div class="mt-6 flex flex-col items-stretch gap-2 border-t border-[color:var(--im-line)] pt-4 sm:flex-row sm:items-center sm:justify-between">
        <a href="{{ route('security.setup', ['change' => 1]) }}" class="imm-login-link justify-center">
            {{ __('security.recovery.different') }}
        </a>
        @if ($canSkip)
            <form method="POST" action="{{ route('security.setup.skip') }}" data-submit-guard>
                @csrf
                <button type="submit" class="imm-login-link w-full justify-center">
                    {{ __('security.recovery.skip') }}
                </button>
            </form>
        @endif
        @include('security.partials.logout')
    </div>
</x-guest-layout>
