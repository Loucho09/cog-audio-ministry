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

    // Admin week board (App\Services\WeekBoard, resources/views/roster/board.blade.php).
    'board' => [
        'label' => 'Roster',
        'week_of' => 'Week of :date',
        'spots_empty' => ':count spot still empty|:count spots still empty',
        'all_filled' => 'Every spot has someone',
        'copy_last_week' => 'Copy last week',
        'send' => 'Send to members',
        'send_count' => 'Send to members (:count)',
        'nothing_to_send' => 'Everyone has been told',
        'prev_week' => 'Last week',
        'next_week' => 'Next week',
        'this_week' => 'This week',
        'branch' => 'Branch',
        'show' => 'Show',
        'no_services' => 'No services this week yet. Create this month\'s services in the admin panel.',
        'seat_yes' => 'Said yes',
        'seat_waiting' => 'Waiting',
        'seat_cover' => 'Looking for cover',
        'seat_declined' => "Can't make it",
        'seat_empty' => 'Empty',
        'legend' => 'Blue = said yes · grey = waiting · red = can\'t make it · dashed = empty',
        'tap_empty' => 'Tap an empty spot',
        'pick_title' => 'Tap an empty spot: :spot',
        'pick_hint' => 'Pick who serves. People who are away or busy cannot be picked.',
        'free' => 'free',
        'away' => 'away',
        'busy' => 'busy',
        'declined' => 'said no',
        'guest' => '+ Guest name',
        'guest_label' => 'Guest name',
        'guest_add' => 'Add guest',
        'close' => 'Close',
        'assigned' => ':name is on :spot. Press "Send to members" when the week looks right.',
        'guest_added' => ':name was added to :spot.',
        'copied' => 'Copied :count spot from last week.|Copied :count spots from last week.',
        'copied_none' => 'Nothing to copy. Last week had nobody, or those spots are already filled.',
        'sent' => 'Told :count member.|Told :count members.',
        'sent_none' => 'Everyone has already been told.',
        'covers_title' => 'Covers waiting for your OK',
        'cover_row' => ':from → :to · :when',
        'cover_anyone' => 'someone',
        'approve' => 'Approve',
        'not_this_time' => 'Not this time',
        'cover_approved' => 'Approved. :name now has the duty.',
        'cover_rejected' => ':name stays on the duty.',
        'week_board' => 'Week board',
        'open_board' => 'Open the week board',
    ],

    // Member duty card and cover request (resources/views/components/duty-card.blade.php).
    'duty_card' => [
        'next' => 'Your next duty',
        'in_days' => 'in :count day|in :count days',
        'today' => 'today',
        'tomorrow' => 'tomorrow',
        'arrive' => 'arrive :time',
        'yes' => "Yes, I'll serve",
        'cant' => "I can't",
        'sorry' => "Sorry you can't make it. Why? (optional)",
        'told' => 'Your admin is told right away so they can find someone.',
        'ask_cover' => 'Ask someone to cover',
        'just_decline' => 'Just decline',
        'back' => 'Back',
        'reason' => [
            'work' => 'Work',
            'sick' => 'Sick',
            'travel' => 'Travel',
            'family' => 'Family',
            'other' => 'Other',
        ],
        'declined_done' => 'Thanks for telling us. Your admin was told.',
        'cover_title' => 'Who can cover :when, :role?',
        'cover_everyone' => 'Ask everyone in my branch',
        'cover_one' => 'Ask one person',
        'cover_pick' => 'Pick a teammate',
        'cover_send' => 'Send request',
        'cover_sent' => 'Cover request sent. You are still on duty until your admin approves.',
        'your_cover' => 'Your cover request',
        'step_asked' => 'Asked',
        'step_said_yes' => ':name said yes',
        'step_someone' => 'Someone said yes',
        'step_admin' => 'Admin OK',
        'still_on_duty' => "You're still on duty until the admin approves. We'll tell you.",
        'cancel_cover' => 'Cancel request',
        'ask_everyone_instead' => 'No answer? Ask everyone instead',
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

    // Why gear cannot be borrowed (App\Enums\UnavailableReason) and the one next step.
    'unavailable' => [
        'borrowed_by_other' => [
            'title' => 'Borrowed by :name',
            'detail' => 'Since :when.',
            'next' => 'Ask them to bring it back, or pick other gear.',
        ],
        'being_fixed' => [
            'title' => 'Being fixed',
            'detail' => 'This gear is not ready to borrow.',
            'next' => 'Tell your admin if you need it soon.',
        ],
        'not_in_use' => [
            'title' => 'Not in use',
            'detail' => 'This gear was taken out of the list.',
            'next' => 'Pick other gear.',
        ],
        'other_branch' => [
            'title' => 'Belongs to :branch',
            'detail' => 'You can borrow gear from your own branch only.',
            'next' => 'Scan gear from your own branch.',
        ],
        'due' => 'Due back :when.',
    ],

    // Equipment screens (resources/views/equipment/*).
    'gear' => [
        'former_member' => 'a former member',
        'branch' => 'Branch',
        'location' => 'Location',
        'status' => 'Status',
        'saving' => 'Saving…',
        'type_code' => 'Type the code',
        'type_code_instead' => 'Type the code instead',
        'find_item' => 'Find item',
        'start_camera' => 'Start camera',
        'stop_camera' => 'Stop camera',
        'borrowed_you' => 'Borrowed by you since :when.',
        'how_is_it' => 'How is it?',
        'tap_one' => 'Tap one to bring it back.',
        'note_label' => 'Add a short note if something is wrong (optional)',
        'note_hint' => 'Example: the left cable is missing.',
        'return_for_them' => 'Return for them',
        'scan_title' => 'Scan gear',
        'scan_lead' => 'Point the camera at the QR sticker, or type the code printed under it.',
        'help_title' => 'Need help?',
        'help_1' => 'Tap "Start camera" and allow the camera when your phone asks.',
        'help_2' => 'Hold the phone steady about 20 cm from the sticker until it opens.',
        'help_3' => 'Camera blocked? Open your browser settings, allow the camera for this site, then tap "Start camera" again.',
        'help_4' => 'Still stuck? Type the code under the sticker, like EQ-0012.',
        'not_found' => "We couldn't find that code. Check the numbers under the sticker and try again.",
        'not_found_branch' => "We couldn't find that code in your branch. Check the numbers under the sticker and try again.",
    ],
];
