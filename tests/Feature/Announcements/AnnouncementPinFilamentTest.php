<?php

use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\Announcements\Pages\CreateAnnouncement;
use App\Filament\Resources\Announcements\Pages\EditAnnouncement;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->trece = Branch::factory()->create();
    $this->silang = Branch::factory()->create();
});

function pinForm(array $overrides = []): array
{
    return array_merge([
        'title' => 'Pinned notice',
        'body' => 'Please read this.',
        'when' => 'now',
    ], $overrides);
}

it('pins on create and replaces the previous pin in the same branch', function () {
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(pinForm(['title' => 'First', 'is_pinned' => true]))
        ->call('create')->assertHasNoFormErrors();
    $first = Announcement::where('title', 'First')->firstOrFail();
    expect($first->is_pinned)->toBeTrue()->and($first->pinned_at)->not->toBeNull();

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(pinForm(['title' => 'Second', 'is_pinned' => true]))
        ->call('create')->assertHasNoFormErrors();

    expect($first->fresh()->is_pinned)->toBeFalse()
        ->and($first->fresh()->pinned_at)->toBeNull()
        ->and(Announcement::where('title', 'Second')->firstOrFail()->is_pinned)->toBeTrue();
});

it('does not pin when the toggle is off', function () {
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(pinForm(['is_pinned' => false]))
        ->call('create')->assertHasNoFormErrors();

    expect(Announcement::firstOrFail()->is_pinned)->toBeFalse();
});

it('unpins when the toggle is switched off on edit, and keeps pinned_at on unrelated edits', function () {
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());
    $post = Announcement::factory()->pinned()->create(['branch_id' => $this->trece->id]);
    $post->forceFill(['pinned_at' => now()->subDays(3)])->save();
    $stamp = $post->fresh()->pinned_at;

    Livewire::test(EditAnnouncement::class, ['record' => $post->getRouteKey()])
        ->fillForm(['title' => 'Renamed'])
        ->call('save')->assertHasNoFormErrors();
    expect($post->fresh()->is_pinned)->toBeTrue()
        ->and($post->fresh()->pinned_at->equalTo($stamp))->toBeTrue();

    Livewire::test(EditAnnouncement::class, ['record' => $post->getRouteKey()])
        ->fillForm(['is_pinned' => false])
        ->call('save')->assertHasNoFormErrors();
    expect($post->fresh()->is_pinned)->toBeFalse()->and($post->fresh()->pinned_at)->toBeNull();
});

it('lets a super-admin pin an all-branches post without touching a branch pin', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $branchPin = Announcement::factory()->pinned()->create(['branch_id' => $this->trece->id]);

    Livewire::test(CreateAnnouncement::class)
        ->fillForm(pinForm(['title' => 'For everyone', 'branch_id' => null, 'is_pinned' => true]))
        ->call('create')->assertHasNoFormErrors();

    expect(Announcement::where('title', 'For everyone')->firstOrFail()->is_pinned)->toBeTrue()
        ->and($branchPin->fresh()->is_pinned)->toBeTrue();
});

it('blocks a branch-admin from another branch edit page', function () {
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());
    $other = Announcement::factory()->create(['branch_id' => $this->silang->id]);

    $this->get(AnnouncementResource::getUrl('edit', ['record' => $other]))->assertNotFound();
});

it('keeps members out of the announcements admin', function () {
    $this->actingAs(User::factory()->member($this->trece)->create());

    $this->get('/admin/announcements')->assertRedirect(route('dashboard'));
});

it('shows own-branch and all-branches pins on the admin overview, not another branch', function () {
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());
    Announcement::factory()->pinned()->create(['branch_id' => $this->trece->id, 'title' => 'Own pin here']);
    Announcement::factory()->pinned()->allBranches()->create(['title' => 'Everyone pin here']);
    Announcement::factory()->pinned()->create(['branch_id' => $this->silang->id, 'title' => 'Other pin here']);

    $this->get(route('dashboard'))->assertOk()
        ->assertSee('Own pin here')->assertSee('Everyone pin here')
        ->assertDontSee('Other pin here');
});

it('hides the Pinned card when nothing is pinned', function () {
    $this->actingAs(User::factory()->branchAdmin($this->trece)->create());
    Announcement::factory()->create(['branch_id' => $this->trece->id]);

    $this->get(route('dashboard'))->assertOk()->assertDontSee('id="pinned-heading"', false);
});

it('still renders the member dashboard', function () {
    $this->actingAs(User::factory()->member($this->trece)->create());
    Announcement::factory()->pinned()->create(['branch_id' => $this->trece->id]);

    $this->get(route('dashboard'))->assertOk();
});
