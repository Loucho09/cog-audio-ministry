{{-- Result of the sign-in email confirm link (ProfileController::confirmEmail). --}}
<x-guest-layout :title="$ok ? __('security.email_change.ok_title') : __('security.email_change.bad_title')" :immersive="true">
    @if ($ok)
        <div role="status">
            <h1 id="page-title" class="imm-login-h1">{{ __('security.email_change.ok_title') }}</h1>
            <p class="imm-login-lead break-words">{{ __('security.email_change.ok_body', ['email' => \App\Support\MaskedEmail::mask($email)]) }}</p>
        </div>
    @else
        <div role="alert">
            <h1 id="page-title" class="imm-login-h1">{{ __('security.email_change.bad_title') }}</h1>
            <p class="imm-login-lead break-words">{{ __('security.email_change.bad_body') }}</p>
        </div>
    @endif

    <div class="mt-6">
        <a href="{{ route('profile.edit') }}" class="imm-login-submit">
            {{ __('security.email_change.continue') }}
        </a>
    </div>
</x-guest-layout>
