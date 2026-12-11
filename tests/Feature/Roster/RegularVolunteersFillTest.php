<?php

use App\Enums\DutyStatus;
use App\Enums\EventKind;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\RegularDuty;
use App\Models\Service;
use App\Models\User;
use App\Notifications\DutiesAssigned;
use App\Notifications\DutyAssigned;
use App\Services\EventGenerator;
use App\Services\RegularVolunteers;
use App\Services\RosterEvents;
use App\Services\WeekBoard;
use App\Support\NewEvent;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

/*
| Regular volunteers, slices 2 and 3: filling new services (month button, Add event, Undo) and telling people once.
*/

beforeEach(function () {
    Notification::fake();
    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Manila')); // Tuesday
    $this->branch = Branch::factory()->create();
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
    $this->member = User::factory()->member($this->branch)->create(['name' => 'Ana Cruz']);
    $this->role = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Sound']);
    $this->service = Service::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Sunday Service', 'day_of_week' => 0, 'start_time' => '09:00:00']);
    $this->service->dutySlots()->create(['duty_role_id' => $this->role->id, 'quantity' => 2]);
    app(RegularVolunteers::class)->set($this->admin, $this->member, [['service_id' => $this->service->id, 'duty_role_id' => $this->role->id]]);
});

/** The four Sundays of December 2026 from the 6th. */
function decemberServices(Branch $branch)
{
    $from = CarbonImmutable::parse('2026-12-06', 'Asia/Manila');

    return app(EventGenerator::class)->generate($branch, $from, $from->addDays(21));
}

function addSundayEvent(User $admin, Branch $branch, Service $service): Event
{
    return app(RosterEvents::class)->create($admin, $branch, new NewEvent(
        kind: EventKind::Regular, serviceId: $service->id, date: CarbonImmutable::parse('2026-12-06', 'Asia/Manila'),
    ));
}

test('the month button fills the regulars and tells each one once with all the dates', function () {
    $second = User::factory()->member($this->branch)->create();
    app(RegularVolunteers::class)->set($this->admin, $second, [['service_id' => $this->service->id, 'duty_role_id' => $this->role->id]]);
    $this->actingAs($this->admin);

    Livewire::test(ListEvents::class)
        ->mountAction('generate')
        ->assertActionDataSet(['tell_regulars' => true])
        ->setActionData(['from' => '2026-12-06', 'to' => '2026-12-27'])
        ->callMountedAction()
        ->assertHasNoFormErrors()
        ->assertNotified('4 events created');

    expect(DutyAssignment::count())->toBe(8)->and(DutyAssignment::whereNull('notified_at')->count())->toBe(0);

    foreach ([$this->member, $second] as $person) {
        Notification::assertSentToTimes($person, DutiesAssigned::class, 1);
        Notification::assertSentTo($person, DutiesAssigned::class, fn (DutiesAssigned $n) => $n->toArray($person)['message'] === "You're serving on these dates. Can't make one? Open your dashboard."
            && array_column($n->toArray($person)['duties'], 'role') === ['Sound', 'Sound', 'Sound', 'Sound']);
    }

    Notification::assertNotSentTo($this->member, DutyAssigned::class);

    // "Send to members" has nothing left to send.
    expect(app(WeekBoard::class)->sendToMembers($this->admin, $this->branch, WeekBoard::mondayOf('2026-12-06')))->toBe(0);
    Notification::assertCount(2);
});

test('with the tick box off nobody is told until "Send to members"', function () {
    $this->actingAs($this->admin);

    Livewire::test(ListEvents::class)
        ->callAction('generate', ['from' => '2026-12-06', 'to' => '2026-12-27', 'tell_regulars' => false])
        ->assertHasNoFormErrors();

    expect(DutyAssignment::whereNull('notified_at')->count())->toBe(4);
    Notification::assertNothingSent();

    expect(app(WeekBoard::class)->sendToMembers($this->admin, $this->branch, WeekBoard::mondayOf('2026-12-06')))->toBe(1);
    Notification::assertSentToTimes($this->member, DutyAssigned::class, 1);
});

