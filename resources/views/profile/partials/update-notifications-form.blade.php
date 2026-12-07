<section>
    <header>
        <h2 class="text-lg font-semibold text-text">
            {{ __('Notifications') }}
        </h2>

        <p class="mt-1 text-sm text-body">
            {{ __('Choose whether we also send duty updates to your email.') }}
        </p>
    </header>

    <form method="post" action="{{ route('profile.notifications.update') }}" class="mt-4 space-y-4" data-submit-guard>
        @csrf
        @method('patch')

        {{-- No hidden 0: an unticked switch sends nothing, which the controller reads as "off". --}}
        <x-toggle-row
            id="email_notifications"
            name="email_notifications"
            icon="mail"
            :title="__('Email me about my duties (new duties, covers, reminders)')"
            :description="__('You will always see notifications in the app (the bell).')"
            :checked="(bool) old('email_notifications', $user->email_notifications)"
        />
        <x-input-error :messages="$errors->get('email_notifications')" class="mt-2" />

        <div class="flex flex-wrap items-center gap-4">
            <x-button look="app" type="submit" class="w-full disabled:cursor-wait disabled:opacity-70 sm:w-auto"><x-loading-label :loading-text="__('Saving…')">{{ __('Save') }}</x-loading-label></x-button>

            <div role="status" aria-live="polite">
                @if (session('status') === 'notifications-updated')
                    <p
                        x-data="{ show: true }"
                        x-show="show"
                        x-transition
                        x-init="setTimeout(() => show = false, 2000)"
                        class="text-sm text-text/70"
                    >{{ __('Saved.') }}</p>
                @endif
            </div>
        </div>
    </form>
</section>
