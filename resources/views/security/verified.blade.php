<x-guest-layout :title="$ok ? __('security.verify.ok_title') : __('security.verify.bad_title')" :immersive="true">
    @if ($ok)
        <div role="status">
            <h1 id="page-title" class="imm-login-h1">{{ __('security.verify.ok_title') }}</h1>
            <p class="imm-login-lead break-words">{{ __('security.verify.ok_body', ['email' => \App\Support\MaskedEmail::mask($email)]) }}</p>
        </div>
        <div class="mt-6">
            @include('security.partials.steps', ['current' => 4])
        </div>
    @else
        <div role="alert">
            <h1 id="page-title" class="imm-login-h1">{{ __('security.verify.bad_title') }}</h1>
            <p class="imm-login-lead break-words">{{ __('security.verify.bad_body') }}</p>
        </div>
    @endif

    <div class="mt-6">
        <a href="{{ $continueUrl }}" class="imm-login-submit">
            {{ $signedIn ? __('security.verify.continue') : __('security.verify.sign_in') }}
        </a>
    </div>
</x-guest-layout>
