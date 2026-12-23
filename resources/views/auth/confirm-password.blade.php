<x-guest-layout :title="__('Confirm password')" :immersive="true">
    <h1 id="page-title" class="imm-login-h1">{{ __('Confirm password') }}</h1>
    <p class="imm-login-lead">{{ __('This is a secure area of the application. Please confirm your password before continuing.') }}</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="imm-login-form" data-submit-guard>
        @csrf
        {{-- Hidden username so password managers know which account this password is for (no name: not submitted). --}}
        <input type="text" autocomplete="username" value="{{ auth()->user()->email }}" hidden readonly>

        <x-immersive.password-field
            id="password"
            name="password"
            :label="__('Password')"
            :messages="$errors->get('password')"
            autocomplete="current-password" required autofocus
        />

        <button type="submit" class="imm-login-submit group">
            <x-loading-label :loading-text="__('Confirming…')">
                <span class="imm-login-submit-label">{{ __('Confirm') }}</span>
            </x-loading-label>
        </button>
    </form>
</x-guest-layout>
