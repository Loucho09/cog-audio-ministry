<?php

use App\Models\Branch;
use App\Models\Skill;
use App\Models\User;

// Security hardening batch 2: a branch-admin without a branch cannot list skills (same rule as sibling policies).
it('lets a branch-admin with a branch and the super-admin view skills', function () {
    expect(User::factory()->branchAdmin(Branch::factory()->create())->create()->can('viewAny', Skill::class))->toBeTrue()
        ->and(User::factory()->superAdmin()->create()->can('viewAny', Skill::class))->toBeTrue();
});

it('denies a branch-admin without a branch and a member', function () {
    $branch = Branch::factory()->create();

    expect(User::factory()->branchAdmin($branch)->create(['branch_id' => null])->can('viewAny', Skill::class))->toBeFalse()
        ->and(User::factory()->member($branch)->create()->can('viewAny', Skill::class))->toBeFalse();
});
