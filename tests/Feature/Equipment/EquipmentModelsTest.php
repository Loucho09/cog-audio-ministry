<?php

use App\Enums\EquipmentStatus;
use App\Enums\ReturnCondition;
use App\Models\Branch;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->other = Branch::factory()->create();
});

it('scopes items and loans with visibleTo', function () {
    $own = EquipmentItem::factory()->create(['branch_id' => $this->branch->id]);
    $foreign = EquipmentItem::factory()->create(['branch_id' => $this->other->id]);
    $ownLoan = EquipmentLoan::factory()->create(['equipment_item_id' => $own->id]);
    EquipmentLoan::factory()->create(['equipment_item_id' => $foreign->id]);

    $admin = User::factory()->branchAdmin($this->branch)->create();
    $member = User::factory()->member($this->branch)->create();
    $super = User::factory()->superAdmin()->create();

    foreach ([$admin, $member] as $user) {
        expect(EquipmentItem::visibleTo($user)->pluck('id')->all())->toBe([$own->id])
            ->and(EquipmentLoan::visibleTo($user)->pluck('id')->all())->toBe([$ownLoan->id]);
    }

    expect(EquipmentItem::visibleTo($super)->count())->toBe(2)
        ->and(EquipmentLoan::visibleTo($super)->count())->toBe(2)
        ->and(EquipmentItem::visibleTo(null)->count())->toBe(0);
});

it('generates a unique 32 char qr_token that is not mass assignable', function () {
    $a = EquipmentItem::create(['branch_id' => $this->branch->id, 'name' => 'Mic', 'category' => 'Microphone', 'qr_token' => 'x']);
    $b = EquipmentItem::factory()->create();

    expect($a->qr_token)->toHaveLength(32)->not->toBe('x')
        ->and($b->qr_token)->toHaveLength(32)->not->toBe($a->qr_token)
        ->and($a->fresh()->status)->toBe(EquipmentStatus::Available);
});

it('finds the open loan and filters open loans', function () {
    $item = EquipmentItem::factory()->create(['branch_id' => $this->branch->id]);
    EquipmentLoan::factory()->returned()->create(['equipment_item_id' => $item->id]);
    $open = EquipmentLoan::factory()->open()->create(['equipment_item_id' => $item->id]);

    expect($item->openLoan->id)->toBe($open->id)
        ->and(EquipmentLoan::open()->pluck('id')->all())->toBe([$open->id])
        ->and($open->branch_id)->toBe($this->branch->id)
        ->and($item->loans)->toHaveCount(2)
        ->and(EquipmentLoan::factory()->returned()->create()->return_condition)->toBe(ReturnCondition::Ok);
});

it('seeds consistent demo equipment', function () {
    $this->seed(DatabaseSeeder::class);

    expect(EquipmentItem::count())->toBeGreaterThan(0);

    foreach (EquipmentItem::with('openLoan')->get() as $item) {
        if ($item->openLoan) {
            expect($item->status)->toBe(EquipmentStatus::Borrowed)
                ->and($item->openLoan->branch_id)->toBe($item->branch_id);
        } else {
            expect($item->status)->not->toBe(EquipmentStatus::Borrowed);
        }
    }

    expect(EquipmentLoan::open()->count())->toBeGreaterThan(0)
        ->and(EquipmentLoan::whereNotNull('returned_at')->count())->toBeGreaterThan(0);
});

it('copies the branch from the item when a loan is created', function () {
    [$a, $b] = Branch::factory()->count(2)->create();
    $item = EquipmentItem::factory()->create(['branch_id' => $a->id]);
    $user = User::factory()->create(['branch_id' => $a->id]);

    $loan = EquipmentLoan::create([
        'equipment_item_id' => $item->id,
        'branch_id' => $b->id,
        'user_id' => $user->id,
        'borrowed_at' => now(),
    ]);

    expect($loan->branch_id)->toBe($a->id);
});
