<x-guest-layout :title="__('Forgot password')" :description="__('Reset your COG Audio Ministry password by email.')">
    <p class="text-sm leading-relaxed text-text/70">
        {{ __('Forgot your password? No problem. Type your email and we will send you a link to choose a new one.') }}
    </p>

    <!-- Session Status -->
    <x-auth-session-status class="mt-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-5" data-submit-guard>
        @csrf

        <!-- Email Address -->
        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="mt-1" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div class="flex justify-end pt-2">
            <x-primary-button class="w-full sm:w-auto" :loading-text="__('Sending…')">
                {{ __('Send me the link') }}
            </x-primary-button>
        </div>
    </form>
</x-guest-layout>
