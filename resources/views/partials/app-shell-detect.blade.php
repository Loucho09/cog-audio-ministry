{{-- App shell detection (Android app = Trusted Web Activity, iPhone app = web view whose user agent has COGAudioApp-iOS, installed PWA). Marks this tab with sessionStorage
     "cog-in-app" so it sticks for the app's tab only (sessionStorage is per tab, never shared with the phone's browser).
     With redirect => true (homepage only) a guest inside the app is sent to the login page instead of the public homepage.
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
    if (inApp) { location.replace(@js(route('login'))); }
@endif
})();
</script>
