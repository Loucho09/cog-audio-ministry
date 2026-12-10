<?php

use App\Enums\AvailabilityPart;
use App\Enums\DutyStatus;
use App\Exceptions\RosterRuleViolation;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\MemberUnavailability;
use App\Models\User;
use App\Services\WeekBoard;
use Carbon\CarbonImmutable;

// Roster export S2: admins are not blocked by overlapping duties, assignMany() is all-or-nothing,
// POST /roster/assign takes user_ids[], and the picker shows "Also serving" + week load.

/** @return array{0: Event, 1: DutyRole} */
function maEvent(Branch $branch, CarbonImmutable $start, int $qty = 2, string $roleName = 'Wing man', string $name = 'Christmas Cantata'): array
{
    $event = Event::factory()->create(['branch_id' => $branch->id, 'name' => $name, 'starts_at' => $start, 'ends_at' => $start->addHours(2)]);
    $role = DutyRole::factory()->create(['branch_id' => $branch->id, 'name' => $roleName]);
    $event->dutySlots()->create(['duty_role_id' => $role->id, 'quantity' => $qty]);

    return [$event, $role];
}

beforeEach(function () {
    $this->branch = Branch::factory()->create(['name' => 'Alpha']);
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
    $this->monday = WeekBoard::mondayOf(now()->addWeeks(2)->toDateString());
    $this->sunday = $this->monday->addDays(6);
    [$this->event, $this->role] = maEvent($this->branch, $this->sunday->setTime(10, 30));
    $this->ross = User::factory()->member($this->branch)->create(['name' => 'Ross']);
    $this->fred = User::factory()->member($this->branch)->create(['name' => 'Fred']);
    $this->form = ['week' => $this->monday->toDateString(), 'event_id' => $this->event->id, 'duty_role_id' => $this->role->id];
});

test('assignMany adds everyone to the spot', function () {
    $duties = svc()->assignMany($this->event, $this->role, [$this->ross, $this->fred], $this->admin);

    expect($duties)->toHaveCount(2)
        ->and($duties->every(fn (DutyAssignment $d) => $d->status === DutyStatus::Assigned && $d->assigned_by === $this->admin->id))->toBeTrue();
});

test('assignMany is all or nothing when one person is away', function () {
    MemberUnavailability::create(['user_id' => $this->fred->id, 'branch_id' => $this->branch->id, 'date' => $this->event->starts_at->toDateString(), 'part' => AvailabilityPart::WholeDay]);

    expect(fn () => svc()->assignMany($this->event, $this->role, [$this->ross, $this->fred], $this->admin))
        ->toThrow(RosterRuleViolation::class, 'Fred marked this time as unavailable.');

    expect(DutyAssignment::query()->count())->toBe(0);
});

test('assignMany refuses more people than open spots', function () {
    $kyle = User::factory()->member($this->branch)->create(['name' => 'Kyle']);
    svc()->assign($this->event, $this->role, $kyle, $this->admin, notify: false);

    expect(fn () => svc()->assignMany($this->event, $this->role, [$this->ross, $this->fred], $this->admin))
        ->toThrow(RosterRuleViolation::class, 'Only 1 spot is open.');

    expect(DutyAssignment::query()->count())->toBe(1);
});

test('assignMany still refuses admins', function () {
    $other = User::factory()->branchAdmin($this->branch)->create();

    expect(fn () => svc()->assignMany($this->event, $this->role, [$this->ross, $other], $this->admin))
        ->toThrow(RosterRuleViolation::class, 'Admins manage the roster');

    expect(DutyAssignment::query()->count())->toBe(0);
});

test('a member serving another service the same time can be added by an admin', function () {
    [$early] = maEvent($this->branch, $this->sunday->setTime(10, 0), 1, 'Mix man', 'Main slot');
    svc()->assign($early, $early->dutySlots()->first()->dutyRole, $this->ross, $this->admin, notify: false);

    expect(svc()->assign($this->event, $this->role, $this->ross, $this->admin, notify: false))->toBeInstanceOf(DutyAssignment::class);
});

