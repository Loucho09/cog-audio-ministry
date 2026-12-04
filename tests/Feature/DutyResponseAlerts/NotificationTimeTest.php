<?php

use App\Enums\DutyStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\Event;
use App\Models\User;
use App\Notifications\DutyAssigned;
use App\Support\NoticeTime;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

afterEach(fn () => Carbon::setTestNow());

test('a duty notification shows the exact sent time and the duty time in bold', function () {
    $this->travelTo(Carbon::parse('2026-12-04 15:15', 'Asia/Manila'));
    $branch = Branch::factory()->create();
    $member = User::factory()->member($branch)->create();
    $event = Event::factory()->create([
        'branch_id' => $branch->id,
        'starts_at' => Carbon::parse('2026-12-09 19:00', 'Asia/Manila'),
        'ends_at' => Carbon::parse('2026-12-09 21:00', 'Asia/Manila'),
    ]);
    $duty = DutyAssignment::factory()->create([
        'event_id' => $event->id, 'branch_id' => $branch->id, 'user_id' => $member->id, 'status' => DutyStatus::Assigned,
    ]);

    $member->notifyNow(new DutyAssigned($duty), ['database']);

    $this->actingAs($member)->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Sent Dec 4, 3:15 PM')
        ->assertSee('Duty: Wed, Dec 9, 7:00 PM')
        ->assertSee('font-bold', false);
});

test('a notification without a duty shows only the sent time', function () {
    $this->travelTo(Carbon::parse('2026-12-04 08:05', 'Asia/Manila'));
    $member = User::factory()->member(Branch::factory()->create())->create();
    $member->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'App\Notifications\AnnouncementPosted',
        'data' => ['type' => 'announcement', 'message' => 'Practice moved.'],
    ]);

    $this->actingAs($member)->get(route('notifications.index'))
        ->assertOk()
        ->assertSee('Sent Dec 4, 8:05 AM')
        ->assertDontSee('Duty: ');
});

test('the bell dropdown shows the sent time too', function () {
    $this->travelTo(Carbon::parse('2026-12-04 15:15', 'Asia/Manila'));
    $member = User::factory()->member(Branch::factory()->create())->create();
    $member->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'App\Notifications\DutyAssigned',
        'data' => ['type' => 'duty_assigned', 'message' => 'You were given Sound.', 'starts_at' => '2026-12-06T17:30:00+08:00'],
    ]);

    $this->actingAs($member)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Sent Dec 4, 3:15 PM')
        ->assertSee('Duty: Sun, Dec 6, 5:30 PM');
});

test('a bad stored duty time is ignored instead of breaking the page', function () {
    expect(NoticeTime::dutyStart(['starts_at' => 'not a date']))->toBeNull()
        ->and(NoticeTime::dutyStart([]))->toBeNull()
        ->and(NoticeTime::dutyStart(['starts_at' => '2026-12-06T09:30:00+00:00'])?->format('M j, g:i A'))->toBe('Dec 6, 5:30 PM');
});
