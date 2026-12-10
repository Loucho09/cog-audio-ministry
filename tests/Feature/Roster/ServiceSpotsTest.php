<?php

use App\Models\Branch;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\Service;
use App\Models\User;
use App\Services\ServiceSpots;
use App\Support\SpotsChange;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->branch = Branch::factory()->create(['name' => 'Alpha']);
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
    $this->sound = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Sound']);
    $this->lights = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Lights']);
    $this->revival = spotsService($this->branch, 'Revival Night');
    $this->salvation = spotsService($this->branch, 'Salvation Night');
    $this->other = Branch::factory()->create(['name' => 'Beta']);
});

function serviceSpots(): ServiceSpots
{
    return app(ServiceSpots::class);
}

/** @param  array<int, int>  $slots */
function spotsService(Branch $branch, string $name, array $slots = [], array $attrs = []): Service
{
    $time = sprintf('%02d:00', 6 + Service::count()); // one service per branch, day and time
    $service = Service::factory()->create($attrs + ['branch_id' => $branch->id, 'name' => $name, 'day_of_week' => 2, 'start_time' => $time, 'is_active' => true]);

    foreach ($slots as $roleId => $quantity) {
        $service->dutySlots()->create(['duty_role_id' => $roleId, 'quantity' => $quantity]);
    }

    return $service;
}

/** @return array<int, int> role id => people, as stored (inactive roles too) */
function storedSpots(Service $service): array
{
    return $service->dutySlots()->orderBy('duty_role_id')->pluck('quantity', 'duty_role_id')->all();
}

/** The messages of the ValidationException thrown by $call, keyed by field. */
function spotsErrors(Closure $call): array
{
    try {
        $call();
    } catch (ValidationException $e) {
        return $e->errors();
    }

    throw new RuntimeException('Expected a ValidationException.');
}

test('an admin sets the spots of one service', function () {
    Notification::fake();

    $change = serviceSpots()->save($this->admin, $this->branch, $this->revival->id, [$this->sound->id => 2, $this->lights->id => 1]);

    expect(storedSpots($this->revival))->toBe([$this->sound->id => 2, $this->lights->id => 1])
        ->and(storedSpots($this->salvation))->toBe([])
        ->and($change->serviceIds())->toBe([$this->revival->id])
        ->and($change->serviceName)->toBe('Revival Night')
        ->and($change->before)->toBe([$this->revival->id => []])
        ->and($change->after)->toBe([$this->sound->id => 2, $this->lights->id => 1]);

    Notification::assertNothingSent();
});

test('saving again replaces the spots: changed, added and dropped roles', function () {
    $service = spotsService($this->branch, 'Empowered Night', [$this->sound->id => 2]);

    serviceSpots()->save($this->admin, $this->branch, $service->id, [$this->sound->id => 3, $this->lights->id => 1]);
    expect(storedSpots($service))->toBe([$this->sound->id => 3, $this->lights->id => 1]);

    serviceSpots()->save($this->admin, $this->branch, $service->id, [$this->lights->id => 1]);
    expect(storedSpots($service))->toBe([$this->lights->id => 1]);
});

test('the same spots go to the other picked services too', function () {
    $third = spotsService($this->branch, 'Sunday Service');

    $change = serviceSpots()->save($this->admin, $this->branch, $this->revival->id, [$this->sound->id => 2], [$this->salvation->id, $this->salvation->id, $this->revival->id]);

    expect(storedSpots($this->revival))->toBe([$this->sound->id => 2])
        ->and(storedSpots($this->salvation))->toBe([$this->sound->id => 2])
        ->and(storedSpots($third))->toBe([])
        ->and($change->serviceIds())->toBe([$this->revival->id, $this->salvation->id]);
});

test('no spots removes the spots of one service, but not together with other services', function () {
    $service = spotsService($this->branch, 'Empowered Night', [$this->sound->id => 2]);

    expect(spotsErrors(fn () => serviceSpots()->save($this->admin, $this->branch, $service->id, [], [$this->revival->id])))->toHaveKey('slots');
    expect(storedSpots($service))->toBe([$this->sound->id => 2]);

    $change = serviceSpots()->save($this->admin, $this->branch, $service->id, []);
    expect(storedSpots($service))->toBe([])->and($change->after)->toBe([]);

    serviceSpots()->undo($this->admin, $change);
    expect(storedSpots($service))->toBe([$this->sound->id => 2]);
});

