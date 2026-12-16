<?php

use App\Enums\EventKind;
use App\Filament\Resources\Events\EventResource;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\Service;
use App\Models\User;
use App\Support\AdminLinks;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Route;

// "Add event" sheet on the week board (simple roster, slice C): roster.events.store / destroy and roster.roles.store.

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Manila')); // Tuesday
    $this->branch = Branch::factory()->create(['name' => 'Alpha']);
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
    $this->role = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Sound desk']);
    $this->other = Branch::factory()->create(['name' => 'Beta']);
    $this->otherRole = DutyRole::factory()->create(['branch_id' => $this->other->id, 'name' => 'Lights']);
});

/** @return array<string, mixed> a valid special event post for $role */
function addEventPost(DutyRole $role, array $overrides = []): array
{
    return array_merge([
        'add_event' => '1',
        'week' => '2026-11-30',
        'kind' => 'special',
        'name' => 'Christmas Cantata',
        'date' => '2026-12-04',
        'start_time' => '18:00',
        'minutes' => 120,
        'slots' => [$role->id => 2],
    ], $overrides);
}

function boardSunday(Branch $branch, DutyRole $role): Service
{
    $service = Service::factory()->create(['branch_id' => $branch->id, 'name' => 'Sunday Worship', 'day_of_week' => 0, 'start_time' => '09:30:00']);
    $service->dutySlots()->create(['duty_role_id' => $role->id, 'quantity' => 2]);

    return $service;
}

test('a branch-admin adds a special service and lands on its week with an Undo', function () {
    $response = $this->actingAs($this->admin)->post(route('roster.events.store'), addEventPost($this->role));

    $event = Event::query()->sole();
    $response->assertRedirect(route('roster.board', ['week' => '2026-11-30']))
        ->assertSessionHas('status', 'Christmas Cantata added. Tap “+ Add” on it to fill the spots.')
        ->assertSessionHas('event_undo_id', $event->id);

    expect($event->branch_id)->toBe($this->branch->id)
        ->and($event->kind)->toBe(EventKind::Special)
        ->and($event->starts_at->timezone('Asia/Manila')->format('Y-m-d H:i'))->toBe('2026-12-04 18:00')
        ->and($event->ends_at->timezone('Asia/Manila')->format('H:i'))->toBe('20:00')
        ->and($event->dutySlots()->pluck('quantity', 'duty_role_id')->all())->toBe([$this->role->id => 2]);

    $this->get(route('roster.board', ['week' => '2026-11-30']))
        ->assertOk()
        ->assertSee('data-event-undo', false)
        ->assertSee(route('roster.events.destroy', $event), false);
});

test('a ministry event keeps its host, and an event in a later week opens that week', function () {
    $this->actingAs($this->admin)->post(route('roster.events.store'), addEventPost($this->role, [
        'kind' => 'ministry', 'name' => 'Youth Fellowship', 'host_ministry' => 'Youth', 'date' => '2026-12-12', 'notes' => 'Bring extra mics',
    ]))->assertRedirect(route('roster.board', ['week' => '2026-12-07']));

    $event = Event::query()->sole();
    expect($event->kind)->toBe(EventKind::Ministry)
        ->and($event->host_ministry)->toBe('Youth')
        ->and($event->notes)->toBe('Bring extra mics');
});

test('a regular event is linked to the branch service', function () {
    $service = boardSunday($this->branch, $this->role);

    $this->actingAs($this->admin)->post(route('roster.events.store'), addEventPost($this->role, [
        'kind' => 'regular', 'name' => null, 'service_id' => $service->id, 'date' => '2026-12-06', 'start_time' => '09:30', 'slots' => [$this->role->id => 3],
    ]))->assertSessionHasNoErrors();

    $event = Event::query()->sole();
    expect($event->service_id)->toBe($service->id)
        ->and($event->name)->toBe('Sunday Worship')
        ->and($event->kind)->toBe(EventKind::Regular)
        ->and($event->dutySlots()->value('quantity'))->toBe(3);
});

test('a regular event sent without spots takes the service spots', function () {
    $service = boardSunday($this->branch, $this->role);
    $post = addEventPost($this->role, ['kind' => 'regular', 'name' => null, 'service_id' => $service->id, 'date' => '2026-12-06', 'start_time' => '09:30']);
    unset($post['slots']);

    $this->actingAs($this->admin)->post(route('roster.events.store'), $post)->assertSessionHasNoErrors();

    expect(Event::query()->sole()->dutySlots()->value('quantity'))->toBe(2);
});

test('a member cannot add events or roles', function () {
    $member = User::factory()->member($this->branch)->create();

    $this->actingAs($member)->post(route('roster.events.store'), addEventPost($this->role))->assertForbidden();
    $this->actingAs($member)->postJson(route('roster.roles.store'), ['name' => 'Camera'])->assertForbidden();

    expect(Event::count())->toBe(0)->and(DutyRole::where('name', 'Camera')->exists())->toBeFalse();
});

