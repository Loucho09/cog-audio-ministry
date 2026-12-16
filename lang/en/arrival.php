<?php

// Church arrival alerts (brain/Features/arrival-alerts.md). Tagalog: lang/tl/arrival.php.

return [
    'default_title' => 'Welcome to :church',
    'default_message' => 'Glad you are here. Open the app to see today\'s duties.',

    // The card in member settings.
    'settings' => [
        'heading' => 'Church arrival alerts',
        'hint' => 'A short welcome on your phone when you arrive at one of our churches. On Android it comes from the COG Audio app. On iPhone it shows when you open the site at church.',
        'privacy' => 'Your phone checks where it is by itself. The site only learns which church you arrived at and when, never your location.',
        'on' => 'Arrival alerts are on',
        'off' => 'Arrival alerts are off',
        'turn_on' => 'Turn on',
        'turn_off' => 'Turn off',
        'saved_on' => 'Arrival alerts are on. Allow location when your phone asks.',
        'saved_off' => 'Arrival alerts are off.',
    ],

    // The website check (components/arrival-check, resources/js/arrival-check.js): Settings card part and the welcome pop-up.
    'web' => [
        'ask' => 'On iPhone, the welcome shows while this site is open at church. Allow location on this phone to use it.',
        'allow' => 'Allow location',
        'allowed' => 'Location is allowed on this phone. Open the site at one of our churches to see the welcome.',
        'check' => 'Check now',
        'checking' => 'Checking where you are…',
        'not_near' => 'You are not at one of our churches right now.',
        'here' => 'You are at one of our churches. You already got today\'s welcome.',
        'blocked' => 'Location is blocked for this site. Allow it in your phone\'s settings for Safari or your browser.',
        'failed' => 'Your phone could not find where it is. Please try again.',
        'open' => 'Open',
        'close' => 'Close',
    ],
];
