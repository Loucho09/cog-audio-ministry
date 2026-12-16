<?php

// Member walkthrough (brain/Features/walkthrough.md, App\Support\Walkthrough). Tagalog: lang/tl/walkthrough.php.

return [
    'label' => 'Quick tour',
    'next' => 'Next',
    'back' => 'Back',
    'skip' => 'Skip',
    'done' => 'Done',
    'step' => 'Step :n of :total',
    'settings_tour' => 'Show me Settings',

    'home' => [
        'welcome' => ['title' => 'Welcome to COG Audio', 'body' => 'A quick look around. It takes about a minute, and you can skip anytime.'],
        'next_duty' => ['title' => 'Your next duty', 'body' => 'Your next service shows here. If it needs your answer, you reply right on this card.'],
        'duties' => ['title' => 'Duties', 'body' => 'All your duties and the service schedule, plus swaps when you can\'t make it.'],
        'scan' => ['title' => 'Scan gear', 'body' => 'Scan the QR label on equipment to borrow it or give it back.'],
        'alerts' => ['title' => 'Alerts', 'body' => 'New duties, reminders, swaps and announcements show up here.'],
        'tiles' => ['title' => 'Quick actions', 'body' => 'Swap a duty, invite a friend to join, or tell us about a problem.'],
        'me' => ['title' => 'Me', 'body' => 'Your profile, days you can\'t serve, training, announcements, your branch and Settings.'],
        'phone' => ['title' => 'Messages on this phone', 'body' => 'Turn these on to get duty reminders even when the site is closed.'],
        'end' => ['title' => 'You\'re all set', 'body' => 'Want a quick look at Settings too? You can take these tours again from Settings anytime.'],
    ],

    'settings' => [
        'welcome' => ['title' => 'Your Settings', 'body' => 'Here you choose how the site looks and how we reach you.'],
        'language' => ['title' => 'Language', 'body' => 'Use the site and your emails in English or Tagalog.'],
        'appearance' => ['title' => 'Light or dark', 'body' => 'Pick a look, or let it follow your phone.'],
        'account' => ['title' => 'Name, email and password', 'body' => 'These live on your profile page. This link takes you there.'],
        'emails' => ['title' => 'Emails', 'body' => 'Choose which emails you get, then tap Save.'],
        'app' => ['title' => 'The COG Audio app', 'body' => 'Get the app on your phone, or update it.'],
        'arrival' => ['title' => 'Church arrival alerts', 'body' => 'A short welcome on your phone when you arrive at church.'],
        'phone' => ['title' => 'This phone', 'body' => 'Turn duty messages on or off for this phone, and send yourself a test.'],
        'alarm' => ['title' => 'Duty alarm', 'body' => 'An alarm that rings before every duty you accepted, from the COG Audio app.'],
        'security' => ['title' => 'Security', 'body' => 'Add a recovery email so you can get back in if you lose your main email.'],
        'end' => ['title' => 'That\'s Settings', 'body' => 'You can take the tours again from the Quick tour card on this page.'],
    ],

    // The card in Settings that starts the tours again.
    'card' => [
        'heading' => 'Quick tour',
        'hint' => 'A short walk through the site and its settings.',
        'home' => 'Tour the home page',
        'settings' => 'Tour Settings',
    ],
];
