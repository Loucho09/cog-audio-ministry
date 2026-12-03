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

it('sends nothing for a loan that is not due yet', function () {
    $admin = User::factory()->branchAdmin($this->a)->create();
    $this->loan->update(['due_at' => now()->addDay()]);

    expect(app(EquipmentLoanService::class)->remind($admin, $this->loan))->toBeFalse();
    Notification::assertNothingSent();
});

it('sends nothing for a loan with no due date', function () {
    $admin = User::factory()->branchAdmin($this->a)->create();
    $this->loan->update(['due_at' => null]);

    expect(app(EquipmentLoanService::class)->remind($admin, $this->loan))->toBeFalse();
    Notification::assertNothingSent();
});

it('does not block the next reminder for a day when the send fails', function () {
    $admin = User::factory()->branchAdmin($this->a)->create();
    Notification::shouldReceive('send')->once()->andThrow(new RuntimeException('mail down'));

    expect(fn () => app(EquipmentLoanService::class)->remind($admin, $this->loan))->toThrow(RuntimeException::class)
        ->and(Cache::has("gear-remind:{$this->loan->id}"))->toBeFalse();
});

it('links the email to the dashboard, never the QR scan link', function () {
    $data = (new GearReturnReminder($this->loan))->toArray($this->borrower);
    $mail = (new GearReturnReminder($this->loan))->toMail($this->borrower);

    expect($data['url'])->toBe(route('dashboard'))
        ->and($mail->actionUrl)->toBe(route('dashboard'))
        ->and($mail->subject)->toBe('Please return '.$this->loan->item->name)
        ->and($data['url'])->not->toContain((string) $this->loan->item->qr_token);
});

it('sends guests to login', function () {
    $this->post(route('equipment.loans.remind', $this->loan))->assertRedirect(route('login'));

    Notification::assertNothingSent();
});