test('a picked service that got spots in the meantime stops the whole save', function () {
    $filled = spotsService($this->branch, 'Empowered Night', [$this->lights->id => 4]);

    $errors = spotsErrors(fn () => serviceSpots()->save($this->admin, $this->branch, $this->revival->id, [$this->sound->id => 2], [$this->salvation->id, $filled->id]));

    expect($errors)->toHaveKey('also_for')
        ->and($errors['also_for'][0])->toContain('Empowered Night')
        ->and(storedSpots($this->revival))->toBe([])
        ->and(storedSpots($this->salvation))->toBe([])
        ->and(storedSpots($filled))->toBe([$this->lights->id => 4]);
});

test('spots of an inactive role are kept and do not count as spots', function () {
    $old = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'is_active' => false]);
    $first = spotsService($this->branch, 'First', [$old->id => 5]);
    $second = spotsService($this->branch, 'Second', [$old->id => 6]);

    $change = serviceSpots()->save($this->admin, $this->branch, $first->id, [$this->sound->id => 1], [$second->id]);
    expect(storedSpots($first))->toEqual([$this->sound->id => 1, $old->id => 5])
        ->and(storedSpots($second))->toEqual([$this->sound->id => 1, $old->id => 6]);

    serviceSpots()->undo($this->admin, $change);
    expect(storedSpots($first))->toBe([$old->id => 5])->and(storedSpots($second))->toBe([$old->id => 6]);
});

test('a role must be active and belong to the branch', function () {
    $inactive = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'is_active' => false]);
    $foreign = DutyRole::factory()->create(['branch_id' => $this->other->id]);

    foreach ([$inactive->id, $foreign->id, 999999] as $roleId) {
        expect(spotsErrors(fn () => serviceSpots()->save($this->admin, $this->branch, $this->revival->id, [$this->sound->id => 1, $roleId => 1])))->toHaveKey('slots');
    }

    expect(storedSpots($this->revival))->toBe([]);
});

test('a spot takes 1 to 20 people', function (int $quantity, bool $ok) {
    $save = fn () => serviceSpots()->save($this->admin, $this->branch, $this->revival->id, [$this->sound->id => $quantity]);

    $ok ? $save() : expect(spotsErrors($save))->toHaveKey('slots');

    expect(storedSpots($this->revival))->toBe($ok ? [$this->sound->id => $quantity] : []);
})->with([[-1, false], [0, false], [1, true], [20, true], [21, false]]);

test('another branch\'s service fails the whole save for a branch-admin', function () {
    $foreign = spotsService($this->other, 'Beta Night');

    expect(fn () => serviceSpots()->save($this->admin, $this->branch, $foreign->id, [$this->sound->id => 1]))->toThrow(AuthorizationException::class);
    expect(fn () => serviceSpots()->save($this->admin, $this->branch, $this->revival->id, [$this->sound->id => 1], [$foreign->id]))->toThrow(AuthorizationException::class);

    expect(storedSpots($foreign))->toBe([])->and(storedSpots($this->revival))->toBe([]);
});

test('a super-admin saves in any branch, but never mixes branches', function () {
    $super = User::factory()->superAdmin()->create();
    $foreign = spotsService($this->other, 'Beta Night');
    $camera = DutyRole::factory()->create(['branch_id' => $this->other->id]);

    serviceSpots()->save($super, $this->other, $foreign->id, [$camera->id => 2]);
    expect(storedSpots($foreign))->toBe([$camera->id => 2]);

    $empty = spotsService($this->other, 'Beta Morning');
    expect(spotsErrors(fn () => serviceSpots()->save($super, $this->branch, $this->revival->id, [$this->sound->id => 1], [$empty->id])))->toHaveKey('also_for');
    expect(spotsErrors(fn () => serviceSpots()->save($super, $this->branch, $empty->id, [$this->sound->id => 1])))->toHaveKey('service_id');
    expect(storedSpots($this->revival))->toBe([])->and(storedSpots($empty))->toBe([]);
});

