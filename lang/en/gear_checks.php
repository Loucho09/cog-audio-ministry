<?php

// Weekly gear checks (App\Services\EquipmentChecks). Tagalog draft: lang/tl/gear_checks.php.

return [
    // Gear list (admin)
    'next_check' => 'Next check',
    'filter_due' => 'Due or overdue',
    'never' => 'Never checked',
    'overdue' => 'Overdue · :date',
    'after_return' => 'Checks after return',
    'not_needed' => 'Not needed',

    // Mark checked (admin list and the gear page)
    'mark' => 'Mark checked',
    'how_is_it' => 'How is it?',
    'results' => [
        'ok' => 'OK',
        'needs_repair' => 'Needs repair',
    ],
    'repair_hint' => 'Needs repair also sets it to Maintenance.',
    'note' => 'Note',
    'note_hint' => 'Optional. What did you notice?',
    'saved' => 'Checked. Thank you!',
    'saved_many' => '{1} :count item marked checked|[2,*] :count items marked checked',

    // Gear page (/e/...), admins only
    'card_title' => 'Weekly check',
    'card_hint' => 'Check this gear once a week. Tap OK, or Needs repair if something is wrong.',
    'last_checked' => 'Last checked',
    'next' => 'Next check',
    'due_now' => 'Due now',

    // Check history (admin item page)
    'history' => 'Check history',
    'checked' => 'Checked',
    'checked_by' => 'Checked by',
    'result' => 'Result',
    'deleted_account' => 'Deleted account',
    'empty_heading' => 'No checks yet',
    'empty_body' => 'Each weekly check shows here.',

    // Saturday reminder (Alerts only, never email)
    'alert_branch' => '{1} :count gear item is due for a check at :branch|[2,*] :count gear items are due for a check at :branch',
    'alert_all' => '{1} :count gear item is due for a check across all branches|[2,*] :count gear items are due for a check across all branches',
];
