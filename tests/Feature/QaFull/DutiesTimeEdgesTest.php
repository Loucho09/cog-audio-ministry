<?php

use App\Enums\DutyStatus;
use App\Models\DutyAssignment;
use App\Models\Event;
use App\Models\MemberUnavailability;
use App\Models\User;
use App\Notifications\DutyAccepted;
use App\Notifications\DutyReminder;
use App\Services\WeekBoard;
use Carbon\Carbon;
use Illuminate\Support\Facades\Notification;

afterEach(fn () => Carbon::setTestNow());

function qaAccepted(string $startsAt): DutyAssignment
{
    $event = Event::factory()->create(['starts_at' => Carbon::parse($startsAt, 'Asia/Manila'), 'ends_at' => Carbon::parse($startsAt, 'Asia/Manila')->addHours(2)]);
    $member = User::factory()->member($event->branch)->create();

    return DutyAssignment::factory()->create(['event_id' => $event->id, 'user_id' => $member->id, 'status' => DutyStatus::Accepted]);
}

test('reminder says today, not tomorrow, when a late accepted duty is later the same calendar day', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-01 00:30', 'Asia/Manila'));
    Notification::fake();
    $duty = qaAccepted('2026-12-01 23:30');

    $this->artisan('duty:send-reminders')->assertSuccessful();

    Notification::assertSentTo($duty->user, DutyReminder::class, function (DutyReminder $n) use ($duty) {
        $text = $n->toArray($duty->user)['message'];

        return str_contains($text, 'today') && ! str_contains($text, 'tomorrow');
    });
});

test('reminder says tomorrow for next calendar day duty', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-01 23:50', 'Asia/Manila'));
    Notification::fake();
    $duty = qaAccepted('2026-12-02 23:00');

    $this->artisan('duty:send-reminders')->assertSuccessful();

    Notification::assertSentTo($duty->user, DutyReminder::class, fn (DutyReminder $n) => str_contains($n->toArray($duty->user)['message'], 'tomorrow'));
});

test('reminders across midnight are sent once per kind', function () {
    Notification::fake();
    Carbon::setTestNow(Carbon::parse('2026-12-01 05:00', 'Asia/Manila'));
    $duty = qaAccepted('2026-12-02 05:30');

    foreach (['2026-12-01 05:30', '2026-12-01 23:58', '2026-12-02 00:02', '2026-12-02 03:00', '2026-12-02 03:35', '2026-12-02 03:40'] as $t) {
        Carbon::setTestNow(Carbon::parse($t, 'Asia/Manila'));
        $this->artisan('duty:send-reminders')->assertSuccessful();
    }

    Notification::assertSentToTimes($duty->user, DutyReminder::class, 2);
});

test('week starts Monday: Sunday belongs to the week before, Monday 00:00 starts a new one', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-06 23:59', 'Asia/Manila')); // Sunday
    expect(WeekBoard::mondayOf()->toDateString())->toBe('2026-11-30');
    Carbon::setTestNow(Carbon::parse('2026-12-07 00:00', 'Asia/Manila')); // Monday
    expect(WeekBoard::mondayOf()->toDateString())->toBe('2026-12-07');
    expect(WeekBoard::mondayOf('garbage <script>')->dayOfWeek)->toBe(1);
    expect(WeekBoard::mondayOf('2026-12-06')->toDateString())->toBe('2026-11-30');
});

test('availability: today ok, yesterday and 6 months plus a day refused, bad formats refused', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-01 23:30', 'Asia/Manila'));
    $event = Event::factory()->create();
    $m = User::factory()->member($event->branch)->create();

    $this->actingAs($m)->post(route('availability.store'), ['date' => '2026-12-01', 'part' => 'whole_day'])->assertSessionHasNoErrors();
    expect(MemberUnavailability::where('user_id', $m->id)->count())->toBe(1);

    foreach (['2026-11-30', '2027-06-02', '12/05/2026', '2026-02-30', '', 'abc', ['x']] as $bad) {
        $this->actingAs($m)->post(route('availability.store'), ['date' => $bad, 'part' => 'whole_day'])->assertSessionHasErrors('date');
    }
    $this->actingAs($m)->post(route('availability.store'), ['date' => '2027-06-01', 'part' => 'whole_day'])->assertSessionHasNoErrors();
    $this->actingAs($m)->post(route('availability.store'), ['date' => '2026-12-05', 'part' => 'bogus'])->assertSessionHasErrors('part');
});

