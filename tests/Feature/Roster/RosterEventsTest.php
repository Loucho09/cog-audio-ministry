<?php

use App\Enums\DutyStatus;
use App\Enums\EventKind;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\Service;
use App\Models\User;
use App\Services\RosterEvents;
use App\Support\NewEvent;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Manila')); // Tuesday
    $this->branch = Branch::factory()->create();
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
    $this->role = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Sound desk']);
});

function rosterEvents(): RosterEvents
{
    return app(RosterEvents::class);
}

function sunday(): CarbonImmutable
{
    return CarbonImmutable::parse('2026-12-06', 'Asia/Manila');
}

function newEvent(array $overrides = []): NewEvent
{
    $data = array_merge([
        'kind' => EventKind::Special,
        'serviceId' => null,
        'name' => 'Christmas Concert',
        'hostMinistry' => null,
        'date' => sunday(),
        'startTime' => '18:00',
        'minutes' => 90,
        'slots' => [],
        'notes' => null,
    ], $overrides);

    return new NewEvent(...$data);
}

/** Field keys of the ValidationException thrown by $call. */
function rosterErrors(Closure $call): array
{
    try {
        $call();
    } catch (ValidationException $e) {
        return array_keys($e->errors());
    }

    throw new RuntimeException('Expected a ValidationException.');
}

function sundayWorship(Branch $branch, DutyRole $role, int $qty = 2): Service
{
    $service = Service::factory()->create([
        'branch_id' => $branch->id, 'name' => 'Sunday Worship', 'day_of_week' => 0, 'start_time' => '09:30:00',
    ]);
    $service->dutySlots()->create(['duty_role_id' => $role->id, 'quantity' => $qty]);

    return $service;
}

test('a regular event takes its name, time and spots from the service', function () {
    $service = sundayWorship($this->branch, $this->role, 2);

    $event = rosterEvents()->create($this->admin, $this->branch, new NewEvent(
        kind: EventKind::Regular, serviceId: $service->id, date: sunday(),
    ));

    expect($event->name)->toBe('Sunday Worship')
        ->and($event->kind)->toBe(EventKind::Regular)
        ->and($event->service_id)->toBe($service->id)
        ->and($event->branch_id)->toBe($this->branch->id)
        ->and($event->starts_at->setTimezone('Asia/Manila')->format('Y-m-d H:i'))->toBe('2026-12-06 09:30')
        ->and($event->ends_at->setTimezone('Asia/Manila')->format('Y-m-d H:i'))->toBe('2026-12-06 11:30')
        ->and($event->dutySlots()->pluck('quantity', 'duty_role_id')->all())->toBe([$this->role->id => 2]);
});

test('a regular event on a day the service does not run is refused', function () {
    $service = sundayWorship($this->branch, $this->role);

    expect(rosterErrors(fn () => rosterEvents()->create($this->admin, $this->branch, new NewEvent(
        kind: EventKind::Regular, serviceId: $service->id, date: sunday()->addDay(),
    ))))->toContain('date');
    expect(Event::count())->toBe(0);
});

test('a regular event needs a service', function () {
    expect(rosterErrors(fn () => rosterEvents()->create($this->admin, $this->branch, newEvent([
        'kind' => EventKind::Regular, 'slots' => [$this->role->id => 1],
    ]))))->toContain('service_id');
});

test('a special event is saved with its own name, time and spots', function () {
    $event = rosterEvents()->create($this->admin, $this->branch, newEvent([
        'slots' => [$this->role->id => 3], 'notes' => 'Bring extra mics',
    ]));

    expect($event->kind)->toBe(EventKind::Special)
        ->and($event->name)->toBe('Christmas Concert')
        ->and($event->service_id)->toBeNull()
        ->and($event->host_ministry)->toBeNull()
        ->and($event->notes)->toBe('Bring extra mics')
        ->and($event->ends_at->diffInMinutes($event->starts_at, true))->toEqual(90)
        ->and($event->dutySlots()->pluck('quantity', 'duty_role_id')->all())->toBe([$this->role->id => 3]);
});

test('a special event needs a name and no service', function () {
    $service = sundayWorship($this->branch, $this->role);

    expect(rosterErrors(fn () => rosterEvents()->create($this->admin, $this->branch, newEvent([
        'name' => '  ', 'serviceId' => $service->id, 'slots' => [$this->role->id => 1],
    ]))))->toContain('name', 'service_id');
});

test('a ministry event keeps its host ministry', function () {
    $event = rosterEvents()->create($this->admin, $this->branch, newEvent([
        'kind' => EventKind::Ministry, 'name' => 'Youth Night', 'hostMinistry' => 'Youth', 'slots' => [$this->role->id => 1],
    ]));

    expect($event->kind)->toBe(EventKind::Ministry)
        ->and($event->host_ministry)->toBe('Youth');
});

test('a ministry event with a missing or unknown host is refused', function (?string $host) {
    expect(rosterErrors(fn () => rosterEvents()->create($this->admin, $this->branch, newEvent([
        'kind' => EventKind::Ministry, 'name' => 'Youth Night', 'hostMinistry' => $host, 'slots' => [$this->role->id => 1],
    ]))))->toContain('host_ministry');
})->with([null, 'Choir of Mars']);

test('a start time in the past is refused', function () {
    expect(rosterErrors(fn () => rosterEvents()->create($this->admin, $this->branch, newEvent([
        'date' => CarbonImmutable::parse('2026-12-01', 'Asia/Manila'), 'startTime' => '07:00', 'slots' => [$this->role->id => 1],
    ]))))->toContain('start_time');
});

