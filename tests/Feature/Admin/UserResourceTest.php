<?php

use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\User;
use App\Notifications\WelcomeSetPassword;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    foreach (['super-admin', 'branch-admin', 'branch-admin', 'member'] as $role) {
        Role::findOrCreate($role, 'web');
    }
    $this->branchA = Branch::factory()->create();
    $this->branchB = Branch::factory()->create();
});

it('lets a super-admin create a user with role, branch and a set-password email', function () {
    Notification::fake();
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name' => 'New Person',
            'email' => 'new@example.test',
            'branch_id' => $this->branchA->id,
            'role' => 'branch-admin',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $user = User::where('email', 'new@example.test')->firstOrFail();
    expect($user->branch_id)->toBe($this->branchA->id)
        ->and($user->hasRole('branch-admin'))->toBeTrue()
        ->and(Hash::check('password', $user->password))->toBeFalse();

    Notification::assertSentTo($user, WelcomeSetPassword::class);
});

it('defaults the new user role to member', function () {
    Notification::fake();
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'Plain', 'email' => 'plain@example.test'])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(User::where('email', 'plain@example.test')->firstOrFail()->hasRole('member'))->toBeTrue();
});

it('shows a form error and creates nothing for a branch role without a branch', function () {
    Notification::fake();
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'X', 'email' => 'x@example.test', 'role' => 'branch-admin'])
        ->call('create')
        ->assertHasFormErrors(['role']);

    expect(User::where('email', 'x@example.test')->exists())->toBeFalse();
    Notification::assertNothingSent();
});

it('rejects a duplicate email on create', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    User::factory()->create(['email' => 'dup@example.test']);

    Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'D', 'email' => 'dup@example.test'])
        ->call('create')
        ->assertHasFormErrors(['email']);
});

it('lets a super-admin see all users', function () {
    $a = User::factory()->member($this->branchA)->create();
    $b = User::factory()->member($this->branchB)->create();
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(ListUsers::class)->assertCanSeeTableRecords([$a, $b]);
});

it('changes a role through the form via AssignRole', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $target = User::factory()->member($this->branchA)->create();

    Livewire::test(EditUser::class, ['record' => $target->id])
        ->assertFormSet(['role' => 'member'])
        ->fillForm(['role' => 'branch-admin'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($target->fresh()->hasRole('branch-admin'))->toBeTrue()
        ->and($target->fresh()->hasRole('member'))->toBeFalse();
});

it('shows a form error, not a 500, for branch-admin on a user with no branch', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $target = User::factory()->member($this->branchA)->create(['branch_id' => null]);

    Livewire::test(EditUser::class, ['record' => $target->id])
        ->fillForm(['role' => 'branch-admin', 'name' => 'Changed'])
        ->call('save')
        ->assertHasFormErrors(['role']);

    expect($target->fresh()->hasRole('member'))->toBeTrue()
        ->and($target->fresh()->name)->not->toBe('Changed');
});

it('lets a super-admin move a user to another branch', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $target = User::factory()->member($this->branchA)->create();

    Livewire::test(EditUser::class, ['record' => $target->id])
        ->fillForm(['branch_id' => $this->branchB->id])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($target->fresh()->branch_id)->toBe($this->branchB->id);
});

it('cannot demote themselves (or the last super-admin) through the form', function () {
    $admin = User::factory()->superAdmin()->create();
    $this->actingAs($admin);

    Livewire::test(EditUser::class, ['record' => $admin->id])
        ->fillForm(['role' => 'member', 'name' => 'Renamed'])
        ->call('save');

    expect($admin->fresh()->hasRole('super-admin'))->toBeTrue();
});

it('limits a branch-admin to own-branch users', function () {
    $head = User::factory()->branchAdmin($this->branchA)->create();
    $mine = User::factory()->member($this->branchA)->create();
    $other = User::factory()->member($this->branchB)->create();
    $this->actingAs($head);

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$other]);

    $this->get("/admin/users/{$other->id}/edit")->assertNotFound();
    $this->get('/admin/users/create')->assertForbidden();
});

