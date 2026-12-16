{{-- Settings > The COG Audio app. Built by SettingsAppController from the same config as the app's "newer version" check, so the buttons
     always point to the newest file. Props: androidUrl (AndroidApp::downloadUrl), androidVersion (AndroidApp::latestVersionName),
     iphoneUrl (IphoneApp::installUrl); each null while not set. --}}
<x-account-page :title="__('settings.app.title')" :sub="__('settings.app.lead')">
    <x-slot:actions>
        <a href="{{ route('settings.edit') }}" class="ov-btn" data-app-back>{{ __('settings.app.back') }}</a>
    </x-slot:actions>

    <section data-enter id="app-android" aria-labelledby="app-android-heading" class="ov-card ov-half" data-settings-app="android">
        <h2 id="app-android-heading" class="ov-title">{{ __('settings.app.android.heading') }}</h2>
        @if ($androidUrl !== null)
            @if ($androidVersion !== null)
                <p class="ac-value" data-app-version>{{ __('settings.app.newest', ['version' => $androidVersion]) }}</p>
            @endif
            <ol class="ov-phone-steps">
                @foreach (['download', 'allow', 'open'] as $step)
                    <li>{{ __('settings.app.android.steps.'.$step) }}</li>
                @endforeach
            </ol>
            <div class="mh-actions">
                <a href="{{ $androidUrl }}" class="ov-btn ov-btn-main" data-android-download>{{ __('settings.app.android.button') }}</a>
            </div>
        @else
            <p class="ov-note ac-hint">{{ __('settings.app.android.soon') }}</p>
        @endif
    </section>

    <section data-enter id="app-iphone" aria-labelledby="app-iphone-heading" class="ov-card ov-half" data-settings-app="iphone">
        <h2 id="app-iphone-heading" class="ov-title">{{ __('settings.app.iphone.heading') }}</h2>
        @if ($iphoneUrl !== null)
            <p class="ov-phone-note">{{ __('settings.app.iphone.registered') }}</p>
            <ol class="ov-phone-steps">
                @foreach (['safari', 'install', 'open'] as $step)
                    <li>{{ __('settings.app.iphone.steps.'.$step) }}</li>
                @endforeach
            </ol>
            <div class="mh-actions">
                <a href="{{ $iphoneUrl }}" class="ov-btn ov-btn-main" data-iphone-install>{{ __('settings.app.iphone.button') }}</a>
            </div>
        @else
            <ol class="ov-phone-steps">
                @foreach (['safari', 'share', 'open', 'messages', 'arrival'] as $step)
                    <li>{{ __('settings.app.iphone.home_screen.'.$step) }}</li>
                @endforeach
            </ol>
        @endif
    </section>

    <section data-enter aria-labelledby="app-updates-heading" class="ov-card">
        <h2 id="app-updates-heading" class="ov-title">{{ __('settings.app.updates.heading') }}</h2>
        <p class="ov-note">{{ __('settings.app.updates.app') }}</p>
        <p class="ov-note">{{ __('settings.app.updates.install_over') }}</p>
    </section>
</x-account-page>
