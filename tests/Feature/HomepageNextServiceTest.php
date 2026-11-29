<?php

use App\Models\Branch;
use App\Models\Service;
use App\Support\ServiceSchedule;
use Carbon\CarbonImmutable;

// The hero's next-service line: ServiceSchedule::nextOccurrence() (Manila time) and how the homepage shows it.

beforeEach(function () {
    config(['app.timezone' => 'Asia/Manila']);
    $this->withoutVite();
});

function weekly(array ...$lines): array
{
    return $lines;
}

function manila(string $when): CarbonImmutable
{
    return CarbonImmutable::parse($when, 'Asia/Manila');
}

it('picks the next slot with its exact label', function () {
    // Saturday 10:00 Manila: Sunday 9:00 AM is next.
    $slot = ServiceSchedule::nextOccurrence(
        weekly(['day' => 'Sunday', 'times' => ['9:00 AM', '5:30 AM']], ['day' => 'Wednesday', 'times' => ['7:00 PM']]),
        manila('2026-11-28 10:00'),
    );

    expect($slot['label'])->toBe('SUN 5:30 AM')
        ->and($slot['live'])->toBeFalse()
        ->and($slot['starts_at']->format('Y-m-d H:i'))->toBe('2026-11-29 05:30');
});

it('rolls over to next week when the last slot of this week has passed', function () {
    // Saturday 2026-11-28 18:00: Sunday this week already happened (Sunday is the first day of the week) so it is next Sunday.
    $slot = ServiceSchedule::nextOccurrence(weekly(['day' => 'Sunday', 'times' => ['9:00 AM']]), manila('2026-11-28 18:00'));

    expect($slot['label'])->toBe('SUN 9:00 AM')
        ->and($slot['starts_at']->format('Y-m-d'))->toBe('2026-11-29');

    // Sunday 11:00 (past the live window): next Sunday.
    $slot = ServiceSchedule::nextOccurrence(weekly(['day' => 'Sunday', 'times' => ['9:00 AM']]), manila('2026-11-29 11:00'));
    expect($slot['starts_at']->format('Y-m-d'))->toBe('2026-12-06')->and($slot['live'])->toBeFalse();
});

it('treats a service as live until start plus 90 minutes', function () {
    $line = weekly(['day' => 'Sunday', 'times' => ['9:00 AM']]);

    $live = ServiceSchedule::nextOccurrence($line, manila('2026-11-29 10:29'));
    expect($live['live'])->toBeTrue()->and($live['label'])->toBe('SUN 9:00 AM');

    $started = ServiceSchedule::nextOccurrence($line, manila('2026-11-29 09:00'));
    expect($started['live'])->toBeTrue();

    $over = ServiceSchedule::nextOccurrence($line, manila('2026-11-29 10:30'));
    expect($over['live'])->toBeFalse()->and($over['starts_at']->format('Y-m-d'))->toBe('2026-12-06');
});

it('returns null for an empty schedule', function () {
    expect(ServiceSchedule::nextOccurrence([], manila('2026-11-28 10:00')))->toBeNull();
});

it('skips malformed days and times', function () {
    $slot = ServiceSchedule::nextOccurrence(
        weekly(
            ['day' => 'Sunday', 'times' => ['not a time', '', '25:99 PM']],
            ['day' => 'Funday', 'times' => ['9:00 AM']],
            ['day' => 'Friday'],
            ['day' => 'Wednesday', 'times' => ['bogus', '7:00 PM']],
        ),
        manila('2026-11-28 10:00'),
    );

    expect($slot['label'])->toBe('WED 7:00 PM');
    expect(ServiceSchedule::nextOccurrence(weekly(['day' => 'Sunday', 'times' => ['junk']]), manila('2026-11-28 10:00')))->toBeNull();
});

it('uses Manila time whatever zone the clock is in', function () {
    // 2026-11-29 01:30 UTC is 09:30 in Manila: the 9:00 AM Sunday service is live.
    $slot = ServiceSchedule::nextOccurrence(
        weekly(['day' => 'Sunday', 'times' => ['9:00 AM']]),
        CarbonImmutable::parse('2026-11-29 01:30', 'UTC'),
    );

    expect($slot['live'])->toBeTrue();

    // 2026-11-28 17:00 UTC is Sunday 01:00 in Manila: 9:00 AM is still ahead, same day.
    $slot = ServiceSchedule::nextOccurrence(
        weekly(['day' => 'Sunday', 'times' => ['9:00 AM']]),
        CarbonImmutable::parse('2026-11-28 17:00', 'UTC'),
    );
    expect($slot['live'])->toBeFalse()->and($slot['starts_at']->format('Y-m-d H:i'))->toBe('2026-11-29 09:00');
});

it('shows the next service on the homepage and in the scene screen', function () {
    $this->travelTo(manila('2026-11-28 10:00'));
    $branch = Branch::factory()->create(['is_main' => true]);
    Service::factory()->create(['branch_id' => $branch->id, 'day_of_week' => 0, 'start_time' => '09:00:00', 'name' => 'Sunday Service', 'is_active' => true, 'starts_on' => null, 'ends_on' => null]);

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('NEXT · SUN 9:00 AM')
        ->and($html)->toMatch('/SCENE 03<\/span>\s*<span data-hero-screen>SUN 9:00 AM SERVICE<\/span>/');
});

it('shows Live now while the service is in its window', function () {
    $this->travelTo(manila('2026-11-29 09:20'));
    $branch = Branch::factory()->create(['is_main' => true]);
    Service::factory()->create(['branch_id' => $branch->id, 'day_of_week' => 0, 'start_time' => '09:00:00', 'name' => 'Sunday Service', 'is_active' => true, 'starts_on' => null, 'ends_on' => null]);

    $this->get('/')->assertOk()->assertSee('LIVE NOW · 9:00 AM SERVICE · WATCH →', false);
});

it('shows no next-service line and SUNDAY SERVICE on the scene screen with an empty schedule', function () {
    Branch::factory()->create(['is_main' => true]);

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('NEXT · ')
        ->and($html)->not->toContain('LIVE NOW')
        ->and($html)->toMatch('/SCENE 03<\/span>\s*<span data-hero-screen>SUNDAY SERVICE<\/span>/');
});

it('shows LIVE NOW with the livestream link at Sunday 5:32 PM for the 5:30 PM service', function () {
    config(['ministry.livestream_url' => 'https://www.facebook.com/COGAudioDasma/live']);
    $this->travelTo(manila('2026-11-29 17:32'));
    $branch = Branch::factory()->create(['is_main' => true]);
    foreach (['17:30:00', '19:30:00'] as $time) {
        Service::factory()->create(['branch_id' => $branch->id, 'day_of_week' => 0, 'start_time' => $time, 'name' => 'Sunday Service', 'is_active' => true, 'starts_on' => null, 'ends_on' => null]);
    }

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('LIVE NOW · 5:30 PM SERVICE · WATCH →')
        ->and($html)->toContain('href="https://www.facebook.com/COGAudioDasma/live"')
        ->and($html)->toContain('data-hero-next');
});
