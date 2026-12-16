<?php

use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\Service;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->branchA = Branch::factory()->create();
    $this->branchB = Branch::factory()->create();
    $this->roleA = DutyRole::factory()->create(['branch_id' => $this->branchA->id, 'name' => 'Sound A']);
    $this->roleB = DutyRole::factory()->create(['branch_id' => $this->branchB->id, 'name' => 'Sound B']);
    $this->eventA = Event::factory()->create(['branch_id' => $this->branchA->id]);
    $this->eventB = Event::factory()->create(['branch_id' => $this->branchB->id]);
});

function eventForm(array $overrides = []): array
{
    $start = now()->addWeeks(2)->setTime(9, 0);

    return array_merge([
        'name' => 'Special Night',
        'starts_at' => $start->format('Y-m-d H:i:s'),
        'ends_at' => $start->copy()->addHours(2)->format('Y-m-d H:i:s'),
    ], $overrides);
}

it('lists only own-branch events for a branch-admin', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(ListEvents::class)
        ->assertCanSeeTableRecords([$this->eventA])
        ->assertCanNotSeeTableRecords([$this->eventB]);
});

it('returns not found for another branch event edit url', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    $this->get(EventResource::getUrl('edit', ['record' => $this->eventB]))->assertNotFound();
});

it('forbids members', function () {
    $this->actingAs(User::factory()->member($this->branchA)->create());

    $this->get('/admin/events')->assertRedirect(route('dashboard'))->assertSessionHas('status', 'That area is for admins.');
});

it('creates an event with slots in own branch ignoring a posted branch', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(CreateEvent::class)
        ->fillForm(eventForm([
            'branch_id' => $this->branchB->id,
            'dutySlots' => [['duty_role_id' => $this->roleA->id, 'quantity' => 2]],
        ]))
        ->call('create')
        ->assertHasNoFormErrors();

    $event = Event::where('name', 'Special Night')->firstOrFail();
    expect($event->branch_id)->toBe($this->branchA->id)
        ->and($event->dutySlots()->firstOrFail()->quantity)->toBe(2);
});

it('requires ends_at after starts_at', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());
    $start = now()->addWeeks(2)->setTime(9, 0);

    Livewire::test(CreateEvent::class)
        ->fillForm(eventForm([
            'starts_at' => $start->format('Y-m-d H:i:s'),
            'ends_at' => $start->copy()->subHour()->format('Y-m-d H:i:s'),
        ]))
        ->call('create')
        ->assertHasFormErrors(['ends_at']);
});

it('refuses a role from another branch and out of range quantities', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(CreateEvent::class)
        ->fillForm(eventForm(['dutySlots' => [['duty_role_id' => $this->roleB->id, 'quantity' => 1]]]))
        ->call('create')
        ->assertHasFormErrors(['dutySlots.0.duty_role_id']);

    Livewire::test(CreateEvent::class)
        ->fillForm(eventForm(['dutySlots' => [['duty_role_id' => $this->roleA->id, 'quantity' => 21]]]))
        ->call('create')
        ->assertHasFormErrors(['dutySlots.0.quantity']);

    expect(Event::where('name', 'Special Night')->exists())->toBeFalse();
});

it('refuses a service from another branch', function () {
    $service = Service::factory()->create(['branch_id' => $this->branchB->id]);
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(CreateEvent::class)
        ->fillForm(eventForm(['service_id' => $service->id]))
        ->call('create')
        ->assertHasFormErrors(['service_id']);
});

