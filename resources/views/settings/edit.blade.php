{{-- Account settings (brain/Features/account-settings.md), accounts Platinum S7 look. One form with one Save button: language, appearance and
     emails. Contact number and recovery email are their own forms under it. Phone: one column, Save sticks above the bottom bar. Tablet: two
     cards in a row, PC: three. Values come from App\Services\AccountSettings. --}}
@php
    $emailIcons = ['duty' => 'calendar', 'swaps' => 'arrows-exchange', 'reminders' => 'clock', 'announcements' => 'bell'];
    $emailsLocked = $user->email_notifications === false;
@endphp

<x-account-page :title="__('settings.title')" :sub="__('settings.lead')">
    @if (session('status') === 'settings-saved')
        <x-account-flash data-settings-status>{{ __('settings.saved') }}</x-account-flash>
    @elseif (in_array(session('arrival_status'), ['on', 'off'], true))
        <x-account-flash data-arrival-status>{{ __('arrival.settings.saved_'.session('arrival_status')) }}</x-account-flash>
    @elseif ($errors->any())
        <x-account-flash error>{{ __('terms.account.check_boxes') }}</x-account-flash>
    @endif

    <form method="POST" action="{{ route('settings.update') }}" data-submit-guard data-settings-form class="ov mh ac">
        @csrf
        @method('PATCH')

        {{-- Language --}}
        <div data-enter class="ov-card ov-third">
            <fieldset aria-describedby="language-hint" data-tour="language">
                <legend class="sr-only">{{ __('settings.language.heading') }}</legend>
                <h2 class="ov-title" aria-hidden="true">{{ __('settings.language.heading') }}</h2>
                <p id="language-hint" class="ov-note ac-hint">{{ __('settings.language.hint') }}</p>
                <div class="ac-choices">
                    @foreach (\App\Services\AccountSettings::LOCALES as $locale)
                        <label class="mh-choice">
                            <input type="radio" name="locale" value="{{ $locale }}" @checked(old('locale', $settings['locale']) === $locale)>
                            <span lang="{{ $locale === 'tl' ? 'tl' : 'en' }}">{{ __('settings.language.'.$locale) }}</span>
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('locale')" class="mh-error" />
            </fieldset>
        </div>

        {{-- Appearance. The menu's dark mode switch already saved the account theme; keep the picked option in step with it. --}}
        <div data-enter class="ov-card ov-third">
            <fieldset aria-describedby="theme-hint" data-tour="appearance" x-data x-on:theme-saved.window="const r = $el.querySelector('input[name=theme][value=' + $event.detail.theme + ']'); if (r) { r.checked = true; }">
                <legend class="sr-only">{{ __('settings.appearance.heading') }}</legend>
                <h2 class="ov-title" aria-hidden="true">{{ __('settings.appearance.heading') }}</h2>
                <p id="theme-hint" class="ov-note ac-hint">{{ __('settings.appearance.hint') }}</p>
                <div class="ac-choices">
                    @foreach (\App\Services\AccountSettings::THEMES as $theme)
                        <label class="mh-choice">
                            <input type="radio" name="theme" value="{{ $theme }}" @checked(old('theme', $settings['theme']) === $theme)>
                            <span>{{ __('settings.appearance.'.$theme) }}</span>
                        </label>
                    @endforeach
                </div>
                <x-input-error :messages="$errors->get('theme')" class="mh-error" />
            </fieldset>
        </div>

        {{-- Name, email and password live on the profile page. --}}
        <section data-enter data-tour="account" aria-labelledby="account-heading" class="ov-card ac-third-last">
            <h2 id="account-heading" class="ov-title">{{ __('settings.account.heading') }}</h2>
            <p class="ov-note ac-hint">{{ __('settings.account.hint') }}</p>
            <p class="ac-value">{{ $user->email }}</p>
            <div class="mh-actions ac-bottom"><a href="{{ route('profile.edit') }}" class="ov-btn">{{ __('settings.account.link') }}</a></div>
        </section>

        {{-- Emails --}}
        <div data-enter class="ov-card">
            <fieldset aria-describedby="emails-hint" data-tour="emails">
                <legend class="sr-only">{{ __('settings.emails.heading') }}</legend>
                <h2 class="ov-title" aria-hidden="true">{{ __('settings.emails.heading') }}</h2>
                <p id="emails-hint" class="ov-note ac-hint">{{ __('settings.emails.hint') }}</p>

                @if ($emailsLocked)
                    <div role="note" data-emails-master-off class="ov-row ac-locked">
                        @include('partials.admin-home.ring', ['name' => 'heroicon-o-lock-closed'])
                        <div class="ov-row-text"><p id="emails-master-off-note" class="ov-row-title">{{ __('settings.emails.all_off') }}</p></div>
                        <a href="{{ route('profile.edit') }}" class="ov-btn ov-row-btn">{{ __('settings.emails.all_off_link') }}</a>
                    </div>
                @endif

                {{-- Profile master switch off: the switches show dimmed and disabled and send nothing, so saving keeps them as they are.
                     Otherwise a hidden 0 goes first, so an unticked switch still sends "off". --}}
                <div class="ac-switches" @if ($emailsLocked) data-emails-locked @endif>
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
                <x-input-error :messages="$errors->get('emails')" class="mh-error" />
            </fieldset>
        </div>

        {{-- Save: on phones it sticks above the bottom bar and its round Scan button (sticky inside the form, so the keyboard never hides it). --}}
        <div data-sticky-save class="ac-save">
            <x-account-save :saving="__('settings.saving')">{{ __('settings.save') }}</x-account-save>
        </div>
    </form>

    <div class="ac-pack">
    {{-- Get or update the COG Audio app (Settings > The COG Audio app). --}}
    <section data-enter aria-labelledby="app-card-heading" class="ov-card ov-half" data-settings-app-card>
        <h2 id="app-card-heading" class="ov-title">{{ __('settings.app.card_heading') }}</h2>
        <p class="ov-note ac-hint">{{ __('settings.app.card_hint') }}</p>
        <p><a href="{{ route('settings.app') }}" class="ov-btn ov-btn-main">{{ __('settings.app.card_link') }}</a></p>
    </section>
    {{-- Start the tours again (brain/Features/walkthrough.md). Members only; admins have their own home. --}}
    @if (\App\Support\Walkthrough::isFor($user))
        <section data-enter aria-labelledby="tour-heading" class="ov-card ov-half" data-settings-tour>
            <h2 id="tour-heading" class="ov-title">{{ __('walkthrough.card.heading') }}</h2>
            <p class="ov-note ac-hint">{{ __('walkthrough.card.hint') }}</p>
            <p class="flex flex-wrap gap-2">
                <a href="{{ route('dashboard', ['tour' => 'home']) }}" class="ov-btn">{{ __('walkthrough.card.home') }}</a>
                <a href="{{ route('settings.edit', ['tour' => 'settings']) }}" class="ov-btn">{{ __('walkthrough.card.settings') }}</a>
            </p>
        </section>
    @endif
    {{-- Church arrival alerts (brain/Features/arrival-alerts.md). --}}
    <section id="arrival" data-enter aria-labelledby="arrival-heading" class="ov-card ov-half" data-settings-arrival>
        <h2 id="arrival-heading" class="ov-title">{{ __('arrival.settings.heading') }}</h2>
        <p class="ov-note ac-hint">{{ __('arrival.settings.hint') }}</p>
        <p class="ov-note ac-hint">{{ __('arrival.settings.privacy') }}</p>
        <p class="ov-note" data-arrival-state>{{ $user->arrival_alerts ? __('arrival.settings.on') : __('arrival.settings.off') }}</p>
        <form method="POST" action="{{ route('settings.arrival.update') }}" data-submit-guard>
            @csrf
            @method('PATCH')
            <input type="hidden" name="on" value="{{ $user->arrival_alerts ? '0' : '1' }}">
            <button type="submit" class="ov-btn{{ $user->arrival_alerts ? '' : ' ov-btn-main' }}" data-arrival-toggle>{{ $user->arrival_alerts ? __('arrival.settings.turn_off') : __('arrival.settings.turn_on') }}</button>
        </form>
        @if ($user->arrival_alerts)
            {{-- Phone browsers and the iPhone home-screen app (resources/js/arrival-check.js shows it; hidden in the apps and where location can't work). --}}
            <div hidden data-arrival-locate class="mt-3">
                <p class="ov-note" data-arrival-locate-note data-ask="{{ __('arrival.web.ask') }}" data-allowed="{{ __('arrival.web.allowed') }}" data-checking="{{ __('arrival.web.checking') }}" data-not-near="{{ __('arrival.web.not_near') }}" data-here="{{ __('arrival.web.here') }}" data-blocked="{{ __('arrival.web.blocked') }}" data-failed="{{ __('arrival.web.failed') }}"></p>
                <button type="button" class="ov-btn ov-btn-main" data-arrival-locate-button data-allow="{{ __('arrival.web.allow') }}" data-check="{{ __('arrival.web.check') }}">{{ __('arrival.web.allow') }}</button>
            </div>
        @endif
    </section>
    <x-phone-push variant="settings" />
    <x-duty-alarm />
    {{-- Phone and Facebook moved to Profile; old links still find them from here. --}}
    <section id="contact" data-enter data-settings-contact-moved aria-labelledby="contact-moved-heading" class="ov-card ov-half">
        <h2 id="contact-moved-heading" class="ov-title">{{ __('settings.contact.heading') }}</h2>
        <p class="ov-note ac-hint">{{ __('terms.profile_page.contact_moved') }}</p>
        <p><a href="{{ route('profile.edit') }}#contact" class="ov-btn" data-contact-moved-link>{{ __('terms.profile_page.open_profile') }}</a></p>
    </section>
    @include('settings.partials.security')
    </div>
    <x-walkthrough tour="settings" />
</x-account-page>
