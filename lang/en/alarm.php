<?php

// Duty alarm of the Android app: the "Connect this phone?" pages (resources/views/alarm) and its card in settings (components/duty-alarm). Tagalog copy lives in lang/tl/alarm.php.

return [
    'connect' => [
        'title' => 'Connect this phone?',
        'text' => 'The COG Audio app will see your next duties, so it can ring before they start.',
        // No dot: a name can end with one ("Jr.").
        'who' => 'You are signed in as :name',
        'button' => 'Connect this phone',
        'busy' => 'Connecting…',
    ],

    'open' => [
        'title' => 'One more step',
        'text' => 'Tap the button to go back to the app and finish.',
        'button' => 'Open COG Audio',
        'help' => 'The button works for :minutes minutes. If nothing happens, start again from the app.',
    ],

    'from_app' => [
        'title' => 'Open this from the app',
        'text' => 'To connect a phone, open the COG Audio app on that phone and turn on the duty alarm.',
    ],

    'home' => 'Go to home',

    // The card in settings: Android phones, iPhones and the iPhone app.
    'settings' => [
        'heading' => 'Duty alarm',
        'about' => 'Rings before every duty you accepted, also when this phone is on silent.',
        'this_phone' => 'This phone',
        'on' => 'On for this phone',
        'in_app' => 'In the app you can pick how early it rings, test it or turn it off.',
        'open' => 'Open the alarm',
        'newest' => 'Download the newest app',
        'newest_hint' => 'The app tells you when there is a newer version. Download it and open the file. Your alarm stays on.',
        'needs_app' => 'It needs the COG Audio app on this phone.',
        'steps' => [
            'download' => 'Tap "Download the app", then open the file.',
            'allow' => 'If your phone asks, allow your browser to install apps.',
            'sign_in' => 'Open COG Audio and sign in.',
            'turn_on' => 'Come back here, tap "I already have the app" and turn the alarm on. You can also hold the app icon and tap "Duty alarm".',
        ],
        'download' => 'Download the app',
        'have_it' => 'I already have the app',
        'missing' => 'The app is not on this phone. Follow the steps here first.',
        'missing_connected' => 'The app is not on this phone any more, so the alarm cannot ring here.',
        // iPhone (brain/Features/iphone-app.md): install steps in Safari, and the "newest app" hint inside the iPhone app.
        'iphone' => [
            'registered' => 'Only iPhones registered by the ministry can install the app. Ask your branch admin to register your iPhone first.',
            'steps' => [
                'safari' => 'Open this page in Safari.',
                'install' => 'Tap "Download the app", then tap Install.',
                'sign_in' => 'Open COG Audio from your home screen and sign in.',
                'turn_on' => 'In the app, go to Settings and tap "Open the alarm" to turn it on.',
            ],
            'newest_hint' => 'The app tells you when there is a newer version. Tap the button and install it. Your alarm stays on.',
        ],
    ],

    // The app sent a code that is wrong, used or too old.
    'refused' => 'This did not work. Please connect again from the app.',
];
