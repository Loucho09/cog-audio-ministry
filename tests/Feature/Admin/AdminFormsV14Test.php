<?php

use App\Filament\Resources\Equipment\EquipmentItemResource;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\JoinApplications\JoinApplicationResource;
use App\Models\Branch;
use App\Models\Event;
use App\Models\JoinApplication;
use App\Models\User;

// V14 create / edit / view pages (S6d): restyled by the admin skin only (no published Filament views, no resource PHP):
// 16px fields on phones, LIVE-red validation, dashed upload zone, repeater tiles, console labels on read-only details, one card
// for the read-only event form, a sticky Save band on phones. Branch scoping and access stay exactly as before.

beforeEach(function () {
    $this->css = file_get_contents(resource_path('css/filament/admin-skin.css'));
    $this->alpha = Branch::factory()->create(['name' => 'Alpha']);
    $this->bravo = Branch::factory()->create(['name' => 'Bravo']);
});

function s6dEvent(Branch $branch): Event
{
    return Event::factory()->create([
        'branch_id' => $branch->id,
        'starts_at' => now()->addDays(3),
        'ends_at' => now()->addDays(3)->addHours(2),
    ]);
}

it('styles forms through the skin with tokens only: phone 16px, errors, upload, repeater, details, view card', function () {
    $s6d = file_get_contents(resource_path('css/filament/admin-forms.css'));
    $phone = str($s6d)->after('/* Phone: 16px text')->before('/* Fieldsets')->toString();

    expect($phone)->toContain('.fi-main .fi-input-wrp .fi-input')
        ->toContain('.fi-main input.fi-input[type=\'datetime-local\']')
        ->toContain('font-size: 1rem')
        ->and($s6d)->toContain('.fi-fo-field .fi-fo-field-wrp-error-message')
        ->toContain('.fi-input-wrp.fi-invalid')
        ->toContain('--tw-ring-color: rgb(var(--color-live))')
        ->toContain('.fi-fo-file-upload .filepond--root')
        ->toContain('dashed rgb(var(--color-control))')
        ->toContain('.fi-fo-repeater-item-header .fi-icon-btn.fi-color-danger')
        ->toContain('.fi-main .fi-in-entry-label')
        ->toContain('.fi-resource-view-record-page .fi-page-content')
        ->toContain('.fi-toggle.fi-toggle-on.fi-color-primary')
        ->not->toContain('gradient(')
        ->and(preg_match('/#[0-9a-fA-F]{3,8}\b/', $s6d.$this->css))->toBe(0);
});

it('keeps a long card description inside its column beside the summary card', function () {
    $forms = file_get_contents(resource_path('css/filament/admin-forms.css'));

    expect($forms)->toMatch('/display: grid;\s+grid-template-columns: minmax\(0, 1fr\);/');
});

it('keeps the Save band sticky on phones only, as the card footer or a page-wide band', function () {
    $forms = file_get_contents(resource_path('css/filament/admin-forms.css'));
    $sticky = str($forms)->after('Phone (below 640px): the buttons stay in view')->before('/* Delete in the edit header')->toString();

    expect($sticky)->toContain('@media (max-width: 639px)')
        ->toContain('position: sticky')
        ->toContain('border-radius: 0 0 var(--cog-radius) var(--cog-radius)')
        ->toContain('.fi-sc-form:has(.fi-sc-section .fi-section:not(.fi-section-not-contained)) > .fi-grid:last-child:has(.fi-sc-actions)')
        ->toContain('background-color: rgb(var(--color-background))')
        ->and($forms)->not->toContain('@media (max-width: 767px) {'."\n".'    .fi-main .fi-sc-form > .fi-grid:last-child');
});

it('sends an own-branch event edit link to that week on the board (events are edited there now)', function () {
    $event = s6dEvent($this->alpha);

    $this->actingAs(User::factory()->branchAdmin($this->alpha)->create())
        ->get(EventResource::getUrl('edit', ['record' => $event]))
        ->assertRedirect(EventResource::boardUrl($event));
});

it('never opens another branch event or join application for a branch admin', function () {
    $event = s6dEvent($this->bravo);
    $application = JoinApplication::factory()->pending()->create(['branch_id' => $this->bravo->id]);
    $this->actingAs(User::factory()->branchAdmin($this->alpha)->create());

    $this->get(EventResource::getUrl('edit', ['record' => $event]))->assertNotFound();
    $this->get(EventResource::getUrl('view', ['record' => $event]))->assertNotFound();
    $this->get(JoinApplicationResource::getUrl('view', ['record' => $application]))->assertNotFound();
});

it('lets the super admin open any branch edit page and the join application details', function () {
    $event = s6dEvent($this->bravo);
    $application = JoinApplication::factory()->pending()->create(['branch_id' => $this->bravo->id, 'full_name' => 'Ben Bravo']);
    $this->actingAs(User::factory()->superAdmin()->create());

    $this->get(EventResource::getUrl('edit', ['record' => $event]))->assertRedirect(EventResource::boardUrl($event));
    $this->get(JoinApplicationResource::getUrl('view', ['record' => $application]))
        ->assertOk()
        ->assertSee('fi-in-entry', false)
        ->assertSee('Ben Bravo');
    $this->get(EquipmentItemResource::getUrl('create'))->assertOk()->assertSee('fi-sc-form', false);
});

it('keeps create and edit pages closed to members and visitors', function () {
    $event = s6dEvent($this->alpha);
    $paths = [EventResource::getUrl('edit', ['record' => $event]), EquipmentItemResource::getUrl('create')];

    $this->actingAs(User::factory()->member($this->alpha)->create());
    foreach ($paths as $path) {
        $this->get($path)->assertRedirect(route('dashboard'));
    }

    auth()->logout();
    foreach ($paths as $path) {
        $this->get($path)->assertRedirect('/login');
    }
});
