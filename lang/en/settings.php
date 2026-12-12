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
];
