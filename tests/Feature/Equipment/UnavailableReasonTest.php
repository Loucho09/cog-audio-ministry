<?php

use App\Enums\EquipmentStatus;
use App\Enums\ReturnCondition;
use App\Enums\UnavailableReason;
use App\Models\Branch;
use App\Models\EquipmentItem;
use App\Models\User;
use App\Services\EquipmentLoanService;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->other = Branch::factory()->create();
    $this->item = EquipmentItem::factory()->create(['branch_id' => $this->branch->id]);
    $this->member = User::factory()->member($this->branch)->create();
    $this->service = app(EquipmentLoanService::class);
});

it('has no reason when the gear is free to borrow', function () {
    expect($this->service->unavailableReason($this->member, $this->item))->toBeNull();
});

it('has no reason for the person who holds it', function () {
    $this->service->borrow($this->member, $this->item);

    expect($this->service->unavailableReason($this->member, $this->item->fresh()))->toBeNull();
});

it('says borrowed by other when a teammate holds it', function () {
    $this->service->borrow(User::factory()->member($this->branch)->create(), $this->item);

    expect($this->service->unavailableReason($this->member, $this->item->fresh()))->toBe(UnavailableReason::BorrowedByOther);
});

it('says being fixed or not in use from the item status', function (EquipmentStatus $status, UnavailableReason $reason) {
    $this->item->update(['status' => $status]);

    expect($this->service->unavailableReason($this->member, $this->item->fresh()))->toBe($reason);
})->with([
    [EquipmentStatus::Maintenance, UnavailableReason::BeingFixed],
    [EquipmentStatus::Retired, UnavailableReason::NotInUse],
]);

it('says other branch first, even when borrowed', function () {
    $this->service->borrow(User::factory()->member($this->branch)->create(), $this->item);
    $outsider = User::factory()->member($this->other)->create();

    expect($this->service->unavailableReason($outsider, $this->item->fresh()))->toBe(UnavailableReason::OtherBranch);
});

it('lets a super-admin see no other-branch reason', function () {
    $super = User::factory()->superAdmin()->create();

    expect($this->service->unavailableReason($super, $this->item))->toBeNull();
});

it('gives every reason a tone and a lang entry', function () {
    foreach (UnavailableReason::cases() as $reason) {
        expect($reason->tone())->toBeIn(['done', 'needs-you', 'waiting', 'info'])
            ->and(__('terms.unavailable.'.$reason->value.'.title'))->not->toStartWith('terms.')
            ->and(__('terms.unavailable.'.$reason->value.'.next'))->not->toStartWith('terms.');
    }
});

it('labels the three return conditions in plain words', function () {
    expect(collect(ReturnCondition::cases())->map->label()->all())
        ->toBe(['Good', 'Damaged', 'Missing a part']);
});

it('shows a super-admin the borrowed reason for any branch', function () {
    $this->service->borrow($this->member, $this->item);
    $super = User::factory()->superAdmin()->create();

    expect($this->service->unavailableReason($super, $this->item->fresh()))->toBe(UnavailableReason::BorrowedByOther);
});
