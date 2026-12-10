<?php

use App\Enums\DutyStatus;
use App\Filament\Pages\Reports;
use App\Models\Branch;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Str;
use Livewire\Livewire;

// Reports (accounts Platinum S5): the Overview's number boxes and line cards, pill fields, decorative bars, one main Download menu and
// a button per table. Same data, filters and CSV downloads; branch scoping unchanged.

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

it('renders the reports with the shared cards, pill fields and Download buttons', function () {
    $html = v14Reports($this->actingAs(User::factory()->branchAdmin($this->alpha)->create())->get('/admin/reports')->assertOk()->getContent());
    $css = file_get_contents(resource_path('css/filament/admin-reports.css'));

    expect($html)->not->toContain('rounded-console')->not->toContain('CH 0')
        ->and(Str::betweenFirst($html, 'data-report-filters', '>'))->toContain('data-enter')
        ->and(Str::betweenFirst($html, 'wire:model.live="period"', '>'))->toContain('rp-pill')
        ->and(Str::betweenFirst($html, 'data-report-card="members"', '>'))->toContain('ov-card')
        ->and(Str::betweenFirst($html, 'data-report-card="types"', '>'))->toContain('ov-card')
        ->and(Str::betweenFirst($html, 'wire:click="downloadMembers"', '>'))->toContain('ov-btn')
        ->and(Str::betweenFirst($html, 'wire:click="downloadDutyRoles"', '>'))->toContain('ov-btn')
        ->and(str($css)->after('.rp .rp-pill {')->before('}')->toString())
        ->toContain('border-radius: var(--cog-radius-pill)')->toContain('font-size: 1rem')->toContain('min-height: 3rem')
        ->and($css)->not->toContain('gradient(')
        ->and(preg_match('/#[0-9a-fA-F]{3,8}\b/', $css))->toBe(0);
});

it('shows the five totals in number boxes whose real number is read out and counted up once', function () {
    $boxes = Str::betweenFirst($this->actingAs(User::factory()->branchAdmin($this->alpha)->create())->get('/admin/reports')->getContent(), 'data-report-boxes', '</section>');
    $numbers = [];
    foreach (['total', 'accepted', 'declined', 'no_reply', 'covered'] as $key) {
        $numbers[$key] = (int) Str::betweenFirst(Str::after($boxes, 'data-report-box="'.$key.'"'), '<span class="sr-only">', '</span>');
    }

    expect(substr_count($boxes, 'data-enter'))->toBe(5)
        ->and(substr_count($boxes, 'class="ov-box"'))->toBe(5)
        ->and(substr_count($boxes, 'ov-ring'))->toBe(5)
        ->and($numbers)->toBe(['total' => 2, 'accepted' => 1, 'declined' => 0, 'no_reply' => 1, 'covered' => 0])
        ->and($boxes)->toContain('<span class="sr-only">2</span><span aria-hidden="true" data-count-up="2">2</span>')
        ->and($boxes)->not->toContain('data-count-up="3"');
});

it('adds decorative bars next to numbers that are always text', function () {
    $html = v14Reports($this->actingAs(User::factory()->branchAdmin($this->alpha)->create())->get('/admin/reports')->getContent());

    expect(substr_count($html, 'data-reply-meter'))->toBe(2)
        ->and(substr_count($html, 'aria-hidden="true" data-reply-meter'))->toBe(2)
        ->and(substr_count($html, 'aria-hidden="true" data-duty-bar'))->toBe(substr_count($html, 'data-duty-bar'))
        ->and($html)->toContain('style="--fill: 50%"')
        ->and($html)->toContain('50% replied');
});

it('offers both downloads in the main Download menu too', function () {
    $this->actingAs(User::factory()->branchAdmin($this->alpha)->create());

    Livewire::test(Reports::class)->callAction('membersCsv')->assertFileDownloaded();
    Livewire::test(Reports::class)->callAction('dutyTypesCsv')->assertFileDownloaded();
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
        ->and(Str::betweenFirst($html, 'wire:model.live="branchId"', '>'))->toContain('rp-pill');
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
