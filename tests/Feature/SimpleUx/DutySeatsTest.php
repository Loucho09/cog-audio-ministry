<?php

use App\Enums\AvailabilityPart;
use App\Enums\DutyStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutySwap;
use App\Models\MemberUnavailability;
use App\Models\User;
use App\Support\Seat;

function seatDuty($event, $role, DutyStatus $status, ?User $who = null): DutyAssignment
{
    return DutyAssignment::factory()->create([
        'event_id' => $event->id, 'branch_id' => $event->branch_id, 'duty_role_id' => $role->id,
        'user_id' => ($who ?? User::factory()->member($event->branch)->create())->id, 'status' => $status,
    ]);
}

function seatsFor(User $admin)
{
    return svc()->seatsBetween($admin, now(), now()->addDays(30));
}

it('lists every seat with its state, filled seats first', function () {
    [$event, $role] = rosterEvent(quantity: 4);
    seatDuty($event, $role, DutyStatus::Accepted);
    seatDuty($event, $role, DutyStatus::Assigned);
    seatDuty($event, $role, DutyStatus::Declined);
    $admin = User::factory()->branchAdmin($event->branch)->create();

    $seats = seatsFor($admin);

    expect($seats->pluck('state')->all())->toBe([Seat::YES, Seat::WAITING, Seat::DECLINED, Seat::EMPTY])
        ->and($seats->filter->needsSomeone())->toHaveCount(2);
});

it('counts a seat once when two members declined it', function () {
    [$event, $role] = rosterEvent(quantity: 1);
    seatDuty($event, $role, DutyStatus::Declined);
    seatDuty($event, $role, DutyStatus::Declined);

    $seats = seatsFor(User::factory()->branchAdmin($event->branch)->create());

    expect($seats)->toHaveCount(1)->and($seats->first()->state)->toBe(Seat::DECLINED);
});

it('does not count a declined seat once someone else holds it', function () {
    [$event, $role] = rosterEvent(quantity: 1);
    seatDuty($event, $role, DutyStatus::Declined);
    seatDuty($event, $role, DutyStatus::Accepted);

    expect(seatsFor(User::factory()->branchAdmin($event->branch)->create())->pluck('state')->all())->toBe([Seat::YES]);
});

it('ignores seats held by an admin and counts guests', function () {
    [$event, $role] = rosterEvent(quantity: 2);
    seatDuty($event, $role, DutyStatus::Accepted, User::factory()->branchAdmin($event->branch)->create());
    svc()->assignGuest($event, $role, 'Visitor Vic');
    $admin = User::factory()->branchAdmin($event->branch)->create();

    $seats = seatsFor($admin);

    expect($seats->pluck('state')->all())->toBe([Seat::YES, Seat::EMPTY])
        ->and($seats->first()->name())->toBe('Visitor Vic');
});

it('never shows another branch to a branch admin, and shows all to the super-admin', function () {
    [$mine, $role] = rosterEvent();
    [$other] = rosterEvent();
    $admin = User::factory()->branchAdmin($mine->branch)->create();

    expect(seatsFor($admin)->pluck('event.id')->unique()->all())->toBe([$mine->id])
        ->and(seatsFor(User::factory()->superAdmin()->create())->pluck('event.id')->unique())->toHaveCount(2)
        ->and(seatsFor(User::factory()->member($mine->branch)->create()))->toBeEmpty();
});

it('reports why a member is blocked', function () {
    [$event, $role] = rosterEvent();
    $free = rosterMember($event);
    $away = rosterMember($event);
    MemberUnavailability::create(['user_id' => $away->id, 'branch_id' => $event->branch_id, 'date' => $event->starts_at->toDateString(), 'part' => AvailabilityPart::WholeDay]);
    $busy = rosterMember($event);
    seatDuty($event, $role, DutyStatus::Accepted, $busy);
    $said = rosterMember($event);
    seatDuty($event, $role, DutyStatus::Declined, $said);

    expect(svc()->blockerFor($free, $event, $role))->toBeNull()
        ->and(svc()->blockerFor($away, $event))->toBe('away')
        ->and(svc()->blockerFor($busy, $event))->toBe('serving')
        ->and(svc()->blockerFor($said, $event, $role))->toBe('declined')
        ->and(svc()->blockerFor($said, $event))->toBeNull();
});

it('lists open covers a member can take, and hides ones that clash or are on a day off', function () {
    [$swap, $duty] = openSwap();
    $branch = $duty->event->branch;
    $free = User::factory()->member($branch)->create();
    $away = User::factory()->member($branch)->create();
    MemberUnavailability::create(['user_id' => $away->id, 'branch_id' => $branch->id, 'date' => $duty->event->starts_at->toDateString(), 'part' => AvailabilityPart::WholeDay]);
    $busy = User::factory()->member($branch)->create();
    [$e2, $r2] = rosterEvent(like: $duty->event);
    seatDuty($e2, $r2, DutyStatus::Accepted, $busy);
    $stranger = User::factory()->member(Branch::factory()->create())->create();

    expect(swapSvc()->coverableBy($free)->pluck('id')->all())->toBe([$swap->id])
        ->and(swapSvc()->coverableBy($away))->toBeEmpty()
        ->and(swapSvc()->coverableBy($busy))->toBeEmpty()
        ->and(swapSvc()->coverableBy($stranger))->toBeEmpty()
        ->and(swapSvc()->coverableBy($duty->user))->toBeEmpty();
    expect(DutySwap::count())->toBe(1);
});
