<?php

use App\Enums\DutyStatus;
use App\Filament\Resources\Events\EventResource;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\Service;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;

// The old Admin → Events page lives on the week board now: edit, delete, create the month's services, long events,
// events with no spots, and old links that land on the board.

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Manila')); // Tuesday
    $this->branch = Branch::factory()->create(['name' => 'Alpha']);
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
    $this->role = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Sound desk']);
    $this->event = Event::factory()->create([
        'branch_id' => $this->branch->id, 'kind' => 'special', 'name' => 'Cantata',
        'starts_at' => CarbonImmutable::parse('2026-12-04 18:00', 'Asia/Manila'),
        'ends_at' => CarbonImmutable::parse('2026-12-04 20:00', 'Asia/Manila'),
    ]);
    $this->event->dutySlots()->create(['duty_role_id' => $this->role->id, 'quantity' => 2]);
});

/** @return array<string, mixed> the edit sheet's answers for $this->event, changed by $overrides */
function editPost(array $overrides = []): array
{
    return array_merge([
        'add_event' => '1', 'edit_event' => (string) test()->event->id, 'week' => '2026-11-30',
        'kind' => 'special', 'name' => 'Cantata', 'date' => '2026-12-04', 'start_time' => '18:00', 'minutes' => 120,
        'slots' => [test()->role->id => 2],
    ], $overrides);
}

it('shows Edit on a coming event with its answers, and none on a started one', function () {
    $past = Event::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Old service',
        'starts_at' => now()->subDay(), 'ends_at' => now()->subDay()->addHours(2)]);
    $past->dutySlots()->create(['duty_role_id' => $this->role->id, 'quantity' => 1]);

    $html = $this->actingAs($this->admin)->get(route('roster.board', ['week' => '2026-11-30']))->assertOk()->getContent();

    expect($html)->toContain('data-edit-event="'.$this->event->id.'"')
        ->not->toContain('data-edit-event="'.$past->id.'"')
        ->toContain('Old service') // a past event still shows, with who was on it
        ->toContain('data-delete-event')
        ->toContain('__ID__');
});

it('saves an edit: name, time, length, spots and note, and tells nobody', function () {
    Notification::fake();

    $this->actingAs($this->admin)
        ->patch(route('roster.events.update', $this->event), editPost([
            'name' => 'Christmas Cantata', 'start_time' => '17:30', 'minutes' => 180, 'slots' => [$this->role->id => 3], 'notes' => 'Choir mics',
        ]))
        ->assertRedirect(route('roster.board', ['week' => '2026-11-30']))
        ->assertSessionHas('status', 'Christmas Cantata saved. Nobody is told about the change.');

    $event = $this->event->fresh();
    expect($event->name)->toBe('Christmas Cantata')
        ->and($event->starts_at->timezone('Asia/Manila')->format('Y-m-d H:i'))->toBe('2026-12-04 17:30')
        ->and($event->starts_at->diffInMinutes($event->ends_at))->toEqual(180)
        ->and($event->notes)->toBe('Choir mics')
        ->and($event->dutySlots()->value('quantity'))->toBe(3);
    Notification::assertNothingSent();
});

it('keeps a renamed regular service name when it is edited', function () {
    $service = Service::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Sunday Service', 'day_of_week' => 0, 'start_time' => '09:00:00']);
    $event = Event::factory()->create(['branch_id' => $this->branch->id, 'service_id' => $service->id, 'kind' => 'regular', 'name' => 'Family Sunday',
        'starts_at' => CarbonImmutable::parse('2026-12-06 09:00', 'Asia/Manila'), 'ends_at' => CarbonImmutable::parse('2026-12-06 11:00', 'Asia/Manila')]);
    $event->dutySlots()->create(['duty_role_id' => $this->role->id, 'quantity' => 1]);

    $this->actingAs($this->admin)->patch(route('roster.events.update', $event), [
        'kind' => 'regular', 'service_id' => $service->id, 'name' => 'Family Sunday', 'date' => '2026-12-06', 'start_time' => '09:00',
        'minutes' => 150, 'slots' => [$this->role->id => 1], 'week' => '2026-11-30',
    ])->assertSessionHasNoErrors();

    expect($event->fresh()->name)->toBe('Family Sunday')
        ->and($event->fresh()->starts_at->diffInMinutes($event->fresh()->ends_at))->toEqual(150);
});

it('refuses fewer spots than the people already on them, and goes back to the sheet', function () {
    DutyAssignment::factory()->count(2)->sequence(fn () => ['user_id' => User::factory()->member($this->branch)->create()->id])->create([
        'event_id' => $this->event->id, 'branch_id' => $this->branch->id, 'duty_role_id' => $this->role->id, 'status' => DutyStatus::Accepted,
    ]);

    $this->actingAs($this->admin)->from(route('roster.board', ['week' => '2026-11-30']))
        ->patch(route('roster.events.update', $this->event), editPost(['slots' => [$this->role->id => 1]]))
        ->assertSessionHasErrors('event');

    expect($this->event->dutySlots()->value('quantity'))->toBe(2);
});

