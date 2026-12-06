<?php

use App\Models\Branch;
use App\Models\User;

// Security hardening batch 2: a branch-admin cannot open another branch's admin home with ?branch=.
it('forbids a branch-admin asking for another branch', function () {
    $own = Branch::factory()->create();
    $other = Branch::factory()->create();

    $this->actingAs(User::factory()->branchAdmin($own)->create())
        ->get(route('dashboard', ['branch' => $other->id]))
        ->assertForbidden();
});

it('lets a branch-admin open their own branch and a super-admin any branch', function () {
    $own = Branch::factory()->create();
    $other = Branch::factory()->create();

    $this->actingAs(User::factory()->branchAdmin($own)->create())
        ->get(route('dashboard', ['branch' => $own->id]))
        ->assertOk();

    $this->actingAs(User::factory()->superAdmin()->create())
        ->get(route('dashboard', ['branch' => $other->id]))
        ->assertOk();
});