test('a guest is sent to log in', function () {
    $this->post(route('roster.events.store'), addEventPost($this->role))->assertRedirect(route('login'));
    expect(Event::count())->toBe(0);
});

test('another branch\'s service or role is refused and nothing is saved', function () {
    $foreign = boardSunday($this->other, $this->otherRole);

    $this->actingAs($this->admin)->from(route('roster.board'))
        ->post(route('roster.events.store'), addEventPost($this->role, ['kind' => 'regular', 'service_id' => $foreign->id, 'date' => '2026-12-06', 'start_time' => '09:30']))
        ->assertRedirect(route('roster.board'))
        ->assertSessionHasErrors('service_id');

    $this->actingAs($this->admin)->from(route('roster.board'))
        ->post(route('roster.events.store'), addEventPost($this->otherRole))
        ->assertSessionHasErrors('slots');

    expect(Event::count())->toBe(0);
});

test('a branch-admin cannot pick another branch with the branch field', function () {
    $this->actingAs($this->admin)
        ->post(route('roster.events.store'), addEventPost($this->otherRole, ['branch' => $this->other->id]))
        ->assertForbidden();

    $this->actingAs($this->admin)
        ->postJson(route('roster.roles.store'), ['name' => 'Camera', 'branch' => $this->other->id])
        ->assertForbidden();

    expect(Event::count())->toBe(0)->and(DutyRole::where('name', 'Camera')->exists())->toBeFalse();
});

test('a super-admin adds an event to the branch picked on the board', function () {
    $super = User::factory()->superAdmin()->create();

    $this->actingAs($super)
        ->post(route('roster.events.store'), addEventPost($this->otherRole, ['branch' => $this->other->id]))
        ->assertRedirect(route('roster.board', ['week' => '2026-11-30', 'branch' => $this->other->id]));

    expect(Event::query()->sole()->branch_id)->toBe($this->other->id);
});

test('bad answers go back to the board with errors and the sheet reopens with them', function () {
    $board = route('roster.board', ['week' => '2026-11-30']);

    $bad = addEventPost($this->role, ['name' => '', 'date' => '2026-11-20', 'slots' => []]);

    $this->actingAs($this->admin)->from($board)->post(route('roster.events.store'), $bad)
        ->assertRedirect($board)
        ->assertSessionHasErrors(['name', 'start_time', 'slots'])
        ->assertSessionHasInput('add_event', '1');

    expect(Event::count())->toBe(0);

    // Same post again, then the board it returns to (the session asserts above already read the one-time messages).
    $this->from($board)->post(route('roster.events.store'), $bad);
    $this->get($board)->assertOk()
        ->assertSee('Please check the answers marked below.')
        ->assertSee('Give the event a name (up to 255 characters).')
        ->assertSee('show();', false);
});

test('shape errors (unknown kind, bad time) are caught by the request', function () {
    $this->actingAs($this->admin)->from(route('roster.board'))
        ->post(route('roster.events.store'), addEventPost($this->role, ['kind' => 'party', 'start_time' => '25:00', 'slots' => [$this->role->id => 'many']]))
        ->assertSessionHasErrors(['kind', 'start_time', 'slots.'.$this->role->id]);

    expect(Event::count())->toBe(0);
});

test('mass assignment: extra fields like branch_id are ignored', function () {
    $this->actingAs($this->admin)->post(route('roster.events.store'), addEventPost($this->role, ['branch_id' => $this->other->id, 'kind' => 'special', 'host_ministry' => 'Youth']));

    $event = Event::query()->sole();
    expect($event->branch_id)->toBe($this->branch->id)->and($event->host_ministry)->toBeNull();
});

