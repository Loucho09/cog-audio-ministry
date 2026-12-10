<?php

use App\Filament\Resources\Branches\Pages\ListBranches;
use App\Filament\Resources\GalleryImages\Pages\ListGalleryImages;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Filament\Resources\Services\ServiceResource;
use App\Filament\Resources\TeamMembers\Pages\ListTeamMembers;
use App\Models\Branch;
use App\Models\GalleryImage;
use App\Models\Service;
use App\Models\TeamMember;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

// Admin restyle v2 S6: Branches, Services, Gallery and Team lists.

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->branchA = Branch::factory()->create();
    $this->branchB = Branch::factory()->create();
    $this->admin = User::factory()->branchAdmin($this->branchA)->create();
    $this->super = User::factory()->superAdmin()->create();
});

it('gives a super-admin one Edit per branch, Delete in the menu, mono counts and one New branch button', function () {
    $main = Branch::factory()->create(['is_main' => true]);
    $this->actingAs($this->super);

    Livewire::test(ListBranches::class)
        ->assertTableActionVisible('edit', $this->branchA)
        ->assertTableActionVisible('delete', $this->branchA)
        ->assertTableActionHidden('delete', $main)
        ->assertTableColumnStateSet('main_badge', 'Main', $main)
        ->assertActionVisible('create')
        ->assertSee('New branch')
        ->assertSee('cog-mono', false);
});

it('still blocks deleting a branch that has services from the row menu', function () {
    Service::factory()->create(['branch_id' => $this->branchA->id]);
    $this->actingAs($this->super);

    Livewire::test(ListBranches::class)->callTableAction('delete', $this->branchA);

    expect(Branch::find($this->branchA->id))->not->toBeNull();
});

it('shows a branch admin only their own branch, read only', function () {
    $this->actingAs($this->admin);

    Livewire::test(ListBranches::class)
        ->assertCanSeeTableRecords([$this->branchA])
        ->assertCanNotSeeTableRecords([$this->branchB])
        ->assertTableActionHidden('edit', $this->branchA)
        ->assertTableActionHidden('delete', $this->branchA)
        ->assertActionHidden('create');
});

it('keeps members and visitors out of the branches list', function () {
    $this->get('/admin/branches')->assertRedirect('/login');

    $this->actingAs(User::factory()->member($this->branchA)->create())
        ->get('/admin/branches')->assertRedirect(route('dashboard'));
});

it('shows services with a short mono time, a pill and one Edit button', function () {
    $mine = Service::factory()->create([
        'branch_id' => $this->branchA->id, 'day_of_week' => 2, 'start_time' => '19:00', 'is_active' => true,
        'starts_on' => null, 'ends_on' => null,
    ]);
    $theirs = Service::factory()->create(['branch_id' => $this->branchB->id]);
    $this->actingAs($this->admin);

    expect(ServiceResource::shortScheduleLabel($mine))->toBe('Tue 7:00 PM')
        ->and(ServiceResource::statusLook('Active')->color())->toBe('primary')
        ->and(ServiceResource::statusLook('Ended')->color())->toBe('gray');

    Livewire::test(ListServices::class)
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$theirs])
        ->assertTableActionVisible('edit', $mine)
        ->assertTableActionVisible('delete', $mine)
        ->assertTableColumnHidden('branch.name')
        ->assertSee('Tue 7:00 PM')
        ->assertSee('New service')
        ->assertSee('cog-mono', false);
});

it('shows the branch column on services to the super-admin only', function () {
    $this->actingAs($this->super);

    Livewire::test(ListServices::class)->assertTableColumnVisible('branch.name');
});

it('shows a friendly empty services state', function () {
    $this->actingAs($this->admin);

    Livewire::test(ListServices::class)
        ->assertSee('No services yet')
        ->assertSee('Add a service');
});

