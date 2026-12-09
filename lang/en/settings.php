<?php

// Account settings page (resources/views/settings/edit.blade.php). Tagalog copy lives in lang/tl/settings.php.

return [
    'title' => 'Settings',
    'lead' => 'Choose how the app looks and talks to you. Only you can change these.',
    'link' => 'Settings',

    'language' => [
        'label' => 'CH 01 — LANGUAGE',
        'heading' => 'Language',
        'hint' => 'Used for the app and the emails we send you.',
        'en' => 'English',
        'tl' => 'Tagalog',
    ],

    'appearance' => [
        'label' => 'CH 02 — APPEARANCE',
        'heading' => 'Appearance',
        'hint' => 'Follows you on every phone and computer you sign in on.',
        'system' => 'Same as my device',
        'light' => 'Light',
        'dark' => 'Dark',
    ],

    'emails' => [
        'label' => 'CH 03 — EMAILS',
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
        'label' => 'CH 04 — ACCOUNT',
        'heading' => 'Name, email and password',
        'hint' => 'Change these on your profile page.',
        'link' => 'Open profile',
    ],

    'contact' => [
        'label' => 'CH 05 — CONTACT',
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

    'save' => 'Save settings',
    'saving' => 'Saving…',
    'saved' => 'Settings saved.',
    'theme_saved' => 'Theme saved to your account.',
];
