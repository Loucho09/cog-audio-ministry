<section>
    <header>
        <h2 class="text-lg font-semibold text-text">
            {{ __('Change password') }}
        </h2>

        <p class="mt-1 text-sm text-body">
            {{ __('Use a long password that only you know.') }}
        </p>
    </header>

    @if (auth()->user()->must_change_password)
        <p class="mt-6 text-sm text-text/80">
            {{ __('You are using a temporary password. Please set your own on the change password page.') }}
            <a href="{{ route('password.change') }}" class="font-semibold text-primary-dark dark:text-primary underline">{{ __('Change password') }}</a>
        </p>
    @else
        <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-5" data-submit-guard>
            @csrf
            @method('put')
            {{-- Hidden username so password managers know which account this password is for (no name: not submitted). --}}
            <input type="text" autocomplete="username" value="{{ auth()->user()->email }}" hidden readonly>

            <div>
                <x-input-label for="update_password_current_password" :value="__('Current password')" />
                <x-password-input id="update_password_current_password" name="current_password" autocomplete="current-password" />
                <x-input-error :messages="$errors->updatePassword->get('current_password')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="update_password_password" :value="__('New password')" />
                <x-password-input id="update_password_password" name="password" />
                <x-input-error :messages="$errors->updatePassword->get('password')" class="mt-2" />
            </div>

            <div>
                <x-input-label for="update_password_password_confirmation" :value="__('Type the new password again')" />
                <x-password-input id="update_password_password_confirmation" name="password_confirmation" />
                <x-input-error :messages="$errors->updatePassword->get('password_confirmation')" class="mt-2" />
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <x-button look="app" type="submit" class="w-full disabled:cursor-wait disabled:opacity-70 sm:w-auto"><x-loading-label :loading-text="__('Saving…')">{{ __('Save') }}</x-loading-label></x-button>

                @if (session('status') === 'password-updated')
                    <p
                        role="status"
                        x-data="{ show: true }"
                        x-show="show"
                        x-transition
                        x-init="setTimeout(() => show = false, 2000)"
                        class="text-sm text-text/70"
                    >{{ __('Saved.') }}</p>
                @endif
            </div>
        </form>
    @endif
</section>