test('add role returns JSON and reuses an existing name', function () {
    $this->actingAs($this->admin)->postJson(route('roster.roles.store'), ['name' => '  Live   stream '])
        ->assertOk()
        ->assertJson(['name' => 'Live stream']);

    $id = DutyRole::where('name', 'Live stream')->value('id');
    expect(DutyRole::where('name', 'Live stream')->sole()->branch_id)->toBe($this->branch->id);

    $this->actingAs($this->admin)->postJson(route('roster.roles.store'), ['name' => 'sound DESK'])
        ->assertOk()
        ->assertExactJson(['id' => $this->role->id, 'name' => 'Sound desk']);

    $this->actingAs($this->admin)->postJson(route('roster.roles.store'), ['name' => 'x'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('name');

    expect($id)->not->toBeNull();
});

test('add role without JSON goes back with a message', function () {
    $this->actingAs($this->admin)->from(route('roster.board'))
        ->post(route('roster.roles.store'), ['name' => 'Camera'])
        ->assertRedirect(route('roster.board'))
        ->assertSessionHas('status', 'Camera is ready to use.');
});

test('undo removes an empty event and is refused once someone is on it', function () {
    $this->actingAs($this->admin)->post(route('roster.events.store'), addEventPost($this->role));
    $event = Event::query()->sole();

    $this->delete(route('roster.events.destroy', $event), ['week' => '2026-11-30'])
        ->assertRedirect(route('roster.board', ['week' => '2026-11-30']))
        ->assertSessionHas('status', 'Christmas Cantata removed.');
    expect(Event::count())->toBe(0)->and($event->dutySlots()->count())->toBe(0);

    $this->post(route('roster.events.store'), addEventPost($this->role));
    $kept = Event::query()->sole();
    DutyAssignment::factory()->create([
        'event_id' => $kept->id, 'branch_id' => $this->branch->id, 'duty_role_id' => $this->role->id,
        'user_id' => User::factory()->member($this->branch)->create()->id,
    ]);

    $this->delete(route('roster.events.destroy', $kept), ['week' => '2026-11-30'])
        ->assertRedirect(route('roster.board', ['week' => '2026-11-30']))
        ->assertSessionHas('error', 'People are already on this event, so it can no longer be removed.');
    expect(Event::count())->toBe(1);
});

test('undo only works for an event added from the sheet, not any empty event of the branch', function () {
    $generated = Event::factory()->create(['branch_id' => $this->branch->id, 'starts_at' => now()->addDays(3), 'ends_at' => now()->addDays(3)->addHours(2)]);

    $this->actingAs($this->admin)->delete(route('roster.events.destroy', $generated), ['week' => '2026-11-30'])
        ->assertRedirect(route('roster.board', ['week' => '2026-11-30']))
        ->assertSessionHas('error', 'This event can no longer be undone here. To delete it, tap Edit on the event, then Delete event.');
    expect(Event::whereKey($generated->id)->exists())->toBeTrue();
});

test('undo works once: the same event cannot be undone twice', function () {
    $this->actingAs($this->admin)->post(route('roster.events.store'), addEventPost($this->role));
    $event = Event::query()->sole();
    $undoable = session('roster.undoable_event_ids');

    $this->delete(route('roster.events.destroy', $event))->assertSessionHas('status');
    expect($undoable)->toContain($event->id)->and(session('roster.undoable_event_ids'))->not->toContain($event->id);
});

test('undo of another branch\'s event is forbidden', function () {
    $foreign = Event::factory()->create(['branch_id' => $this->other->id, 'starts_at' => now()->addDays(3), 'ends_at' => now()->addDays(3)->addHours(2)]);

    $this->actingAs($this->admin)->delete(route('roster.events.destroy', $foreign))->assertForbidden();
    expect(Event::whereKey($foreign->id)->exists())->toBeTrue();
});

test('the board shows Add event and the sheet for admins, with the branch roles and services', function () {
    boardSunday($this->branch, $this->role);
    DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Old role', 'is_active' => false]);

    $html = $this->actingAs($this->admin)->get(route('roster.board', ['week' => '2026-11-30']))->assertOk()->getContent();

    expect($html)->toContain('data-add-event-open')
        ->toContain('data-add-event-tile')
        ->toContain('data-add-event-form')
        ->toContain(route('roster.events.store'))
        ->toContain('roster'.str_repeat('\\', 3).'/roles') // rolesUrl inside the Js::from() config
        ->toContain('Sound desk')
        ->toContain('Sunday Worship')
        ->not->toContain('Old role')
        ->not->toContain('Lights');
});

test('every add event route is throttled', function () {
    foreach (['roster.events.store', 'roster.events.destroy', 'roster.roles.store'] as $name) {
        $middleware = Route::getRoutes()->getByName($name)->gatherMiddleware();
        expect(collect($middleware)->contains(fn ($m) => str_starts_with($m, 'throttle:')))->toBeTrue($name);
    }
});

// One way to add an event (owner's ask 2026-12-16): Overview, the admin menus and the Events page all open this sheet.
it('sends every Add event button to the week board sheet, opened on load', function () {
    $url = EventResource::addUrl($this->branch->id);

    expect(AdminLinks::for($this->branch)['event'])->toBe($url)
        ->and($url)->toBe(route('roster.board', ['branch' => $this->branch->id, 'add' => 1]));

    $html = $this->actingAs($this->admin)->get(route('roster.board', ['add' => 1]))->assertOk()->getContent();
    $plain = $this->actingAs($this->admin)->get(route('roster.board'))->assertOk()->getContent();

    expect($html)->toContain('data-add-event-sheet')->toContain('show();')
        ->and($plain)->toContain('data-add-event-sheet')->not->toContain('show();');
});

it('offers lengths up to 12 hours, so a full-day one-off event fits', function () {
    $this->actingAs($this->admin)->get(route('roster.board'))->assertOk()->assertSee('12h')->assertSee('8h');

    $this->actingAs($this->admin)->post(route('roster.events.store'), addEventPost($this->role, ['name' => 'Youth Camp', 'start_time' => '07:00', 'minutes' => 720]))
        ->assertSessionHasNoErrors();

    $event = Event::where('name', 'Youth Camp')->firstOrFail();
    expect($event->ends_at->diffInMinutes($event->starts_at, true))->toEqual(720);
});
