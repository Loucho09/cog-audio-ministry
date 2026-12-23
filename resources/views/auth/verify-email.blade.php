<x-guest-layout :title="__('Verify email')" :immersive="true">
    <h1 id="page-title" class="imm-login-h1">{{ __('Verify email') }}</h1>
    <p class="imm-login-lead">{{ __('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}</p>

    <div aria-live="polite">
        @if (session('status') == 'verification-link-sent')
            <div role="status" class="imm-login-alert">{{ __('A new verification link has been sent to the email address you provided during registration.') }}</div>
        @endif
    </div>

    <div class="mt-6 grid gap-2">
        <form method="POST" action="{{ route('verification.send') }}" data-submit-guard>
            @csrf

            <button type="submit" class="imm-login-submit group">
                <x-loading-label :loading-text="__('Sending…')">
                    <span class="imm-login-submit-label">{{ __('Resend Verification Email') }}</span>
                </x-loading-label>
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}" data-submit-guard>
            @csrf

            <button type="submit" class="imm-login-link group w-full justify-center disabled:cursor-wait disabled:opacity-70">
                <x-loading-label :loading-text="__('Logging out…')">{{ __('Log Out') }}</x-loading-label>
            </button>
        </form>
    </div>
</x-guest-layout>
