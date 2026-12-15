<?php

use App\Enums\DutyStatus;
use App\Filament\Pages\Reports;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\Event;
use App\Models\SetupCheck;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Livewire\Livewire;

function setupEvent(Branch $branch, $start, string $name = 'Sunday Service'): Event
{
    return Event::factory()->create(['branch_id' => $branch->id, 'name' => $name, 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(2)]);
}

beforeEach(function () {
    // A fixed morning, so "the day of the service" never crosses midnight while the tests run.
    $this->travelTo(CarbonImmutable::parse('2026-12-12 08:00', 'Asia/Manila'));
    $this->branch = Branch::factory()->create();
    $this->member = User::factory()->member($this->branch)->create(['name' => 'Ross Reyes']);
    $this->today = setupEvent($this->branch, now()->addHour());
    DutyAssignment::factory()->create(['event_id' => $this->today->id, 'user_id' => $this->member->id, 'status' => DutyStatus::Accepted]);
});

it('shows the checklist on the day of a service the member serves', function () {
    $this->actingAs($this->member)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Setup checklist')
        ->assertSee('Mic check')
        ->assertSee('Fresh batteries')
        ->assertSee('Livestream test');
});

it('lets the duty team tick and untick an item', function () {
    $this->actingAs($this->member)->post(route('setup-checks.toggle', $this->today), ['item' => 'mics'])
        ->assertRedirect()->assertSessionHas('status', 'Mic check is ticked. Thank you!');

    expect(SetupCheck::where('event_id', $this->today->id)->where('item', 'mics')->value('user_id'))->toBe($this->member->id);

    $this->actingAs($this->member)->post(route('setup-checks.toggle', $this->today), ['item' => 'mics']);
    expect(SetupCheck::count())->toBe(0);
});

it('refuses people who are not on duty and unknown items', function () {
    $other = User::factory()->member($this->branch)->create();
    $this->actingAs($other)->post(route('setup-checks.toggle', $this->today), ['item' => 'mics'])->assertForbidden();
    $this->actingAs($this->member)->post(route('setup-checks.toggle', $this->today), ['item' => 'coffee'])->assertSessionHasErrors('item');

    expect(SetupCheck::count())->toBe(0);
});

it('keeps the checklist closed on other days', function () {
    $next = setupEvent($this->branch, now()->addDays(3));
    DutyAssignment::factory()->create(['event_id' => $next->id, 'user_id' => $this->member->id, 'status' => DutyStatus::Accepted]);

    $this->actingAs($this->member)->post(route('setup-checks.toggle', $next), ['item' => 'mics'])
        ->assertSessionHas('error');
    expect(SetupCheck::count())->toBe(0);
});

it('shows leaders what was missed at past services', function () {
    Filament::setCurrentPanel('admin');
    $past = setupEvent($this->branch, now()->subDays(2), 'Youth Night');
    DutyAssignment::factory()->create(['event_id' => $past->id, 'user_id' => $this->member->id, 'status' => DutyStatus::Accepted]);
    SetupCheck::create(['event_id' => $past->id, 'item' => 'mics', 'user_id' => $this->member->id, 'checked_at' => now()]);
    SetupCheck::create(['event_id' => $past->id, 'item' => 'livestream', 'user_id' => $this->member->id, 'checked_at' => now()]);

    $this->actingAs(User::factory()->branchAdmin($this->branch)->create());

    Livewire::test(Reports::class)
        ->assertSee('Youth Night')
        ->assertSee('Missed: Fresh batteries');
});
