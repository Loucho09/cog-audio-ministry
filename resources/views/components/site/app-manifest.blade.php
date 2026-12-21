{{-- Lets people put the site on their phone like an app (public/app.webmanifest, brain/Features/phone-push.md). Only on the login page and
     signed-in pages, so visitors are never asked to install. --}}
<link rel="manifest" href="{{ asset('app.webmanifest') }}">
{{-- iPhone home screen: opens full screen with its own name (iOS reads these next to the manifest). --}}
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="COG Audio">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
