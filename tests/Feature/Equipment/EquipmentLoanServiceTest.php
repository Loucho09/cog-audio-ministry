<?php

use App\Enums\EquipmentStatus;
use App\Enums\ReturnCondition;
use App\Enums\ScanState;
use App\Exceptions\Equipment\EquipmentNotAvailable;
use App\Exceptions\Equipment\EquipmentOtherBranch;
use App\Exceptions\Equipment\NoOpenLoan;
use App\Exceptions\Equipment\NotAllowed;
use App\Exceptions\Equipment\NotYourLoan;
use App\Models\Branch;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\User;
use App\Services\EquipmentLoanService;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->other = Branch::factory()->create();
    $this->item = EquipmentItem::factory()->create(['branch_id' => $this->branch->id]);
    $this->member = User::factory()->member($this->branch)->create();
    $this->service = app(EquipmentLoanService::class);
});

it('borrows an available item', function () {
    $loan = $this->service->borrow($this->member, $this->item);

    expect($loan->user_id)->toBe($this->member->id)
        ->and($loan->branch_id)->toBe($this->branch->id)
        ->and($loan->borrowed_at)->not->toBeNull()
        ->and($loan->due_at)->toBeNull()
        ->and($loan->returned_at)->toBeNull()
        ->and($this->item->fresh()->status)->toBe(EquipmentStatus::Borrowed);
});

it('rejects a second borrow', function () {
    $this->service->borrow($this->member, $this->item);
    $second = User::factory()->member($this->branch)->create();

    $this->service->borrow($second, $this->item->fresh());
})->throws(EquipmentNotAvailable::class);

it('re-reads the item under lock so a stale instance cannot double borrow', function () {
    $stale = EquipmentItem::find($this->item->id);
    $this->service->borrow($this->member, EquipmentItem::find($this->item->id));
    $second = User::factory()->member($this->branch)->create();

    expect($stale->status)->toBe(EquipmentStatus::Available);
    expect(fn () => $this->service->borrow($second, $stale))->toThrow(EquipmentNotAvailable::class);
    expect(EquipmentLoan::where('equipment_item_id', $this->item->id)->open()->count())->toBe(1);
});

it('rejects borrowing maintenance or retired items', function (EquipmentStatus $status) {
    $item = EquipmentItem::factory()->status($status)->create(['branch_id' => $this->branch->id]);

    $this->service->borrow($this->member, $item);
})->with([EquipmentStatus::Maintenance, EquipmentStatus::Retired])->throws(EquipmentNotAvailable::class);

it('rejects a member of another branch', function () {
    $outsider = User::factory()->member($this->other)->create();

    $this->service->borrow($outsider, $this->item);
})->throws(EquipmentOtherBranch::class);

it('lets a branch admin borrow from own branch', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();

    expect($this->service->borrow($admin, $this->item)->user_id)->toBe($admin->id);
});

it('lets a super admin borrow from any branch', function () {
    $super = User::factory()->superAdmin()->create();

    expect($this->service->borrow($super, $this->item)->user_id)->toBe($super->id);
});

it('lets the borrower return an item', function () {
    $this->service->borrow($this->member, $this->item);

    $loan = $this->service->return($this->member, $this->item->fresh(), ReturnCondition::Ok);

    expect($loan->returned_at)->not->toBeNull()
        ->and($loan->returned_by_id)->toBe($this->member->id)
        ->and($loan->return_condition)->toBe(ReturnCondition::Ok)
        ->and($loan->return_note)->toBeNull()
        ->and($this->item->fresh()->status)->toBe(EquipmentStatus::Available);
});

it('sends damaged items to maintenance', function () {
    $this->service->borrow($this->member, $this->item);

    $this->service->return($this->member, $this->item->fresh(), ReturnCondition::Damaged, 'Cracked grille');

    expect($this->item->fresh()->status)->toBe(EquipmentStatus::Maintenance);
});

it('keeps missing parts items available and stores the note', function () {
    $this->service->borrow($this->member, $this->item);

    $loan = $this->service->return($this->member, $this->item->fresh(), ReturnCondition::MissingParts, '  No windscreen  ');

    expect($loan->return_note)->toBe('No windscreen')
        ->and($this->item->fresh()->status)->toBe(EquipmentStatus::Available);
});

it('trims blank notes to null and caps long notes at 500 characters', function () {
    $this->service->borrow($this->member, $this->item);
    $loan = $this->service->return($this->member, $this->item->fresh(), ReturnCondition::Ok, "   \n ");
    expect($loan->return_note)->toBeNull();

    $this->service->borrow($this->member, $this->item->fresh());
    $loan = $this->service->return($this->member, $this->item->fresh(), ReturnCondition::Ok, str_repeat('é', 600));
    expect(mb_strlen($loan->return_note))->toBe(500);
});

it('stops a member returning another members loan', function () {
    $this->service->borrow($this->member, $this->item);
    $other = User::factory()->member($this->branch)->create();

    $this->service->return($other, $this->item->fresh(), ReturnCondition::Ok);
})->throws(NotYourLoan::class);

