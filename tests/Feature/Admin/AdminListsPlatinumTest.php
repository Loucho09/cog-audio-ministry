<?php

use App\Enums\DutyStatus;
use App\Enums\SwapStatus;
use App\Filament\Pages\Reports;
use App\Filament\Resources\Announcements\Pages\ListAnnouncements;
use App\Filament\Resources\Branches\Pages\ListBranches;
use App\Filament\Resources\DutyRoles\Pages\ListDutyRoles;
use App\Filament\Resources\DutySwaps\Pages\ListDutySwaps;
use App\Filament\Resources\Equipment\Pages\ListEquipment;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Filament\Resources\GalleryImages\Pages\ListGalleryImages;
use App\Filament\Resources\JoinApplications\Pages\ListJoinApplications;
use App\Filament\Resources\Services\Pages\ListServices;
use App\Filament\Resources\Skills\Pages\ListSkills;
use App\Filament\Resources\TeamMembers\Pages\CreateTeamMember;
use App\Filament\Resources\TeamMembers\Pages\ListTeamMembers;
use App\Filament\Resources\TrainingRecords\Pages\ListTrainingRecords;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\DutySwap;
use App\Models\EquipmentItem;
use App\Models\Event;
use App\Models\GalleryImage;
use App\Models\JoinApplication;
use App\Models\Service;
use App\Models\Skill;
use App\Models\TeamMember;
use App\Models\TrainingRecord;
use App\Models\User;
use App\Support\Initials;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

// Accounts Platinum S5: every admin list keeps its row button and menu, shares one empty look, escapes names in the ring / name / photo
// columns, and shows a branch admin only their own branch.

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->mine = Branch::factory()->create(['name' => 'Alpha']);
    $this->other = Branch::factory()->create(['name' => 'Bravo']);
    $this->branchAdmin = User::factory()->branchAdmin($this->mine)->create();
    $this->super = User::factory()->superAdmin()->create();
});

function listRecord(string $kind, Branch $branch): Model
{
    $person = fn () => User::factory()->member($branch)->create();

    return match ($kind) {
        'announcements' => Announcement::factory()->create(['branch_id' => $branch->id]),
        'branches' => $branch,
        'duty roles' => DutyRole::factory()->create(['branch_id' => $branch->id]),
        'covers' => DutySwap::create([
            'branch_id' => $branch->id,
            'duty_assignment_id' => DutyAssignment::factory()->create([
                'event_id' => Event::factory()->create(['branch_id' => $branch->id]),
                'user_id' => ($offerer = $person())->id,
                'status' => DutyStatus::SwapRequested,
            ])->id,
            'offered_by' => $offerer->id,
            'claimed_by' => $person()->id,
            'status' => SwapStatus::Claimed,
            'claimed_at' => now(),
        ]),
        'gear' => EquipmentItem::factory()->create(['branch_id' => $branch->id]),
        'events' => Event::factory()->create(['branch_id' => $branch->id]),
        'gallery' => GalleryImage::factory()->create(['branch_id' => $branch->id, 'title' => 'Stage']),
        'applications' => JoinApplication::factory()->pending()->create(['branch_id' => $branch->id]),
        'services' => Service::factory()->create(['branch_id' => $branch->id, 'day_of_week' => Service::query()->count()]),
        'skills' => Skill::factory()->create(),
        'team' => TeamMember::factory()->create(['branch_id' => $branch->id]),
        'training' => TrainingRecord::factory()->create(['user_id' => $person()->id]),
        'members' => $person(),
    };
}

// page, record kind, row button, actions in the "..." menu
dataset('lists', [
    'announcements' => [ListAnnouncements::class, 'announcements', 'edit', ['delete']],
    'duty roles' => [ListDutyRoles::class, 'duty roles', 'edit', []],
    'covers' => [ListDutySwaps::class, 'covers', 'approve', ['reject']],
    'gear' => [ListEquipment::class, 'gear', 'edit', ['qrLabel']],
    'events' => [ListEvents::class, 'events', 'edit', ['delete']],
    'gallery' => [ListGalleryImages::class, 'gallery', 'edit', ['delete']],
    'applications' => [ListJoinApplications::class, 'applications', 'view', ['approve', 'reject']],
    'services' => [ListServices::class, 'services', 'edit', ['delete']],
    'team' => [ListTeamMembers::class, 'team', 'edit', ['delete']],
    'training' => [ListTrainingRecords::class, 'training', 'edit', []],
    'members' => [ListUsers::class, 'members', 'edit', ['setTemporaryPassword', 'resendSetPassword']],
]);

it('shows every list with its row button and menu actions', function (string $page, string $kind, string $button, array $menu, string $role) {
    $record = listRecord($kind, $this->mine);
    $this->actingAs($role === 'super-admin' ? $this->super : $this->branchAdmin);

    $list = Livewire::test($page)->assertOk()->assertCanSeeTableRecords([$record])->assertTableActionVisible($button, $record);
    foreach ($menu as $action) {
        // Only a super-admin may resend the set-password email.
        $action === 'resendSetPassword' && $role === 'branch-admin'
            ? $list->assertTableActionHidden($action, $record)
            : $list->assertTableActionVisible($action, $record);
    }
})->with('lists')->with(['super-admin', 'branch-admin']);

it('keeps branches and skills complete for a super-admin', function () {
    $this->actingAs($this->super);
    $skill = Skill::factory()->create();

    Livewire::test(ListBranches::class)->assertTableActionVisible('edit', $this->mine)->assertTableActionVisible('delete', $this->mine);
    Livewire::test(ListSkills::class)->assertTableActionVisible('edit', $skill);
});