test('a bad length or time is refused', function () {
    expect(rosterErrors(fn () => rosterEvents()->create($this->admin, $this->branch, newEvent([
        'minutes' => 20, 'startTime' => '25:00', 'slots' => [$this->role->id => 1],
    ]))))->toContain('minutes', 'start_time');
});

test('a service from another branch is refused', function () {
    $other = Branch::factory()->create();
    $service = sundayWorship($other, DutyRole::factory()->create(['branch_id' => $other->id]));

    expect(rosterErrors(fn () => rosterEvents()->create($this->admin, $this->branch, new NewEvent(
        kind: EventKind::Regular, serviceId: $service->id, date: sunday(), slots: [$this->role->id => 1],
    ))))->toContain('service_id');
});

test('an inactive role or a role from another branch is refused', function () {
    $inactive = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'is_active' => false]);
    $foreign = DutyRole::factory()->create(['branch_id' => Branch::factory()->create()->id]);

    foreach ([$inactive, $foreign] as $role) {
        expect(rosterErrors(fn () => rosterEvents()->create($this->admin, $this->branch, newEvent([
            'slots' => [$this->role->id => 1, $role->id => 1],
        ]))))->toContain('slots');
    }

    expect(Event::count())->toBe(0);
});

test('an event with no spots is refused', function (array $slots) {
    expect(rosterErrors(fn () => rosterEvents()->create($this->admin, $this->branch, newEvent(['slots' => $slots]))))
        ->toContain('slots');
})->with([[[]], [[1 => 0]]]);

test('more than 20 of one spot is refused', function () {
    expect(rosterErrors(fn () => rosterEvents()->create($this->admin, $this->branch, newEvent([
        'slots' => [$this->role->id => 21],
    ]))))->toContain('slots');
});

test('a second event for the same service and start time is refused', function () {
    $service = sundayWorship($this->branch, $this->role);
    $data = new NewEvent(kind: EventKind::Regular, serviceId: $service->id, date: sunday());
    rosterEvents()->create($this->admin, $this->branch, $data);

    expect(rosterErrors(fn () => rosterEvents()->create($this->admin, $this->branch, $data)))->toContain('start_time');
    expect(Event::count())->toBe(1);
});

test('a branch-admin cannot add an event to another branch', function () {
    $other = Branch::factory()->create();
    $role = DutyRole::factory()->create(['branch_id' => $other->id]);

    expect(fn () => rosterEvents()->create($this->admin, $other, newEvent(['slots' => [$role->id => 1]])))
        ->toThrow(AuthorizationException::class);
    expect(Event::count())->toBe(0);
});

test('a member cannot add an event', function () {
    $member = User::factory()->member($this->branch)->create();

    expect(fn () => rosterEvents()->create($member, $this->branch, newEvent(['slots' => [$this->role->id => 1]])))
        ->toThrow(AuthorizationException::class);
});

test('a super-admin can add an event to any branch', function () {
    $other = Branch::factory()->create();
    $role = DutyRole::factory()->create(['branch_id' => $other->id]);

    $event = rosterEvents()->create(User::factory()->superAdmin()->create(), $other, newEvent(['slots' => [$role->id => 1]]));

    expect($event->branch_id)->toBe($other->id);
});

test('adding an event sends no notifications', function () {
    Notification::fake();
    User::factory()->member($this->branch)->create();

    rosterEvents()->create($this->admin, $this->branch, newEvent(['slots' => [$this->role->id => 1]]));

    Notification::assertNothingSent();
});

test('an empty upcoming event can be deleted with its spots', function () {
    $event = rosterEvents()->create($this->admin, $this->branch, newEvent(['slots' => [$this->role->id => 1]]));

    rosterEvents()->delete($this->admin, $event);

    expect(Event::count())->toBe(0)
        ->and($this->role->eventSlots()->count())->toBe(0);
});

test('an event with people on it cannot be deleted', function () {
    $event = rosterEvents()->create($this->admin, $this->branch, newEvent(['slots' => [$this->role->id => 1]]));
    DutyAssignment::query()->create([
        'branch_id' => $this->branch->id, 'event_id' => $event->id, 'duty_role_id' => $this->role->id,
        'guest_name' => 'Guest Tech', 'status' => DutyStatus::Accepted,
    ]);

    expect(fn () => rosterEvents()->delete($this->admin, $event))->toThrow(ValidationException::class);
    expect(Event::count())->toBe(1);
});

test('a started event cannot be deleted', function () {
    $event = rosterEvents()->create($this->admin, $this->branch, newEvent(['slots' => [$this->role->id => 1]]));
    $this->travelTo(CarbonImmutable::parse('2026-12-06 18:30', 'Asia/Manila'));

    expect(fn () => rosterEvents()->delete($this->admin, $event))->toThrow(ValidationException::class);
    expect(Event::count())->toBe(1);
});

test('a branch-admin cannot delete another branch event', function () {
    $other = Branch::factory()->create();
    $event = Event::factory()->special()->create([
        'branch_id' => $other->id,
        'starts_at' => sunday()->setTime(18, 0), 'ends_at' => sunday()->setTime(20, 0),
    ]);

    expect(fn () => rosterEvents()->delete($this->admin, $event))->toThrow(AuthorizationException::class);
    expect(Event::count())->toBe(1);
});