it('edits an own event and its slots through the service', function () {
    $this->eventA->dutySlots()->create(['duty_role_id' => $this->roleA->id, 'quantity' => 1]);
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(EditEvent::class, ['record' => $this->eventA->id])
        ->fillForm([
            'name' => 'Renamed',
            'dutySlots' => [['duty_role_id' => $this->roleA->id, 'quantity' => 4]],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->eventA->fresh()->name)->toBe('Renamed')
        ->and($this->eventA->dutySlots()->first()->quantity)->toBe(4);
});

it('shows an error and saves nothing when lowering a filled slot', function () {
    $this->eventA->dutySlots()->create(['duty_role_id' => $this->roleA->id, 'quantity' => 2]);
    DutyAssignment::factory()->count(2)->create([
        'event_id' => $this->eventA->id,
        'branch_id' => $this->branchA->id,
        'duty_role_id' => $this->roleA->id,
        'user_id' => fn () => User::factory()->member($this->branchA)->create()->id,
    ]);
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(EditEvent::class, ['record' => $this->eventA->id])
        ->fillForm([
            'name' => 'Should not save',
            'dutySlots' => [['duty_role_id' => $this->roleA->id, 'quantity' => 1]],
        ])
        ->call('save')
        ->assertNotified('A duty already filled by members cannot be reduced below the number of people serving. Remove them first.');

    expect($this->eventA->fresh()->name)->not->toBe('Should not save')
        ->and($this->eventA->dutySlots()->first()->quantity)->toBe(2);
});

it('has no edit or delete action for a started event, even for super-admin', function () {
    $past = Event::factory()->create([
        'branch_id' => $this->branchA->id,
        'starts_at' => now()->subDay(),
        'ends_at' => now()->subDay()->addHours(2),
    ]);

    foreach ([User::factory()->branchAdmin($this->branchA)->create(), User::factory()->superAdmin()->create()] as $user) {
        $this->actingAs($user);

        Livewire::test(ListEvents::class)
            ->filterTable('timing', 'past')
            ->assertTableActionHidden('delete', $past)
            ->assertTableActionHidden('edit', $past);
    }
});

it('refuses to save a started event even for super-admin', function () {
    $past = Event::factory()->create([
        'branch_id' => $this->branchA->id,
        'starts_at' => now()->subDay(),
        'ends_at' => now()->subDay()->addHours(2),
    ]);
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(EditEvent::class, ['record' => $past->id])
        ->fillForm(['name' => 'Hacked'])
        ->call('save');

    expect($past->fresh()->name)->not->toBe('Hacked');
});

it('shows filled and needed counts of active assignments only', function () {
    $this->eventA->dutySlots()->create(['duty_role_id' => $this->roleA->id, 'quantity' => 3]);
    DutyAssignment::factory()->create([
        'event_id' => $this->eventA->id,
        'branch_id' => $this->branchA->id,
        'duty_role_id' => $this->roleA->id,
        'user_id' => User::factory()->member($this->branchA)->create()->id,
    ]);
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(ListEvents::class)->assertSeeText('1 / 3');
});

it('generates events for a branch-admin own branch', function () {
    $service = Service::factory()->create(['branch_id' => $this->branchA->id, 'day_of_week' => 0]);
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());
    $from = now()->startOfWeek()->addWeek();

    Livewire::test(ListEvents::class)
        ->callAction('generate', ['from' => $from->format('Y-m-d'), 'to' => $from->copy()->addDays(20)->format('Y-m-d')])
        ->assertHasNoFormErrors()
        ->assertNotified('3 events created');

    expect(Event::where('service_id', $service->id)->count())->toBe(3);
});

it('lets super-admin generate for a chosen branch', function () {
    Service::factory()->create(['branch_id' => $this->branchB->id, 'day_of_week' => 0]);
    $this->actingAs(User::factory()->superAdmin()->create());
    $from = now()->startOfDay();

    Livewire::test(ListEvents::class)
        ->callAction('generate', [
            'branch_id' => $this->branchB->id,
            'from' => $from->format('Y-m-d'),
            'to' => $from->copy()->addWeeks(2)->format('Y-m-d'),
        ])
        ->assertHasNoFormErrors();

    expect(Event::where('branch_id', $this->branchB->id)->whereNotNull('service_id')->exists())->toBeTrue();
});

it('shows a danger notification for a range over 3 months', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());
    $from = now()->startOfDay();

    Livewire::test(ListEvents::class)
        ->callAction('generate', ['from' => $from->format('Y-m-d'), 'to' => $from->copy()->addMonths(5)->format('Y-m-d')])
        ->assertNotified('Please pick a range of 3 months or less.');

    expect(Event::where('branch_id', $this->branchA->id)->count())->toBe(1);
});

it('refuses removing a filled slot through the edit form and changes nothing', function () {
    $this->eventA->dutySlots()->create(['duty_role_id' => $this->roleA->id, 'quantity' => 1]);
    DutyAssignment::factory()->create([
        'event_id' => $this->eventA->id,
        'branch_id' => $this->branchA->id,
        'duty_role_id' => $this->roleA->id,
        'user_id' => User::factory()->member($this->branchA)->create()->id,
    ]);
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(EditEvent::class, ['record' => $this->eventA->id])
        ->fillForm(['name' => 'Nope', 'dutySlots' => []])
        ->call('save')
        ->assertNotified('A duty already filled by members cannot be reduced below the number of people serving. Remove them first.');

    expect($this->eventA->fresh()->name)->not->toBe('Nope')
        ->and($this->eventA->dutySlots()->count())->toBe(1);
});

