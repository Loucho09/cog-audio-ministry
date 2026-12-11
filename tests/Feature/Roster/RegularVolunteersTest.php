<?php

use App\Actions\AssignRole;
use App\Enums\DutyStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\RegularDuty;
use App\Models\Service;
use App\Models\User;
use App\Services\RegularVolunteers;
use App\Services\ServiceSpots;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

/*
| Regular volunteers (brain/Features/regular-volunteers.md), slice 1: setting them, limits, skips, filled once.
*/

beforeEach(function () {
    Notification::fake();
    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Manila')); // Tuesday
    $this->branch = Branch::factory()->create();
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
    $this->member = User::factory()->member($this->branch)->create(['name' => 'Ana Cruz']);
    $this->role = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Sound']);
    $this->service = regularService($this->branch, [$this->role->id => 1]);
});

/** @param  array<int, int>  $slots  duty role id => people */
function regularService(Branch $branch, array $slots, array $attrs = []): Service
{
    $service = Service::factory()->create(array_merge(['branch_id' => $branch->id, 'name' => 'Sunday Service', 'day_of_week' => 0, 'start_time' => '09:00:00'], $attrs));

    foreach ($slots as $roleId => $people) {
        $service->dutySlots()->create(['duty_role_id' => $roleId, 'quantity' => $people]);
    }

    return $service;
}

/** One event of the service, $week Sundays from 2026-12-06, with the service's spots. */
function regularEvent(Service $service, int $week = 0, array $attrs = []): Event
{
    $start = CarbonImmutable::parse('2026-12-06 09:00', 'Asia/Manila')->addWeeks($week);
    $event = Event::factory()->create(array_merge(['branch_id' => $service->branch_id, 'service_id' => $service->id, 'name' => $service->name, 'starts_at' => $start, 'ends_at' => $start->addHours(2)], $attrs));

    foreach ($service->dutySlots()->get() as $slot) {
        $event->dutySlots()->create(['duty_role_id' => $slot->duty_role_id, 'quantity' => $slot->quantity]);
    }

    return $event;
}

function regulars(): RegularVolunteers
{
    return app(RegularVolunteers::class);
}

/** @return array{service_id: int, duty_role_id: int} */
function regularDuty(Service $service, DutyRole $role): array
{
    return ['service_id' => $service->id, 'duty_role_id' => $role->id];
}

/** The errors of the ValidationException thrown by $call, first message per field. */
function regularErrors(Closure $call): array
{
    try {
        $call();
    } catch (ValidationException $e) {
        return array_map(fn (array $messages) => $messages[0], $e->errors());
    }

    throw new RuntimeException('Expected a ValidationException.');
}

test('a branch-admin sets a regular duty and the open spots on the calendar are filled', function () {
    $events = [regularEvent($this->service), regularEvent($this->service, 1)];

    $result = regulars()->set($this->admin, $this->member, [regularDuty($this->service, $this->role)], tell: false);

    $row = RegularDuty::sole();
    expect($row->user_id)->toBe($this->member->id)
        ->and($row->assigned_by)->toBe($this->admin->id)
        ->and($result->filled)->toBe(2)
        ->and($result->told)->toBe(0)
        ->and($result->skipped)->toBe([]);

    foreach ($events as $event) {
        $duty = $event->assignments()->sole();
        expect($duty->user_id)->toBe($this->member->id)
            ->and($duty->status)->toBe(DutyStatus::Accepted)
            ->and($duty->responded_at)->toBeNull()
            ->and($duty->assigned_by)->toBe($this->admin->id)
            ->and($duty->notified_at)->toBeNull();
    }
});

test('a super-admin can set it for a member of any branch', function () {
    regulars()->set(User::factory()->superAdmin()->create(), $this->member, [regularDuty($this->service, $this->role)]);

    expect(RegularDuty::count())->toBe(1);
});

