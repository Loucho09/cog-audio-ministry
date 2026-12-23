<x-guest-layout :title="__('security.setup.title')" :immersive="true">
    <h1 id="page-title" class="imm-login-h1">{{ __('security.setup.title') }}</h1>

    <div class="mt-6">
        @include('security.partials.steps', ['current' => 2])
    </div>

    @if (session('status'))
        <div role="status" class="imm-login-alert mb-5">{{ session('status') }}</div>
    @endif

    <h2 class="imm-login-h2">{{ __('security.recovery.heading') }}</h2>
    <p class="imm-login-lead">{{ __('security.recovery.intro') }}</p>
    @if ($user->isAdminRole())
        <p class="imm-login-lead">{{ __('security.recovery.admin_note') }}</p>
    @endif

    <form method="POST" action="{{ route('security.setup.recovery') }}" class="imm-login-form" data-submit-guard>
        @csrf
        <div>
            <label for="recovery_email" class="imm-login-label">{{ __('security.recovery.label') }}</label>
            <input
                id="recovery_email" class="imm-login-input" name="recovery_email" type="email" inputmode="email" autocomplete="email"
                value="{{ old('recovery_email', $user->pending_recovery_email) }}" required autofocus maxlength="255"
                @error('recovery_email') aria-invalid="true" aria-describedby="recovery-hint recovery_email-error" @else aria-describedby="recovery-hint" @enderror
            >
            <p id="recovery-hint" class="imm-login-hint">{{ __('security.recovery.hint') }}</p>
            @if ($errors->has('recovery_email'))
                <ul id="recovery_email-error" class="imm-login-error" aria-live="polite">
                    @foreach ($errors->get('recovery_email') as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            @endif
        </div>

        @if ($needsPassword)
            <div>
                <label for="current_password" class="imm-login-label">{{ __('security.recovery.current_password') }}</label>
                <input
                    id="current_password" class="imm-login-input" name="current_password" type="password" autocomplete="current-password" required
                    @error('current_password') aria-invalid="true" aria-describedby="current-password-hint current_password-error" @else aria-describedby="current-password-hint" @enderror
                >
                <p id="current-password-hint" class="imm-login-hint">{{ __('security.recovery.current_password_hint') }}</p>
                @if ($errors->has('current_password'))
                    <ul id="current_password-error" class="imm-login-error" aria-live="polite">
                        @foreach ($errors->get('current_password') as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endif

        <div data-sticky-save class="imm-login-actions">
            @include('security.partials.logout')
            <button type="submit" class="imm-login-submit group">
                <x-loading-label :loading-text="__('security.setup.sending')">
                    <span class="imm-login-submit-label">{{ __('security.recovery.send') }}</span>
                </x-loading-label>
            </button>
        </div>
    </form>

    @if ($canSkip)
        <form method="POST" action="{{ route('security.setup.skip') }}" class="mt-4 text-center" data-submit-guard>
            @csrf
            <button type="submit" class="imm-login-link justify-center">
                {{ __('security.recovery.skip') }}
            </button>
        </form>
    @endif
</x-guest-layout>
