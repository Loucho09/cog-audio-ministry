<x-guest-layout :title="__('Confirm password')">
    {{-- V14 S4e: same guest card as login and change password; app pills, 16px inputs, show/hide password. --}}
    <div class="mb-5 rounded-inner border border-border bg-background p-4 text-sm leading-relaxed text-body">
        <p>{{ __('This is a secure area of the application. Please confirm your password before continuing.') }}</p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5" data-submit-guard>
        @csrf
        {{-- Hidden username so password managers know which account this password is for (no name: not submitted). --}}
        <input type="text" autocomplete="username" value="{{ auth()->user()->email }}" hidden readonly>

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-password-input id="password" name="password" autocomplete="current-password" required autofocus />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex justify-end pt-2">
            <x-button look="app" type="submit" class="w-full disabled:cursor-wait disabled:opacity-70 sm:w-auto">
                <x-loading-label :loading-text="__('Confirming…')">{{ __('Confirm') }}</x-loading-label>
            </x-button>
        </div>
    </form>
</x-guest-layout>
