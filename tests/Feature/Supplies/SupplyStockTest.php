<?php

use App\Filament\Resources\Supplies\Pages\CreateSupply;
use App\Filament\Resources\Supplies\Pages\ListSupplies;
use App\Models\Branch;
use App\Models\Supply;
use App\Models\User;
use App\Notifications\SupplyRunningLow;
use App\Support\SupplyStock;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    Notification::fake();
    $this->branchA = Branch::factory()->create();
    $this->branchB = Branch::factory()->create();
    $this->admin = User::factory()->branchAdmin($this->branchA)->create();
    $this->batteries = Supply::create(['branch_id' => $this->branchA->id, 'name' => 'AA batteries', 'unit' => 'pcs', 'quantity' => 10, 'low_at' => 4]);
    $this->tape = Supply::create(['branch_id' => $this->branchB->id, 'name' => 'Gaff tape', 'quantity' => 3, 'low_at' => 1]);
});

it('limits a branch-admin list to their own branch', function () {
    $this->actingAs($this->admin);

    Livewire::test(ListSupplies::class)
        ->assertCanSeeTableRecords([$this->batteries])
        ->assertCanNotSeeTableRecords([$this->tape]);
});

it('hides another branch supply from a branch-admin', function () {
    $this->actingAs($this->admin);

    $this->get("/admin/supplies/{$this->tape->id}/edit")->assertNotFound();
});

it('lets a super-admin see every branch', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(ListSupplies::class)->assertCanSeeTableRecords([$this->batteries, $this->tape]);
});

it('keeps members out of supplies', function () {
    $this->actingAs(User::factory()->member($this->branchA)->create());

    $this->get('/admin/supplies')->assertRedirect(route('dashboard'));
});

it('takes away used supplies and adds restocks', function () {
    $this->actingAs($this->admin);

    Livewire::test(ListSupplies::class)
        ->callTableAction('used', $this->batteries, ['amount' => 3])
        ->assertHasNoTableActionErrors();
    expect($this->batteries->refresh()->quantity)->toBe(7);

    Livewire::test(ListSupplies::class)
        ->callTableAction('restocked', $this->batteries, ['amount' => 5]);
    expect($this->batteries->refresh()->quantity)->toBe(12);
});

it('never goes below zero', function () {
    SupplyStock::adjust($this->batteries, -50);

    expect($this->batteries->refresh()->quantity)->toBe(0);
});

it('alerts the branch admins and super-admins once when it runs low', function () {
    $super = User::factory()->superAdmin()->create();
    $otherAdmin = User::factory()->branchAdmin($this->branchB)->create();
    $member = User::factory()->member($this->branchA)->create();

    SupplyStock::adjust($this->batteries, -6);
    SupplyStock::adjust($this->batteries, -1);

    Notification::assertSentToTimes($this->admin, SupplyRunningLow::class, 1);
    Notification::assertSentToTimes($super, SupplyRunningLow::class, 1);
    Notification::assertNotSentTo([$otherAdmin, $member], SupplyRunningLow::class);
    expect($this->batteries->refresh()->alerted_at)->not->toBeNull();
});

it('alerts again after a restock and a new low', function () {
    SupplyStock::adjust($this->batteries, -6);
    SupplyStock::adjust($this->batteries, 10);
    expect($this->batteries->refresh()->alerted_at)->toBeNull();

    SupplyStock::adjust($this->batteries, -10);

    Notification::assertSentToTimes($this->admin, SupplyRunningLow::class, 2);
});

it('sends no alert when the low point is 0', function () {
    $this->batteries->update(['low_at' => 0]);
    SupplyStock::adjust($this->batteries, -10);

    Notification::assertNothingSent();
});

it('saves a new supply into the admin branch and alerts if it starts low', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateSupply::class)
        ->fillForm(['name' => 'Guitar strings', 'quantity' => 1, 'low_at' => 2, 'branch_id' => $this->branchB->id])
        ->call('create')
        ->assertHasNoFormErrors();

    $strings = Supply::query()->where('name', 'Guitar strings')->firstOrFail();
    expect($strings->branch_id)->toBe($this->branchA->id);
    Notification::assertSentToTimes($this->admin, SupplyRunningLow::class, 1);
});

it('refuses a duplicate name in the same branch', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateSupply::class)
        ->fillForm(['name' => 'AA batteries', 'quantity' => 1, 'low_at' => 0])
        ->call('create')
        ->assertHasFormErrors(['name' => 'unique']);
});

it('writes a readable bell message and mail', function () {
    $note = SupplyRunningLow::for($this->batteries->load('branch'));

    expect($note->toArray($this->admin)['message'])->toContain('AA batteries')
        ->and($note->toMail($this->admin)->subject)->toBe('AA batteries is running low');
});
