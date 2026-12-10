<?php

use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Models\Branch;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\Service;
use App\Models\User;
use App\Services\RosterExport;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Livewire\Livewire;

// Roster export: optional slot label per event (Add event sheet + Filament), used as the sheet column header.

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Manila'));
    $this->branch = Branch::factory()->create();
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
    $this->role = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Sound desk']);
});

function slotPost(DutyRole $role, array $overrides = []): array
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

function slotEvent(Branch $branch, string $start, array $attrs = []): Event
{
    $at = CarbonImmutable::parse($start, config('app.timezone'));

    return Event::factory()->create(array_merge(['branch_id' => $branch->id, 'name' => 'Sunday Service', 'starts_at' => $at, 'ends_at' => $at->addHours(2)], $attrs));
}

/** @return list<string> the column headers of the first day of the sheet */
function slotHeaders(User $admin, array $events): array
{
    $sheet = app(RosterExport::class)->sheet($admin, array_map(fn (Event $e) => $e->id, $events));

    return array_map(fn ($c) => $c->header, $sheet->days[0]->columns);
}

test('the add event sheet saves each quick pick and a custom slot', function (string $label) {
    $this->actingAs($this->admin)->post(route('roster.events.store'), slotPost($this->role, ['slot_label' => $label]))
        ->assertSessionHasNoErrors();

    expect(Event::query()->sole()->slot_label)->toBe($label);
})->with(['Main slot', 'Mid slot', 'AM', 'PM', 'Youth slot']);

test('the slot label is optional, trimmed and stripped of tags', function () {
    $this->actingAs($this->admin)->post(route('roster.events.store'), slotPost($this->role))->assertSessionHasNoErrors();
    expect(Event::query()->sole()->slot_label)->toBeNull();

    Event::query()->delete();

    $this->actingAs($this->admin)->post(route('roster.events.store'), slotPost($this->role, ['slot_label' => '  <b>Youth</b> slot  ']))
        ->assertSessionHasNoErrors();
    expect(Event::query()->sole()->slot_label)->toBe('Youth slot');

    Event::query()->delete();

    $this->actingAs($this->admin)->post(route('roster.events.store'), slotPost($this->role, ['slot_label' => '<i></i>']))
        ->assertSessionHasNoErrors();
    expect(Event::query()->sole()->slot_label)->toBeNull();
});

test('a slot label longer than 30 characters is refused', function () {
    $this->actingAs($this->admin)->post(route('roster.events.store'), slotPost($this->role, ['slot_label' => str_repeat('a', 31)]))
        ->assertSessionHasErrors('slot_label');

    expect(Event::query()->count())->toBe(0);
});

test('the add event sheet shows the slot pills', function () {
    $this->actingAs($this->admin)->get(route('roster.board', ['week' => '2026-11-30']))
        ->assertOk()
        ->assertSee('name="slot_label"', false)
        ->assertSee('data-slot-pills', false)
        ->assertSee(__('roster.sheet.slot'))
        ->assertSee(__('roster.sheet.slot_other'));
});

test('the board card shows the slot label next to the name', function () {
    $event = slotEvent($this->branch, '2026-12-06 17:30', ['slot_label' => 'PM']);
    $event->dutySlots()->create(['duty_role_id' => $this->role->id, 'quantity' => 1]);

    $html = $this->actingAs($this->admin)->get(route('roster.board', ['week' => '2026-11-30']))->assertOk()->getContent();

    expect($html)->toMatch('#<span data-slot-label> · <span class="sr-only">Slot:</span>PM</span>#');
});

test('slot label is fillable but the id stays guarded', function () {
    $event = new Event;
    $event->fill(['slot_label' => 'PM', 'id' => 999999]);

    expect($event->slot_label)->toBe('PM')->and($event->id)->toBeNull();
});

test('a guest cannot add an event with a slot label', function () {
    $this->post(route('roster.events.store'), slotPost($this->role, ['slot_label' => 'PM']))->assertRedirect(route('login'));

    expect(Event::query()->count())->toBe(0);
});

