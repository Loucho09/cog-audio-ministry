<?php

// Phone messages: the dashboard card, the "This phone" card in settings and the test message (components/phone-push.blade.php).
// Tagalog copy lives in lang/tl/phone_push.php.

return [
    'offer' => [
        'title' => 'Get duty messages on this phone',
        'hint' => 'See new duties and reminders even when the site is closed.',
    ],

    'install' => [
        'title' => 'Get duty messages on this iPhone',
        'share' => 'Tap Share, then "Add to Home Screen".',
        'open' => 'Open COG Audio from your home screen and sign in there.',
        'turn_on' => 'Tap "Turn on".',
        'version' => 'Needs iOS 16.4 or newer.',
    ],

    'turn_on' => 'Turn on',
    'turning_on' => 'Turning on…',
    'turn_off' => 'Turn off',
    'turning_off' => 'Turning off…',
    'later' => 'Not now',

    'settings' => [
        'heading' => 'This phone',
        'intro' => 'Your bell messages can also show up on this phone, even when the site is closed. This does not change your emails.',
        'label' => 'Phone messages',
        'checking' => 'Checking…',
        'on' => 'On for this phone',
        'off' => 'Off for this phone',
        'blocked' => 'Blocked',
        'unsupported' => 'Not available',
        'no_script' => 'Turn on JavaScript in your browser to use phone messages.',
    ],

    'now_on' => 'Done. Phone messages are on for this phone.',
    'now_off' => 'Done. Phone messages are off for this phone.',
    'not_allowed' => 'Not turned on. Tap "Turn on" again, then tap "Allow".',
    'blocked' => 'You blocked messages for this site. Allow them in your browser settings.',
    'unsupported' => "This browser can't get phone messages. Try Chrome on Android, or Safari on iPhone.",
    'failed' => 'That did not work. Please reload the page and try again.',
    'too_many' => 'Too many tries. Please wait a minute, then try again.',

    'test' => [
        'send' => 'Send a test message',
        'sending' => 'Sending…',
        'sent' => 'Sent. It should show up on this phone in a moment.',
        'not_sent' => 'The test message was not sent. Please try again later.',
        'gone' => 'This phone was turned off. Tap "Turn on" to turn it on again.',
        'title' => 'It works!',
        'body' => 'You will get your duty messages on this phone.',
    ],
];
