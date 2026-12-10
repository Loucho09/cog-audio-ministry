<?php

use App\Enums\DutyStatus;
use App\Filament\Pages\Reports;
use App\Models\Branch;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->a = Branch::factory()->create();
    $this->b = Branch::factory()->create();
    $this->ana = User::factory()->member($this->a)->create(['name' => 'Ana Alpha']);
    $this->ben = User::factory()->member($this->b)->create(['name' => 'Ben Beta']);
    reportDuty($this->a, DutyStatus::Accepted, $this->ana);
    reportDuty($this->b, DutyStatus::Declined, $this->ben);
});

it('denies members the reports page', function () {
    $this->actingAs(User::factory()->member($this->a)->create());

    expect(Reports::canAccess())->toBeFalse();
    $this->get('/admin/reports')->assertRedirect();
});

it('redirects visitors to login', function () {
    $this->get('/admin/reports')->assertRedirect();
});

it('shows a branch-admin only their own branch', function () {
    $this->actingAs(User::factory()->branchAdmin($this->a)->create());

    Livewire::test(Reports::class)
        ->assertSee('Ana Alpha')
        ->assertDontSee('Ben Beta')
        ->assertDontSee('All branches')
        // Forcing another branch id is ignored.
        ->set('branchId', $this->b->id)
        ->assertSee('Ana Alpha')
        ->assertDontSee('Ben Beta');
});

it('lets a super-admin filter by branch', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(Reports::class)
        ->assertSee('Ana Alpha')
        ->assertSee('Ben Beta')
        ->set('branchId', $this->b->id)
        ->assertDontSee('Ana Alpha')
        ->assertSee('Ben Beta');
});

it('explains a bad custom period instead of failing', function () {
    $this->actingAs(User::factory()->branchAdmin($this->a)->create());

    Livewire::test(Reports::class)
        ->set('period', 'custom')
        ->set('from', '2026-05-10')
        ->set('to', '2026-05-01')
        ->assertSee('Please pick a start and end date');
});

it('downloads a CSV for the same filters', function () {
    $this->actingAs(User::factory()->branchAdmin($this->a)->create());

    Livewire::test(Reports::class)
        ->call('downloadMembers')
        ->assertFileDownloaded()
        ->call('downloadDutyRoles')
        ->assertFileDownloaded();
});

it('does not crash on garbage dates', function () {
    $this->actingAs(User::factory()->branchAdmin($this->a)->create());

    Livewire::test(Reports::class)
        ->set('period', 'custom')
        ->set('from', 'abc')
        ->set('to', '2026-13-45')
        ->assertOk()
        ->assertSee('Please pick a start and end date')
        ->call('downloadMembers')
        ->assertNotified();
});

it('shows the totals in plain number boxes, without channel labels', function () {
    $this->actingAs(User::factory()->branchAdmin($this->a)->create());

    Livewire::test(Reports::class)
        ->assertDontSee('CH 0')
        ->assertSeeInOrder(['Duties', 'In this period', 'Serving', "Can't make it", 'No reply', 'Covered', 'Someone took over'])
        ->assertSee('data-report-boxes', false)
        ->assertSee('Download CSV');
});

it('says what to do when a period has no duties', function () {
    $this->actingAs(User::factory()->branchAdmin($this->a)->create());

    Livewire::test(Reports::class)
        ->set('period', 'custom')
        ->set('from', '2000-01-01')
        ->set('to', '2000-01-31')
        ->assertSee('No duties in this period. Pick another period above.');
});