it('saves a time change that overlaps a member other duty (admins are never blocked by overlap)', function () {
    $member = User::factory()->member($this->branchA)->create();
    $this->eventA->dutySlots()->create(['duty_role_id' => $this->roleA->id, 'quantity' => 1]);
    DutyAssignment::factory()->create([
        'event_id' => $this->eventA->id,
        'branch_id' => $this->branchA->id,
        'duty_role_id' => $this->roleA->id,
        'user_id' => $member->id,
    ]);
    $other = Event::factory()->create([
        'branch_id' => $this->branchA->id,
        'starts_at' => now()->addWeeks(3)->setTime(9, 0),
        'ends_at' => now()->addWeeks(3)->setTime(11, 0),
    ]);
    DutyAssignment::factory()->create([
        'event_id' => $other->id,
        'branch_id' => $this->branchA->id,
        'duty_role_id' => $this->roleA->id,
        'user_id' => $member->id,
    ]);
    $originalStart = $this->eventA->starts_at->copy();
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(EditEvent::class, ['record' => $this->eventA->id])
        ->fillForm([
            'name' => 'Moved',
            'starts_at' => $other->starts_at->format('Y-m-d H:i:s'),
            'ends_at' => $other->ends_at->format('Y-m-d H:i:s'),
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->eventA->fresh()->name)->toBe('Moved')
        ->and($this->eventA->fresh()->starts_at->equalTo($originalStart))->toBeFalse();
});

it('keeps a slot with a deactivated role editable on an event', function () {
    $this->eventA->dutySlots()->create(['duty_role_id' => $this->roleA->id, 'quantity' => 1]);
    $this->roleA->update(['is_active' => false]);
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(EditEvent::class, ['record' => $this->eventA->id])
        ->fillForm(['name' => 'Still saves'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->eventA->fresh()->name)->toBe('Still saves')
        ->and($this->eventA->dutySlots()->count())->toBe(1);
});

it('refuses a deactivated role as a new slot on an event', function () {
    $this->roleA->update(['is_active' => false]);
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(EditEvent::class, ['record' => $this->eventA->id])
        ->fillForm(['dutySlots' => [['duty_role_id' => $this->roleA->id, 'quantity' => 1]]])
        ->call('save')
        ->assertHasFormErrors(['dutySlots.0.duty_role_id']);
});

it('refuses to create an event that starts in the past', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());
    $start = now()->subDay()->setTime(9, 0);

    Livewire::test(CreateEvent::class)
        ->fillForm(eventForm([
            'starts_at' => $start->format('Y-m-d H:i:s'),
            'ends_at' => $start->copy()->addHours(2)->format('Y-m-d H:i:s'),
        ]))
        ->call('create')
        ->assertHasFormErrors(['starts_at']);

    expect(Event::where('name', 'Special Night')->exists())->toBeFalse();
});

it('rejects a duplicate service and start time on create', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());
    $service = Service::factory()->create(['branch_id' => $this->branchA->id]);
    $form = eventForm(['service_id' => $service->id]);
    Event::factory()->create(['branch_id' => $this->branchA->id, 'service_id' => $service->id, 'starts_at' => $form['starts_at'], 'ends_at' => now()->addWeeks(2)->setTime(11, 0)]);

    Livewire::test(CreateEvent::class)
        ->fillForm($form)
        ->call('create')
        ->assertHasFormErrors(['starts_at']);

    expect(Event::where('name', 'Special Night')->exists())->toBeFalse();
});

it('rejects a duplicate service and start time on edit but allows saving itself', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());
    $service = Service::factory()->create(['branch_id' => $this->branchA->id]);
    $start = now()->addWeeks(3)->setTime(9, 0);
    $own = Event::factory()->create(['branch_id' => $this->branchA->id, 'service_id' => $service->id, 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(2)]);
    $other = Event::factory()->create(['branch_id' => $this->branchA->id, 'service_id' => $service->id, 'starts_at' => $start->copy()->addDay(), 'ends_at' => $start->copy()->addDay()->addHours(2)]);

    Livewire::test(EditEvent::class, ['record' => $own->id])
        ->fillForm(['name' => 'Renamed'])
        ->call('save')
        ->assertHasNoFormErrors();

    Livewire::test(EditEvent::class, ['record' => $other->id])
        ->fillForm(['starts_at' => $start->format('Y-m-d H:i:s'), 'ends_at' => $start->copy()->addHours(2)->format('Y-m-d H:i:s')])
        ->call('save')
        ->assertHasFormErrors(['starts_at']);
});

