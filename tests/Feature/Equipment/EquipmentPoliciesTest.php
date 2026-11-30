<?php

use App\Models\Branch;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\User;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->other = Branch::factory()->create();
    $this->item = EquipmentItem::factory()->create(['branch_id' => $this->branch->id]);
    $this->foreignItem = EquipmentItem::factory()->create(['branch_id' => $this->other->id]);
    $this->loan = EquipmentLoan::factory()->create(['equipment_item_id' => $this->item->id]);
    $this->foreignLoan = EquipmentLoan::factory()->create(['equipment_item_id' => $this->foreignItem->id]);
});

it('lets branch-admin manage own-branch items only', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();

    expect($admin->can('viewAny', EquipmentItem::class))->toBeTrue()
        ->and($admin->can('create', EquipmentItem::class))->toBeTrue()
        ->and($admin->can('view', $this->item))->toBeTrue()
        ->and($admin->can('update', $this->item))->toBeTrue()
        ->and($admin->can('delete', $this->item))->toBeTrue()
        ->and($admin->can('view', $this->foreignItem))->toBeFalse()
        ->and($admin->can('update', $this->foreignItem))->toBeFalse()
        ->and($admin->can('delete', $this->foreignItem))->toBeFalse();
});

it('lets branch-admin read own-branch loans but never write them', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();

    expect($admin->can('viewAny', EquipmentLoan::class))->toBeTrue()
        ->and($admin->can('view', $this->loan))->toBeTrue()
        ->and($admin->can('view', $this->foreignLoan))->toBeFalse()
        ->and($admin->can('create', EquipmentLoan::class))->toBeFalse()
        ->and($admin->can('update', $this->loan))->toBeFalse()
        ->and($admin->can('delete', $this->loan))->toBeFalse();
});

it('denies members and branchless admins', function () {
    $member = User::factory()->member($this->branch)->create();
    $noBranch = User::factory()->branchAdmin($this->branch)->create(['branch_id' => null]);

    foreach ([$member, $noBranch] as $user) {
        expect($user->can('viewAny', EquipmentItem::class))->toBeFalse()
            ->and($user->can('create', EquipmentItem::class))->toBeFalse()
            ->and($user->can('view', $this->item))->toBeFalse()
            ->and($user->can('update', $this->item))->toBeFalse()
            ->and($user->can('delete', $this->item))->toBeFalse()
            ->and($user->can('viewAny', EquipmentLoan::class))->toBeFalse()
            ->and($user->can('view', $this->loan))->toBeFalse();
    }
});

it('lets super-admin do everything', function () {
    $super = User::factory()->superAdmin()->create();

    expect($super->can('update', $this->foreignItem))->toBeTrue()
        ->and($super->can('delete', $this->item))->toBeTrue()
        ->and($super->can('view', $this->foreignLoan))->toBeTrue();
});
