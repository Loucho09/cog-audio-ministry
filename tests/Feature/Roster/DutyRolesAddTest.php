<?php

use App\Models\Branch;
use App\Models\DutyRole;
use App\Models\User;
use App\Services\DutyRoles;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
});

function dutyRoles(): DutyRoles
{
    return app(DutyRoles::class);
}

test('a new role is created at the end of the list with a tidy name', function () {
    DutyRole::factory()->create(['branch_id' => $this->branch->id, 'sort_order' => 4]);

    $role = dutyRoles()->addForBranch($this->admin, $this->branch, "  Live   stream\t");

    expect($role->name)->toBe('Live stream')
        ->and($role->branch_id)->toBe($this->branch->id)
        ->and($role->is_active)->toBeTrue()
        ->and($role->sort_order)->toBe(5);
});

test('an active role with the same name is reused, ignoring case', function () {
    $existing = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Projection']);

    $role = dutyRoles()->addForBranch($this->admin, $this->branch, 'projection');

    expect($role->id)->toBe($existing->id)
        ->and(DutyRole::count())->toBe(1);
});

test('an inactive role with the same name is switched back on', function () {
    $existing = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Lights', 'is_active' => false]);

    $role = dutyRoles()->addForBranch($this->admin, $this->branch, 'LIGHTS');

    expect($role->id)->toBe($existing->id)
        ->and($role->is_active)->toBeTrue()
        ->and($existing->fresh()->is_active)->toBeTrue();
});

test('a role with the same name in another branch is not reused', function () {
    $foreign = DutyRole::factory()->create(['branch_id' => Branch::factory()->create()->id, 'name' => 'Lights']);

    $role = dutyRoles()->addForBranch($this->admin, $this->branch, 'Lights');

    expect($role->id)->not->toBe($foreign->id)
        ->and($role->branch_id)->toBe($this->branch->id);
});

test('a name that is too short or too long is refused', function (string $name) {
    expect(fn () => dutyRoles()->addForBranch($this->admin, $this->branch, $name))->toThrow(ValidationException::class);
    expect(DutyRole::count())->toBe(0);
})->with([' a ', str_repeat('x', 51)]);

test('a branch-admin cannot add a role to another branch', function () {
    $other = Branch::factory()->create();

    expect(fn () => dutyRoles()->addForBranch($this->admin, $other, 'Lights'))->toThrow(AuthorizationException::class);
    expect(DutyRole::count())->toBe(0);
});

test('a member cannot add a role', function () {
    $member = User::factory()->member($this->branch)->create();

    expect(fn () => dutyRoles()->addForBranch($member, $this->branch, 'Lights'))->toThrow(AuthorizationException::class);
});

test('a super-admin can add a role to any branch', function () {
    $other = Branch::factory()->create();

    $role = dutyRoles()->addForBranch(User::factory()->superAdmin()->create(), $other, 'Lights');

    expect($role->branch_id)->toBe($other->id);
});
