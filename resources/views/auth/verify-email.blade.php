<x-guest-layout :title="__('Verify email')">
    {{-- V14 S4e: same guest card as login and change password; resend and log out as app pills. --}}
    <div class="rounded-inner border border-border bg-background p-4 text-sm leading-relaxed text-body">
        <p>{{ __('Thanks for signing up! Before getting started, could you verify your email address by clicking on the link we just emailed to you? If you didn\'t receive the email, we will gladly send you another.') }}</p>
    </div>

    <div aria-live="polite">
        @if (session('status') == 'verification-link-sent')
            <x-auth-session-status class="mt-4" :status="__('A new verification link has been sent to the email address you provided during registration.')" />
        @endif
    </div>

    <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between">
        <form method="POST" action="{{ route('logout') }}" data-submit-guard>
            @csrf

            <x-button look="app" variant="ghost" type="submit" class="w-full disabled:cursor-wait disabled:opacity-70 sm:w-auto">
                <x-loading-label :loading-text="__('Logging out…')">{{ __('Log Out') }}</x-loading-label>
            </x-button>
        </form>

        <form method="POST" action="{{ route('verification.send') }}" data-submit-guard>
            @csrf

            <x-button look="app" type="submit" class="w-full disabled:cursor-wait disabled:opacity-70 sm:w-auto">
                <x-loading-label :loading-text="__('Sending…')">{{ __('Resend Verification Email') }}</x-loading-label>
            </x-button>
        </form>
    </div>
</x-guest-layout>