test('the result says what was filled, who was told and who was skipped, with names escaped', function () {
    $this->member->forceFill(['name' => 'Ana <b>Cruz</b>'])->save();
    $this->member->unavailabilities()->create(['branch_id' => $this->branch->id, 'date' => '2026-12-13', 'part' => 'am']);
    $this->actingAs($this->admin);

    Livewire::test(ListEvents::class)
        ->callAction('generate', ['from' => '2026-12-06', 'to' => '2026-12-27'])
        ->assertNotified(FilamentNotification::make()->success()->title('4 events created')->duration('persistent')
            ->body('3 spots filled by regulars.<br>1 person was told.<br>Ana &lt;b&gt;Cruz&lt;/b&gt; is away on Dec 13.'));
});

test('services made again later never refill a date an admin cleared', function () {
    $events = decemberServices($this->branch);
    app(RegularVolunteers::class)->fill($this->admin, $events, false);
    svc()->remove($events[0]->assignments()->sole());

    $again = decemberServices($this->branch);
    app(RegularVolunteers::class)->fill($this->admin, $again, false);

    expect($again)->toHaveCount(0)->and($events[0]->assignments()->count())->toBe(0);
});

test('when the message cannot be sent the duties stay and "Send to members" can still tell them', function () {
    $events = decemberServices($this->branch);
    $dispatcher = app(Dispatcher::class);
    app()->instance(Dispatcher::class, new class
    {
        public function __call($name, $args)
        {
            throw new RuntimeException('boom');
        }
    });

    $result = app(RegularVolunteers::class)->fill($this->admin, $events, tell: true);

    expect($result->filled)->toBe(4)->and($result->told)->toBe(0)
        ->and(DutyAssignment::whereNull('notified_at')->count())->toBe(4);

    app()->instance(Dispatcher::class, $dispatcher);
    expect(app(WeekBoard::class)->sendToMembers($this->admin, $this->branch, WeekBoard::mondayOf('2026-12-06')))->toBe(1);
});

test('one new duty uses the normal duty message', function () {
    app(RegularVolunteers::class)->fill($this->admin, decemberServices($this->branch)->take(1), true);

    Notification::assertSentToTimes($this->member, DutyAssigned::class, 1);
    Notification::assertNotSentTo($this->member, DutiesAssigned::class);
    expect(DutyAssignment::sole()->notified_at)->not->toBeNull();
});

test('setting a regular duty tells the member about the calendar once, or not at all', function () {
    decemberServices($this->branch);
    $second = User::factory()->member($this->branch)->create();
    $third = User::factory()->member($this->branch)->create();
    $this->service->dutySlots()->update(['quantity' => 5]);
    DB::table('event_duty_slots')->update(['quantity' => 5]);
    $duties = [['service_id' => $this->service->id, 'duty_role_id' => $this->role->id]];

    $told = app(RegularVolunteers::class)->set($this->admin, $second, $duties);
    $quiet = app(RegularVolunteers::class)->set($this->admin, $third, $duties, tell: false);

    expect([$told->filled, $told->told, $quiet->filled, $quiet->told])->toBe([4, 1, 4, 0]);
    Notification::assertSentToTimes($second, DutiesAssigned::class, 1);
    Notification::assertNotSentTo($third, DutiesAssigned::class);
});

test('Add event fills the regulars, tells nobody and can still be undone', function () {
    $this->actingAs($this->admin)->post(route('roster.events.store'), [
        'add_event' => '1', 'week' => '2026-11-30', 'kind' => 'regular', 'service_id' => $this->service->id, 'date' => '2026-12-06',
        'start_time' => '09:00', 'minutes' => 120, 'slots' => [$this->role->id => 2],
    ])->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'Sunday Service added with 1 regular. Nobody is told until you tap Send.');

    $event = Event::sole();
    expect($event->assignments()->sole()->user_id)->toBe($this->member->id);
    Notification::assertNothingSent();

    $this->delete(route('roster.events.destroy', $event), ['week' => '2026-11-30'])->assertSessionHas('status', 'Sunday Service removed.');
    expect(Event::count())->toBe(0)->and(DutyAssignment::count())->toBe(0)->and(RegularDuty::count())->toBe(1);
});

