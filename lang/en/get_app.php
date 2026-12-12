<?php

// Public "Get the COG Audio app" page (resources/views/get-app/show.blade.php, brain/Features/iphone-app.md). Tagalog copy lives in lang/tl/get_app.php.

return [
    'title' => 'Get the COG Audio app',
    'description' => 'Get the COG Audio Ministry app on your Android phone or iPhone: your duties, schedule and reminders in one place.',
    'lead' => 'Your duties, schedule and reminders on your phone. For members of the Audio Ministry.',

    'in_app' => 'You already have the app.',
    'dashboard' => 'Go to your dashboard',

    'android' => [
        'heading' => 'Android',
        'button' => 'Download the app',
        'steps' => [
            'open' => 'Tap "Download the app", then open the file.',
            'allow' => 'If your phone asks, allow this browser to install apps.',
            'sign_in' => 'Open COG Audio and log in.',
        ],
        'soon' => 'The Android app is coming soon. Please check this page again later.',
    ],

    'iphone' => [
        'heading' => 'iPhone',
        'button' => 'Install the app',
        'registered' => 'Only iPhones registered by the ministry can install the app. Ask your branch admin to register your iPhone first.',
        'steps' => [
            'safari' => 'Open this page in Safari.',
            'install' => 'Tap "Install the app", then tap Install.',
            'sign_in' => 'Open COG Audio from your home screen and log in.',
        ],
        'home_screen' => [
            'safari' => 'Open this page in Safari.',
            'share' => 'Tap the Share button, then "Add to Home Screen".',
            'sign_in' => 'Open COG Audio from your home screen and log in.',
        ],
        'home_screen_note' => 'This way there is no loud duty alarm. Phone messages work on iOS 16.4 and later.',
    ],

    'computer' => 'On a computer? Open this address on your phone:',
    'member' => 'Already a member?',
    'log_in' => 'Log in',
];
