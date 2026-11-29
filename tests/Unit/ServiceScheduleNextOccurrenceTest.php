<?php

use App\Support\ServiceSchedule;
use Carbon\CarbonImmutable;

// ServiceSchedule::nextOccurrence() with the real weekly timetable shape (plain weekly lines, Manila time).

function timetable(): array
{
    return [
        ['day' => 'Sunday', 'times' => ['5:30 AM', '7:30 AM', '11:30 AM', '1:30 PM', '3:30 PM', '5:30 PM', '7:30 PM']],
        ['day' => 'Tuesday', 'times' => ['7:00 PM']],
        ['day' => 'Wednesday', 'times' => ['7:00 PM']],
        ['day' => 'Saturday', 'times' => ['5:30 PM']],
    ];
}

function at(string $when): CarbonImmutable
{
    return CarbonImmutable::parse($when, 'Asia/Manila');
}

it('picks Sunday 5:30 AM after the Saturday night service ends', function () {
    // 2026-11-28 is a Saturday; 5:30 PM service ended 7:00 PM.
    $slot = ServiceSchedule::nextOccurrence(timetable(), at('2026-11-28 22:00'));

    expect($slot['label'])->toBe('SUN 5:30 AM')->and($slot['live'])->toBeFalse();
});

it('picks the next service between two services without marking it live', function () {
    $slot = ServiceSchedule::nextOccurrence(timetable(), at('2026-11-29 09:30'));

    expect($slot['label'])->toBe('SUN 11:30 AM')->and($slot['live'])->toBeFalse();
});

it('marks the 5:30 PM service live at 5:32 PM', function () {
    $slot = ServiceSchedule::nextOccurrence(timetable(), at('2026-11-29 17:32'));

    expect($slot['label'])->toBe('SUN 5:30 PM')->and($slot['clock'])->toBe('5:30 PM')->and($slot['live'])->toBeTrue();
});

it('goes to Tuesday 7:00 PM after the last Sunday service is over', function () {
    // 19:30 + 90 min = 21:00, so 21:01 is past it.
    $slot = ServiceSchedule::nextOccurrence(timetable(), at('2026-11-29 21:01'));

    expect($slot['label'])->toBe('TUE 7:00 PM')->and($slot['live'])->toBeFalse();
});

it('is not live exactly at start plus 90 minutes', function () {
    $slot = ServiceSchedule::nextOccurrence(timetable(), at('2026-11-29 19:00'));

    // 17:30 + 90 min = 19:00 sharp: the 5:30 PM service is over, the 7:30 PM one is next.
    expect($slot['label'])->toBe('SUN 7:30 PM')->and($slot['live'])->toBeFalse();
});

it('keeps a late Saturday slot live across midnight into the new week', function () {
    // 2026-11-29 is a Sunday. The Saturday 11:30 PM slot started 40 minutes ago and runs 90 minutes.
    $weekly = [['day' => 'Saturday', 'times' => ['11:30 PM']], ['day' => 'Sunday', 'times' => ['5:30 AM']]];
    $slot = ServiceSchedule::nextOccurrence($weekly, at('2026-11-29 00:10'), 90);

    expect($slot['label'])->toBe('SAT 11:30 PM')
        ->and($slot['live'])->toBeTrue()
        ->and($slot['starts_at']->format('Y-m-d H:i'))->toBe('2026-11-28 23:30');
});

it('moves on once the late Saturday slot has finished', function () {
    $weekly = [['day' => 'Saturday', 'times' => ['11:30 PM']], ['day' => 'Sunday', 'times' => ['5:30 AM']]];
    $slot = ServiceSchedule::nextOccurrence($weekly, at('2026-11-29 01:10'), 90);

    expect($slot['label'])->toBe('SUN 5:30 AM')->and($slot['live'])->toBeFalse();
});