test('undo is refused once a regular was told or answered, or someone was added by hand', function (Closure $change) {
    $event = addSundayEvent($this->admin, $this->branch, $this->service);
    $change->call($this, $event);

    expect(fn () => app(RosterEvents::class)->delete($this->admin, $event))->toThrow(ValidationException::class);
    expect(Event::count())->toBe(1)->and(DutyAssignment::count())->toBeGreaterThan(0);
})->with([
    'told' => function (Event $event) {
        app(WeekBoard::class)->sendToMembers($this->admin, $this->branch, WeekBoard::mondayOf('2026-12-06'));
    },
    'asked someone to cover' => function (Event $event) {
        swapSvc()->askForCover($event->assignments()->sole(), $this->member);
    },
    'said no' => function (Event $event) {
        svc()->respond($event->assignments()->sole(), $this->member, DutyStatus::Declined);
    },
    'a member added by hand' => function (Event $event) {
        svc()->assign($event, $this->role, User::factory()->member($this->branch)->create(), $this->admin, notify: false);
    },
    'the regular put back by hand' => function (Event $event) {
        svc()->remove($event->assignments()->sole());
        svc()->assign($event, $this->role, $this->member, $this->admin, notify: false);
    },
    'a guest' => function (Event $event) {
        svc()->assignGuest($event, $this->role, 'Guest Tech', $this->admin);
    },
]);

test('undo is still allowed after the filled regular was taken off', function () {
    $event = addSundayEvent($this->admin, $this->branch, $this->service);
    svc()->remove($event->assignments()->sole());

    app(RosterEvents::class)->delete($this->admin, $event);

    expect(Event::count())->toBe(0);
});

test('special and ministry events are never filled', function () {
    foreach ([[EventKind::Special, null, '18:00'], [EventKind::Ministry, config('ministry.host_ministries')[0], '20:00']] as [$kind, $host, $time]) {
        app(RosterEvents::class)->create($this->admin, $this->branch, new NewEvent(
            kind: $kind, name: 'Concert', hostMinistry: $host, date: CarbonImmutable::parse('2026-12-06', 'Asia/Manila'),
            startTime: $time, minutes: 60, slots: [$this->role->id => 2],
        ));
    }

    expect(Event::count())->toBe(2)->and(DutyAssignment::count())->toBe(0);
});

test('a problem while filling never loses the event', function () {
    Exceptions::fake();
    DutyAssignment::creating(fn () => throw new RuntimeException('disk full'));

    $event = addSundayEvent($this->admin, $this->branch, $this->service);
    expect($event->exists)->toBeTrue()->and(Event::count())->toBe(1)->and(DutyAssignment::count())->toBe(0);

    RegularDuty::retrieved(fn () => throw new RuntimeException('no regulars today'));
    $this->travelTo(CarbonImmutable::parse('2026-12-07 08:00', 'Asia/Manila'));
    $this->actingAs($this->admin);
    Livewire::test(ListEvents::class)
        ->callAction('generate', ['from' => '2026-12-13', 'to' => '2026-12-27'])
        ->assertNotified('3 events created');

    expect(Event::count())->toBe(4);
    Exceptions::assertReportedCount(2);
});

test('queries grow only with the spots filled, not with events times regulars', function () {
    $count = function (int $days): array {
        $from = CarbonImmutable::parse('2026-12-06', 'Asia/Manila');
        $events = app(EventGenerator::class)->generate($this->branch, $from, $from->addDays($days));
        DB::flushQueryLog();
        DB::enableQueryLog();
        $filled = app(RegularVolunteers::class)->fill($this->admin, $events, true)->filled;
        DB::disableQueryLog();
        DutyAssignment::query()->delete();
        Event::query()->delete();

        return [$filled, count(DB::getQueryLog())];
    };

    [$one, $first] = $count(0);
    [$many, $all] = $count(84);

    expect($many)->toBe(13)->and(($all - $first) / ($many - $one))->toBeLessThanOrEqual(12);
});
