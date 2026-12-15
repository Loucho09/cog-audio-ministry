<?php

use App\Actions\ApproveJoinApplication;
use App\Enums\DutyStatus;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\Event;
use App\Models\JoinApplication;
use App\Models\User;
use App\Support\VolunteerPath;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();
    $this->branch = Branch::factory()->create();
});

function pathMember(Branch $branch): User
{
    $user = User::factory()->member($branch)->create();
    $user->forceFill(['path_started_at' => now()])->save();

    return $user->fresh();
}

it('starts the path when an application is approved', function () {
    $this->seed(RoleSeeder::class);
    $application = JoinApplication::factory()->create(['branch_id' => $this->branch->id]);

    $user = app(ApproveJoinApplication::class)->handle($application, User::factory()->superAdmin()->create());

    expect($user->fresh()->path_started_at)->not->toBeNull()
        ->and(VolunteerPath::doneCount($user->fresh()))->toBe(0);
});

it('leaves members from before the path alone', function () {
    $member = User::factory()->member($this->branch)->create();

    expect(VolunteerPath::steps($member))->toBeNull();
    $this->actingAs($member)->get(route('dashboard'))->assertOk()->assertDontSee('data-volunteer-path', false);
});

it('ticks the first duty once an accepted duty has ended', function () {
    $member = pathMember($this->branch);
    $future = Event::factory()->create(['branch_id' => $this->branch->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHours(2)]);
    DutyAssignment::factory()->create(['event_id' => $future->id, 'user_id' => $member->id, 'status' => DutyStatus::Accepted]);

    expect(VolunteerPath::steps($member)['first_duty'])->toBeNull();

    $past = Event::factory()->create(['branch_id' => $this->branch->id, 'starts_at' => now()->subDays(2), 'ends_at' => now()->subDays(2)->addHours(2)]);
    DutyAssignment::factory()->create(['event_id' => $past->id, 'user_id' => $member->id, 'status' => DutyStatus::Accepted]);

    expect(VolunteerPath::steps($member)['first_duty'])->not->toBeNull()
        ->and(VolunteerPath::doneCount($member))->toBe(1);
});

it('shows the steps on the member home until all three are done', function () {
    $member = pathMember($this->branch);

    $this->actingAs($member)->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-volunteer-path', false)
        ->assertSee('Welcome talk')
        ->assertSee('0 of 3 done');

    $member->forceFill(['welcomed_at' => now(), 'shadowed_at' => now()])->save();
    $past = Event::factory()->create(['branch_id' => $this->branch->id, 'starts_at' => now()->subDays(2), 'ends_at' => now()->subDays(2)->addHours(2)]);
    DutyAssignment::factory()->create(['event_id' => $past->id, 'user_id' => $member->id, 'status' => DutyStatus::Accepted]);

    $this->actingAs($member->fresh())->get(route('dashboard'))->assertOk()->assertDontSee('data-volunteer-path', false);
});

it('lets a branch admin tick the welcome talk and find new volunteers', function () {
    Filament::setCurrentPanel('admin');
    $member = pathMember($this->branch);
    $settled = User::factory()->member($this->branch)->create();
    $this->actingAs(User::factory()->branchAdmin($this->branch)->create());

    Livewire::test(ListUsers::class)
        ->filterTable('new_volunteers', true)
        ->assertCanSeeTableRecords([$member])
        ->assertCanNotSeeTableRecords([$settled])
        ->callTableAction('pathStepWelcome', $member)
        ->assertNotified('Step marked as done');

    expect($member->fresh()->welcomed_at)->not->toBeNull();
});

it('does not let a branch admin tick a step for another branch', function () {
    Filament::setCurrentPanel('admin');
    $member = pathMember(Branch::factory()->create());
    $this->actingAs(User::factory()->branchAdmin($this->branch)->create());

    expect(fn () => Livewire::test(ListUsers::class)->callTableAction('pathStepWelcome', $member))->toThrow(Exception::class);
    expect($member->fresh()->welcomed_at)->toBeNull();
});
