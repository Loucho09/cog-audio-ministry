<x-guest-layout :title="$ok ? __('security.verify.ok_title') : __('security.verify.bad_title')">
    @if ($ok)
        @include('security.partials.steps', ['current' => 4])
        <div role="status">
            <h2 class="t-h2 text-text">{{ __('security.verify.ok_title') }}</h2>
            <p class="mt-2 text-sm text-body">{{ __('security.verify.ok_body', ['email' => \App\Support\MaskedEmail::mask($email)]) }}</p>
        </div>
    @else
        <div role="alert">
            <h2 class="t-h2 text-text">{{ __('security.verify.bad_title') }}</h2>
            <p class="mt-2 text-sm text-body">{{ __('security.verify.bad_body') }}</p>
        </div>
    @endif

    <div class="mt-6">
        <x-button look="app" :href="$continueUrl" class="w-full sm:w-auto">
            {{ $signedIn ? __('security.verify.continue') : __('security.verify.sign_in') }}
        </x-button>
    </div>
</x-guest-layout>