it('never shows a branch admin the rows of another branch', function (string $page, string $kind) {
    $mine = listRecord($kind, $this->mine);
    $theirs = listRecord($kind, $this->other);
    $this->actingAs($this->branchAdmin);

    Livewire::test($page)->assertCanSeeTableRecords([$mine])->assertCanNotSeeTableRecords([$theirs]);
})->with('lists');

it('keeps the rows of another branch out of Reports', function () {
    foreach ([[$this->mine, 'Ana Alpha'], [$this->other, 'Ben Bravo']] as [$branch, $name]) {
        DutyAssignment::factory()->create([
            'event_id' => Event::factory()->create(['branch_id' => $branch->id, 'starts_at' => now(), 'ends_at' => now()->addHour()]),
            'user_id' => User::factory()->member($branch)->create(['name' => $name])->id,
        ]);
    }
    $this->actingAs($this->branchAdmin);

    Livewire::test(Reports::class)->assertSee('Ana Alpha')->assertDontSee('Ben Bravo');
});

it('has one look for an empty list, with a title and one sentence', function (string $page) {
    $this->actingAs($this->super);

    Livewire::test($page)
        ->assertSee('fi-ta-empty-state-heading', false)
        ->assertSee('fi-ta-empty-state-description', false)
        ->assertDontSee(__('terms.lists.no_match'));
})->with([
    ListAnnouncements::class, ListDutyRoles::class, ListDutySwaps::class, ListEquipment::class, ListEvents::class, ListGalleryImages::class,
    ListJoinApplications::class, ListServices::class, ListSkills::class, ListTeamMembers::class, ListTrainingRecords::class,
]);

it('says that nothing matches when a search finds no rows', function (string $page, string $kind) {
    listRecord($kind, $this->mine);
    $this->actingAs($this->super);
    if ($kind === 'covers') {
        expect(Livewire::test($page)->instance()->getTable()->isSearchable())->toBeFalse(); // this list has no search field

        return;
    }

    Livewire::test($page)->searchTable('zzqqxx')->assertSee(__('terms.lists.no_match'))->assertSee(__('terms.lists.no_match_body'));
})->with('lists');

it('escapes names in the name and photo columns', function () {
    $evil = '<img src=x onerror=alert(1)>';
    User::factory()->member($this->mine)->create(['name' => $evil]);
    TeamMember::factory()->create(['branch_id' => $this->mine->id, 'name' => $evil, 'role_title' => $evil]);
    GalleryImage::factory()->create(['branch_id' => $this->mine->id, 'title' => $evil, 'alt_text' => $evil]);
    EquipmentItem::factory()->create(['branch_id' => $this->mine->id, 'name' => $evil, 'category' => $evil]);
    JoinApplication::factory()->pending()->create(['branch_id' => $this->mine->id, 'full_name' => $evil]);
    $this->actingAs($this->branchAdmin);

    foreach ([ListUsers::class, ListTeamMembers::class, ListGalleryImages::class, ListEquipment::class, ListJoinApplications::class] as $page) {
        Livewire::test($page)->assertSee($evil)->assertDontSee($evil, false);
    }
});

it('shows a ring with initials when a team member has no photo, and keeps it behind a photo that fails to load', function () {
    TeamMember::factory()->create(['branch_id' => $this->mine->id, 'name' => 'Ana Reyes', 'photo_path' => null]);
    $this->actingAs($this->super);

    $html = Livewire::test(ListTeamMembers::class)->html();
    expect($html)->toContain('cog-photo')->toContain('>AR</span>')->not->toContain('cog-thumb');

    TeamMember::query()->update(['photo_path' => 'team/gone.jpg']);
    $html = Livewire::test(ListTeamMembers::class)->html();
    expect($html)->toContain('>AR</span>')->toContain('cog-thumb')->toContain('x-on:error="$el.remove()"');
});

it('opens the create team member form, which has no record yet', function () {
    $this->actingAs($this->super);

    Livewire::test(CreateTeamMember::class)->assertOk();
});

it('makes initials from the first and last word', function (?string $name, string $initials) {
    expect(Initials::of($name))->toBe($initials);
})->with([['Ana Maria Reyes', 'AR'], ['ana', 'A'], ['Ñino Cruz', 'ÑC'], ['Ana Cruz (Guest)', 'AC'], [null, '']]);

it('does not run more queries for more rows', function (string $page, string $kind) {
    $this->actingAs($this->super);
    $count = function () use ($page) {
        DB::flushQueryLog();
        DB::enableQueryLog();
        Livewire::test($page);

        return count(DB::getQueryLog());
    };

    listRecord($kind, $this->mine);
    $count(); // first load fills the caches (roles, settings)
    $few = $count();
    foreach (range(1, 4) as $i) {
        listRecord($kind, $i % 2 ? $this->mine : $this->other);
    }

    expect($count())->toBeLessThanOrEqual($few + 1);
})->with([
    'announcements' => [ListAnnouncements::class, 'announcements'], 'duty roles' => [ListDutyRoles::class, 'duty roles'],
    'events' => [ListEvents::class, 'events'], 'gallery' => [ListGalleryImages::class, 'gallery'], 'gear' => [ListEquipment::class, 'gear'],
    'services' => [ListServices::class, 'services'], 'team' => [ListTeamMembers::class, 'team'], 'training' => [ListTrainingRecords::class, 'training'],
    'members' => [ListUsers::class, 'members'],
]);
