<section>
    <header>
        <h2 class="text-lg font-semibold text-text">
            {{ __('Your details') }}
        </h2>

        <p class="mt-1 text-sm text-body">
            {{ __('Your name and email.') }}
        </p>
    </header>

    <form id="send-verification" method="post" action="{{ route('verification.send') }}" data-submit-guard>
        @csrf
    </form>

    <form method="post" action="{{ route('profile.update') }}" class="mt-6 space-y-5" data-submit-guard>
        @csrf
        @method('patch')

        <div>
            <x-input-label for="name" :value="__('Name')" />
            <x-text-input id="name" name="name" type="text" class="mt-1" :value="old('name', $user->name)" required autofocus autocomplete="name" />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" name="email" type="email" class="mt-1" :value="old('email', $user->email)" required autocomplete="username" />
            <x-input-error class="mt-2" :messages="$errors->get('email')" />

            @if ($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <div>
                    <p class="mt-2 text-sm text-text">
                        {{ __('Your email address is unverified.') }}

                        <button form="send-verification" class="group inline-flex min-h-11 items-center rounded-console px-2 font-medium text-primary-dark dark:text-primary underline-offset-4 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark disabled:cursor-wait disabled:opacity-70">
                            <x-loading-label :loading-text="__('Sending…')">{{ __('Click here to re-send the verification email.') }}</x-loading-label>
                        </button>
                    </p>

                    @if (session('status') === 'verification-link-sent')
                        <p role="status" class="mt-2 text-sm font-medium text-primary-dark dark:text-primary">
                            {{ __('A new verification link has been sent to your email address.') }}
                        </p>
                    @endif
                </div>
            @endif
        </div>

        <div>
            <x-input-label for="current_password" :value="__('Current password (only needed to change your email)')" />
            <x-text-input id="current_password" name="current_password" type="password" class="mt-1" autocomplete="current-password" />
            <x-input-error class="mt-2" :messages="$errors->get('current_password')" />
        </div>

        <div class="flex flex-wrap items-center gap-4">
            <x-button look="app" type="submit" class="w-full disabled:cursor-wait disabled:opacity-70 sm:w-auto"><x-loading-label :loading-text="__('Saving…')">{{ __('Save') }}</x-loading-label></x-button>

            @if (session('status') === 'profile-updated')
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
</section>