test('the same member twice in one spot is still refused', function () {
    svc()->assign($this->event, $this->role, $this->ross, $this->admin, notify: false);

    expect(fn () => svc()->assign($this->event, $this->role, $this->ross, $this->admin, notify: false))
        ->toThrow(RosterRuleViolation::class, 'Ross is already serving in this spot.');
});

test('a member swap is still blocked by an overlapping duty', function () {
    [$swap, $duty] = openSwap('09:00', '11:00');
    $claimer = rosterMember($duty->event);
    [$clash, $role] = rosterEvent('10:00', '12:00', 1, null, $duty->event);
    svc()->assign($clash, $role, $claimer, notify: false); // admin path allows it

    expect(fn () => swapSvc()->claim($swap, $claimer))->toThrow(RosterRuleViolation::class, 'already serving');
});

test('POST user_ids adds several people with one message', function () {
    $this->actingAs($this->admin)->post(route('roster.assign'), $this->form + ['user_ids' => [$this->ross->id, $this->fred->id]])
        ->assertRedirect()
        ->assertSessionHas('status', 'Added Ross and Fred to Wing man. Press "Send to members" when the week looks right.')
        ->assertSessionMissing('undo_id');

    expect(DutyAssignment::query()->where('event_id', $this->event->id)->count())->toBe(2);
});

test('POST one user_ids entry keeps the single add with undo', function () {
    $this->actingAs($this->admin)->post(route('roster.assign'), $this->form + ['user_ids' => [$this->ross->id]])
        ->assertSessionHas('undo_id');
});

test('POST too many user_ids shows the open spots and adds nobody', function () {
    $kyle = User::factory()->member($this->branch)->create(['name' => 'Kyle']);

    $this->actingAs($this->admin)->post(route('roster.assign'), $this->form + ['user_ids' => [$this->ross->id, $this->fred->id, $kyle->id]])
        ->assertSessionHas('error', 'Only 2 spots are open.');

    expect(DutyAssignment::query()->count())->toBe(0);
});

test('user_ids is validated', function (mixed $ids) {
    $this->actingAs($this->admin)->post(route('roster.assign'), $this->form + ['user_ids' => $ids])
        ->assertSessionHasErrors();

    expect(DutyAssignment::query()->count())->toBe(0);
})->with([
    'empty' => [[]],
    'not a list' => ['abc'],
    'not numbers' => [['x', 'y']],
    'duplicates' => fn () => [[$this->ross->id, $this->ross->id]],
    'more than 20' => [range(1, 21)],
]);

test('an unknown id and another branch member get the same answer, and nobody is added', function (string $field) {
    $foreign = User::factory()->member(Branch::factory()->create())->create();

    foreach ([999999, $foreign->id] as $id) {
        $value = $field === 'user_ids' ? [$this->ross->id, $id] : $id;

        $this->actingAs($this->admin)->post(route('roster.assign'), $this->form + [$field => $value])
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('error', 'This person cannot be given duties.');
    }

    expect(DutyAssignment::query()->count())->toBe(0);
})->with(['user_id', 'user_ids']);

test('assignMany checks branches before counting open spots', function () {
    $foreign = User::factory()->member(Branch::factory()->create())->create();
    $kyle = User::factory()->member($this->branch)->create(['name' => 'Kyle']);

    expect(fn () => svc()->assignMany($this->event, $this->role, [$this->ross, $kyle, $foreign], $this->admin))
        ->toThrow(RosterRuleViolation::class, 'This person cannot be given duties.');

    expect(DutyAssignment::query()->count())->toBe(0);
});

test('POST user_ids is all or nothing when the second person is away', function () {
    MemberUnavailability::create(['user_id' => $this->fred->id, 'branch_id' => $this->branch->id, 'date' => $this->event->starts_at->toDateString(), 'part' => AvailabilityPart::WholeDay]);

    $this->actingAs($this->admin)->post(route('roster.assign'), $this->form + ['user_ids' => [$this->ross->id, $this->fred->id]])
        ->assertSessionHas('error', 'Fred marked this time as unavailable.');

    expect(DutyAssignment::query()->count())->toBe(0);
});