it('sorts past events newest first', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());
    $old = Event::factory()->create(['branch_id' => $this->branchA->id, 'starts_at' => now()->subDays(10), 'ends_at' => now()->subDays(10)->addHours(2)]);
    $newer = Event::factory()->create(['branch_id' => $this->branchA->id, 'starts_at' => now()->subDays(2), 'ends_at' => now()->subDays(2)->addHours(2)]);

    Livewire::test(ListEvents::class)
        ->filterTable('timing', 'past')
        ->assertCanSeeTableRecords([$newer, $old], inOrder: true);
});

it('has one filled New event button, an outline row Edit, delete in the menu and mono dates (restyle v2)', function () {
    $this->eventA->update(['starts_at' => now()->addWeek(), 'ends_at' => now()->addWeek()->addHours(2)]);
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(ListEvents::class)
        ->assertActionVisible('generate')
        ->assertActionVisible('create')
        ->assertSee('New event')
        ->assertTableActionVisible('edit', $this->eventA)
        ->assertTableActionVisible('delete', $this->eventA)
        ->assertSee('cog-mono', false);
});

it('shows a friendly empty state with an Add event button', function () {
    Event::query()->delete();
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(ListEvents::class)
        ->assertSee('No events yet')
        ->assertSee('Add event')
        ->assertSee("Create this month's services")
        ->assertDontSee('Generate events');
});

it('names the month button with the glossary words, like the week board', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(ListEvents::class)
        ->assertActionHasLabel('generate', "Create this month's services");
});

it('fills the duty spots from the picked service on a new event, like the week board, and they still save', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());
    $mixer = DutyRole::factory()->create(['branch_id' => $this->branchA->id, 'name' => 'Mixer']);
    $retired = DutyRole::factory()->create(['branch_id' => $this->branchA->id, 'name' => 'Old role', 'is_active' => false]);
    $service = Service::factory()->create(['branch_id' => $this->branchA->id]);
    $service->dutySlots()->create(['duty_role_id' => $this->roleA->id, 'quantity' => 2]);
    $service->dutySlots()->create(['duty_role_id' => $mixer->id, 'quantity' => 1]);
    $service->dutySlots()->create(['duty_role_id' => $retired->id, 'quantity' => 1]);

    expect(EventResource::serviceSpots(null, $service->id))->toEqual([$this->roleA->id => 2, $mixer->id => 1]);

    $form = Livewire::test(CreateEvent::class)->fillForm(['service_id' => $service->id]);
    expect(EventResource::quantitiesFrom($form->get('data.dutySlots')))->toEqual([$this->roleA->id => 2, $mixer->id => 1]);

    $form->fillForm(eventForm())->call('create')->assertHasNoFormErrors();
    expect(Event::where('name', 'Special Night')->firstOrFail()->dutySlots()->pluck('quantity', 'duty_role_id')->all())
        ->toEqual([$this->roleA->id => 2, $mixer->id => 1]);
});

it('keeps spots the admin set by hand when a service is picked, and never changes spots on edit', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());
    $service = Service::factory()->create(['branch_id' => $this->branchA->id]);
    $service->dutySlots()->create(['duty_role_id' => $this->roleA->id, 'quantity' => 3]);

    $form = Livewire::test(CreateEvent::class)
        ->fillForm(['dutySlots' => [['duty_role_id' => $this->roleA->id, 'quantity' => 1]]])
        ->fillForm(['service_id' => $service->id]);
    expect(EventResource::quantitiesFrom($form->get('data.dutySlots')))->toEqual([$this->roleA->id => 1]);

    $this->eventA->dutySlots()->create(['duty_role_id' => $this->roleA->id, 'quantity' => 1]);
    $edit = Livewire::test(EditEvent::class, ['record' => $this->eventA->getRouteKey()])->fillForm(['service_id' => $service->id]);
    expect(EventResource::quantitiesFrom($edit->get('data.dutySlots')))->toEqual([$this->roleA->id => 1]);
});

it('gives no spots for a service of another branch', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());
    $other = Service::factory()->create(['branch_id' => $this->branchB->id]);
    $other->dutySlots()->create(['duty_role_id' => $this->roleB->id, 'quantity' => 2]);

    expect(EventResource::serviceSpots(null, $other->id))->toBe([]);
});
