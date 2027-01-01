{{-- App shell detection (Android app = Trusted Web Activity, iPhone app = web view whose user agent has COGAudioApp-iOS, installed PWA). Marks this tab with sessionStorage
     "cog-in-app" so it sticks for the app's tab only (sessionStorage is per tab, never shared with the phone's browser).
     With redirect => true (homepage only) a guest inside the app is sent to the login page instead of the public homepage.
     Opened from a link outside the app, they get a choice instead (partials/app-link-choice); "See the website" keeps the
     homepage for the rest of that app session (sessionStorage cog-site-mode). "Always" is kept in localStorage cog-link-choice.
     The redirect is not output for signed-in users (the server already redirects them) or during the admin site preview.
     In the app, <html> gets the class "in-app", which hides anything marked data-app-hide (the login page's Home button). --}}
@php
    $redirectGuest = ($redirect ?? false) && auth()->guest() && ! \App\Support\SitePreview::active();
@endphp
<style>.in-app [data-app-hide] { display: none !important; }</style>
<script data-app-shell-detect @if ($redirectGuest) data-app-shell-redirect @endif>
(function () {
    var mq = function (m) { return window.matchMedia && window.matchMedia('(display-mode: ' + m + ')').matches; };
    // Only our own Android app counts: the Google app also opens results with an android-app:// referrer
    // (android-app://com.google.android.googlequicksearchbox/), and those visitors must see the homepage.
    var app = @js('android-app://'.config('ministry.android.package'));
    var fromApp = document.referrer === app || document.referrer.indexOf(app + '/') === 0;
    var inApp = mq('standalone') || fromApp || navigator.userAgent.indexOf('COGAudioApp-iOS/') !== -1;
    try {
        if (inApp) { sessionStorage.setItem('cog-in-app', '1'); }
        else if (sessionStorage.getItem('cog-in-app') === '1') { inApp = true; }
    } catch (e) {}
    if (inApp) { document.documentElement.classList.add('in-app'); }
@if ($redirectGuest)
    // A guest on the homepage inside the app goes to the login page. When a link from outside (a Google result) opened
    // the app, they choose instead: Log in or See the website (partials/app-link-choice), unless they ticked "Always".
    if (inApp) {
        var pick = null, siteMode = false;
        try { pick = localStorage.getItem('cog-link-choice'); siteMode = sessionStorage.getItem('cog-site-mode') === '1'; } catch (e) {}
        if (fromApp && !siteMode && pick === 'site') {
            try { sessionStorage.setItem('cog-site-mode', '1'); } catch (e) {}
        } else if (fromApp && !siteMode && pick !== 'login') {
            document.documentElement.classList.add('app-choose');
        } else if (!siteMode) {
            window.cogAppRedirecting = true; // the homepage intro waits for the login page (components/immersive/intro)
            location.replace(@js(route('login')));
        }
    }
@endif
})();
</script>
