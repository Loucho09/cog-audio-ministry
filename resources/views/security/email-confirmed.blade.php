{{-- Result of the sign-in email confirm link (ProfileController::confirmEmail). --}}
<x-guest-layout :title="$ok ? __('security.email_change.ok_title') : __('security.email_change.bad_title')">
    @if ($ok)
        <div role="status">
            <h2 class="t-h2 text-text">{{ __('security.email_change.ok_title') }}</h2>
            <p class="mt-2 text-sm text-body">{{ __('security.email_change.ok_body', ['email' => \App\Support\MaskedEmail::mask($email)]) }}</p>
        </div>
    @else
        <div role="alert">
            <h2 class="t-h2 text-text">{{ __('security.email_change.bad_title') }}</h2>
            <p class="mt-2 text-sm text-body">{{ __('security.email_change.bad_body') }}</p>
        </div>
    @endif

    <div class="mt-6">
        <x-button look="app" :href="route('profile.edit')" class="w-full sm:w-auto">
            {{ __('security.email_change.continue') }}
        </x-button>
    </div>
</x-guest-layout>