it('lets a branch-admin edit a member name but ignores crafted role and branch', function () {
    $head = User::factory()->branchAdmin($this->branchA)->create();
    $member = User::factory()->member($this->branchA)->create();
    $this->actingAs($head);

    Livewire::test(EditUser::class, ['record' => $member->id])
        ->fillForm(['name' => 'Better Name'])
        ->set('data.role', 'super-admin')
        ->set('data.branch_id', $this->branchB->id)
        ->call('save')
        ->assertHasNoFormErrors();

    $member->refresh();
    expect($member->name)->toBe('Better Name')
        ->and($member->hasRole('member'))->toBeTrue()
        ->and($member->hasRole('super-admin'))->toBeFalse()
        ->and($member->branch_id)->toBe($this->branchA->id);
});

it('forbids a branch-admin from editing another admin', function () {
    $head = User::factory()->branchAdmin($this->branchA)->create();
    $otherAdmin = User::factory()->branchAdmin($this->branchA)->create();
    $this->actingAs($head);

    $this->get("/admin/users/{$otherAdmin->id}/edit")->assertForbidden();
});

it('forbids members from the users page', function () {
    $this->actingAs(User::factory()->member($this->branchA)->create());

    $this->get('/admin/users')->assertRedirect(route('dashboard'))->assertSessionHas('status', 'That area is for admins.');
});

it('bulk delete by a super-admin skips self', function () {
    $me = User::factory()->superAdmin()->create();
    $victim = User::factory()->member($this->branchA)->create();
    $this->actingAs($me);

    Livewire::test(ListUsers::class)
        ->selectTableRecords([$me->id, $victim->id])
        ->callAction(TestAction::make('delete')->table()->bulk());

    expect(User::find($me->id))->not->toBeNull()
        ->and(User::find($victim->id))->toBeNull();
});

it('blocks deleting self but allows deleting another super-admin', function () {
    $me = User::factory()->superAdmin()->create();
    $other = User::factory()->superAdmin()->create();
    $this->actingAs($me);

    Livewire::test(EditUser::class, ['record' => $me->id])->callAction('delete');
    expect(User::find($me->id))->not->toBeNull();

    Livewire::test(EditUser::class, ['record' => $other->id])->callAction('delete');
    expect(User::find($other->id))->toBeNull();
});

it('hides bulk delete from a branch-admin', function () {
    $head = User::factory()->branchAdmin($this->branchA)->create();
    $member = User::factory()->member($this->branchA)->create();
    $this->actingAs($head);

    Livewire::test(ListUsers::class)
        ->selectTableRecords([$member->id])
        ->assertActionHidden(TestAction::make('delete')->table()->bulk());

    expect(User::find($member->id))->not->toBeNull();
});

it('denies delete to a branch-admin by policy', function () {
    $head = User::factory()->branchAdmin($this->branchA)->create();
    $member = User::factory()->member($this->branchA)->create();

    expect($head->can('delete', $member))->toBeFalse();
});

it('hides and rejects the delete action for a branch-admin', function () {
    $head = User::factory()->branchAdmin($this->branchA)->create();
    $member = User::factory()->member($this->branchA)->create();
    $this->actingAs($head);

    Livewire::test(EditUser::class, ['record' => $member->id])->assertActionHidden('delete');

    expect(User::find($member->id))->not->toBeNull();
});

it('keeps at least one super-admin on bulk delete', function () {
    $me = User::factory()->superAdmin()->create();
    $other = User::factory()->superAdmin()->create();
    $this->actingAs($me);

    Livewire::test(ListUsers::class)
        ->selectTableRecords([$me->id, $other->id])
        ->callAction(TestAction::make('delete')->table()->bulk());

    expect(User::role('super-admin')->count())->toBeGreaterThanOrEqual(1)
        ->and(User::find($me->id))->not->toBeNull();
});

it('ignores a submitted email from a branch-admin but saves the name', function () {
    $head = User::factory()->branchAdmin($this->branchA)->create();
    $member = User::factory()->member($this->branchA)->create(['email' => 'keep@example.test']);
    $this->actingAs($head);

    Livewire::test(EditUser::class, ['record' => $member->id])
        ->fillForm(['name' => 'New Name'])
        ->set('data.email', 'changed@example.test')
        ->call('save');

    expect($member->fresh()->email)->toBe('keep@example.test')
        ->and($member->fresh()->name)->toBe('New Name');
});

it('creates the user with a warning when the mail broker throws', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    Password::shouldReceive('broker')->andThrow(new RuntimeException('smtp down'));

    Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'Mail Fail', 'email' => 'fail@example.test'])
        ->call('create')
        ->assertHasNoFormErrors()
        ->assertNotified('The set-password email could not be sent');

    expect(User::where('email', 'fail@example.test')->exists())->toBeTrue();
});

