<?php

// Email text for member notifications (app/Notifications). Sent in the recipient's language
// (User::preferredLocale). Tagalog: lang/tl/mail_text.php. In-app (bell) messages stay as stored.

return [
    'hello' => 'Hello :name,',
    'duty' => 'Duty',
    'event' => 'Event',
    'when' => 'When',
    'where' => 'Where',
    'status' => 'Status',
    'open_dashboard' => 'Open my dashboard',
    'date_tbc' => 'a date to be confirmed',

    // Under every button. Mail apps turn links off in the Spam folder, so it also names the site to type in.
    'button_fallback' => 'Button not working? Move this email from Spam to your inbox, or type :site in your browser and log in.',
    // Emails with a secret one-time link (set or reset password, confirm email): only the full link works.
    'button_fallback_secret' => 'Button not working? Move this email from Spam to your inbox, or copy this link into your browser:',

    // The label in the dark band of every email: "CH 01 — Duty" (App\Enums\MailChannel).
    'channel' => [
        'duty' => 'Duty',
        'announcement' => 'Announcement',
        'account' => 'Account',
        'applications' => 'Applications',
        'gear' => 'Gear',
        'team' => 'Team',
    ],

    'assigned' => [
        'subject' => 'New duty: :role',
        'intro' => 'You have been given a duty. Thank you for serving.',
        'outro' => 'Please open your dashboard to accept or decline.',
    ],

    // Several duties in one message (DutiesAssigned).
    'assigned_many' => [
        'subject' => 'You have :count duty|You have :count duties',
        'intro' => 'These are your new duties. Thank you for serving.',
        'outro' => 'Please open your dashboard to accept or decline each one.',
    ],

    // The same two messages for a regular volunteer, whose duty is already accepted (DutyAssignment::arrivedAccepted).
    // "message" is the bell, pop-up and phone text.
    'serving' => [
        'subject' => "You're serving: :role",
        'message' => "You're serving as :role for :event on :when. Can't make it? Open your dashboard.",
        'intro' => "You're serving on this date. It's already accepted. Thank you for serving.",
        'outro' => "Can't make it? Open your dashboard and tap “I can't”.",
    ],
    'serving_many' => [
        'subject' => "You're serving on this date|You're serving on these dates",
        'message' => "You're serving on this date. Can't make it? Open your dashboard.|You're serving on these dates. Can't make one? Open your dashboard.",
        'intro' => 'These duties are already accepted. Thank you for serving.',
        'outro' => "Can't make one? Open your dashboard and tap “I can't” on that date.",
    ],

    // An admin took the member off a duty they were already told about (DutyRemoved).
    'removed' => [
        'subject' => 'Off duty: :role',
        'line' => "You're off :role for :event on :when.",
        'outro' => 'No need to come for this one.',
    ],

    'reminder' => [
        'subject' => 'Reminder: :role :phrase',
        'title' => 'You\'re serving :phrase',
        'intro' => 'Thank you for serving.',
        'tomorrow' => 'tomorrow',
        'today' => 'today',
        'message' => "Reminder: you're serving :phrase as :role at :event, :when, :place.",
        'date_tbc' => 'a date to be confirmed',
        'soon' => 'in about :count hour|in about :count hours',
    ],

    'swap' => [
        'requested_subject' => 'Can you cover? :role',
        'requested' => ":offerer can't serve:why and asked you to cover :what. Open your dashboard to say yes.",
        'requested_status' => 'Waiting for your answer',
        'claimed_subject' => 'Someone offered to cover: :role',
        'claimed' => ':claimer offered to cover your :what. Waiting for an admin to approve.',
        'waiting_admin' => 'Waiting for admin approval',
        'admin_claimed_subject' => 'Cover needs approval: :role',
        'admin_claimed' => ":claimer offered to cover :offerer's :what. Please approve or reject.",
        'open_swaps' => 'Open swaps',
        'approved_subject' => 'Cover approved: :role',
        'approved_offerer' => 'Your cover request was approved. :claimer now covers :what. You are released from this duty.',
        'approved_claimer' => 'Your cover offer was approved. You now have :what.',
        'approved_status' => 'Approved',
        'rejected_subject' => 'Cover not approved: :role',
        'rejected_offerer' => 'Your cover request was not approved. You are still on duty for :what.',
        'rejected_other' => 'The cover for :what was not approved. :offerer stays on this duty.',
        'rejected_status' => 'Rejected',
        'what' => ':role for :event on :when',
    ],

    // To branch admins when a member says "I can't" (DutyDeclined).
    'declined' => [
        'subject' => "Can't make it: :role",
        'someone' => 'A member',
        'reason' => ' Reason: :reason.',
        'message' => ":who can't make it (:role, :event, :when).:why Please find someone.",
        'action' => 'Open the week board',
    ],

    // To branch admins when a member accepts a duty (DutyAccepted).
    'accepted' => [
        'subject' => 'Accepted: :who, :role',
        'message' => ':who accepted :role for :event.',
        'action' => 'Open the week board',
    ],

    // Gear return reminder (GearReturnReminder).
    'gear' => [
        'subject' => 'Please return :item',
        'message' => 'Please return :item to the audio team. Thank you!',
        'action' => 'See my dashboard',
    ],

    'announcement' => [
        'subject' => 'Announcement: :title',
        'private_subject' => 'A message for you: :title',
    ],
];