it('shows gallery rows with a bordered thumbnail and lets a branch admin delete only their own photos', function () {
    $mine = GalleryImage::factory()->create(['branch_id' => $this->branchA->id]);
    $global = GalleryImage::factory()->create(['branch_id' => null]);
    $theirs = GalleryImage::factory()->create(['branch_id' => $this->branchB->id]);
    $this->actingAs($this->admin);

    Livewire::test(ListGalleryImages::class)
        ->assertCanSeeTableRecords([$mine, $global])
        ->assertCanNotSeeTableRecords([$theirs])
        ->assertTableActionVisible('edit', $mine)
        ->assertTableActionVisible('delete', $mine)
        ->assertTableActionHidden('delete', $global)
        ->assertTableActionHidden('edit', $global)
        ->assertTableActionVisible('viewPhoto', $global)
        ->assertTableActionHidden('viewPhoto', $mine)
        ->assertSee('Gallery')
        ->assertSee('cog-thumb', false)
        ->assertSee('Add photo');
});

it('shows a friendly empty gallery state', function () {
    $this->actingAs($this->admin);

    Livewire::test(ListGalleryImages::class)
        ->assertSee('No photos yet')
        ->assertSee('Add photo');
});

it('shows team members with Featured and Full-time pills and one Edit button', function () {
    $person = TeamMember::factory()->create([
        'branch_id' => $this->branchA->id, 'is_featured' => true, 'is_full_time' => true,
    ]);
    $other = TeamMember::factory()->create(['branch_id' => $this->branchB->id]);
    $this->actingAs($this->admin);

    Livewire::test(ListTeamMembers::class)
        ->assertCanSeeTableRecords([$person])
        ->assertCanNotSeeTableRecords([$other])
        ->assertTableColumnStateSet('highlights', ['Featured', 'Full-time'], $person)
        ->assertTableActionVisible('edit', $person)
        ->assertTableActionVisible('delete', $person)
        ->assertTableActionHidden('locked', $person)
        ->assertSee('Add team member');
});

it('gives shared team members a greyed Edit for a branch admin', function () {
    $shared = TeamMember::factory()->create(['branch_id' => null]);
    $this->actingAs($this->admin);

    Livewire::test(ListTeamMembers::class)
        ->assertTableActionHidden('edit', $shared)
        ->assertTableActionVisible('locked', $shared)
        ->assertTableActionDisabled('locked', $shared)
        ->assertTableActionHidden('delete', $shared);
});

it('shows a friendly empty team state', function () {
    $this->actingAs($this->admin);

    Livewire::test(ListTeamMembers::class)
        ->assertSee('No team members yet')
        ->assertSee('Add team member');
});

it('keeps members and visitors out of the services, gallery and team lists', function () {
    $urls = ['/admin/services', '/admin/gallery-images', '/admin/team-members'];
    foreach ($urls as $url) {
        $this->get($url)->assertRedirect('/login');
    }

    $this->actingAs(User::factory()->member($this->branchA)->create());
    foreach ($urls as $url) {
        $this->get($url)->assertRedirect(route('dashboard'));
    }
});

// Review fixes (admin restyle v2).

it('hides the row Delete on shared gallery photos and team members for a branch admin', function () {
    $photo = GalleryImage::factory()->create(['branch_id' => null]);
    $person = TeamMember::factory()->create(['branch_id' => null]);
    $this->actingAs($this->admin);

    Livewire::test(ListGalleryImages::class)->assertTableActionHidden('delete', $photo);
    Livewire::test(ListTeamMembers::class)->assertTableActionHidden('delete', $person);
});

it('deletes one own-branch gallery photo from the row', function () {
    $mine = GalleryImage::factory()->create(['branch_id' => $this->branchA->id]);
    $this->actingAs($this->admin);

    Livewire::test(ListGalleryImages::class)->callTableAction('delete', $mine);

    expect(GalleryImage::find($mine->id))->toBeNull();
});

it('does not let a branch admin delete a branch from the row menu', function () {
    $this->actingAs($this->admin);

    Livewire::test(ListBranches::class)
        ->assertTableActionHidden('delete', $this->branchA);

    expect($this->admin->can('delete', $this->branchA))->toBeFalse()
        ->and(Branch::find($this->branchA->id))->not->toBeNull();
});

it('hides the row Delete on the main branch', function () {
    $main = Branch::factory()->create(['is_main' => true]);
    $this->actingAs($this->super);

    Livewire::test(ListBranches::class)->assertTableActionHidden('delete', $main);

    expect(Branch::find($main->id))->not->toBeNull();
});