it('lets a 2-day camp be added and refuses more than 7 days', function () {
    $this->actingAs($this->admin)->post(route('roster.events.store'), [
        'week' => '2026-11-30', 'kind' => 'special', 'name' => 'Youth Camp', 'date' => '2026-12-11', 'start_time' => '09:00',
        'minutes' => 2880, 'slots' => [$this->role->id => 2],
    ])->assertSessionHasNoErrors();

    $camp = Event::query()->where('name', 'Youth Camp')->sole();
    expect($camp->ends_at->timezone('Asia/Manila')->format('Y-m-d H:i'))->toBe('2026-12-13 09:00');

    $this->actingAs($this->admin)->patch(route('roster.events.update', $this->event), editPost(['minutes' => 7 * 1440 + 30]))
        ->assertSessionHasErrors('minutes');
});

it('does not let a branch admin edit or delete another branch event', function () {
    $other = Event::factory()->create(['branch_id' => Branch::factory()->create()->id, 'starts_at' => now()->addDays(3), 'ends_at' => now()->addDays(3)->addHours(2)]);

    $this->actingAs($this->admin)->patch(route('roster.events.update', $other), editPost())->assertForbidden();
    $this->actingAs($this->admin)->delete(route('roster.events.remove', $other))->assertForbidden();
    expect($other->fresh())->not->toBeNull();
});

it('deletes a coming event with its duties, but never a started one', function () {
    $duty = DutyAssignment::factory()->create(['event_id' => $this->event->id, 'branch_id' => $this->branch->id, 'duty_role_id' => $this->role->id,
        'user_id' => User::factory()->member($this->branch)->create()->id]);

    $this->actingAs($this->admin)->delete(route('roster.events.remove', $this->event), ['week' => '2026-11-30'])
        ->assertRedirect(route('roster.board', ['week' => '2026-11-30']))
        ->assertSessionHas('status', 'Cantata deleted.');
    expect(Event::whereKey($this->event->id)->exists())->toBeFalse()
        ->and(DutyAssignment::whereKey($duty->id)->exists())->toBeFalse();

    $started = Event::factory()->create(['branch_id' => $this->branch->id, 'starts_at' => now()->subHour(), 'ends_at' => now()->addHour()]);
    $this->actingAs($this->admin)->delete(route('roster.events.remove', $started))->assertForbidden();
    expect($started->fresh())->not->toBeNull();
});

it('creates the month\'s services from the board sheet, skipping dates already there', function () {
    Service::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Sunday Service', 'day_of_week' => 0, 'start_time' => '09:00:00']);

    $this->actingAs($this->admin)->post(route('roster.month'), ['week' => '2026-11-30', 'from' => '2026-12-01', 'to' => '2026-12-31', 'tell_regulars' => '0'])
        ->assertRedirect(route('roster.board', ['week' => '2026-11-30']))
        ->assertSessionHas('status', fn (string $status) => str_starts_with($status, '4 events created'));

    $this->actingAs($this->admin)->post(route('roster.month'), ['from' => '2026-12-01', 'to' => '2026-12-31']);
    expect(Event::query()->where('name', 'Sunday Service')->count())->toBe(4);

    $this->actingAs($this->admin)->post(route('roster.month'), ['from' => '2026-12-01', 'to' => '2027-06-30'])
        ->assertSessionHas('error', 'Please pick a range of 3 months or less.');
    $this->actingAs($this->admin)->post(route('roster.month'), ['from' => '2026-11-01', 'to' => '2026-11-30'])
        ->assertSessionHasErrors('from');
});

it('shows an event with no spots on the board so it can be edited', function () {
    $bare = Event::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Prayer night',
        'starts_at' => CarbonImmutable::parse('2026-12-03 19:00', 'Asia/Manila'), 'ends_at' => CarbonImmutable::parse('2026-12-03 21:00', 'Asia/Manila')]);

    $this->actingAs($this->admin)->get(route('roster.board', ['week' => '2026-11-30']))->assertOk()
        ->assertSee('Prayer night')->assertSee('data-edit-event="'.$bare->id.'"', false);
});

it('sends old Events page links to the board, and has no Events menu item', function () {
    $this->actingAs($this->admin);

    $this->get(EventResource::getUrl('index'))->assertRedirect(route('roster.board'));
    $this->get(EventResource::getUrl('create'))->assertRedirect(EventResource::addUrl());
    $this->get(EventResource::getUrl('edit', ['record' => $this->event]))->assertRedirect(route('roster.board', ['week' => '2026-11-30', 'branch' => $this->branch->id]));
    $this->get(EventResource::getUrl('view', ['record' => $this->event]))->assertRedirect(EventResource::boardUrl($this->event));
    expect(EventResource::shouldRegisterNavigation())->toBeFalse();
});
