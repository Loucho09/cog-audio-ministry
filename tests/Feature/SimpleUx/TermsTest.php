<?php

use App\Enums\DutyStatus;
use App\Enums\EquipmentStatus;
use App\Enums\ReturnCondition;
use App\Enums\SwapStatus;
use App\Enums\TrainingLevel;
use App\Models\Announcement;
use App\Models\JoinApplication;
use Illuminate\Support\Facades\Blade;

// Every status value the app can show must have a plain-words label in lang/en/terms.php.
$statusKeys = [];

foreach ([
    'duty' => DutyStatus::class,
    'swap' => SwapStatus::class,
    'equipment' => EquipmentStatus::class,
    'return_condition' => ReturnCondition::class,
    'training_level' => TrainingLevel::class,
] as $group => $enum) {
    foreach ($enum::cases() as $case) {
        $statusKeys["{$group}.{$case->value}"] = ["{$group}.{$case->value}"];
    }
}

foreach ([
    JoinApplication::STATUS_PENDING,
    JoinApplication::STATUS_APPROVED,
    JoinApplication::STATUS_REJECTED,
] as $value) {
    $statusKeys["join.{$value}"] = ["join.{$value}"];
}

foreach ([
    Announcement::STATUS_DRAFT,
    Announcement::STATUS_SCHEDULED,
    Announcement::STATUS_LIVE,
    Announcement::STATUS_EXPIRED,
] as $value) {
    $statusKeys["announcement.{$value}"] = ["announcement.{$value}"];
}

it('has a plain label for every status value', function (string $key) {
    $label = __("terms.{$key}");

    expect($label)->toBeString()
        ->and($label)->not->toBe("terms.{$key}");
})->with($statusKeys);

it('has the four tone words', function () {
    foreach (['done', 'needs_you', 'waiting', 'info'] as $tone) {
        expect(__("terms.tone.{$tone}"))->not->toBe("terms.tone.{$tone}");
    }

    expect(__('terms.tone.done'))->toBe('Done')
        ->and(__('terms.tone.needs_you'))->toBe('Needs you')
        ->and(__('terms.tone.waiting'))->toBe('Waiting')
        ->and(__('terms.tone.info'))->toBe('Info');
});

it('has the plain words for the main things', function (string $key, string $expected) {
    expect(__("terms.things.{$key}"))->toBe($expected);
})->with([
    ['duty', 'Duty'],
    ['cover', 'Cover'],
    ['ask_cover', 'Ask someone to cover'],
    ['i_can_cover', 'I can cover'],
    ['cant_serve', "Days I can't serve"],
    ['bring_back_by', 'Bring back by'],
    ['how_is_it', 'How is it?'],
    ['scan_gear', 'Scan gear'],
    ['join_request', 'Request to join'],
]);

// Exact words from brain/Glossary.md (Statuses table, approved 2026-12-01).
it('uses the exact glossary words for every status', function (string $key, string $expected) {
    expect(__("terms.{$key}"))->toBe($expected);
})->with([
    'duty.assigned' => ['duty.assigned', 'Please reply'],
    'duty.accepted' => ['duty.accepted', "You're serving"],
    'duty.declined' => ['duty.declined', "Can't make it"],
    'duty.swap_requested' => ['duty.swap_requested', 'Looking for cover'],
    'duty.swapped' => ['duty.swapped', 'Covered'],
    'swap.open' => ['swap.open', 'Looking for cover'],
    'swap.claimed' => ['swap.claimed', 'Waiting for admin OK'],
    'swap.approved' => ['swap.approved', 'Covered'],
    'swap.rejected' => ['swap.rejected', 'Not approved'],
    'swap.cancelled' => ['swap.cancelled', 'Cancelled'],
    'equipment.available' => ['equipment.available', 'Ready to borrow'],
    'equipment.borrowed' => ['equipment.borrowed', 'Borrowed'],
    'equipment.maintenance' => ['equipment.maintenance', 'Being fixed'],
    'equipment.retired' => ['equipment.retired', 'Not in use'],
    'return_condition.ok' => ['return_condition.ok', 'Good'],
    'return_condition.missing_parts' => ['return_condition.missing_parts', 'Missing a part'],
    'return_condition.damaged' => ['return_condition.damaged', 'Damaged'],
    'training_level.learning' => ['training_level.learning', 'Still learning'],
    'training_level.assisted' => ['training_level.assisted', 'Can do with help'],
    'training_level.solo' => ['training_level.solo', 'Can do alone'],
    'join.pending' => ['join.pending', 'Waiting for review'],
    'join.approved' => ['join.approved', 'Welcomed'],
    'join.rejected' => ['join.rejected', 'Not this time'],
    'announcement.draft' => ['announcement.draft', 'Draft'],
    'announcement.scheduled' => ['announcement.scheduled', 'Scheduled'],
    'announcement.live' => ['announcement.live', 'Posted'],
    'announcement.expired' => ['announcement.expired', 'Ended'],
]);

it('renders the three new status icons as svg', function (string $name) {
    $html = Blade::render('<x-tabler-icon name="'.$name.'" />');

    expect($html)->toContain('<svg')
        ->and($html)->toContain('aria-hidden="true"');
})->with(['circle-check', 'alert-circle', 'info-circle']);
