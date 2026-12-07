<?php

use App\Enums\DutyStatus;
use App\Filament\Pages\Reports;
use App\Models\Branch;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Str;
use Livewire\Livewire;

// V14 Reports (S6e): /admin/reports in the app look (16px cards + soft shadow, pill fields and Download pills, stat-tile totals
// that count up, a decorative reply-rate meter). Same data, filters and CSV downloads; branch scoping unchanged.

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->alpha = Branch::factory()->create(['name' => 'Alpha']);
    $this->bravo = Branch::factory()->create(['name' => 'Bravo']);
    $this->ana = User::factory()->member($this->alpha)->create(['name' => 'Ana Alpha']);
    $this->ben = User::factory()->member($this->bravo)->create(['name' => 'Ben Bravo']);
    reportDuty($this->alpha, DutyStatus::Accepted, $this->ana);
    reportDuty($this->alpha, DutyStatus::Assigned, $this->ana);
    reportDuty($this->bravo, DutyStatus::Declined, $this->ben);
});

function v14Reports(string $html): string
{
    return Str::before(Str::after($html, 'data-reports'), 'data-live-notices');
}

it('renders the reports as V14 app cards with pill fields and Download pills', function () {
    $html = v14Reports($this->actingAs(User::factory()->branchAdmin($this->alpha)->create())->get('/admin/reports')->assertOk()->getContent());

    expect($html)->not->toContain('rounded-console')
        ->and(Str::betweenFirst($html, 'data-report-filters', '>'))->toContain('rounded-card')->toContain('shadow-card')->toContain('data-enter')
        ->and(Str::betweenFirst($html, 'wire:model.live="period"', '>'))->toContain('rounded-full')->toContain('text-base')->toContain('sm:text-sm')
        ->and(Str::betweenFirst($html, 'data-report-card="members"', '>'))->toContain('rounded-card')->toContain('shadow-card')
        ->and(Str::betweenFirst($html, 'data-report-card="types"', '>'))->toContain('rounded-card')->toContain('shadow-card')
        ->and(Str::betweenFirst($html, 'wire:click="downloadMembers"', '>'))->toContain('rounded-full')->toContain('border-primary')
        ->and(Str::betweenFirst($html, 'wire:click="downloadDutyRoles"', '>'))->toContain('rounded-full');
});

it('shows the totals as stat tiles whose real number is read out and counted up once', function () {
    $boxes = Str::betweenFirst($this->actingAs(User::factory()->branchAdmin($this->alpha)->create())->get('/admin/reports')->getContent(), 'data-report-boxes', '</section>');

    expect(substr_count($boxes, 'data-enter'))->toBe(5)
        ->and(substr_count($boxes, 'shadow-card'))->toBe(5)
        ->and($boxes)->toContain('<span class="sr-only">2</span><span aria-hidden="true" data-count-up="2">2</span>')
        ->and($boxes)->not->toContain('data-count-up="3"');
});

it('adds a decorative reply-rate meter next to the percentage', function () {
    $html = v14Reports($this->actingAs(User::factory()->branchAdmin($this->alpha)->create())->get('/admin/reports')->getContent());

    expect(substr_count($html, 'data-reply-meter'))->toBe(2)
        ->and($html)->toContain('aria-hidden="true" data-reply-meter')
        ->and($html)->toContain('style="width: 50%"')
        ->and($html)->toContain('50% replied');
});

it('does not replay the entrance after a filter change', function () {
    $this->actingAs(User::factory()->branchAdmin($this->alpha)->create());

    Livewire::test(Reports::class)
        ->set('period', 'last_3_months')
        ->assertDontSeeHtml('data-enter');
});

it('shows a branch admin only their own branch in the restyled page', function () {
    $html = $this->actingAs(User::factory()->branchAdmin($this->alpha)->create())->get('/admin/reports')->assertOk()->getContent();

    expect($html)->toContain('Ana Alpha')->not->toContain('Ben Bravo')->not->toContain('All branches');
});

it('shows a super admin every branch and the branch picker', function () {
    $html = $this->actingAs(User::factory()->superAdmin()->create())->get('/admin/reports')->assertOk()->getContent();

    expect($html)->toContain('Ana Alpha')->toContain('Ben Bravo')
        ->and(Str::betweenFirst($html, 'wire:model.live="branchId"', '>'))->toContain('rounded-full');
});

it('keeps both CSV downloads working', function () {
    $this->actingAs(User::factory()->branchAdmin($this->alpha)->create());

    Livewire::test(Reports::class)
        ->call('downloadMembers')->assertFileDownloaded()
        ->call('downloadDutyRoles')->assertFileDownloaded();
});

it('blocks members and visitors', function () {
    $this->get('/admin/reports')->assertRedirect();

    $this->actingAs(User::factory()->member($this->alpha)->create());
    $response = $this->get('/admin/reports');
    expect($response->status())->toBeIn([302, 403]);
});
