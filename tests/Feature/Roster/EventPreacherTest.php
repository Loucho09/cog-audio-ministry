<?php

use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Models\Branch;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Livewire\Livewire;

// Roster export S1: optional preacher per event (Add event sheet + Filament).

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Manila'));
    $this->branch = Branch::factory()->create();
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
    $this->role = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Sound desk']);
});

function preacherPost(DutyRole $role, array $overrides = []): array
{
    return array_merge([
        'add_event' => '1',
        'week' => '2026-11-30',
        'kind' => 'special',
        'name' => 'Christmas Cantata',
        'date' => '2026-12-04',
        'start_time' => '18:00',
        'minutes' => 120,
        'slots' => [$role->id => 1],
    ], $overrides);
}

test('the add event sheet saves a trimmed preacher', function () {
    $this->actingAs($this->admin)->post(route('roster.events.store'), preacherPost($this->role, ['preacher' => '  Ptr. Example  ']))
        ->assertSessionHasNoErrors();

    expect(Event::query()->sole()->preacher)->toBe('Ptr. Example');
});

test('the preacher is optional', function () {
    $this->actingAs($this->admin)->post(route('roster.events.store'), preacherPost($this->role))
        ->assertSessionHasNoErrors();

    expect(Event::query()->sole()->preacher)->toBeNull();
});

test('a preacher longer than 60 characters is refused', function () {
    $this->actingAs($this->admin)->post(route('roster.events.store'), preacherPost($this->role, ['preacher' => str_repeat('a', 61)]))
        ->assertSessionHasErrors('preacher');

    expect(Event::query()->exists())->toBeFalse();
});

test('the add event sheet shows the preacher field', function () {
    $this->actingAs($this->admin)->get(route('roster.board', ['week' => '2026-11-30']))
        ->assertOk()
        ->assertSee('name="preacher"', false)
        ->assertSee(__('roster.sheet.preacher'));
});

test('preacher is fillable but branch scoping fields stay guarded by the controller', function () {
    $event = Event::factory()->create(['branch_id' => $this->branch->id]);
    $event->fill(['preacher' => 'Guest Speaker', 'id' => 999999]);

    expect($event->preacher)->toBe('Guest Speaker')
        ->and($event->id)->not->toBe(999999);
});

test('a guest cannot add an event with a preacher', function () {
    $this->post(route('roster.events.store'), preacherPost($this->role, ['preacher' => 'X']))->assertRedirect(route('login'));

    expect(Event::query()->exists())->toBeFalse();
});

test('the Filament event form saves and edits the preacher', function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs($this->admin);
    $start = now()->addWeeks(2)->setTime(9, 0);

    Livewire::test(CreateEvent::class)
        ->fillForm([
            'name' => 'Special Night',
            'preacher' => 'Ptr. Example',
            'starts_at' => $start->format('Y-m-d H:i:s'),
            'ends_at' => $start->copy()->addHours(2)->format('Y-m-d H:i:s'),
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $event = Event::where('name', 'Special Night')->firstOrFail();
    expect($event->preacher)->toBe('Ptr. Example');

    Livewire::test(EditEvent::class, ['record' => $event->id])
        ->fillForm(['preacher' => 'Another Name'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($event->fresh()->preacher)->toBe('Another Name');

    Livewire::test(CreateEvent::class)
        ->fillForm([
            'name' => 'Too Long',
            'preacher' => str_repeat('a', 61),
            'starts_at' => $start->format('Y-m-d H:i:s'),
            'ends_at' => $start->copy()->addHours(2)->format('Y-m-d H:i:s'),
        ])
        ->call('create')
        ->assertHasFormErrors(['preacher']);
});