test('availability note: too long refused, ñ emoji kept, html escaped on the dashboard, duplicate shows a message', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-01 10:00', 'Asia/Manila'));
    $event = Event::factory()->create();
    $m = User::factory()->member($event->branch)->create();

    $this->actingAs($m)->post(route('availability.store'), ['date' => '2026-12-05', 'part' => 'whole_day', 'note' => str_repeat('a', 101)])->assertSessionHasErrors('note');
    $this->actingAs($m)->post(route('availability.store'), ['date' => '2026-12-05', 'part' => 'whole_day', 'note' => str_repeat('ñ', 100)])->assertSessionHasNoErrors();
    $this->actingAs($m)->post(route('availability.store'), ['date' => '2026-12-06', 'part' => 'whole_day', 'note' => '<script>alert(1)</script> 😀 Salamat po'])->assertSessionHasNoErrors();

    $html = $this->actingAs($m)->get(route('dashboard'))->assertOk()->getContent();
    expect($html)->not->toContain('<script>alert(1)</script>')->and($html)->toContain('&lt;script&gt;');

    $this->actingAs($m)->post(route('availability.store'), ['date' => '2026-12-05', 'part' => 'am'])->assertSessionHas('availability_error');
    expect(MemberUnavailability::where('user_id', $m->id)->count())->toBe(2);
});

test('double accept answers once and admins are told once', function () {
    Notification::fake();
    [$event, $role] = rosterEvent();
    $m = rosterMember($event);
    $duty = DutyAssignment::factory()->create(['event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $m->id, 'status' => DutyStatus::Assigned]);
    $admin = User::factory()->branchAdmin($event->branch)->create();

    $this->actingAs($m)->post(route('duties.accept', $duty))->assertSessionHas('status');
    $this->actingAs($m)->post(route('duties.accept', $duty))->assertSessionHas('error');
    $this->actingAs($m)->post(route('duties.decline', $duty))->assertSessionHas('error');

    expect($duty->fresh()->status)->toBe(DutyStatus::Accepted);
    Notification::assertSentToTimes($admin, DutyAccepted::class, 1);
});

test('decline with a bad reason or a started event is refused', function () {
    [$event, $role] = rosterEvent();
    $m = rosterMember($event);
    $duty = DutyAssignment::factory()->create(['event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $m->id, 'status' => DutyStatus::Assigned]);

    $this->actingAs($m)->post(route('duties.decline', $duty), ['reason' => '<b>x</b>'])->assertSessionHasErrors('reason');
    expect($duty->fresh()->status)->toBe(DutyStatus::Assigned);

    Carbon::setTestNow($event->starts_at->copy()->addMinute());
    $this->actingAs($m)->post(route('duties.accept', $duty))->assertSessionHas('error');
    expect($duty->fresh()->status)->toBe(DutyStatus::Assigned);
});

test('copy week from a Sunday-night service lands on the right weekday and clock time', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-02 08:00', 'Asia/Manila')); // Wednesday
    [$last, $role] = rosterEvent('19:30', '21:00');
    $last->update(['starts_at' => Carbon::parse('2026-11-29 19:30', 'Asia/Manila'), 'ends_at' => Carbon::parse('2026-11-29 21:00', 'Asia/Manila')]); // Sunday of last week
    $next = Event::factory()->create(['branch_id' => $last->branch_id, 'service_id' => $last->service_id, 'name' => $last->name, 'starts_at' => Carbon::parse('2026-12-06 19:30', 'Asia/Manila'), 'ends_at' => Carbon::parse('2026-12-06 21:00', 'Asia/Manila')]);
    $next->dutySlots()->create(['duty_role_id' => $role->id, 'quantity' => 1]);
    $m = rosterMember($last);
    DutyAssignment::factory()->create(['event_id' => $last->id, 'duty_role_id' => $role->id, 'user_id' => $m->id, 'status' => DutyStatus::Accepted]);
    $admin = User::factory()->branchAdmin($last->branch)->create();

    $this->actingAs($admin)->post(route('roster.copy'), ['week' => '2026-11-30', 'branch' => $last->branch_id])->assertRedirect();

    expect(DutyAssignment::where('event_id', $next->id)->where('user_id', $m->id)->exists())->toBeTrue();
    // second press must not duplicate
    $this->actingAs($admin)->post(route('roster.copy'), ['week' => '2026-11-30', 'branch' => $last->branch_id]);
    expect(DutyAssignment::where('event_id', $next->id)->count())->toBe(1);
});
