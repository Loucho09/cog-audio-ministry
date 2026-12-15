<?php

use App\Enums\DutyStatus;
use App\Models\DutyAssignment;
use App\Models\Event;
use App\Models\MemberUnavailability;
use App\Models\User;
use App\Notifications\DutyAccepted;
use Carbon\Carbon;
use Illuminate\Support\Facades\Notification;

test('availability note: too long refused, ñ emoji kept, html escaped on the dashboard, duplicate shows a message', function () {
    $this->travelTo(Carbon::parse('2026-12-01 10:00', 'Asia/Manila'));
    $event = Event::factory()->create();
    $m = User::factory()->member($event->branch)->create();

    $this->actingAs($m)->post(route('availability.store'), ['date' => '2026-12-05', 'part' => 'whole_day', 'note' => str_repeat('a', 101)])->assertSessionHasErrors('note');
    $this->actingAs($m)->post(route('availability.store'), ['date' => '2026-12-05', 'part' => 'whole_day', 'note' => str_repeat('ñ', 100)])->assertSessionHasNoErrors();
    $this->actingAs($m)->post(route('availability.store'), ['date' => '2026-12-06', 'part' => 'whole_day', 'note' => '<script>alert(1)</script> 😀 Salamat po'])->assertSessionHasNoErrors();

    $html = $this->actingAs($m)->get(route('member.page', 'days-off'))->assertOk()->getContent();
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

    $this->travelTo($event->starts_at->copy()->addMinute());
    $this->actingAs($m)->post(route('duties.accept', $duty))->assertSessionHas('error');
    expect($duty->fresh()->status)->toBe(DutyStatus::Assigned);
});

test('copy week from a Sunday-night service lands on the right weekday and clock time', function () {
    $this->travelTo(Carbon::parse('2026-12-02 08:00', 'Asia/Manila')); // Wednesday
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
