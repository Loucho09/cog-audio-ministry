<?php

use App\Filament\Resources\Events\Pages\CreateEvent;
use App\Models\Branch;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\Service;
use App\Models\User;
use App\Services\RosterExport;
use App\Support\BranchSlots;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Livewire\Livewire;

// Each branch's own duty slots: Jabez whole day, Trece and Silang AM / PM, Dasma main / mid slot.

beforeEach(function () {
    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Manila'));
});

function branchSlotsBranch(string $slug): Branch
{
    return Branch::factory()->create(['slug' => $slug]);
}

/** @return list<string> */
function branchSlotsHeaders(Branch $branch, array $starts): array
{
    $admin = User::factory()->branchAdmin($branch)->create();
    $service = Service::factory()->create(['branch_id' => $branch->id]);
    $ids = array_map(function (string $start) use ($branch, $service) {
        $at = CarbonImmutable::parse($start, config('app.timezone'));

        return Event::factory()->create(['branch_id' => $branch->id, 'service_id' => $service->id, 'name' => 'Sunday Service',
            'starts_at' => $at, 'ends_at' => $at->addHours(2)])->id;
    }, $starts);

    return array_map(fn ($c) => $c->header, app(RosterExport::class)->sheet($admin, array_reverse($ids))->days[0]->columns);
}

test('each branch has its own slot picks, and others keep the general list', function () {
    expect(BranchSlots::presets(branchSlotsBranch('jabez')))->toBe(['Whole day'])
        ->and(BranchSlots::presets(branchSlotsBranch('trece')))->toBe(['AM', 'PM'])
        ->and(BranchSlots::presets(branchSlotsBranch('silang')))->toBe(['AM', 'PM'])
        ->and(BranchSlots::presets(branchSlotsBranch('dasma')))->toBe(['Main slot', 'Mid slot'])
        ->and(BranchSlots::presets(branchSlotsBranch('new-branch')))->toBe(__('roster.sheet.slot_presets'))
        ->and(BranchSlots::presets(null))->toBe(__('roster.sheet.slot_presets'))
        ->and(BranchSlots::named('new-branch'))->toBeNull();
});

test('the add event sheet shows the branch\'s own slot picks', function (string $slug, array $see, array $dontSee) {
    $branch = branchSlotsBranch($slug);
    DutyRole::factory()->create(['branch_id' => $branch->id]);
    $admin = User::factory()->branchAdmin($branch)->create();

    $response = $this->actingAs($admin)->get(route('roster.board', ['week' => '2026-11-30', 'branch' => $branch->id]))->assertOk();

    foreach ($see as $pick) {
        $response->assertSee('data-slot-pick="'.$pick.'"', false);
    }
    foreach ($dontSee as $pick) {
        $response->assertDontSee('data-slot-pick="'.$pick.'"', false);
    }
})->with([
    'jabez' => ['jabez', ['Whole day'], ['AM', 'Main slot']],
    'trece' => ['trece', ['AM', 'PM'], ['Main slot', 'Whole day']],
    'dasma' => ['dasma', ['Main slot', 'Mid slot'], ['AM', 'Whole day']],
]);

test('the add event sheet saves Whole day', function () {
    $branch = branchSlotsBranch('jabez');
    $role = DutyRole::factory()->create(['branch_id' => $branch->id]);
    $admin = User::factory()->branchAdmin($branch)->create();

    $this->actingAs($admin)->post(route('roster.events.store'), [
        'add_event' => '1', 'week' => '2026-11-30', 'kind' => 'special', 'name' => 'Sunday Service',
        'date' => '2026-12-06', 'start_time' => '08:00', 'minutes' => 480, 'slots' => [$role->id => 1], 'slot_label' => 'Whole day',
    ])->assertSessionHasNoErrors();

    expect(Event::query()->sole()->slot_label)->toBe('Whole day');
});

test('the downloaded schedule names unlabelled Sunday services by the branch\'s slots', function () {
    expect(branchSlotsHeaders(branchSlotsBranch('jabez'), ['2026-12-20 08:00']))->toBe(['WHOLE DAY'])
        ->and(branchSlotsHeaders(branchSlotsBranch('trece'), ['2026-12-20 08:00', '2026-12-20 15:00']))->toBe(['AM', 'PM'])
        ->and(branchSlotsHeaders(branchSlotsBranch('silang'), ['2026-12-20 07:30', '2026-12-20 16:00']))->toBe(['AM', 'PM'])
        ->and(branchSlotsHeaders(branchSlotsBranch('dasma'), ['2026-12-20 08:30', '2026-12-20 10:30']))->toBe(['MAIN SLOT', 'MID SLOT']);
});

test('a different number of services than slots keeps the old names', function () {
    expect(branchSlotsHeaders(branchSlotsBranch('jabez'), ['2026-12-20 08:00', '2026-12-20 15:00']))->toBe(['MAIN SLOT', 'MID SLOT'])
        ->and(branchSlotsHeaders(branchSlotsBranch('trece'), ['2026-12-20 08:00']))->toBe(['8:00 AM']);
});

test('the Filament event form offers the branch\'s slots', function () {
    $branch = branchSlotsBranch('trece');
    $admin = User::factory()->branchAdmin($branch)->create();
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs($admin);

    Livewire::test(CreateEvent::class)->assertSee('<option value="AM"', false)->assertDontSee('<option value="Main slot"', false);
});