test('members, other branches, other admins and the admin themselves are refused', function () {
    $duties = [regularDuty($this->service, $this->role)];
    $other = Branch::factory()->create();

    foreach ([
        [$this->member, $this->member],                                                    // a member for themselves
        [User::factory()->member($this->branch)->create(), $this->member],                 // a member for someone else
        [User::factory()->branchAdmin($other)->create(), $this->member],                   // another branch's admin
        [$this->admin, User::factory()->branchAdmin($this->branch)->create()],             // another admin
        [$this->admin, $this->admin],                                                      // themselves
        [User::factory()->superAdmin()->create(), $this->admin],                           // admins never serve
        [User::factory()->superAdmin()->create(), User::factory()->create()],              // no role, no branch
    ] as [$actor, $target]) {
        expect(fn () => regulars()->set($actor, $target, $duties))->toThrow(AuthorizationException::class);
    }

    expect(RegularDuty::count())->toBe(0);
});

test('forged services and duties from another branch are refused, also for a super-admin', function () {
    $other = Branch::factory()->create();
    $foreignRole = DutyRole::factory()->create(['branch_id' => $other->id]);
    $foreignService = regularService($other, [$foreignRole->id => 2]);

    foreach ([$this->admin, User::factory()->superAdmin()->create()] as $actor) {
        expect(regularErrors(fn () => regulars()->set($actor, $this->member, [regularDuty($foreignService, $foreignRole)])))
            ->toHaveKey('duties.0.service_id');
        expect(regularErrors(fn () => regulars()->set($actor, $this->member, [
            regularDuty($this->service, $this->role), regularDuty($this->service, $foreignRole),
        ])))->toHaveKey('duties.1.duty_role_id');
    }

    expect(RegularDuty::count())->toBe(0); // all or nothing: the good first row is not saved either
});

test('missing, inactive, unknown and repeated picks are refused with the right field', function () {
    $inactiveRole = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'is_active' => false]);
    $this->service->dutySlots()->create(['duty_role_id' => $inactiveRole->id, 'quantity' => 1]);
    $stopped = regularService($this->branch, [$this->role->id => 1], ['is_active' => false, 'start_time' => '11:00:00']);

    expect(array_keys(regularErrors(fn () => regulars()->set($this->admin, $this->member, [
        ['service_id' => null, 'duty_role_id' => null],
        [],
        regularDuty($stopped, $this->role),
        regularDuty($this->service, $inactiveRole),
        regularDuty($this->service, $this->role),
        regularDuty($this->service, $this->role),
        ['service_id' => 'x', 'duty_role_id' => $this->role->id],
        ['service_id' => $this->service->id, 'duty_role_id' => [1]],
    ]))))->toBe([
        'duties.0.service_id', 'duties.1.service_id', 'duties.2.service_id', 'duties.3.duty_role_id',
        'duties.5.duty_role_id', 'duties.6.service_id', 'duties.7.duty_role_id',
    ]);
    expect(RegularDuty::count())->toBe(0);
});

test('a service without spots cannot be picked', function () {
    $bare = regularService($this->branch, [], ['name' => 'Salvation Night', 'day_of_week' => 3]);

    expect(regularErrors(fn () => regulars()->set($this->admin, $this->member, [regularDuty($bare, $this->role)])))
        ->toBe(['duties.0.service_id' => __('roster.regulars.no_spots', ['service' => 'Salvation Night'])]);
});

test('a duty cannot have more regulars than the service has spots', function () {
    regulars()->set($this->admin, $this->member, [regularDuty($this->service, $this->role)]);
    $second = User::factory()->member($this->branch)->create();

    $errors = regularErrors(fn () => regulars()->set($this->admin, $second, [regularDuty($this->service, $this->role)]));

    expect($errors)->toHaveKey('duties.0.duty_role_id')
        ->and($errors['duties.0.duty_role_id'])->toContain('1 Sound spot')
        ->and(RegularDuty::count())->toBe(1);

    app(ServiceSpots::class)->save($this->admin, $this->branch, $this->service->id, [$this->role->id => 2]);
    regulars()->set($this->admin, $second, [regularDuty($this->service, $this->role)]);

    expect(RegularDuty::count())->toBe(2);
});

