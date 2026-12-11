<?php

// Duty alarm of the Android app: the "Connect this phone?" pages (resources/views/alarm). Tagalog copy lives in lang/tl/alarm.php.

return [
    'connect' => [
        'title' => 'Connect this phone?',
        'text' => 'The COG Audio app will see your next duties, so it can ring before they start.',
        'who' => 'You are signed in as :name.',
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

    // The app sent a code that is wrong, used or too old.
    'refused' => 'This did not work. Please connect again from the app.',
];
