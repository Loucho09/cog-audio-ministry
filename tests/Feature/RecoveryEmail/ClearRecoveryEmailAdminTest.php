<?php

use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Branch;
use App\Models\SecurityEvent;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->branchA = Branch::factory()->create();
    $this->branchB = Branch::factory()->create();
});

it('shows the recovery email badge and filters accounts without one', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $with = User::factory()->member($this->branchA)->create();
    $without = User::factory()->member($this->branchA)->withoutRecoveryEmail()->create();
    $pending = User::factory()->member($this->branchA)->withPendingRecoveryEmail()->create();

    Livewire::test(ListUsers::class)
        ->assertCanSeeTableRecords([$with, $without, $pending])
        ->assertTableColumnStateSet('recovery_email_status', __('security.admin.verified'), $with)
        ->assertTableColumnStateSet('recovery_email_status', __('security.admin.missing'), $without)
        ->filterTable('missing_recovery_email')
        ->assertCanSeeTableRecords([$without, $pending])
        ->assertCanNotSeeTableRecords([$with]);
});

it('lets a super-admin clear anyone, with a security event', function () {
    $super = User::factory()->superAdmin()->create();
    $this->actingAs($super);
    $admin = User::factory()->branchAdmin($this->branchB)->create();

    Livewire::test(ListUsers::class)
        ->callAction(TestAction::make('clearRecoveryEmail')->table($admin))
        ->assertHasNoActionErrors();

    expect($admin->fresh()->recovery_email)->toBeNull()
        ->and(SecurityEvent::where(['user_id' => $admin->id, 'actor_id' => $super->id, 'action' => 'recovery_email.cleared'])->exists())->toBeTrue();
});

it('lets a branch-admin clear a member of their own branch', function () {
    $head = User::factory()->branchAdmin($this->branchA)->create();
    $this->actingAs($head);
    $member = User::factory()->member($this->branchA)->create();

    Livewire::test(ListUsers::class)
        ->callAction(TestAction::make('clearRecoveryEmail')->table($member));

    expect($member->fresh()->hasVerifiedRecoveryEmail())->toBeFalse()
        ->and(SecurityEvent::where(['user_id' => $member->id, 'actor_id' => $head->id])->exists())->toBeTrue();
});

it('never lets a branch-admin clear another branch member or another admin', function () {
    $head = User::factory()->branchAdmin($this->branchA)->create();
    $this->actingAs($head);
    $otherMember = User::factory()->member($this->branchB)->create();
    $coAdmin = User::factory()->branchAdmin($this->branchA)->create();

    expect($head->can('clearRecoveryEmail', $otherMember))->toBeFalse()
        ->and($head->can('clearRecoveryEmail', $coAdmin))->toBeFalse();

    Livewire::test(ListUsers::class)
        ->assertCanNotSeeTableRecords([$otherMember])
        ->assertActionHidden(TestAction::make('clearRecoveryEmail')->table($coAdmin));

    expect($otherMember->fresh()->hasVerifiedRecoveryEmail())->toBeTrue()
        ->and($coAdmin->fresh()->hasVerifiedRecoveryEmail())->toBeTrue()
        ->and(SecurityEvent::count())->toBe(0);
});

it('hides the action when there is nothing to clear', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $without = User::factory()->member($this->branchA)->withoutRecoveryEmail()->create();

    Livewire::test(ListUsers::class)
        ->assertActionHidden(TestAction::make('clearRecoveryEmail')->table($without));
});