it('lets an own-branch admin return any loan', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();
    $this->service->borrow($this->member, $this->item);

    $loan = $this->service->return($admin, $this->item->fresh(), ReturnCondition::Ok);

    expect($loan->returned_by_id)->toBe($admin->id)
        ->and($loan->user_id)->toBe($this->member->id);
});

it('stops an other-branch admin returning a loan', function () {
    $admin = User::factory()->branchAdmin($this->other)->create();
    $this->service->borrow($this->member, $this->item);

    $this->service->return($admin, $this->item->fresh(), ReturnCondition::Ok);
})->throws(NotYourLoan::class);

it('rejects return when there is no open loan', function () {
    $this->service->return($this->member, $this->item, ReturnCondition::Ok);
})->throws(NoOpenLoan::class);

it('sets and clears the due date as an own-branch admin', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();
    $loan = $this->service->borrow($this->member, $this->item);
    $due = now()->addDays(3)->startOfSecond();

    $loan = $this->service->setDueAt($admin, $loan, $due);
    expect($loan->fresh()->due_at->equalTo($due))->toBeTrue();

    $loan = $this->service->setDueAt($admin, $loan, null);
    expect($loan->fresh()->due_at)->toBeNull();
});

it('refuses due date changes from members and other-branch admins', function (string $who) {
    $loan = $this->service->borrow($this->member, $this->item);
    $user = $who === 'member'
        ? $this->member
        : User::factory()->branchAdmin($this->other)->create();

    $this->service->setDueAt($user, $loan, now()->addDay());
})->with(['member', 'other-branch admin'])->throws(NotAllowed::class);

it('refuses a due date on a returned loan', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();
    $loan = $this->service->borrow($this->member, $this->item);
    $this->service->return($this->member, $this->item->fresh(), ReturnCondition::Ok);

    $this->service->setDueAt($admin, $loan, now()->addDay());
})->throws(NoOpenLoan::class);

it('reports the scan state for each situation', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();
    $outsider = User::factory()->member($this->other)->create();

    expect($this->service->stateFor($this->member, $this->item))->toBe(ScanState::CanBorrow);

    $this->service->borrow($this->member, $this->item);
    $item = $this->item->fresh();

    expect($this->service->stateFor($this->member, $item))->toBe(ScanState::CanReturn)
        ->and($this->service->stateFor($admin, $item))->toBe(ScanState::BorrowedByOther)
        ->and($this->service->stateFor($outsider, $item))->toBe(ScanState::OtherBranch);

    $retired = EquipmentItem::factory()->status(EquipmentStatus::Retired)->create(['branch_id' => $this->branch->id]);
    $maintenance = EquipmentItem::factory()->status(EquipmentStatus::Maintenance)->create(['branch_id' => $this->branch->id]);
    expect($this->service->stateFor($this->member, $retired))->toBe(ScanState::Unavailable)
        ->and($this->service->stateFor($this->member, $maintenance))->toBe(ScanState::Unavailable);
});

it('lists only the users open loans, oldest first', function () {
    $second = EquipmentItem::factory()->create(['branch_id' => $this->branch->id]);
    $third = EquipmentItem::factory()->create(['branch_id' => $this->branch->id]);
    $mine1 = EquipmentLoan::factory()->create(['equipment_item_id' => $this->item->id, 'user_id' => $this->member->id, 'borrowed_at' => now()->subDays(2)]);
    $mine0 = EquipmentLoan::factory()->create(['equipment_item_id' => $second->id, 'user_id' => $this->member->id, 'borrowed_at' => now()->subDays(5)]);
    EquipmentLoan::factory()->returned()->create(['equipment_item_id' => $third->id, 'user_id' => $this->member->id]);
    EquipmentLoan::factory()->create(['equipment_item_id' => $third->id]);

    $loans = $this->service->openLoansOf($this->member);

    expect($loans->pluck('id')->all())->toBe([$mine0->id, $mine1->id])
        ->and($loans->first()->relationLoaded('item'))->toBeTrue();
});

it('keeps a retired item retired when its loan is returned', function () {
    $this->service->borrow($this->member, $this->item);
    $this->item->fresh()->update(['status' => EquipmentStatus::Retired]);

    $this->service->return($this->member, $this->item->fresh(), ReturnCondition::Ok);

    expect($this->item->fresh()->status)->toBe(EquipmentStatus::Retired);
});

it('lets a super admin return any loan and set a due date', function () {
    $super = User::factory()->superAdmin()->create();
    $loan = $this->service->borrow($this->member, $this->item);

    expect($this->service->setDueAt($super, $loan, now()->addDay())->due_at)->not->toBeNull()
        ->and($this->service->return($super, $this->item->fresh(), ReturnCondition::Ok)->returned_by_id)->toBe($super->id);
});

it('refuses a branch admin with no branch', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();
    $admin->forceFill(['branch_id' => null])->save();
    $loan = $this->service->borrow($this->member, $this->item);

    expect(fn () => $this->service->setDueAt($admin, $loan, now()->addDay()))->toThrow(NotAllowed::class)
        ->and(fn () => $this->service->return($admin, $this->item->fresh(), ReturnCondition::Ok))->toThrow(NotYourLoan::class)
        ->and($this->service->stateFor($admin, $this->item->fresh()))->toBe(ScanState::OtherBranch);
});
