{{-- Account settings (brain/Features/account-settings.md), V14 look (brain/Decisions/app-redesign-v14-mix.md).
     One form, one Save button. Grouped app cards with rows like the reference "Card controls":
     Language and Appearance are radio rows (same row style as the switches), Emails are x-toggle-row switches.
     Phone: one column, Save sticks above the bottom tabs. Tablet (md): Language and Appearance side by side, Save under the cards.
     PC (lg): settings on the left, Account panel on the right. Values come from App\Services\AccountSettings. --}}
@php
    $row = 'group flex min-h-11 cursor-pointer items-center gap-4 py-3';
    $radio = 'flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-muted bg-surface transition-colors duration-fast motion-reduce:transition-none group-has-[:checked]:border-button group-has-[:focus-visible]:ring-2 group-has-[:focus-visible]:ring-primary-dark group-has-[:focus-visible]:ring-offset-2 group-has-[:focus-visible]:ring-offset-surface';
    $dot = 'h-2.5 w-2.5 rounded-full bg-button opacity-0 group-has-[:checked]:opacity-100';
    $emailIcons = ['duty' => 'calendar', 'swaps' => 'arrows-exchange', 'reminders' => 'clock', 'announcements' => 'bell'];
@endphp

<x-app-layout :title="__('settings.title')">
    <div class="mx-auto min-w-0 max-w-6xl">
        <header data-enter class="mb-5 sm:mb-6">
            <h1 class="text-[1.75rem] font-bold leading-tight tracking-[-0.01em] text-text sm:text-4xl">{{ __('settings.title') }}</h1>
            <p class="mt-1.5 max-w-2xl text-[0.9375rem] text-body sm:text-base">{{ __('settings.lead') }}</p>
        </header>

        <form method="POST" action="{{ route('settings.update') }}" data-submit-guard data-settings-form>
            @csrf
            @method('PATCH')

            <div class="grid gap-4 sm:gap-5 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start lg:gap-6">
                <div class="grid min-w-0 gap-4 sm:gap-5 md:grid-cols-2">
                    {{-- Language --}}
                    <x-card look="app" data-enter>
                        <fieldset aria-describedby="language-hint" class="min-w-0">
                            <legend class="sr-only">{{ __('settings.language.heading') }}</legend>
                            <p class="t-label text-muted">{{ __('settings.language.label') }}</p>
                            <h2 class="mt-2 text-lg font-semibold text-text" aria-hidden="true">{{ __('settings.language.heading') }}</h2>
                            <p id="language-hint" class="mt-1 text-sm text-body">{{ __('settings.language.hint') }}</p>
                            <div class="mt-3 divide-y divide-border">
                                @foreach (\App\Services\AccountSettings::LOCALES as $locale)
                                    <label class="{{ $row }}">
                                        <input type="radio" name="locale" value="{{ $locale }}" class="sr-only" @checked(old('locale', $settings['locale']) === $locale)>
                                        <span class="min-w-0 flex-1 text-base font-semibold text-text" lang="{{ $locale === 'tl' ? 'tl' : 'en' }}">{{ __('settings.language.'.$locale) }}</span>
                                        <span class="{{ $radio }}" aria-hidden="true"><span class="{{ $dot }}"></span></span>
                                    </label>
                                @endforeach
                            </div>
                            <x-input-error :messages="$errors->get('locale')" class="mt-2" />
                        </fieldset>
                    </x-card>

                    {{-- Appearance. The navbar toggle already saved the account theme; keep the picked option in step with it. --}}
                    <x-card look="app" data-enter>
                        <fieldset aria-describedby="theme-hint" class="min-w-0" x-data x-on:theme-saved.window="const r = $el.querySelector('input[name=theme][value=' + $event.detail.theme + ']'); if (r) { r.checked = true; }">
                            <legend class="sr-only">{{ __('settings.appearance.heading') }}</legend>
                            <p class="t-label text-muted">{{ __('settings.appearance.label') }}</p>
                            <h2 class="mt-2 text-lg font-semibold text-text" aria-hidden="true">{{ __('settings.appearance.heading') }}</h2>
                            <p id="theme-hint" class="mt-1 text-sm text-body">{{ __('settings.appearance.hint') }}</p>
                            <div class="mt-3 divide-y divide-border">
                                @foreach (\App\Services\AccountSettings::THEMES as $theme)
                                    <label class="{{ $row }}">
                                        <input type="radio" name="theme" value="{{ $theme }}" class="sr-only" @checked(old('theme', $settings['theme']) === $theme)>
                                        <span class="min-w-0 flex-1 text-base font-semibold text-text">{{ __('settings.appearance.'.$theme) }}</span>
                                        <span class="{{ $radio }}" aria-hidden="true"><span class="{{ $dot }}"></span></span>
                                    </label>
                                @endforeach
                            </div>
                            <x-input-error :messages="$errors->get('theme')" class="mt-2" />
                        </fieldset>
                    </x-card>

                    {{-- Emails --}}
                    <x-card look="app" data-enter class="md:col-span-2">
                        <fieldset aria-describedby="emails-hint" class="min-w-0">
                            <legend class="sr-only">{{ __('settings.emails.heading') }}</legend>
                            <p class="t-label text-muted">{{ __('settings.emails.label') }}</p>
                            <h2 class="mt-2 text-lg font-semibold text-text" aria-hidden="true">{{ __('settings.emails.heading') }}</h2>
                            <p id="emails-hint" class="mt-1 max-w-2xl text-sm text-body">{{ __('settings.emails.hint') }}</p>

                            @php($emailsLocked = $user->email_notifications === false)
                            @if ($emailsLocked)
                                <div role="note" data-emails-master-off class="mt-4 flex flex-col gap-3 rounded-inner border border-border bg-background p-4 sm:flex-row sm:items-center sm:justify-between">
                                    <p id="emails-master-off-note" class="text-sm text-text">{{ __('settings.emails.all_off') }}</p>
                                    <x-button look="app" variant="ghost" :href="route('profile.edit')" class="!min-h-11 shrink-0 !px-5">{{ __('settings.emails.all_off_link') }}</x-button>
                                </div>
                            @endif

                            {{-- Profile master switch off: the switches show dimmed and disabled and send nothing, so saving keeps them as they are.
                                 Otherwise a hidden 0 goes first, so an unticked switch still sends "off". --}}
                            <div class="mt-3 divide-y divide-border" @if ($emailsLocked) data-emails-locked @endif>
                                @foreach (\App\Services\AccountSettings::EMAIL_TYPES as $type)
                                    <x-toggle-row
                                        :id="'emails_'.$type"
                                        :name="'emails['.$type.']'"
                                        :title="__('settings.emails.'.$type)"
                                        :description="__('settings.emails.'.$type.'_hint', ['hours' => (int) config('ministry.reminders.soon_hours', 2)])"
                                        :icon="$emailIcons[$type] ?? null"
                                        :checked="(bool) old('emails.'.$type, $settings['emails'][$type])"
                                        :off-value="$emailsLocked ? null : '0'"
                                        :disabled="$emailsLocked"
                                        :described-by="$emailsLocked ? 'emails-master-off-note' : null"
                                    />
                                @endforeach
                            </div>
                            <x-input-error :messages="$errors->get('emails')" class="mt-2" />
                        </fieldset>
                    </x-card>
                </div>

                {{-- Account (side panel on PC) --}}
                <x-card look="app" data-enter>
                    <section aria-labelledby="account-heading" class="min-w-0">
                        <p class="t-label text-muted">{{ __('settings.account.label') }}</p>
                        <h2 id="account-heading" class="mt-2 text-lg font-semibold text-text">{{ __('settings.account.heading') }}</h2>
                        <p class="mt-1 text-sm text-body">{{ __('settings.account.hint') }}</p>
                        <p class="mt-3 truncate font-mono text-sm text-text">{{ $user->email }}</p>
                        <x-button look="app" variant="ghost" :href="route('profile.edit')" class="mt-4 w-full">{{ __('settings.account.link') }}</x-button>
                    </section>
                </x-card>
            </div>

            {{-- Save: sticks above the bottom tabs on phone (sticky inside the form, so the keyboard never hides it),
                 to the bottom edge at sm, and sits under the cards from md up. --}}
            <div data-sticky-save class="sticky bottom-[calc(4rem+env(safe-area-inset-bottom))] z-10 -mx-5 mt-6 flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-border bg-background px-5 pb-4 pt-3 sm:bottom-0 sm:-mx-6 sm:px-6 sm:pb-[calc(0.75rem+env(safe-area-inset-bottom))] md:static md:mx-0 md:border-0 md:bg-transparent md:p-0">
                <x-button look="app" type="submit" class="w-full disabled:cursor-wait disabled:opacity-70 md:w-auto">
                    <x-loading-label :loading-text="__('settings.saving')">{{ __('settings.save') }}</x-loading-label>
                </x-button>
                <p role="status" aria-live="polite" data-settings-status class="text-sm text-body">
                    @if (session('status') === 'settings-saved')
                        {{ __('settings.saved') }}
                    @endif
                </p>
            </div>
        </form>

        @include('settings.partials.contact')
        @include('settings.partials.security')
    </div>
</x-app-layout>
