{{-- Public "Get the COG Audio app" page (brain/Features/iphone-app.md). Built by GetAppController.
     The server renders every part; the small script below keeps only the Android or the iPhone part on a phone. On a computer, and without
     JS, every part shows. Inside either app (class "in-app" from partials/app-shell-detect) only the "You already have the app" note shows.
     Props: androidUrl (AndroidApp::downloadUrl), iphoneUrl (IphoneApp::installUrl), both null while not set.
     Styles: the "Get the app page" block in resources/css/immersive.css. --}}
<x-guest-layout :title="__('get_app.title')" :description="__('get_app.description')" :immersive="true" :indexable="true">
    <h1 id="page-title" class="imm-login-h1">{{ __('get_app.title') }}</h1>
    <p class="imm-login-lead">{{ __('get_app.lead') }}</p>

    <div class="imm-app-inapp">
        <p class="imm-app-note">{{ __('get_app.in_app') }}</p>
        <a class="imm-login-submit imm-app-btn" href="{{ route('dashboard') }}">{{ __('get_app.dashboard') }}</a>
    </div>

    <div class="imm-app-parts" data-get-app data-app-hide>
        <section class="imm-app-part" data-device="android" aria-labelledby="get-app-android">
            <h2 id="get-app-android" class="imm-app-h2 imm-mono">{{ __('get_app.android.heading') }}</h2>
            @if ($androidUrl !== null)
                <ol role="list" class="imm-app-steps">
                    @foreach (['open', 'allow', 'sign_in'] as $step)
                        <li>{{ __('get_app.android.steps.'.$step) }}</li>
                    @endforeach
                </ol>
                <a class="imm-login-submit imm-app-btn" href="{{ $androidUrl }}" data-android-download>{{ __('get_app.android.button') }}</a>
            @else
                <p class="imm-app-note">{{ __('get_app.android.soon') }}</p>
            @endif
        </section>

        <section class="imm-app-part" data-device="iphone" aria-labelledby="get-app-iphone">
            <h2 id="get-app-iphone" class="imm-app-h2 imm-mono">{{ __('get_app.iphone.heading') }}</h2>
            @if ($iphoneUrl !== null)
                <p class="imm-app-note">{{ __('get_app.iphone.registered') }}</p>
                <ol role="list" class="imm-app-steps">
                    @foreach (['safari', 'install', 'sign_in'] as $step)
                        <li>{{ __('get_app.iphone.steps.'.$step) }}</li>
                    @endforeach
                </ol>
                <a class="imm-login-submit imm-app-btn" href="{{ $iphoneUrl }}" data-iphone-install>{{ __('get_app.iphone.button') }}</a>
            @else
                <ol role="list" class="imm-app-steps" data-iphone-home-screen>
                    @foreach (['safari', 'share', 'sign_in'] as $step)
                        <li>{{ __('get_app.iphone.home_screen.'.$step) }}</li>
                    @endforeach
                </ol>
                <p class="imm-app-note">{{ __('get_app.iphone.home_screen_note') }}</p>
            @endif
        </section>

        <section class="imm-app-part" data-device="computer" aria-label="{{ __('get_app.computer') }}">
            <p class="imm-app-note">{{ __('get_app.computer') }}</p>
            <p class="imm-app-url imm-mono">{{ route('app.get') }}</p>
        </section>
    </div>

    <p class="imm-login-foot" data-app-hide>
        {{ __('get_app.member') }}
        <a href="{{ route('login') }}">{{ __('get_app.log_in') }}</a>
    </p>

    {{-- On a phone keep only its own part. Same Android rule as resources/js/android-app.js. --}}
    <script>
    (function () {
        var ua = navigator.userAgent || '';
        var android = /Android/i.test(ua) || (navigator.userAgentData && navigator.userAgentData.platform === 'Android');
        var device = android ? 'android' : (/iPhone|iPod/.test(ua) ? 'iphone' : 'computer');
        if (device === 'computer') { return; }
        document.querySelectorAll('[data-get-app] [data-device]').forEach(function (part) {
            if (part.getAttribute('data-device') !== device) { part.hidden = true; }
        });
    })();
    </script>
</x-guest-layout>
