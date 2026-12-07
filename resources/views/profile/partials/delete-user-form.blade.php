<section class="space-y-5">
    <header>
        <h2 class="text-lg font-semibold text-text">
            {{ __('Delete my account') }}
        </h2>

        <p class="mt-1 text-sm text-body">
            {{ __('This deletes your account for good. It cannot be undone.') }}
        </p>
    </header>

    <x-danger-button
        class="w-full !rounded-full sm:w-auto"
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-user-deletion')"
    >{{ __('Delete my account') }}</x-danger-button>

    <x-modal name="confirm-user-deletion" :show="$errors->userDeletion->isNotEmpty()" focusable>
        <form method="post" action="{{ route('profile.destroy') }}" class="p-6 sm:p-8" data-submit-guard>
            @csrf
            @method('delete')

            <h2 class="text-lg font-semibold text-text">
                {{ __('Delete your account?') }}
            </h2>

            <p class="mt-2 text-sm text-text/70">
                {{ __('This cannot be undone. Type your password to confirm.') }}
            </p>

            <div class="mt-6">
                <x-input-label for="password" value="{{ __('Password') }}" class="sr-only" />

                <x-text-input
                    id="password"
                    name="password"
                    type="password"
                    class="mt-1 sm:w-3/4"
                    placeholder="{{ __('Password') }}"
                />

                <x-input-error :messages="$errors->userDeletion->get('password')" class="mt-2" />
            </div>

            <div class="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                <x-secondary-button class="!rounded-full" x-on:click="$dispatch('close')">
                    {{ __('Cancel') }}
                </x-secondary-button>

                <x-danger-button class="!rounded-full" :loading-text="__('Deleting…')">
                    {{ __('Delete my account') }}
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
