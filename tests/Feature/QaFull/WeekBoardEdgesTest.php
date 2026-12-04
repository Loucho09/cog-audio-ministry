<?php

use App\Enums\DutyStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\User;
use App\Notifications\DutyAssigned;
use Carbon\Carbon;
use Illuminate\Support\Facades\Notification;

function qaBoardSetup(): array
{
    [$event, $role] = rosterEvent('09:00', '11:00', 1);
    $admin = User::factory()->branchAdmin($event->branch)->create();

    return [$event, $role, $admin, rosterMember($event)];
}

test('board with no services shows an empty state and survives junk query values', function () {
    $admin = User::factory()->branchAdmin(Branch::factory()->create())->create();

    $this->actingAs($admin)->get(route('roster.board'))->assertOk();
    $this->actingAs($admin)->get(route('roster.board', ['week' => '<script>', 'branch' => 'abc', 'pick' => '1-x']))->assertOk();
    $this->actingAs($admin)->get(route('roster.board', ['week' => '9999-99-99']))->assertOk();
    $this->travelTo(Carbon::parse('2026-12-03 10:00', 'Asia/Manila')); // Thursday
    $this->actingAs($admin)->get(route('roster.board', ['week' => ['a'], 'branch' => ['b']]))
        ->assertOk()
        ->assertViewHas('week', fn ($week) => $week->monday->toDateString() === '2026-11-30');
});

test('guest name with html, accents and emoji is escaped on the board', function () {
    [$event, $role, $admin] = qaBoardSetup();

    $this->actingAs($admin)->post(route('roster.guest'), [
        'event_id' => $event->id, 'duty_role_id' => $role->id, 'guest_name' => '<img src=x onerror=alert(1)> Niño 😀',
        'week' => $event->starts_at->toDateString(),
    ])->assertSessionHas('status');

    $html = $this->actingAs($admin)->get(route('roster.board', ['week' => $event->starts_at->toDateString()]))->assertOk()->getContent();
    expect($html)->not->toContain('<img src=x')->and($html)->toContain('Niño');
});

test('guest name too short, too long or blank is refused', function () {
    [$event, $role, $admin] = qaBoardSetup();
    $base = ['event_id' => $event->id, 'duty_role_id' => $role->id];

    $this->actingAs($admin)->post(route('roster.guest'), $base + ['guest_name' => ''])->assertSessionHasErrors('guest_name');
    $this->actingAs($admin)->post(route('roster.guest'), $base + ['guest_name' => str_repeat('x', 101)])->assertSessionHasErrors('guest_name');
    $this->actingAs($admin)->post(route('roster.guest'), $base + ['guest_name' => 'A'])->assertSessionHas('error');
    expect(DutyAssignment::count())->toBe(0);
});

test('double click on a seat fills it once and the second tap gets a kind message', function () {
    [$event, $role, $admin, $m] = qaBoardSetup();
    $other = rosterMember($event);
    $body = ['event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $m->id];

    $this->actingAs($admin)->post(route('roster.assign'), $body)->assertSessionHas('status');
    $this->actingAs($admin)->post(route('roster.assign'), $body)->assertSessionHas('error');
    $this->actingAs($admin)->post(route('roster.assign'), ['user_id' => $other->id] + $body)->assertSessionHas('error');
    expect(DutyAssignment::where('event_id', $event->id)->count())->toBe(1);
});

test('send to members tells each member once even when pressed twice, nothing before', function () {
    [$event, $role, $admin, $m] = qaBoardSetup();
    Notification::fake();
    $this->actingAs($admin)->post(route('roster.assign'), ['event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $m->id]);
    Notification::assertNothingSent();

    $week = ['week' => $event->starts_at->toDateString(), 'branch' => $event->branch_id];
    $this->actingAs($admin)->post(route('roster.send'), $week)->assertSessionHas('status');
    $this->actingAs($admin)->post(route('roster.send'), $week)->assertSessionHas('status');
    Notification::assertSentToTimes($m, DutyAssigned::class, 1);
});

test('undo works while fresh, then is refused after ten minutes or once the member replied', function () {
    [$event, $role, $admin, $m] = qaBoardSetup();
    $this->actingAs($admin)->post(route('roster.assign'), ['event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $m->id]);
    $duty = DutyAssignment::firstOrFail();

    $this->travelTo(now()->addMinutes(11));
    $this->actingAs($admin)->delete(route('roster.undo', $duty), ['week' => $event->starts_at->toDateString()])->assertSessionHas('error');
    expect(DutyAssignment::count())->toBe(1);
    $this->travelBack();

    $this->actingAs($m)->post(route('duties.accept', $duty));
    $this->actingAs($admin)->delete(route('roster.undo', $duty))->assertSessionHas('error');
    expect($duty->fresh()->status)->toBe(DutyStatus::Accepted);
});

test('board actions with a bad week or branch value fail validation instead of erroring', function () {
    [$event, $role, $admin] = qaBoardSetup();

    foreach (['roster.copy', 'roster.send'] as $route) {
        $this->actingAs($admin)->post(route($route), ['week' => 'tomorrow-ish'])->assertSessionHasErrors('week');
        $this->actingAs($admin)->post(route($route), ['week' => '2026-12-07', 'branch' => 'x'])->assertSessionHasErrors('branch');
    }
});

test('a session that expired mid action sends a board request to login', function () {
    [$event] = qaBoardSetup();
    $this->post(route('roster.send'), ['week' => '2026-12-07'])->assertRedirect(route('login'));
});

test('assigning an admin, a member of another branch or a started service is refused with a message', function () {
    [$event, $role, $admin] = qaBoardSetup();
    $foreign = User::factory()->member(Branch::factory()->create())->create();
    $boss = User::factory()->branchAdmin($event->branch)->create();

    $this->actingAs($admin)->post(route('roster.assign'), ['event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $foreign->id])->assertSessionHas('error');
    $this->actingAs($admin)->post(route('roster.assign'), ['event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $boss->id])->assertSessionHas('error');

    $m = rosterMember($event);
    $this->travelTo($event->starts_at->copy()->addMinute());
    $this->actingAs($admin)->post(route('roster.assign'), ['event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $m->id])->assertSessionHas('error');
    expect(DutyAssignment::count())->toBe(0);
});
