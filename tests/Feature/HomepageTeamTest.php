<?php

// The homepage Team section shows itself (brain/Features/team-and-photo-fix.md, Part A): featured and published, nothing else.

use App\Filament\Resources\TeamMembers\Pages\EditTeamMember;
use App\Filament\Resources\TeamMembers\Pages\ListTeamMembers;
use App\Models\TeamMember;
use App\Models\User;
use App\Support\HomepageTeam;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(fn () => $this->withoutVite());

/** How many links to the section a public page has (menu on the homepage, menu and footer elsewhere). */
function teamLinks(string $route): int
{
    return substr_count(test()->get(route($route))->assertOk()->getContent(), 'href="'.route('home').'#team"');
}

it('hides the section and every link to it when nobody is featured and published', function (array $person) {
    if ($person) {
        TeamMember::factory()->create(['name' => 'Waiting Person'] + $person);
    }

    $this->get('/')->assertOk()
        ->assertDontSee('id="team"', false)
        ->assertDontSee('Waiting Person')
        ->assertDontSee('TODO: team member');

    expect(teamLinks('home'))->toBe(0)
        ->and(teamLinks('join.create'))->toBe(0)
        ->and(app(HomepageTeam::class)->isVisible())->toBeFalse();
})->with([
    'no people' => [[]],
    'featured, not published' => [['is_featured' => true, 'is_published' => false]],
    'published, not featured' => [['is_featured' => false, 'is_published' => true]],
]);

it('shows the section and its links when one person is featured and published', function () {
    TeamMember::factory()->create(['name' => 'Shown Person', 'is_featured' => true, 'is_published' => true]);

    $this->get('/')->assertOk()
        ->assertSee('id="team"', false)
        ->assertSee('Shown Person')
        ->assertDontSee('TODO: team member');

    expect(teamLinks('home'))->toBeGreaterThan(0)
        ->and(teamLinks('join.create'))->toBeGreaterThan(1); // navbar and footer
});

it('lists featured and published people only, full-time first', function () {
    TeamMember::factory()->create(['name' => 'Part Timer', 'is_featured' => true, 'is_full_time' => false, 'sort_order' => 1]);
    TeamMember::factory()->create(['name' => 'Full Timer', 'is_featured' => true, 'is_full_time' => true, 'sort_order' => 2]);
    TeamMember::factory()->create(['name' => 'Not Featured', 'is_featured' => false]);
    TeamMember::factory()->create(['name' => 'Not Published', 'is_featured' => true, 'is_published' => false]);

    expect(app(HomepageTeam::class)->members()->pluck('name')->all())->toBe(['Full Timer', 'Part Timer']);
});

it('keeps the chapter numbers without gaps with and without the section', function () {
    $this->get('/')->assertOk()->assertSee('07 &middot; Why we do it', false);

    TeamMember::factory()->create(['is_featured' => true]);

    $this->get('/')->assertOk()->assertSee('07 &middot; The team', false)->assertSee('08 &middot; Why we do it', false);
});

it('shows initials when a person has no photo', function () {
    TeamMember::factory()->create(['name' => 'Juan Cruz', 'is_featured' => true, 'photo_path' => null]);

    $this->get('/')->assertOk()->assertSee('<span aria-hidden="true">JC</span>', false);
});

it('reads the team once per page, shared by the section, menu and footer', function (string $route) {
    TeamMember::factory()->create(['is_featured' => true]);
    $queries = 0;
    DB::listen(function ($query) use (&$queries) {
        $queries += str_contains($query->sql, 'team_members') ? 1 : 0;
    });

    $this->get(route($route))->assertOk();

    expect($queries)->toBe(1);
})->with(['home', 'join.create']);

it('tells admins where each person stands, in the list and on the edit page', function (bool $featured, bool $published, string $status) {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->superAdmin()->create());
    $member = TeamMember::factory()->create(['is_featured' => $featured, 'is_published' => $published]);

    Livewire::test(ListTeamMembers::class)->assertTableColumnStateSet('publish_status', $status, $member);
    Livewire::test(EditTeamMember::class, ['record' => $member->id])->assertSee($status);
})->with([
    'featured and published' => [true, true, 'On the homepage'],
    'featured, not published' => [true, false, 'Waiting for super-admin'],
    'published, not featured' => [false, true, 'Not featured'],
    'neither' => [false, false, 'Not featured'],
]);
