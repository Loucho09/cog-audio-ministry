<?php

use App\Enums\EquipmentStatus;
use App\Filament\Resources\Equipment\Pages\EditEquipment;
use App\Filament\Resources\Equipment\RelationManagers\LoansRelationManager;
use App\Filament\Resources\Events\Pages\EditEvent;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Branch;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\Event;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

// Admin restyle v2 S7: create / edit forms (Save is the one filled button, Delete outline red, loan history like the lists).

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->branchA = Branch::factory()->create();
    $this->branchB = Branch::factory()->create();
    $this->admin = User::factory()->branchAdmin($this->branchA)->create();
});

function s7LentItem(Branch $branch, array $loan = []): array
{
    $item = EquipmentItem::factory()->create(['branch_id' => $branch->id]);
    $made = EquipmentLoan::factory()->create(array_merge([
        'equipment_item_id' => $item->id,
        'user_id' => User::factory()->member($branch)->create()->id,
    ], $loan));
    $item->update(['status' => EquipmentStatus::Borrowed]);

    return [$item, $made];
}

it('uses sentence case titles and an outline Delete on edit pages', function () {
    $event = Event::factory()->create(['branch_id' => $this->branchA->id, 'starts_at' => now()->addDays(3), 'ends_at' => now()->addDays(3)->addHours(2)]);
    $this->actingAs($this->admin);

    Livewire::test(EditEvent::class, ['record' => $event->getRouteKey()])
        ->assertSee('Edit event')
        ->assertDontSee('Edit Event')
        ->assertActionVisible('delete')
        ->assertSee('fi-outlined', false);

    expect(app(EditEvent::class)->getTitle())->toBe('Edit event');
});

it('keeps the member edit header buttons outline so Save is the one filled button', function () {
    $super = User::factory()->superAdmin()->create();
    $member = User::factory()->member($this->branchA)->create();
    $this->actingAs($super);

    $page = Livewire::test(EditUser::class, ['record' => $member->getRouteKey()]);

    $page->assertActionVisible('setTemporaryPassword');
    expect($page->instance()->getAction('setTemporaryPassword')->isOutlined())->toBeTrue()
        ->and($page->instance()->getAction('delete')->isOutlined())->toBeTrue();
});

it('shows the friendly Borrowed status on the gear edit form while it is out', function () {
    [$item] = s7LentItem($this->branchA);
    $this->actingAs($this->admin);

    Livewire::test(EditEquipment::class, ['record' => $item->getRouteKey()])
        ->assertFormFieldDisabled('status')
        ->assertSee('Borrowed')
        ->assertDontSee('>borrowed<', false);
});

it('shows loan history with status pills, mono dates and one row button', function () {
    [$item, $loan] = s7LentItem($this->branchA, ['borrowed_at' => now()->subDays(5), 'due_at' => now()->subDay()]);
    $this->actingAs($this->admin);

    Livewire::test(LoansRelationManager::class, ['ownerRecord' => $item, 'pageClass' => EditEquipment::class])
        ->assertTableColumnStateSet('returned_at', 'Overdue', $loan)
        ->assertTableActionVisible('markReturned', $loan)
        ->assertTableActionVisible('setDueDate', $loan)
        ->assertSee('cog-mono', false);

    $back = EquipmentLoan::factory()->create([
        'equipment_item_id' => $item->id,
        'user_id' => User::factory()->member($this->branchA)->create()->id,
        'borrowed_at' => now()->subDays(20),
        'returned_at' => now()->subDays(18),
    ]);

    Livewire::test(LoansRelationManager::class, ['ownerRecord' => $item, 'pageClass' => EditEquipment::class])
        ->assertTableColumnStateSet('returned_at', 'Returned '.$back->returned_at->format('M j'), $back)
        ->assertTableActionHidden('markReturned', $back)
        ->assertTableActionHidden('setDueDate', $back);
});

it('never shows another branch gear edit page or its loan history', function () {
    [$item] = s7LentItem($this->branchB);
    $this->actingAs($this->admin);

    expect($this->get(EditEquipment::getUrl(['record' => $item]))->status())->toBeIn([403, 404]);
    expect(LoansRelationManager::canViewForRecord($item, EditEquipment::class))->toBeFalse();
});

it('keeps forms away from members and visitors', function () {
    $item = EquipmentItem::factory()->create(['branch_id' => $this->branchA->id]);
    $url = EditEquipment::getUrl(['record' => $item]);

    $this->get($url)->assertRedirect();

    $this->actingAs(User::factory()->member($this->branchA)->create());
    expect($this->get($url)->status())->toBeIn([302, 403]);
});