test('extra keys in the form data are ignored', function () {
    $stranger = User::factory()->member($this->branch)->create();

    regulars()->set($this->admin, $this->member, [[
        ...regularDuty($this->service, $this->role), 'id' => 99, 'user_id' => $stranger->id, 'assigned_by' => $stranger->id,
    ]]);

    expect(RegularDuty::sole()->only(['user_id', 'assigned_by']))->toBe(['user_id' => $this->member->id, 'assigned_by' => $this->admin->id]);

    $this->member->fill(['regularDuties' => [], 'regular_duties' => []]);
    expect($this->member->isDirty())->toBeFalse();
});

test('away dates and full spots are skipped with the reason', function () {
    [$away, $full, $free] = [regularEvent($this->service), regularEvent($this->service, 1), regularEvent($this->service, 2)];
    $this->member->unavailabilities()->create(['branch_id' => $this->branch->id, 'date' => '2026-12-06', 'part' => 'whole_day']);
    svc()->assign($full, $this->role, User::factory()->member($this->branch)->create(), notify: false);

    $result = regulars()->set($this->admin, $this->member, [regularDuty($this->service, $this->role)], tell: false);

    expect($result->filled)->toBe(1)
        ->and(collect($result->skipped)->pluck('reason')->all())->toBe(['away', 'full'])
        ->and(collect($result->skipped)->pluck('name')->unique()->all())->toBe(['Ana Cruz'])
        ->and($free->assignments()->sole()->user_id)->toBe($this->member->id)
        ->and($away->assignments()->count())->toBe(0)
        ->and(implode(' ', $result->lines()))->toContain('Ana Cruz', 'Dec 6', 'Dec 13');
});

test('a spot the member already has or said no to is left alone', function () {
    [$has, $no] = [regularEvent($this->service), regularEvent($this->service, 1)];
    svc()->assign($has, $this->role, $this->member, notify: false);
    svc()->respond(svc()->assign($no, $this->role, $this->member, notify: false), $this->member, DutyStatus::Declined);

    $result = regulars()->set($this->admin, $this->member, [regularDuty($this->service, $this->role)], tell: false);

    expect($result->filled)->toBe(0)
        ->and(collect($result->skipped)->pluck('reason')->all())->toBe(['declined'])
        ->and(DutyAssignment::count())->toBe(2);
});

test('only new regular duties fill the calendar, so a cleared date stays cleared', function () {
    $event = regularEvent($this->service);
    $duties = [regularDuty($this->service, $this->role)];
    regulars()->set($this->admin, $this->member, $duties, tell: false);
    svc()->remove($event->assignments()->sole());

    $light = DutyRole::factory()->create(['branch_id' => $this->branch->id]);
    $other = regularService($this->branch, [$light->id => 1], ['day_of_week' => 2]);
    $otherEvent = regularEvent($other);
    $result = regulars()->set($this->admin, $this->member, [...$duties, regularDuty($other, $light)], tell: false);

    expect($result->filled)->toBe(1)
        ->and($event->assignments()->count())->toBe(0)
        ->and($otherEvent->assignments()->count())->toBe(1);
});

test('removing a regular duty keeps the duties already given', function () {
    $event = regularEvent($this->service);
    regulars()->set($this->admin, $this->member, [regularDuty($this->service, $this->role)], tell: false);

    regulars()->set($this->admin, $this->member, []);

    expect(RegularDuty::count())->toBe(0)->and($event->assignments()->count())->toBe(1);
});

test('special, ministry, started and other-branch events are never filled', function () {
    regularEvent($this->service, 0, ['kind' => 'special']);
    regularEvent($this->service, 1, ['kind' => 'ministry', 'host_ministry' => 'Youth']);
    regularEvent($this->service, -1);

    expect(regulars()->set($this->admin, $this->member, [regularDuty($this->service, $this->role)])->filled)->toBe(0);
    expect(regulars()->fill($this->admin, Event::all(), false)->filled)->toBe(0);

    $event = regularEvent($this->service, 2);
    $stranger = User::factory()->branchAdmin(Branch::factory()->create())->create();
    expect(regulars()->fill($stranger, Event::all(), false)->filled)->toBe(0)
        ->and($event->assignments()->count())->toBe(0);
    expect(fn () => regulars()->fill($this->member, Event::all(), false))->toThrow(AuthorizationException::class);
});

