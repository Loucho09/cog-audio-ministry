{{-- Duty alarm in settings (brain/Features/android-app.md, brain/Features/iphone-app.md). Built by App\View\Components\DutyAlarm.
     - Inside the iPhone app: the card is simply there and opens the app's alarm screen (cogaudio://alarm).
     - Android ($android): a connected phone can only be an Android phone with the app, so its card is simply there. The install steps start
       hidden, and resources/js/android-app.js shows them on Android phones only.
     - iPhone Safari ($iphoneInstallUrl): install steps that start hidden; resources/js/android-app.js shows them on iPhones only.
     Look: admin-overview.css and account-pages.css, like the "This phone" card above it. --}}
@if ($inIphoneApp)
    <section id="duty-alarm" aria-labelledby="duty-alarm-heading" class="ov-card ov-phone" data-iphone-app>
        <h2 id="duty-alarm-heading" class="ov-title">{{ __('alarm.settings.heading') }}</h2>
        <p class="ov-note ac-hint">{{ __('alarm.settings.about') }} {{ __('alarm.settings.in_app') }}</p>

        @if ($connected)
            <dl class="ac-facts">
                <div>
                    <dt>{{ __('alarm.settings.this_phone') }}</dt>
                    <dd><span class="ov-status ov-status-yes">{{ svg('heroicon-o-check', '', ['aria-hidden' => 'true']) }}{{ __('alarm.settings.on') }}</span></dd>
                </div>
            </dl>
        @endif
        <div class="mh-actions">
            <a href="{{ $openUrl }}" class="ov-btn ov-btn-main">{{ __('alarm.settings.open') }}</a>
            @if ($downloadUrl !== null)
                <a href="{{ $downloadUrl }}" class="ov-btn">{{ __('alarm.settings.newest') }}</a>
            @endif
        </div>
        @if ($downloadUrl !== null)
            <p class="ov-note ac-under">{{ __('alarm.settings.iphone.newest_hint') }}</p>
        @endif
    </section>
@endif

@if ($android)
<section id="duty-alarm" aria-labelledby="duty-alarm-heading" class="ov-card ov-phone" @unless ($connected) data-android-only hidden @endunless>
    <h2 id="duty-alarm-heading" class="ov-title">{{ __('alarm.settings.heading') }}</h2>
    <p class="ov-note ac-hint">{{ __('alarm.settings.about') }} {{ __($connected ? 'alarm.settings.in_app' : 'alarm.settings.needs_app') }}</p>

    @if ($missing)
        <p data-app-missing class="ov-phone-note">{{ __($connected ? 'alarm.settings.missing_connected' : 'alarm.settings.missing') }}</p>
    @endif

    @if ($connected)
        {{-- The browser found no app to open: then "on" would not be true. --}}
        @unless ($missing)
            <dl class="ac-facts">
                <div>
                    <dt>{{ __('alarm.settings.this_phone') }}</dt>
                    <dd><span class="ov-status ov-status-yes">{{ svg('heroicon-o-check', '', ['aria-hidden' => 'true']) }}{{ __('alarm.settings.on') }}</span></dd>
                </div>
            </dl>
        @endunless
        <div class="mh-actions">
            <a href="{{ $openUrl }}" class="ov-btn ov-btn-main">{{ __('alarm.settings.open') }}</a>
            @if ($downloadUrl !== null)
                <a href="{{ $downloadUrl }}" class="ov-btn">{{ __('alarm.settings.newest') }}</a>
            @endif
        </div>
        @if ($downloadUrl !== null)
            <p class="ov-note ac-under">{{ __('alarm.settings.newest_hint') }}</p>
        @endif
    @else
        <ol class="ov-phone-steps">
            @foreach (['download', 'allow', 'sign_in', 'turn_on'] as $step)
                <li>{{ __('alarm.settings.steps.'.$step) }}</li>
            @endforeach
        </ol>
        <div class="mh-actions">
            <a href="{{ $downloadUrl }}" class="ov-btn ov-btn-main">{{ __('alarm.settings.download') }}</a>
            <a href="{{ $openUrl }}" class="ov-btn">{{ __('alarm.settings.have_it') }}</a>
        </div>
    @endif
</section>
@endif

@if ($iphoneInstallUrl !== null)
    <section id="duty-alarm-iphone" aria-labelledby="duty-alarm-iphone-heading" class="ov-card ov-phone" data-iphone-only hidden>
        <h2 id="duty-alarm-iphone-heading" class="ov-title">{{ __('alarm.settings.heading') }}</h2>
        <p class="ov-note ac-hint">{{ __('alarm.settings.about') }} {{ __('alarm.settings.needs_app') }}</p>
        <p class="ov-phone-note">{{ __('alarm.settings.iphone.registered') }}</p>
        <ol class="ov-phone-steps">
            @foreach (['safari', 'install', 'sign_in', 'turn_on'] as $step)
                <li>{{ __('alarm.settings.iphone.steps.'.$step) }}</li>
            @endforeach
        </ol>
        <div class="mh-actions">
            <a href="{{ $iphoneInstallUrl }}" class="ov-btn ov-btn-main">{{ __('alarm.settings.download') }}</a>
        </div>
    </section>
@endif
