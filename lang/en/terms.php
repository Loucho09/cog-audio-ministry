<?php

// Plain words for the app (brain/Glossary.md, approved 2026-12-01).
// Use __('terms.<key>') in every user-facing label. Enum values, columns and routes stay as they are.
// Keys under status groups are the exact enum / constant values.

return [

    // Tone words for <x-status-pill> (brain/Decisions/simple-ux-principles.md).
    'tone' => [
        'done' => 'Done',
        'needs_you' => 'Needs you',
        'waiting' => 'Waiting',
        'info' => 'Info',
    ],

    // Screen-reader words for <x-step-tracker> (read after the step name, never shown).
    'step' => [
        'done' => 'done',
        'current' => 'current step',
        'next' => 'next',
        'label' => 'Progress',
    ],

    // Things (the nouns and buttons people see).
    'things' => [
        'duty' => 'Duty',
        'spot' => 'Spot',
        'empty_spot' => 'Empty spot',
        'cover' => 'Cover',
        'ask_cover' => 'Ask someone to cover',
        'needs_cover' => 'Duties that need cover',
        'i_can_cover' => 'I can cover',
        'service' => 'Service',
        'create_services' => "Create this month's services",
        'cant_serve' => "Days I can't serve",
        'add_cant_serve' => "Add a day I can't serve",
        'borrow' => 'Borrow',
        'bring_back' => 'Bring back',
        'bring_back_by' => 'Bring back by',
        'how_is_it' => 'How is it?',
        'gear_stickers' => 'Gear stickers',
        'scan_gear' => 'Scan gear',
        'join_request' => 'Request to join',
        'people_join' => 'People who want to join',
        'training' => 'Training',
        'skill' => 'Skill',
        'trained_by' => 'Trained by',
        'announcement' => 'Announcement',
    ],

    // DutyStatus values.
    'duty' => [
        'assigned' => 'Please reply',
        'accepted' => "You're serving",
        'declined' => "Can't make it",
        'swap_requested' => 'Looking for cover',
        'swapped' => 'Covered',
    ],

    // SwapStatus values.
    'swap' => [
        'open' => 'Looking for cover',
        'claimed' => 'Waiting for admin OK',
        'approved' => 'Covered',
        'rejected' => 'Not approved',
        'cancelled' => 'Cancelled',
    ],

    // EquipmentStatus values.
    'equipment' => [
        'available' => 'Ready to borrow',
        'borrowed' => 'Borrowed',
        'maintenance' => 'Being fixed',
        'retired' => 'Not in use',
    ],

    // ReturnCondition values. Labels say exactly what the value means (owner decision 2026-12-01).
    'return_condition' => [
        'ok' => 'Good',
        'missing_parts' => 'Missing a part',
        'damaged' => 'Damaged',
    ],

    // TrainingLevel values.
    'training_level' => [
        'learning' => 'Still learning',
        'assisted' => 'Can do with help',
        'solo' => 'Can do alone',
    ],

    // JoinApplication status values (App\Models\JoinApplication::STATUS_*).
    'join' => [
        'pending' => 'Waiting for review',
        'approved' => 'Welcomed',
        'rejected' => 'Not this time',
    ],

    // Announcement status values (App\Models\Announcement::STATUS_*).
    'announcement' => [
        'draft' => 'Draft',
        'scheduled' => 'Scheduled',
        'live' => 'Posted',
        'expired' => 'Ended',
    ],

    // Member home "What do I need to do?" (App\Services\MemberTodo).
    'todo' => [
        'heading' => 'What do I need to do?',
        'all_set' => "You're all set. Salamat!",
        'all_set_hint' => 'Nothing needs you right now. New things will show up here.',
        'accept' => 'Accept',
        'other_choices' => 'Other choices',
        'got_it' => 'Got it',
        'overdue' => 'Overdue',
        'duty_reply_hint' => 'Can you serve as :role?',
        'next_duty_hint' => "You're serving as :role. See you there!",
        'see_duties' => 'See my duties',
        'cover_title' => ':count duty needs cover|:count duties need cover',
        'cover_hint' => "A teammate can't serve. Can you take it?",
        'see_cover' => 'See who needs cover',
        'gear_hint' => 'Please bring it back when you are done.',
        'gear_overdue_hint' => 'This was due back. Please bring it back today.',
        'borrowed_since' => 'Since :when',
    ],

    // Admin home "What needs you today?" (App\Services\AdminTodo).
    'inbox' => [
        'label' => 'To do',
        'heading' => 'What needs you today?',
        'all_clear' => 'Nothing needs you right now. Salamat!',
        'all_clear_hint' => 'New things will show up here.',
        'all_branches' => 'All branches',
        'see_requests' => 'Review requests',
        'approve_covers' => 'Approve covers',
        'fill_spots' => 'Fill the spots',
        'see_spots' => 'See empty spots',
        'see_gear' => 'See gear',
        'finish_drafts' => 'Finish drafts',
        'join_requests_title' => ':count person wants to join|:count people want to join',
        'join_requests_hint' => 'Say welcome, or not this time.',
        'cover_approvals_title' => ':count cover is waiting for your OK|:count covers are waiting for your OK',
        'cover_approvals_hint' => 'A teammate offered to cover. Please approve it.',
        'declined_duties_title' => ":count duty can't be made|:count duties can't be made",
        'declined_duties_hint' => 'Someone said no, and the spot is still empty.',
        'empty_spots_title' => ':count empty spot in the next 2 weeks|:count empty spots in the next 2 weeks',
        'empty_spots_hint' => 'Pick someone for each empty spot.',
        'gear_overdue_title' => ':count piece of gear is overdue|:count pieces of gear are overdue',
        'gear_overdue_hint' => 'It was due back. Please remind the borrower.',
        'announcement_drafts_title' => ':count draft is not posted yet|:count drafts are not posted yet',
        'announcement_drafts_hint' => 'Finish and post it, or delete it.',
    ],
];