test('a kept duty whose service or spots are gone does not block the save', function () {
    $duties = [regularDuty($this->service, $this->role)];
    regulars()->set($this->admin, $this->member, $duties);
    $this->service->dutySlots()->delete();
    $light = DutyRole::factory()->create(['branch_id' => $this->branch->id]);
    $other = regularService($this->branch, [$light->id => 1], ['day_of_week' => 2]);

    regulars()->set($this->admin, $this->member, [...$duties, regularDuty($other, $light)]);
    expect(RegularDuty::count())->toBe(2);

    $this->service->update(['is_active' => false]);
    $this->role->update(['is_active' => false]);
    regulars()->set($this->admin, $this->member, $duties);
    expect(RegularDuty::sole()->service_id)->toBe($this->service->id);
});

test('with more regulars than spots the one set first goes first', function () {
    $this->service->dutySlots()->update(['quantity' => 2]);
    $second = User::factory()->member($this->branch)->create();
    regulars()->set($this->admin, $second, [regularDuty($this->service, $this->role)]);
    regulars()->set($this->admin, $this->member, [regularDuty($this->service, $this->role)]);
    $this->service->dutySlots()->update(['quantity' => 1]);

    $event = regularEvent($this->service);
    $result = regulars()->fill($this->admin, collect([$event]), false);

    expect($event->assignments()->sole()->user_id)->toBe($second->id)
        ->and($result->skipped[0]['reason'])->toBe('full');
});

test('"I can\'t" is for that date only', function () {
    regulars()->set($this->admin, $this->member, [regularDuty($this->service, $this->role)]);
    $first = regularEvent($this->service);
    regulars()->fill($this->admin, collect([$first]), false);
    svc()->respond($first->assignments()->sole(), $this->member, DutyStatus::Declined);

    $next = regularEvent($this->service, 1);
    regulars()->fill($this->admin, collect([$next]), false);

    expect($next->assignments()->sole()->user_id)->toBe($this->member->id);
});

test('moving to another branch or becoming an admin removes the regular duties', function () {
    $duties = [regularDuty($this->service, $this->role)];
    regulars()->set($this->admin, $this->member, $duties);
    $this->member->forceFill(['name' => 'Ana C.'])->save();
    expect(RegularDuty::count())->toBe(1);

    $this->member->forceFill(['branch_id' => Branch::factory()->create()->id])->save();
    expect(RegularDuty::count())->toBe(0);

    $this->member->forceFill(['branch_id' => $this->branch->id])->save();
    regulars()->set($this->admin, $this->member, $duties);
    $super = User::factory()->superAdmin()->create();
    app(AssignRole::class)->handle($super, $this->member, 'member');
    expect(RegularDuty::count())->toBe(1);

    app(AssignRole::class)->handle($super, $this->member, 'super-admin');
    expect(RegularDuty::count())->toBe(0);
});

test('a regular who can no longer serve is skipped, never forced', function () {
    regulars()->set($this->admin, $this->member, [regularDuty($this->service, $this->role)]);
    $event = regularEvent($this->service);
    $this->member->syncRoles([]); // an unusual path that leaves the regular duty behind

    $result = regulars()->fill($this->admin, collect([$event]), true);

    expect($result->filled)->toBe(0)->and($result->skipped[0]['reason'])->toBe('not_member');
});

test('a duty role that regulars hold counts as in use', function () {
    regulars()->set($this->admin, $this->member, [regularDuty($this->service, $this->role)]);
    $this->service->dutySlots()->delete();

    expect($this->role->isInUse())->toBeTrue();
});
