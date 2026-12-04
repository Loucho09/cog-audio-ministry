<?php

use App\Enums\DutyStatus;
use App\Exceptions\RosterRuleViolation;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\Event;
use App\Models\User;
use App\Notifications\DutyDeclined;
use Illuminate\Support\Facades\Notification;

/** @return array{0: DutyAssignment, 1: User} duty waiting for a reply, and its member */
function dcDuty(?Branch $branch = null): array
{
    [$event, $role] = rosterEvent(quantity: 1, like: $branch ? Event::factory()->create(['branch_id' => $branch->id]) : null);
    $member = rosterMember($event);
    $duty = DutyAssignment::factory()->create([
        'event_id' => $event->id, 'branch_id' => $event->branch_id, 'duty_role_id' => $role->id,
        'user_id' => $member->id, 'status' => DutyStatus::Assigned,
    ]);

    return [$duty, $member];
}

it('tells the branch admins and the super-admin right away, with the reason', function () {
    [$duty, $member] = dcDuty();
    $admin = User::factory()->branchAdmin($duty->event->branch)->create();
    $otherAdmin = User::factory()->branchAdmin(Branch::factory()->create())->create();
    $super = User::factory()->superAdmin()->create();
    $bystander = User::factory()->member($duty->event->branch)->create();
    Notification::fake();

    svc()->respond($duty, $member, DutyStatus::Declined, 'sick');

    expect($duty->fresh()->status)->toBe(DutyStatus::Declined);
    Notification::assertSentTo($admin, DutyDeclined::class, fn ($n) => str_contains($n->toArray($admin)['message'], 'Sick') && $n->toArray($admin)['reason'] === 'sick');
    Notification::assertSentTo($super, DutyDeclined::class);
    Notification::assertNotSentTo($otherAdmin, DutyDeclined::class);
    Notification::assertNotSentTo($member, DutyDeclined::class);
    Notification::assertNotSentTo($bystander, DutyDeclined::class);
    Notification::assertSentTimes(DutyDeclined::class, 2);
});

it('declines without a reason', function () {
    [$duty, $member] = dcDuty();
    $admin = User::factory()->branchAdmin($duty->event->branch)->create();
    Notification::fake();

    svc()->respond($duty, $member, DutyStatus::Declined);

    Notification::assertSentTo($admin, DutyDeclined::class, fn ($n) => ! str_contains($n->toArray($admin)['message'], 'Reason'));
});

it('sends no decline notice when the member accepts (admins get DutyAccepted instead)', function () {
    [$duty, $member] = dcDuty();
    $admin = User::factory()->branchAdmin($duty->event->branch)->create();
    Notification::fake();

    svc()->respond($duty, $member, DutyStatus::Accepted, 'work');

    Notification::assertNotSentTo($admin, DutyDeclined::class);
    Notification::assertNothingSentTo($member);
    expect($duty->fresh()->status)->toBe(DutyStatus::Accepted);
});

it('refuses a reason that is not on the list and keeps the duty unanswered', function () {
    [$duty, $member] = dcDuty();

    expect(fn () => svc()->respond($duty, $member, DutyStatus::Declined, 'bored'))->toThrow(RosterRuleViolation::class);
    expect($duty->fresh()->status)->toBe(DutyStatus::Assigned);
});

it('declines from the card with a reason', function () {
    [$duty, $member] = dcDuty();
    User::factory()->branchAdmin($duty->event->branch)->create();
    Notification::fake();

    $this->actingAs($member)->post(route('duties.decline', $duty), ['reason' => 'travel'])
        ->assertRedirect(route('dashboard'))->assertSessionHas('status');

    expect($duty->fresh()->status)->toBe(DutyStatus::Declined);
    Notification::assertSentTimes(DutyDeclined::class, 1);
});

it('rejects an unknown reason at the form', function () {
    [$duty, $member] = dcDuty();

    $this->actingAs($member)->post(route('duties.decline', $duty), ['reason' => 'bored'])->assertSessionHasErrors('reason');
    expect($duty->fresh()->status)->toBe(DutyStatus::Assigned);
});

it('keeps other members and admins from answering a duty that is not theirs', function () {
    [$duty] = dcDuty();
    $other = User::factory()->member($duty->event->branch)->create();
    $admin = User::factory()->branchAdmin($duty->event->branch)->create();

    $this->actingAs($other)->post(route('duties.decline', $duty), ['reason' => 'work'])->assertForbidden();
    $this->actingAs($admin)->post(route('duties.decline', $duty))->assertForbidden();
    expect($duty->fresh()->status)->toBe(DutyStatus::Assigned);
});

it('shows the two big buttons, the reasons and the arrive time on the member home', function () {
    config(['ministry.duty_arrive_minutes_before' => 30]);
    [$duty, $member] = dcDuty();

    $this->actingAs($member)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Your next duty')
        ->assertSee("Yes, I'll serve")
        ->assertSee("I can't")
        ->assertSee('Sorry you can')
        ->assertSee('Work')->assertSee('Sick')->assertSee('Travel')->assertSee('Family')->assertSee('Other')
        ->assertSee('Just decline')
        ->assertSee('arrive 8:30 AM')
        ->assertSee('Your admin is told right away');
});
