<?php

// Thank-you notes and the branch Thanks wall (App\Services\ThankYouNotes, brain/Features/thank-you-notes.md).
return [
    // Alerts
    'alert' => ':name thanked you',

    // "Say thanks" on My schedule (partials/member-b/thanks-teammates.blade.php)
    'teammates_title' => 'Say thanks',
    'teammates_lead' => 'Thank someone you served with in the last :days days.',
    'say_thanks' => 'Say thanks',
    'say_thanks_to' => 'Say thanks to :name',

    // The form (resources/views/thanks/create.blade.php)
    'form_title' => 'Say thanks',
    'form_lead' => 'A short note to :name. It shows on your branch Thanks wall.',
    'served_at' => 'You served together at :event, :when.',
    'body_label' => 'Your note',
    'body_hint' => 'Up to :max characters.',
    'chars_left' => ':count characters left',
    'send' => 'Send thanks',
    'sending' => 'Sending…',
    'cancel' => 'Cancel',

    // Results and errors
    'sent' => 'Thank you sent to :name.',
    'hidden' => 'Hidden. It no longer shows on the wall.',
    'deleted' => 'Your note was deleted.',
    'body_invalid' => 'Please write a note of up to :max characters.',
    'limit' => 'You can send up to :count thank-you notes a day. Please try again tomorrow.',

    // The wall (partials/member-b/thanks-wall.blade.php)
    'wall_title' => 'Thanks wall',
    'wall_lead' => 'Notes of thanks between members of your branch.',
    'wall_empty' => 'No thank-you notes yet. Say thanks to someone you served with from My schedule.',
    'from_to' => ':sender to :recipient',
    'at_event' => 'At :event',
    'hide' => 'Hide',
    'hide_confirm' => 'Hide this note? It will no longer show on the wall.',
    'hide_label' => 'Hide the note from :name',
    'delete' => 'Delete',
    'delete_confirm' => 'Delete your note?',
    'delete_label' => 'Delete your note to :name',

    // Member home (partials/member-b/thanks-received.blade.php)
    'received_title' => 'Thanks you got',
    'received_from' => 'From :name',
    'see_wall' => 'See the Thanks wall',
];