test('the Filament event form saves, cleans and limits the slot label', function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs($this->admin);
    $start = now()->addWeeks(2)->setTime(9, 0);
    $times = ['starts_at' => $start->format('Y-m-d H:i:s'), 'ends_at' => $start->copy()->addHours(2)->format('Y-m-d H:i:s')];

    Livewire::test(CreateEvent::class)
        ->fillForm(['name' => 'Special Night', 'slot_label' => ' <b>PM</b> '] + $times)
        ->call('create')
        ->assertHasNoFormErrors();

    $event = Event::where('name', 'Special Night')->firstOrFail();
    expect($event->slot_label)->toBe('PM');

    Livewire::test(EditEvent::class, ['record' => $event->id])
        ->fillForm(['slot_label' => 'Youth slot'])
        ->call('save')
        ->assertHasNoFormErrors();
    expect($event->fresh()->slot_label)->toBe('Youth slot');

    Livewire::test(EditEvent::class, ['record' => $event->id])
        ->fillForm(['slot_label' => ''])
        ->call('save')
        ->assertHasNoFormErrors();
    expect($event->fresh()->slot_label)->toBeNull();

    Livewire::test(CreateEvent::class)
        ->fillForm(['name' => 'Too Long', 'slot_label' => str_repeat('a', 31)] + $times)
        ->call('create')
        ->assertHasFormErrors(['slot_label']);
});

describe('export headers', function () {
    beforeEach(function () {
        $this->service = Service::factory()->create(['branch_id' => $this->branch->id]);
    });

    test('an unlabelled Sunday with two weekly services keeps MAIN SLOT / MID SLOT', function () {
        $a = slotEvent($this->branch, '2026-12-20 08:30', ['service_id' => $this->service->id]);
        $b = slotEvent($this->branch, '2026-12-20 10:30', ['service_id' => $this->service->id]);

        expect(slotHeaders($this->admin, [$b, $a]))->toBe(['MAIN SLOT', 'MID SLOT']);
    });

    test('two events with the same label on one day get their time added', function () {
        $a = slotEvent($this->branch, '2026-12-20 13:00', ['slot_label' => 'PM']);
        $b = slotEvent($this->branch, '2026-12-20 17:30', ['slot_label' => 'pm']);

        expect(slotHeaders($this->admin, [$b, $a]))->toBe(['PM · 1:00 PM', 'PM · 5:30 PM']);
    });

    test('labelled columns use the label in upper case, as typed, ordered by start time', function () {
        $pm = slotEvent($this->branch, '2026-12-20 17:30', ['service_id' => $this->service->id, 'slot_label' => 'PM']);
        $am = slotEvent($this->branch, '2026-12-20 05:30', ['service_id' => $this->service->id, 'slot_label' => 'am']);
        $youth = slotEvent($this->branch, '2026-12-20 10:00', ['slot_label' => 'Youth slot']);

        expect(slotHeaders($this->admin, [$pm, $youth, $am]))->toBe(['AM', 'YOUTH SLOT', 'PM']);
    });

    test('labels on a Sunday with two weekly services replace MAIN / MID', function () {
        $a = slotEvent($this->branch, '2026-12-20 08:30', ['service_id' => $this->service->id, 'slot_label' => 'Mid slot']);
        $b = slotEvent($this->branch, '2026-12-20 10:30', ['service_id' => $this->service->id, 'slot_label' => 'Main slot']);

        expect(slotHeaders($this->admin, [$a, $b]))->toBe(['MID SLOT', 'MAIN SLOT']);
    });

    test('a mixed day uses the label and falls back to the start time for the unlabelled one', function () {
        $a = slotEvent($this->branch, '2026-12-20 08:30', ['service_id' => $this->service->id]);
        $b = slotEvent($this->branch, '2026-12-20 17:30', ['service_id' => $this->service->id, 'slot_label' => 'PM']);

        expect(slotHeaders($this->admin, [$a, $b]))->toBe(['8:30 AM', 'PM']);
    });

    test('the CSV header row and the preview JSON carry the labels', function () {
        $a = slotEvent($this->branch, '2026-12-20 08:30', ['service_id' => $this->service->id, 'slot_label' => 'AM']);
        $b = slotEvent($this->branch, '2026-12-20 17:30', ['service_id' => $this->service->id]);
        $ids = [$a->id, $b->id];

        $body = $this->actingAs($this->admin)
            ->get(route('roster.export.download', ['ids' => $ids, 'format' => 'csv']))
            ->assertOk()
            ->streamedContent();

        $lines = preg_split('/\r?\n/', $body);
        $date = array_search('"December 20, 2026"', $lines, true);
        expect($date)->not->toBeFalse()
            ->and($lines[$date + 1])->toBe(',AM,"5:30 PM"');

        $this->actingAs($this->admin)->getJson(route('roster.export.preview', ['ids' => $ids]))
            ->assertOk()
            ->assertJsonPath('sheet.days.0.columns.0.header', 'AM')
            ->assertJsonPath('sheet.days.0.columns.1.header', '5:30 PM');
    });
});