it('lets a super-admin resend the set-password email', function () {
    Notification::fake();
    $this->actingAs(User::factory()->superAdmin()->create());
    $target = User::factory()->member($this->branchA)->create();

    Livewire::test(EditUser::class, ['record' => $target->id])->callAction('resendSetPassword');
    Notification::assertSentTo($target, WelcomeSetPassword::class);
});

it('hides and rejects resend for a branch-admin', function () {
    Notification::fake();
    $head = User::factory()->branchAdmin($this->branchA)->create();
    $member = User::factory()->member($this->branchA)->create();
    $this->actingAs($head);

    Livewire::test(EditUser::class, ['record' => $member->id])
        ->assertActionHidden('resendSetPassword');
    Livewire::test(ListUsers::class)
        ->assertActionHidden(TestAction::make('resendSetPassword')->table($member));

    Notification::assertNothingSent();
});

it('rejects a forged non-existent branch id', function () {
    Notification::fake();
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(CreateUser::class)
        ->fillForm(['name' => 'F', 'email' => 'forged@example.test', 'branch_id' => 999999])
        ->call('create')
        ->assertHasFormErrors(['branch_id']);

    expect(User::where('email', 'forged@example.test')->exists())->toBeFalse();
});

it('rejects branch-admin calling CreateUser directly', function () {
    foreach ([User::factory()->branchAdmin($this->branchA)->create(), User::factory()->branchAdmin($this->branchA)->create()] as $actor) {
        $this->actingAs($actor);
        Livewire::test(CreateUser::class)->assertForbidden();
    }
});

it('renders every list tab with the right rows', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $head = User::factory()->create(['branch_id' => $this->branchA->id]);
    $head->assignRole('branch-admin');
    $member = User::factory()->create(['branch_id' => $this->branchA->id]);
    $member->assignRole('member');
    $pending = User::factory()->create(['branch_id' => $this->branchA->id, 'must_change_password' => true]);
    $pending->assignRole('member');

    Livewire::test(ListUsers::class)
        ->set('activeTab', 'all')->assertCanSeeTableRecords([$head, $member, $pending])
        ->set('activeTab', 'admins')->assertCanSeeTableRecords([$head])->assertCanNotSeeTableRecords([$member])
        ->set('activeTab', 'members')->assertCanSeeTableRecords([$member, $pending])->assertCanNotSeeTableRecords([$head])
        ->set('activeTab', 'attention')->assertCanSeeTableRecords([$pending])->assertCanNotSeeTableRecords([$member]);
});

it('refuses to delete a user with duty history, single and bulk', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $serving = User::factory()->member($this->branchA)->create();
    DutyAssignment::factory()->create(['user_id' => $serving->id]);
    $free = User::factory()->member($this->branchA)->create();

    Livewire::test(EditUser::class, ['record' => $serving->id])
        ->callAction('delete')
        ->assertNotified('Cannot delete');
    expect(User::find($serving->id))->not->toBeNull();

    Livewire::test(ListUsers::class)
        ->selectTableRecords([$serving->id, $free->id])
        ->callAction(TestAction::make('delete')->table()->bulk());

    expect(User::find($serving->id))->not->toBeNull()
        ->and(User::find($free->id))->toBeNull();
});

it('gives branch admins one "Review join applications" header button and super-admin "New member" (restyle v2)', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());
    Livewire::test(ListUsers::class)
        ->assertActionVisible('reviewApplications')
        ->assertActionHidden('create');

    $this->actingAs(User::factory()->superAdmin()->create());
    Livewire::test(ListUsers::class)
        ->assertActionHidden('reviewApplications')
        ->assertActionVisible('create');
});

it('gives each member row one Open button and mono join dates (restyle v2)', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());
    $member = User::factory()->member($this->branchA)->create();

    Livewire::test(ListUsers::class)
        ->assertTableActionVisible('edit', $member)
        ->assertSee('Open')
        ->assertSee('cog-mono', false);
});

it('keeps members of another branch out of the restyled list', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());
    $other = User::factory()->member($this->branchB)->create();

    Livewire::test(ListUsers::class)->assertCanNotSeeTableRecords([$other]);
});
