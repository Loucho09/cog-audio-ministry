<?php

use App\Enums\EquipmentStatus;
use App\Enums\ReturnCondition;
use App\Filament\Resources\Equipment\Pages\CreateEquipment;
use App\Filament\Resources\Equipment\Pages\EditEquipment;
use App\Filament\Resources\Equipment\Pages\ListEquipment;
use App\Filament\Resources\Equipment\RelationManagers\LoansRelationManager;
use App\Models\Branch;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->branchA = Branch::factory()->create();
    $this->branchB = Branch::factory()->create();
    $this->itemA = EquipmentItem::factory()->create(['branch_id' => $this->branchA->id, 'name' => 'Alpha Mic']);
    $this->itemB = EquipmentItem::factory()->create(['branch_id' => $this->branchB->id, 'name' => 'Bravo Mic']);
    $this->admin = User::factory()->branchAdmin($this->branchA)->create();
});

function borrowItem(EquipmentItem $item): EquipmentLoan
{
    $loan = EquipmentLoan::factory()->create([
        'equipment_item_id' => $item->id,
        'user_id' => User::factory()->member($item->branch)->create()->id,
    ]);
    $item->update(['status' => EquipmentStatus::Borrowed]);

    return $loan;
}

it('limits a branch-admin list to their own branch', function () {
    $this->actingAs($this->admin);

    Livewire::test(ListEquipment::class)
        ->assertCanSeeTableRecords([$this->itemA])
        ->assertCanNotSeeTableRecords([$this->itemB]);
});

it('hides another branch edit page from a branch-admin', function () {
    $this->actingAs($this->admin);

    $this->get("/admin/equipment/{$this->itemB->id}/edit")->assertNotFound();
});

it('lets a super-admin see every branch', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(ListEquipment::class)
        ->assertCanSeeTableRecords([$this->itemA, $this->itemB]);
});

it('blocks members from the equipment admin pages', function () {
    $this->actingAs(User::factory()->member($this->branchA)->create());

    $this->get('/admin/equipment')->assertRedirect(route('dashboard'))->assertSessionHas('status', 'That area is for admins.');
});

it('forces a branch-admin new item into their own branch', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateEquipment::class)
        ->fillForm([
            'name' => 'New Cable',
            'category' => 'Cable',
            'status' => 'available',
            'branch_id' => $this->branchB->id,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $item = EquipmentItem::where('name', 'New Cable')->firstOrFail();
    expect($item->branch_id)->toBe($this->branchA->id)
        ->and($item->qr_token)->not->toBeEmpty();
});

it('rejects borrowed as a status in the form', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateEquipment::class)
        ->fillForm(['name' => 'X', 'category' => 'Cable', 'status' => 'borrowed'])
        ->call('create')
        ->assertHasFormErrors(['status']);

    expect(EquipmentItem::where('name', 'X')->exists())->toBeFalse();
});

it('does not change status while a loan is open', function () {
    $this->actingAs($this->admin);
    borrowItem($this->itemA);

    Livewire::test(EditEquipment::class, ['record' => $this->itemA->id])
        ->fillForm(['name' => 'Renamed', 'status' => 'retired'])
        ->call('save');

    $fresh = $this->itemA->fresh();
    expect($fresh->name)->toBe('Renamed')
        ->and($fresh->status)->toBe(EquipmentStatus::Borrowed);
});

