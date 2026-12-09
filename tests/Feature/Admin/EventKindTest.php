<?php

use App\Enums\EventKind;
use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Models\Branch;
use App\Models\Event;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->branchA = Branch::factory()->create();
    $this->branchB = Branch::factory()->create();
});

function kindForm(array $overrides = []): array
{
    $start = now()->addWeeks(2)->setTime(9, 0);

    return array_merge([
        'name' => 'Kind Night',
        'starts_at' => $start->format('Y-m-d H:i:s'),
        'ends_at' => $start->copy()->addHours(2)->format('Y-m-d H:i:s'),
    ], $overrides);
}

it('defaults new events to a regular service', function () {
    $event = Event::factory()->create(['branch_id' => $this->branchA->id]);

    expect($event->fresh()->kind)->toBe(EventKind::Regular)
        ->and($event->fresh()->host_ministry)->toBeNull()
        ->and($event->kindLabel())->toBeNull();
});

it('labels special and ministry events', function () {
    expect(Event::factory()->special()->create()->kindLabel())->toBe('Special service')
        ->and(Event::factory()->ministry("Women's")->create()->kindLabel())->toBe("Ministry event · Women's");
});

it('clears the host when the event is not a ministry event', function (EventKind $kind) {
    $event = Event::factory()->create(['kind' => $kind, 'host_ministry' => 'Youth']);

    expect($event->fresh()->host_ministry)->toBeNull();
})->with([EventKind::Regular, EventKind::Special]);

it('clears the host when a ministry event changes kind', function () {
    $event = Event::factory()->ministry()->create();

    $event->update(['kind' => EventKind::Special]);

    expect($event->fresh()->host_ministry)->toBeNull();
});

it('requires a host for a ministry event in the admin form', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(CreateEvent::class)
        ->fillForm(kindForm(['kind' => 'ministry']))
        ->call('create')
        ->assertHasFormErrors(['host_ministry' => 'required']);

    expect(Event::where('name', 'Kind Night')->exists())->toBeFalse();
});

it('saves a ministry event with its host', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(CreateEvent::class)
        ->fillForm(kindForm(['kind' => 'ministry', 'host_ministry' => 'Youth']))
        ->call('create')
        ->assertHasNoFormErrors();

    $event = Event::where('name', 'Kind Night')->firstOrFail();
    expect($event->kind)->toBe(EventKind::Ministry)
        ->and($event->host_ministry)->toBe('Youth')
        ->and($event->branch_id)->toBe($this->branchA->id);
});

it('rejects a host that is not in the ministry list', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(CreateEvent::class)
        ->fillForm(kindForm(['kind' => 'ministry', 'host_ministry' => 'Made Up']))
        ->call('create')
        ->assertHasFormErrors(['host_ministry']);
});

it('rejects an unknown kind', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(CreateEvent::class)
        ->fillForm(kindForm(['kind' => 'concert']))
        ->call('create')
        ->assertHasFormErrors(['kind']);
});

it('drops a posted host for special and regular events', function (string $kind) {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(CreateEvent::class)
        ->fillForm(kindForm(['kind' => $kind, 'host_ministry' => 'Youth']))
        ->call('create')
        ->assertHasNoFormErrors();

    $event = Event::where('name', 'Kind Night')->firstOrFail();
    expect($event->kind->value)->toBe($kind)
        ->and($event->host_ministry)->toBeNull();
})->with(['regular', 'special']);

it('changes the kind on edit and clears the old host', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());
    $event = Event::factory()->ministry()->create(['branch_id' => $this->branchA->id]);

    Livewire::test(EditEvent::class, ['record' => $event->getRouteKey()])
        ->fillForm(['kind' => 'special'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($event->fresh()->kind)->toBe(EventKind::Special)
        ->and($event->fresh()->host_ministry)->toBeNull();
});

it('filters the list by kind', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());
    $regular = Event::factory()->create(['branch_id' => $this->branchA->id]);
    $special = Event::factory()->special()->create(['branch_id' => $this->branchA->id]);
    $ministry = Event::factory()->ministry()->create(['branch_id' => $this->branchA->id]);

    Livewire::test(ListEvents::class)
        ->filterTable('kind', 'ministry')
        ->assertCanSeeTableRecords([$ministry])
        ->assertCanNotSeeTableRecords([$regular, $special]);
});

it('keeps branch scoping with the kind filter', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());
    $own = Event::factory()->special()->create(['branch_id' => $this->branchA->id]);
    $other = Event::factory()->special()->create(['branch_id' => $this->branchB->id]);

    Livewire::test(ListEvents::class)
        ->filterTable('kind', 'special')
        ->assertCanSeeTableRecords([$own])
        ->assertCanNotSeeTableRecords([$other]);
});

it('lets a super-admin see special events from every branch', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $a = Event::factory()->special()->create(['branch_id' => $this->branchA->id]);
    $b = Event::factory()->special()->create(['branch_id' => $this->branchB->id]);

    Livewire::test(ListEvents::class)
        ->filterTable('kind', 'special')
        ->assertCanSeeTableRecords([$a, $b]);
});

it('keeps the admin list away from members', function () {
    $this->actingAs(User::factory()->member($this->branchA)->create());

    $this->get('/admin/events')->assertRedirect(route('dashboard'));
});

it('does not mass assign non-fillable columns', function () {
    $event = Event::factory()->create(['branch_id' => $this->branchA->id]);

    $event->fill(['id' => 99999, 'kind' => 'special'])->save();

    expect($event->fresh()->id)->not->toBe(99999)
        ->and($event->fresh()->kind)->toBe(EventKind::Special);
});

it('sends guests to the login page', function () {
    $this->get('/admin/events')->assertRedirect();
    expect(auth()->check())->toBeFalse();
});