test('a branch-admin cannot multi-assign on another branch', function () {
    $other = Branch::factory()->create();
    [$event, $role] = maEvent($other, $this->sunday->setTime(10, 30));
    $a = User::factory()->member($other)->create();
    $b = User::factory()->member($other)->create();

    $this->actingAs($this->admin)->post(route('roster.assign'), ['event_id' => $event->id, 'duty_role_id' => $role->id, 'user_ids' => [$a->id, $b->id]])
        ->assertForbidden();

    expect(DutyAssignment::query()->count())->toBe(0);
});

test('a member cannot multi-assign', function () {
    $this->actingAs($this->ross)->post(route('roster.assign'), $this->form + ['user_ids' => [$this->ross->id, $this->fred->id]])
        ->assertForbidden();
});

test('a guest is sent to login', function () {
    $this->post(route('roster.assign'), $this->form + ['user_ids' => [$this->ross->id, $this->fred->id]])
        ->assertRedirect(route('login'));
});

test('a super-admin can multi-assign in any branch', function () {
    $this->actingAs(User::factory()->superAdmin()->create())
        ->post(route('roster.assign'), $this->form + ['branch' => $this->branch->id, 'user_ids' => [$this->ross->id, $this->fred->id]])
        ->assertSessionHas('status');

    expect(DutyAssignment::query()->count())->toBe(2);
});

test('candidates show other duties that day, week load, and sort the least busy first', function () {
    [$main] = maEvent($this->branch, $this->sunday->setTime(8, 30), 1, 'Mix man', 'Main slot');
    [$tue] = maEvent($this->branch, $this->monday->addDay()->setTime(19, 0), 1, 'Camera', 'Revival Night');
    $wing2 = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Lights']);
    $this->event->dutySlots()->create(['duty_role_id' => $wing2->id, 'quantity' => 1]);

    svc()->assign($main, $main->dutySlots()->first()->dutyRole, $this->ross, $this->admin, notify: false);
    svc()->assign($this->event, $wing2, $this->ross, $this->admin, notify: false);
    svc()->assign($tue, $tue->dutySlots()->first()->dutyRole, $this->fred, $this->admin, notify: false);
    $away = User::factory()->member($this->branch)->create(['name' => 'Abe']);
    MemberUnavailability::create(['user_id' => $away->id, 'branch_id' => $this->branch->id, 'date' => $this->event->starts_at->toDateString(), 'part' => AvailabilityPart::WholeDay]);
    $kyle = User::factory()->member($this->branch)->create(['name' => 'Kyle']);

    $rows = app(WeekBoard::class)->candidates($this->admin, $this->event, $this->role);

    expect($rows->map(fn ($r) => $r['user']->name.':'.$r['state'].':'.$r['weekLoad'])->all())
        ->toBe(['Kyle:free:0', 'Fred:free:1', 'Ross:free:2', 'Abe:away:0'])
        ->and($rows->firstWhere('user.id', $this->ross->id)['also'])->toBe(['8:30 AM · Mix man', 'this service · Lights'])
        ->and($rows->firstWhere('user.id', $this->fred->id)['also'])->toBe([]);
});

test('people already in this exact spot are not offered again', function () {
    svc()->assign($this->event, $this->role, $this->ross, $this->admin, notify: false);

    $rows = app(WeekBoard::class)->candidates($this->admin, $this->event, $this->role);

    expect($rows->pluck('user.name')->all())->toBe(['Fred']);
});

test('the picker lets the admin tick several people', function () {
    $html = $this->actingAs($this->admin)
        ->get(route('roster.board', ['week' => $this->monday->toDateString(), 'pick' => $this->event->id.'-'.$this->role->id]))
        ->assertOk()
        ->getContent();

    // Roster export S5: every person is a checkbox card (user_ids[]); the footer button adds them, limited to the open spots.
    expect($html)->toContain('name="user_ids[]" value="'.$this->ross->id.'"')
        ->toContain('name="user_ids[]" value="'.$this->fred->id.'"')
        ->toContain('data-add-selected')->toContain('form="picker-form"')
        ->toContain('rosterPicker(');
});
