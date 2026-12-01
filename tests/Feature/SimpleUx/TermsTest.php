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

it('renders the three new status icons as svg', function (string $name) {
    $html = Blade::render('<x-tabler-icon name="'.$name.'" />');

    expect($html)->toContain('<svg')
        ->and($html)->toContain('aria-hidden="true"');
})->with(['circle-check', 'alert-circle', 'info-circle']);
