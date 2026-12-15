{{-- Admin pages: a strip under the navigation until the admin adds a profile photo (App\Support\PhotoReminder).
     Hidden while a super admin is signed in as someone else (that photo stays theirs). Styled by the scoped admin build, like
     sign-in-as-banner: the outer div carries .cog-admin-home, the inner elements the utilities (tokens only). --}}
@if (\App\Support\PhotoReminder::needed(auth()->user()) && ! \App\Support\SignInAs::active())
    <div data-photo-reminder-strip role="region" aria-label="{{ __('terms.photo_reminder.label') }}" class="cog-admin-home">
        <div class="border-b border-border bg-surface text-text">
            <div class="mx-auto flex max-w-7xl items-center gap-3 px-4 py-2.5 sm:px-6 lg:px-8">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-text/5" aria-hidden="true">
                    <x-tabler-icon name="camera" class="h-5 w-5" />
                </span>
                <div class="min-w-0 flex-1 leading-tight">
                    <p class="text-sm font-semibold">{{ __('terms.photo_reminder.title') }}</p>
                    <p class="mt-0.5 text-xs opacity-80">{{ __('terms.photo_reminder.why') }}</p>
                </div>
                <a href="{{ route('profile.edit') }}#photo" data-photo-reminder-link
                    class="inline-flex min-h-10 shrink-0 items-center rounded-full bg-button px-4 text-sm font-semibold text-white transition-opacity duration-200 hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary dark:bg-primary dark:text-background">{{ __('terms.photo_reminder.add') }}</a>
            </div>
        </div>
    </div>
@endif