it('keeps the qr token on edit', function () {
    $this->actingAs($this->admin);
    $token = $this->itemA->qr_token;

    Livewire::test(EditEquipment::class, ['record' => $this->itemA->id])
        ->fillForm(['name' => 'Renamed', 'status' => 'maintenance'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->itemA->fresh()->qr_token)->toBe($token)
        ->and($this->itemA->fresh()->status)->toBe(EquipmentStatus::Maintenance);
});

it('marks an item returned from the list', function () {
    $this->actingAs($this->admin);
    $loan = borrowItem($this->itemA);
    $shelf = EquipmentItem::factory()->create(['branch_id' => $this->branchA->id]);

    Livewire::test(ListEquipment::class)
        ->assertTableActionVisible('markReturned', $this->itemA)
        ->assertTableActionHidden('markReturned', $shelf)
        ->callTableAction('markReturned', $this->itemA, ['condition' => 'ok', 'note' => 'All good']);

    $loan->refresh();
    expect($loan->returned_at)->not->toBeNull()
        ->and($loan->returned_by_id)->toBe($this->admin->id)
        ->and($loan->return_condition)->toBe(ReturnCondition::Ok)
        ->and($this->itemA->fresh()->status)->toBe(EquipmentStatus::Available);
});

it('marks returned and sets a due date from the loan history', function () {
    $this->actingAs($this->admin);
    $loan = borrowItem($this->itemA);
    $due = now()->addDays(3)->startOfMinute();

    $manager = Livewire::test(LoansRelationManager::class, [
        'ownerRecord' => $this->itemA,
        'pageClass' => EditEquipment::class,
    ]);

    $manager->callTableAction('setDueDate', $loan, ['due_at' => $due->toDateTimeString()])
        ->assertHasNoTableActionErrors();
    expect($loan->fresh()->due_at?->toDateTimeString())->toBe($due->toDateTimeString());

    $manager->callTableAction('markReturned', $loan, ['condition' => 'damaged']);
    expect($loan->fresh()->returned_by_id)->toBe($this->admin->id)
        ->and($this->itemA->fresh()->status)->toBe(EquipmentStatus::Maintenance);
});

it('rejects a due date in the past', function () {
    $this->actingAs($this->admin);
    $loan = borrowItem($this->itemA);

    Livewire::test(LoansRelationManager::class, [
        'ownerRecord' => $this->itemA,
        'pageClass' => EditEquipment::class,
    ])->callTableAction('setDueDate', $loan, ['due_at' => now()->subDay()->toDateTimeString()])
        ->assertHasTableActionErrors(['due_at']);

    expect($loan->fresh()->due_at)->toBeNull();
});

it('lets a stuck borrowed item without a loan be fixed', function () {
    $this->actingAs($this->admin);
    $this->itemA->update(['status' => EquipmentStatus::Borrowed]);

    Livewire::test(EditEquipment::class, ['record' => $this->itemA->id])
        ->fillForm(['status' => 'available'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->itemA->fresh()->status)->toBe(EquipmentStatus::Available);
});

it('does not let a super-admin move an item that has loan history', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    borrowItem($this->itemA);

    Livewire::test(EditEquipment::class, ['record' => $this->itemA->id])
        ->fillForm(['name' => 'Renamed', 'branch_id' => $this->branchB->id])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->itemA->fresh()->branch_id)->toBe($this->branchA->id)
        ->and($this->itemA->fresh()->name)->toBe('Renamed');
});

it('lets a super-admin move an item with no loans', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(EditEquipment::class, ['record' => $this->itemA->id])
        ->fillForm(['branch_id' => $this->branchB->id])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->itemA->fresh()->branch_id)->toBe($this->branchB->id);
});

it('keeps a branch-admin edit in their own branch when branch_id is tampered', function () {
    $this->actingAs($this->admin);

    Livewire::test(EditEquipment::class, ['record' => $this->itemA->id])
        ->fillForm(['name' => 'Renamed', 'branch_id' => $this->branchB->id])
        ->call('save');

    expect($this->itemA->fresh()->branch_id)->toBe($this->branchA->id);
});

it('does not show the loan history of another branch item', function () {
    $this->actingAs($this->admin);

    expect(LoansRelationManager::canViewForRecord($this->itemB, EditEquipment::class))->toBeFalse()
        ->and(LoansRelationManager::canViewForRecord($this->itemA, EditEquipment::class))->toBeTrue();
});

it('does not let a branch-admin act on another branch loan', function () {
    $this->actingAs($this->admin);
    $loan = borrowItem($this->itemB);

    $manager = Livewire::test(LoansRelationManager::class, [
        'ownerRecord' => $this->itemB,
        'pageClass' => EditEquipment::class,
    ]);

    try {
        $manager->callTableAction('markReturned', $loan, ['condition' => 'ok']);
        $manager->callTableAction('setDueDate', $loan, ['due_at' => now()->addDay()->toDateTimeString()]);
    } catch (Throwable) {
        // Mounting or acting may be refused outright; the loan must be unchanged either way.
    }

    $loan->refresh();
    expect($loan->returned_at)->toBeNull()
        ->and($loan->due_at)->toBeNull()
        ->and($this->itemB->fresh()->status)->toBe(EquipmentStatus::Borrowed);
});

it('cannot mark another branch row returned from the list', function () {
    $this->actingAs($this->admin);
    $loan = borrowItem($this->itemB);

    try {
        Livewire::test(ListEquipment::class)->callTableAction('markReturned', $this->itemB, ['condition' => 'ok']);
    } catch (Throwable) {
        // Row is not in the scoped query.
    }

    expect($loan->fresh()->returned_at)->toBeNull();
});

it('shows a super-admin no create, edit or delete in the loans table', function () {
    $this->actingAs(User::factory()->superAdmin()->create());
    $loan = borrowItem($this->itemA);

    Livewire::test(LoansRelationManager::class, [
        'ownerRecord' => $this->itemA,
        'pageClass' => EditEquipment::class,
    ])
        ->assertTableActionDoesNotExist('create')
        ->assertTableActionDoesNotExist('edit')
        ->assertTableActionDoesNotExist('delete')
        ->assertTableActionExists('setDueDate', null, $loan);
});