test('a service that is gone or switched off is refused', function () {
    $off = spotsService($this->branch, 'Old Night', [], ['is_active' => false]);

    expect(spotsErrors(fn () => serviceSpots()->save($this->admin, $this->branch, 999999, [$this->sound->id => 1])))->toHaveKey('service_id');
    expect(spotsErrors(fn () => serviceSpots()->save($this->admin, $this->branch, $off->id, [$this->sound->id => 1])))->toHaveKey('service_id');
    expect(spotsErrors(fn () => serviceSpots()->save($this->admin, $this->branch, $this->revival->id, [$this->sound->id => 1], [$off->id])))->toHaveKey('also_for');
    expect(storedSpots($this->revival))->toBe([]);
});

test('a member can neither save nor undo', function () {
    $member = User::factory()->member($this->branch)->create();
    expect(fn () => serviceSpots()->save($member, $this->branch, $this->revival->id, [$this->sound->id => 1]))->toThrow(AuthorizationException::class);

    $change = serviceSpots()->save($this->admin, $this->branch, $this->revival->id, [$this->sound->id => 1]);
    expect(fn () => serviceSpots()->undo($member, $change))->toThrow(AuthorizationException::class);
    expect(fn () => serviceSpots()->undo(User::factory()->branchAdmin($this->other)->create(), $change))->toThrow(AuthorizationException::class);
    expect(storedSpots($this->revival))->toBe([$this->sound->id => 1]);
});

test('undo puts back what every service had, also after a trip through the session', function () {
    $service = spotsService($this->branch, 'Empowered Night', [$this->sound->id => 2, $this->lights->id => 1]);
    $change = serviceSpots()->save($this->admin, $this->branch, $service->id, [$this->lights->id => 3], [$this->revival->id]);

    serviceSpots()->undo($this->admin, SpotsChange::fromArray(json_decode(json_encode($change->toArray()), true)));

    expect(storedSpots($service))->toBe([$this->sound->id => 2, $this->lights->id => 1])
        ->and(storedSpots($this->revival))->toBe([]);
});

test('undo is refused after a later change, and changes nothing', function () {
    $change = serviceSpots()->save($this->admin, $this->branch, $this->revival->id, [$this->sound->id => 2], [$this->salvation->id]);
    serviceSpots()->save($this->admin, $this->branch, $this->salvation->id, [$this->sound->id => 3]);

    expect(spotsErrors(fn () => serviceSpots()->undo($this->admin, $change)))->toHaveKey('spots');
    expect(storedSpots($this->revival))->toBe([$this->sound->id => 2])->and(storedSpots($this->salvation))->toBe([$this->sound->id => 3]);
});

test('undo is refused when a role is switched off or a service is gone', function () {
    $service = spotsService($this->branch, 'Empowered Night', [$this->lights->id => 1]);
    $change = serviceSpots()->save($this->admin, $this->branch, $service->id, [$this->sound->id => 2]);

    $this->lights->update(['is_active' => false]);
    expect(spotsErrors(fn () => serviceSpots()->undo($this->admin, $change)))->toHaveKey('spots');
    expect(storedSpots($service))->toBe([$this->sound->id => 2]);

    $this->lights->update(['is_active' => true]);
    $service->delete();
    expect(spotsErrors(fn () => serviceSpots()->undo($this->admin, $change)))->toHaveKey('spots');
});

test('events already on the calendar keep their spots', function () {
    $event = Event::factory()->create(['branch_id' => $this->branch->id, 'service_id' => $this->revival->id]);
    $event->dutySlots()->create(['duty_role_id' => $this->sound->id, 'quantity' => 1]);

    $change = serviceSpots()->save($this->admin, $this->branch, $this->revival->id, [$this->lights->id => 4]);
    expect($event->dutySlots()->pluck('quantity', 'duty_role_id')->all())->toBe([$this->sound->id => 1]);

    serviceSpots()->undo($this->admin, $change);
    expect($event->dutySlots()->pluck('quantity', 'duty_role_id')->all())->toBe([$this->sound->id => 1]);
});
