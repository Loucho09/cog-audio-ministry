<?php

// Account settings page (resources/views/settings/edit.blade.php). Tagalog copy lives in lang/tl/settings.php.

return [
    'title' => 'Settings',
    'lead' => 'Choose how the app looks and talks to you. Only you can change these.',
    'link' => 'Settings',

    'language' => [
        'heading' => 'Language',
        'hint' => 'Used for the app and the emails we send you.',
        'en' => 'English',
        'tl' => 'Tagalog',
    ],

    'appearance' => [
        'heading' => 'Appearance',
        'hint' => 'Follows you on every phone and computer you sign in on.',
        'system' => 'Same as my device',
        'light' => 'Light',
        'dark' => 'Dark',
    ],

    'emails' => [
        'heading' => 'Emails',
        'hint' => 'You always see updates in the app (the bell). Emails about your password and account are always sent.',
        'duty' => 'New duties and replies',
        'duty_hint' => 'When you are given a duty, or someone replies to one.',
        'swaps' => 'Cover requests',
        'swaps_hint' => 'When someone asks for cover, offers to cover, or a cover is approved.',
        'reminders' => 'Reminders',
        'reminders_hint' => 'The day before and :hours hours before your duty, and gear to bring back.',
        'announcements' => 'Announcements',
        'announcements_hint' => 'When your admin posts news and asks to email it.',
        'all_off' => 'All emails are off for your account right now. Turn them back on in your profile.',
        'all_off_link' => 'Open profile',
    ],

    'account' => [
        'heading' => 'Name, email and password',
        'hint' => 'Change these on your profile page.',
        'link' => 'Open profile',
    ],

    'contact' => [
        'heading' => 'Contact number',
        'intro' => 'Optional. Your branch admin and the ministry head can see it so they can reach you about duties. We never send texts and it is not used to sign in.',
        'current' => 'Saved number',
        'none' => 'Not added yet',
        'field' => 'Mobile number',
        'hint' => 'Philippine mobile, like 0917 123 4567 or +63 917 123 4567.',
        'clear_hint' => 'Leave it empty and save to remove your number.',
        'invalid' => 'Please enter a Philippine mobile number, like 0917 123 4567.',
        'save' => 'Save number',
        'saving' => 'Saving…',
        'saved' => 'Contact number saved.',
        'cleared' => 'Contact number removed.',
    ],

    'facebook' => [
        'heading' => 'Facebook profile',
        'intro' => 'Your branch admin and the ministry head can open it to know who you are and message you.',
        'current' => 'Saved link',
        'none' => 'Not added yet',
        'open' => 'Open profile',
        'field' => 'Facebook profile link',
        'hint' => 'Open your profile in Facebook and copy its link, like facebook.com/yourname.',
        'clear_hint' => 'Leave it empty and save to remove the link.',
        'save' => 'Save link',
        'saving' => 'Saving…',
        'saved' => 'Facebook link saved.',
        'cleared' => 'Facebook link removed.',
    ],

    'save' => 'Save settings',
    'saving' => 'Saving…',
    'saved' => 'Settings saved.',
    'theme_saved' => 'Theme saved to your account.',

    // Settings > The COG Audio app (resources/views/settings/app.blade.php) and its card on the settings page.
    'app' => [
        'card_heading' => 'The COG Audio app',
        'card_hint' => 'Get the app on your phone, or update it to the newest version.',
        'card_link' => 'Get or update the app',
        'title' => 'The COG Audio app',
        'lead' => 'Your duties, schedule and duty alarm on your phone. This page always has the newest version.',
        'back' => 'Back to settings',
        'newest' => 'Newest version: :version',
        'android' => [
            'heading' => 'Android',
            'button' => 'Download the newest app',
            'steps' => [
                'download' => 'Tap "Download the newest app", then open the file.',
                'allow' => 'If your phone asks, allow your browser to install apps.',
                'open' => 'Open COG Audio. If you already had it, you stay signed in and your alarm stays on.',
            ],
            'soon' => 'The Android app is not ready to download yet. Please check this page again later.',
        ],
        'iphone' => [
            'heading' => 'iPhone',
            'button' => 'Install the newest app',
            'registered' => 'Only iPhones registered by the ministry can install the app. Ask your branch admin to register your iPhone first.',
            'steps' => [
                'safari' => 'Open this page in Safari.',
                'install' => 'Tap "Install the newest app", then tap Install.',
                'open' => 'Open COG Audio from your home screen.',
            ],
            'home_screen' => [
                'safari' => 'Open this page in Safari.',
                'share' => 'Tap the Share button, then "Add to Home Screen".',
                'open' => 'Open COG Audio from your home screen and sign in.',
                'messages' => 'In Settings, tap "Turn on" under "This phone" and allow messages, for duty reminders (iOS 16.4 or later).',
                'arrival' => 'Turn on Church arrival alerts and tap "Allow location" to get a welcome when you open the app at church.',
            ],
        ],
        'updates' => [
            'heading' => 'Staying up to date',
            'app' => 'When there is a newer version, the app tells you. Come back to this page and download it again.',
            'install_over' => 'The new version installs over the old one, so you do not need to remove anything first.',
        ],
    ],
];
