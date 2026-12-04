{{-- Account settings (brain/Features/account-settings.md). One form, one Save button.
     Phone: one column, Save sticks to the bottom. Tablet (md): Language and Appearance side by side.
     PC (lg): settings on the left, Account panel on the right. Values come from App\Services\AccountSettings. --}}
@php
    $card = 'rounded-console border border-border bg-surface p-5 sm:p-6 dark:border-control';
    $option = 'group flex min-h-11 cursor-pointer items-center gap-3 rounded-console border border-control px-4 py-3 text-[0.9375rem] font-medium text-text hover:bg-text/5 has-[:checked]:border-primary has-[:checked]:bg-primary/10 has-[:focus-visible]:ring-2 has-[:focus-visible]:ring-primary-dark';
    $led = 'h-2 w-2 shrink-0 rounded-full bg-text/20 group-has-[:checked]:bg-signal';
@endphp

<x-app-layout :title="__('settings.title')">
    <x-slot name="header">
        <h1 class="text-2xl font-bold tracking-tight text-text sm:text-3xl">{{ __('settings.title') }}</h1>
        <p class="mt-2 max-w-2xl text-body">{{ __('settings.lead') }}</p>
    </x-slot>

    <form method="POST" action="{{ route('settings.update') }}" data-submit-guard data-settings-form>
        @csrf
        @method('PATCH')

        <div class="grid gap-4 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start lg:gap-6">
            <div class="grid gap-4 md:grid-cols-2">
                {{-- Language --}}
                <fieldset class="{{ $card }}" aria-describedby="language-hint">
                    <legend class="sr-only">{{ __('settings.language.heading') }}</legend>
                    <p class="t-label text-body">{{ __('settings.language.label') }}</p>
                    <h2 class="mt-2 text-lg font-semibold text-text" aria-hidden="true">{{ __('settings.language.heading') }}</h2>
                    <p id="language-hint" class="mt-1 text-sm text-body">{{ __('settings.language.hint') }}</p>
                    <div class="mt-4 grid gap-2">
                        @foreach (\App\Services\AccountSettings::LOCALES as $locale)
                            <label class="{{ $option }}">
                                <input type="radio" name="locale" value="{{ $locale }}" class="sr-only" @checked(old('locale', $settings['locale']) === $locale)>
                                <span class="{{ $led }}" aria-hidden="true"></span>
                                <span lang="{{ $locale === 'tl' ? 'tl' : 'en' }}">{{ __('settings.language.'.$locale) }}</span>
                            </label>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('locale')" class="mt-2" />
                </fieldset>

                {{-- Appearance. The navbar toggle already saved the account theme; keep the picked option in step with it. --}}
                <fieldset class="{{ $card }}" aria-describedby="theme-hint" x-data x-on:theme-saved.window="const r = $el.querySelector('input[name=theme][value=' + $event.detail.theme + ']'); if (r) { r.checked = true; }">
                    <legend class="sr-only">{{ __('settings.appearance.heading') }}</legend>
                    <p class="t-label text-body">{{ __('settings.appearance.label') }}</p>
                    <h2 class="mt-2 text-lg font-semibold text-text" aria-hidden="true">{{ __('settings.appearance.heading') }}</h2>
                    <p id="theme-hint" class="mt-1 text-sm text-body">{{ __('settings.appearance.hint') }}</p>
                    <div class="mt-4 grid gap-2">
                        @foreach (\App\Services\AccountSettings::THEMES as $theme)
                            <label class="{{ $option }}">
                                <input type="radio" name="theme" value="{{ $theme }}" class="sr-only" @checked(old('theme', $settings['theme']) === $theme)>
                                <span class="{{ $led }}" aria-hidden="true"></span>
                                <span>{{ __('settings.appearance.'.$theme) }}</span>
                            </label>
                        @endforeach
                    </div>
                    <x-input-error :messages="$errors->get('theme')" class="mt-2" />
                </fieldset>

                {{-- Emails --}}
                <fieldset class="{{ $card }} md:col-span-2" aria-describedby="emails-hint">
                    <legend class="sr-only">{{ __('settings.emails.heading') }}</legend>
                    <p class="t-label text-body">{{ __('settings.emails.label') }}</p>
                    <h2 class="mt-2 text-lg font-semibold text-text" aria-hidden="true">{{ __('settings.emails.heading') }}</h2>
                    <p id="emails-hint" class="mt-1 max-w-2xl text-sm text-body">{{ __('settings.emails.hint') }}</p>

                    @php($emailsLocked = $user->email_notifications === false)
                    @if ($emailsLocked)
                        <div role="note" data-emails-master-off class="mt-4 flex flex-col gap-3 rounded-console border border-control bg-background p-4 sm:flex-row sm:items-center sm:justify-between">
                            <p id="emails-master-off-note" class="text-sm text-text">{{ __('settings.emails.all_off') }}</p>
                            <a href="{{ route('profile.edit') }}" class="inline-flex min-h-11 shrink-0 items-center font-semibold text-primary-dark underline-offset-4 hover:underline focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark dark:text-primary">{{ __('settings.emails.all_off_link') }}</a>
                        </div>
                    @endif

                    {{-- Profile master switch off: show the choices dimmed and disabled, and send nothing, so saving keeps them as they are. --}}
                    <ul class="mt-4 divide-y divide-border dark:divide-control {{ $emailsLocked ? 'opacity-60' : '' }}" @if ($emailsLocked) data-emails-locked @endif>
                        @foreach (\App\Services\AccountSettings::EMAIL_TYPES as $type)
                            <li>
                                <label for="emails_{{ $type }}" class="flex min-h-11 items-start justify-between gap-4 py-3 {{ $emailsLocked ? 'cursor-not-allowed' : 'cursor-pointer' }}">
                                    <span>
                                        <span class="block text-[0.9375rem] font-medium text-text">{{ __('settings.emails.'.$type) }}</span>
                                        <span id="emails_{{ $type }}_hint" class="mt-0.5 block text-sm text-body">{{ __('settings.emails.'.$type.'_hint', ['hours' => (int) config('ministry.reminders.soon_hours', 2)]) }}</span>
                                    </span>
                                    <span class="relative mt-0.5 inline-flex h-6 w-11 shrink-0">
                                        @unless ($emailsLocked)
                                            {{-- Hidden 0 first: an unticked box still sends "off". --}}
                                            <input type="hidden" name="emails[{{ $type }}]" value="0">
                                        @endunless
                                        <input
                                            type="checkbox"
                                            role="switch"
                                            id="emails_{{ $type }}"
                                            @unless ($emailsLocked) name="emails[{{ $type }}]" @endunless
                                            value="1"
                                            aria-describedby="emails_{{ $type }}_hint{{ $emailsLocked ? ' emails-master-off-note' : '' }}"
                                            @checked(old('emails.'.$type, $settings['emails'][$type]))
                                            @disabled($emailsLocked)
                                            class="peer sr-only"
                                        >
                                        <span aria-hidden="true" class="pointer-events-none absolute inset-0 rounded-full bg-text/50 transition-colors motion-reduce:transition-none peer-checked:bg-primary peer-focus-visible:ring-2 peer-focus-visible:ring-primary peer-focus-visible:ring-offset-2 peer-focus-visible:ring-offset-surface"></span>
                                        <span aria-hidden="true" class="pointer-events-none absolute left-0.5 top-0.5 h-5 w-5 rounded-full bg-white transition-transform dark:bg-text motion-reduce:transition-none peer-checked:translate-x-5"></span>
                                    </span>
                                </label>
                            </li>
                        @endforeach
                    </ul>
                    <x-input-error :messages="$errors->get('emails')" class="mt-2" />
                </fieldset>
            </div>

            {{-- Account (side panel on PC) --}}
            <section aria-labelledby="account-heading" class="{{ $card }}">
                <p class="t-label text-body">{{ __('settings.account.label') }}</p>
                <h2 id="account-heading" class="mt-2 text-lg font-semibold text-text">{{ __('settings.account.heading') }}</h2>
                <p class="mt-1 text-sm text-body">{{ __('settings.account.hint') }}</p>
                <p class="mt-3 truncate font-mono text-sm text-text">{{ $user->email }}</p>
                <a href="{{ route('profile.edit') }}" class="mt-4 inline-flex min-h-11 w-full items-center justify-center rounded-console border border-control px-4 text-[0.9375rem] font-semibold text-text hover:bg-text/5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark">{{ __('settings.account.link') }}</a>
            </section>
        </div>

        {{-- Save: sticks to the bottom of the screen on phone, sits under the cards on tablet and PC. --}}
        <div class="sticky bottom-0 z-10 -mx-5 mt-6 flex flex-wrap items-center gap-4 border-t border-border bg-surface px-5 py-3 pb-[calc(0.75rem+env(safe-area-inset-bottom))] sm:-mx-6 sm:px-6 md:static md:mx-0 md:border-0 md:bg-transparent md:p-0 dark:border-control">
            <button type="submit" class="group inline-flex min-h-11 w-full items-center justify-center rounded-console bg-button px-6 text-[0.9375rem] font-semibold text-white hover:opacity-90 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary-dark focus-visible:ring-offset-2 focus-visible:ring-offset-background disabled:cursor-wait disabled:opacity-70 md:w-auto">
                <x-loading-label :loading-text="__('settings.saving')">{{ __('settings.save') }}</x-loading-label>
            </button>
            <p role="status" aria-live="polite" data-settings-status class="text-sm text-body">
                @if (session('status') === 'settings-saved')
                    {{ __('settings.saved') }}
                @endif
            </p>
        </div>
    </form>
</x-app-layout>
