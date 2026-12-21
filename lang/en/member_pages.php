<?php

// The member pages in the menu (route member.page). Home keeps what needs the member now; these hold the rest.
return [
    'duties' => ['title' => 'My schedule', 'lead' => "Your duties and each branch's services."],
    'days-off' => ['title' => "Days I can't serve", 'lead' => 'Mark the days you are away, so your admin knows before making the schedule.'],
    'training' => ['title' => 'My training', 'lead' => 'The skills on your training record.'],
    'announcements' => ['title' => 'Announcements', 'lead' => 'News for the team. Messages pinned by your admin stay on Home.'],
    'invite' => ['title' => 'Invite a friend', 'lead' => 'Share your own join link with someone who would like to serve.'],
    'branch' => ['title' => 'My branch', 'lead' => 'Your branch and how to reach it.'],
    'me' => ['title' => 'Me', 'lead' => 'Your profile and every other page for members.'],
    'kicker' => 'Member',
    'menu' => 'Member pages',
    'announcements_link' => 'Announcements',
    'invite_link' => 'Invite a friend',
    'branch_link' => 'My branch',
    'settings_link' => 'Settings',
    'simulator_link' => 'Mixer simulator',
    // The grouped list on the Me page (partials/member-b/shortcuts.blade.php).
    'groups' => ['duties' => 'My duties', 'team' => 'Learn and connect', 'account' => 'Account'],
    'hints' => [
        'schedule' => 'Every duty coming up',
        'days_off' => 'Let your admin know when you are away',
        'gear' => 'Scan a sticker to borrow or return',
        'training' => 'The skills on your record',
        'simulator' => 'Practise on the virtual mixer, with your own song',
        'announcements' => 'News for the team',
        'invite' => 'Share your own join link',
        'branch' => 'Your branch and how to reach it',
        'profile' => 'Your photo and contact details',
        'settings' => 'Your account choices',
        'password' => 'Keep your account safe',
    ],
];
