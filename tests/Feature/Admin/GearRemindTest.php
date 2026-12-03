<?php

use App\Models\Branch;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\User;
use App\Notifications\GearReturnReminder;
use App\Services\EquipmentLoanService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Cache::flush();
    Notification::fake();
    $this->a = Branch::factory()->create();
    $this->b = Branch::factory()->create();
    $this->borrower = User::factory()->member($this->a)->create();
    $this->loan = EquipmentLoan::factory()->open()->create([
        'equipment_item_id' => EquipmentItem::factory()->create(['branch_id' => $this->a->id])->id,
        'user_id' => $this->borrower->id,
        'due_at' => now()->subDay(),
    ]);
});

it('lets a branch admin remind the borrower of an own-branch overdue loan', function () {
    $admin = User::factory()->branchAdmin($this->a)->create();

    $this->actingAs($admin)->post(route('equipment.loans.remind', $this->loan))
        ->assertRedirect()->assertSessionHas('status', 'Reminder sent.');

    Notification::assertSentTo($this->borrower, GearReturnReminder::class, fn ($n) => $n->toArray($this->borrower)['type'] === 'gear-reminder');
});

it('does not remind twice within 24 hours', function () {
    $admin = User::factory()->branchAdmin($this->a)->create();

    expect(app(EquipmentLoanService::class)->remind($admin, $this->loan))->toBeTrue()
        ->and(app(EquipmentLoanService::class)->remind($admin, $this->loan))->toBeFalse();

    Notification::assertSentToTimes($this->borrower, GearReturnReminder::class, 1);

    $this->actingAs($admin)->post(route('equipment.loans.remind', $this->loan))
        ->assertSessionHas('status', 'Already reminded today.');
});

it('sends nothing for a returned loan', function () {
    $admin = User::factory()->branchAdmin($this->a)->create();
    $this->loan->update(['returned_at' => now()]);

    expect(app(EquipmentLoanService::class)->remind($admin, $this->loan))->toBeFalse();
    Notification::assertNothingSent();
});

it('forbids an admin of another branch', function () {
    $this->actingAs(User::factory()->branchAdmin($this->b)->create())
        ->post(route('equipment.loans.remind', $this->loan))->assertForbidden();

    Notification::assertNothingSent();
});

it('forbids a member', function () {
    $this->actingAs(User::factory()->member($this->a)->create())
        ->post(route('equipment.loans.remind', $this->loan))->assertForbidden();

    Notification::assertNothingSent();
});

it('lets the super-admin remind any branch', function () {
    $this->actingAs(User::factory()->superAdmin()->create())
        ->post(route('equipment.loans.remind', $this->loan))->assertRedirect();

    Notification::assertSentTo($this->borrower, GearReturnReminder::class);
});
