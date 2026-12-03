<?php

use App\Enums\DutyStatus;
use App\Enums\SwapStatus;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutySwap;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\Event;
use App\Models\JoinApplication;
use App\Models\User;
use App\Services\AdminTodo;

function inbox(User $admin): array
{
    return app(AdminTodo::class)->for($admin)->groupBy('kind')->map(fn ($rows) => $rows->count() === 1 ? $rows->first() : $rows)->all();
}

function eventIn(Branch $branch, int $quantity = 1): array
{
    return rosterEvent(quantity: $quantity, like: Event::factory()->create(['branch_id' => $branch->id]));
}

function dutyOn(Event $event, $role, Branch $branch, DutyStatus $status): DutyAssignment
{
    return DutyAssignment::factory()->create([
        'event_id' => $event->id, 'branch_id' => $branch->id, 'duty_role_id' => $role->id,
        'user_id' => User::factory()->member($branch)->create()->id, 'status' => $status,
    ]);
}

function claimedSwapIn(Branch $branch): DutySwap
{
    [$event, $role] = eventIn($branch);
    $duty = dutyOn($event, $role, $branch, DutyStatus::SwapRequested);

    return DutySwap::create([
        'branch_id' => $branch->id, 'duty_assignment_id' => $duty->id, 'offered_by' => $duty->user_id,
        'claimed_by' => User::factory()->member($branch)->create()->id, 'status' => SwapStatus::Claimed, 'claimed_at' => now(),
    ]);
}

beforeEach(function () {
    $this->a = Branch::factory()->create(['name' => 'Alpha']);
    $this->b = Branch::factory()->create(['name' => 'Bravo']);
    $this->admin = User::factory()->branchAdmin($this->a)->create();
});

it('is empty when nothing is waiting', function () {
    expect(app(AdminTodo::class)->for($this->admin))->toBeEmpty();
});

it('is empty for a member and for a branch-less branch admin', function () {
    JoinApplication::factory()->pending()->create(['branch_id' => $this->a->id]);

    expect(app(AdminTodo::class)->for(User::factory()->member($this->a)->create()))->toBeEmpty();
    expect(app(AdminTodo::class)->for(User::factory()->branchAdmin($this->a)->create(['branch_id' => null])))->toBeEmpty();
});

it('gives one application row per pending join request of own branch only', function () {
    JoinApplication::factory()->pending()->count(2)->create(['branch_id' => $this->a->id]);
    JoinApplication::factory()->pending()->count(5)->create(['branch_id' => $this->b->id]);
    JoinApplication::factory()->approved()->create(['branch_id' => $this->a->id]);

    $rows = app(AdminTodo::class)->for($this->admin)->where('kind', 'application');

    expect($rows)->toHaveCount(2)
        ->and($rows->first()->title)->toEndWith('wants to join')
        ->and($rows->first()->tone)->toBe('needs-you')
        ->and($rows->first()->meta)->toBe('Alpha')
        ->and($rows->first()->actionLabel)->toBe('Review')
        ->and($rows->first()->actionUrl)->toContain('/admin/join-applications/');
});

it('lets the super-admin see every branch', function () {
    JoinApplication::factory()->pending()->count(2)->create(['branch_id' => $this->a->id]);
    JoinApplication::factory()->pending()->count(5)->create(['branch_id' => $this->b->id]);

    $rows = app(AdminTodo::class)->for(User::factory()->superAdmin()->create())->where('kind', 'application');

    expect($rows)->toHaveCount(7)->and($rows->pluck('meta')->unique()->sort()->values()->all())->toBe(['Alpha', 'Bravo']);
});

it('gives one cover row per claimed cover with a POST approve, own branch only', function () {
    $swap = claimedSwapIn($this->a);
    claimedSwapIn($this->b);
    claimedSwapIn($this->b);

    $rows = app(AdminTodo::class)->for($this->admin)->where('kind', 'cover');
    $row = $rows->first();

    expect($rows)->toHaveCount(1)
        ->and($row->actionMethod)->toBe('post')
        ->and($row->actionLabel)->toBe('Approve')
        ->and($row->actionUrl)->toBe(route('swaps.approve', $swap))
        ->and($row->secondaryUrl)->toBe(route('roster.board'))
        ->and($row->title)->toContain('can cover')
        ->and(app(AdminTodo::class)->for(User::factory()->superAdmin()->create())->where('kind', 'cover'))->toHaveCount(3);
});

it('counts empty seats in the next 14 days and ignores far events and other branches', function () {
    // rosterEvent puts events one week out.
    [$near, $role] = eventIn($this->a, 3);
    dutyOn($near, $role, $this->a, DutyStatus::Accepted);
    [$far] = eventIn($this->a, 4);
    $far->update(['starts_at' => now()->addDays(40), 'ends_at' => now()->addDays(40)->addHours(2)]);
    eventIn($this->b, 9);

    expect(inbox($this->admin)['empty-spots']->title)->toContain('2')->toContain('have no one in the next 2 weeks');
    expect(inbox(User::factory()->superAdmin()->create())['empty-spots']->title)->toContain('11');
});

it('shows no empty-spots card when every seat is filled', function () {
    [$event, $role] = eventIn($this->a);
    dutyOn($event, $role, $this->a, DutyStatus::Accepted);

    expect(inbox($this->admin))->not->toHaveKey('empty-spots');
});

it('counts declined duties only while the seat is still short', function () {
    [$event, $role] = eventIn($this->a);
    dutyOn($event, $role, $this->a, DutyStatus::Declined);

    expect(inbox($this->admin)['declined-duties']->title)->toContain('1');

    dutyOn($event, $role, $this->a, DutyStatus::Accepted);

    expect(inbox($this->admin))->not->toHaveKey('declined-duties');
});

it('gives a gear row per overdue open loan (not on time, not returned) in own branch', function () {
    $item = fn (Branch $branch) => EquipmentItem::factory()->create(['branch_id' => $branch->id])->id;
    EquipmentLoan::factory()->open()->create(['equipment_item_id' => $item($this->a), 'due_at' => now()->subDay()]);
    EquipmentLoan::factory()->open()->create(['equipment_item_id' => $item($this->a), 'due_at' => now()->addDay()]);
    EquipmentLoan::factory()->returned()->create(['equipment_item_id' => $item($this->a), 'due_at' => now()->subDay()]);
    EquipmentLoan::factory()->open()->count(2)->create(['equipment_item_id' => $item($this->b), 'due_at' => now()->subDay()]);

    $rows = app(AdminTodo::class)->for($this->admin)->where('kind', 'gear');

    expect($rows)->toHaveCount(1)
        ->and($rows->first()->actionMethod)->toBe('post')
        ->and($rows->first()->actionUrl)->toBe(route('equipment.loans.remind', EquipmentLoan::query()->open()->where('due_at', '<', now())->where('branch_id', $this->a->id)->first()))
        ->and($rows->first()->title)->toEndWith('not returned');
});

it('shows the borrower first name only on a gear row', function () {
    $item = EquipmentItem::factory()->create(['branch_id' => $this->a->id]);
    $borrower = User::factory()->member($this->a)->create(['name' => 'Maria Santos Cruz']);
    EquipmentLoan::factory()->open()->create(['equipment_item_id' => $item->id, 'user_id' => $borrower->id, 'due_at' => now()->subDay()]);

    $row = app(AdminTodo::class)->for($this->admin)->firstWhere('kind', 'gear');

    expect($row->hint)->toContain('Maria')->not->toContain('Santos');
});

it('counts own-branch announcement drafts as waiting', function () {
    Announcement::factory()->draft()->create(['branch_id' => $this->a->id]);
    Announcement::factory()->draft()->create(['branch_id' => $this->b->id]);
    Announcement::factory()->scheduled()->create(['branch_id' => $this->a->id]);

    $item = inbox($this->admin)['announcement-drafts'];

    expect($item->title)->toContain('1')->and($item->tone)->toBe('waiting');
});

it('orders needs-you cards before waiting ones', function () {
    Announcement::factory()->draft()->create(['branch_id' => $this->a->id]);
    JoinApplication::factory()->pending()->create(['branch_id' => $this->a->id]);

    $item = EquipmentItem::factory()->create(['branch_id' => $this->a->id]);
    EquipmentLoan::factory()->open()->create(['equipment_item_id' => $item->id, 'due_at' => now()->subDay()]);
    claimedSwapIn($this->a);
    eventIn($this->a);

    expect(app(AdminTodo::class)->for($this->admin)->pluck('kind')->unique()->values()->all())
        ->toBe(['application', 'cover', 'empty-spots', 'gear', 'announcement-drafts']);
});

it('counts declined seats once each and never also as empty spots', function () {
    [$event, $role] = eventIn($this->a, 3);
    dutyOn($event, $role, $this->a, DutyStatus::Declined);
    dutyOn($event, $role, $this->a, DutyStatus::Declined);
    dutyOn($event, $role, $this->a, DutyStatus::Accepted);

    $items = inbox($this->admin);

    expect($items['declined-duties']->title)->toContain('2')
        ->and($items)->not->toHaveKey('empty-spots');
});

it('counts one short seat once even if many members declined it', function () {
    [$event, $role] = eventIn($this->a, 1);
    dutyOn($event, $role, $this->a, DutyStatus::Declined);
    dutyOn($event, $role, $this->a, DutyStatus::Declined);
    dutyOn($event, $role, $this->a, DutyStatus::Declined);

    expect(inbox($this->admin)['declined-duties']->title)->toContain('1');
});

it('ignores declined duties outside the 14-day window', function () {
    [$event, $role] = eventIn($this->a);
    $event->update(['starts_at' => now()->addDays(40), 'ends_at' => now()->addDays(40)->addHours(2)]);
    dutyOn($event, $role, $this->a, DutyStatus::Declined);

    expect(inbox($this->admin))->not->toHaveKey('declined-duties');
});

it('does not count a short seat of another branch as declined', function () {
    [$event, $role] = eventIn($this->b);
    dutyOn($event, $role, $this->b, DutyStatus::Declined);

    expect(inbox($this->admin))->not->toHaveKey('declined-duties');
    expect(inbox(User::factory()->superAdmin()->create())['declined-duties']->title)->toContain('1');
});

it('does not let a seat held by an admin count as filled', function () {
    [$event, $role] = eventIn($this->a);
    foreach ([User::factory()->branchAdmin($this->a)->create(), User::factory()->superAdmin()->create()] as $holder) {
        DutyAssignment::factory()->create(['event_id' => $event->id, 'branch_id' => $this->a->id, 'duty_role_id' => $role->id, 'user_id' => $holder->id, 'status' => DutyStatus::Accepted]);
    }

    expect(inbox($this->admin)['empty-spots']->title)->toContain('1');
});

it('gives the super-admin gear and draft totals across branches', function () {
    $item = fn (Branch $branch) => EquipmentItem::factory()->create(['branch_id' => $branch->id])->id;
    EquipmentLoan::factory()->open()->create(['equipment_item_id' => $item($this->a), 'due_at' => now()->subDay()]);
    EquipmentLoan::factory()->open()->count(2)->create(['equipment_item_id' => $item($this->b), 'due_at' => now()->subDay()]);
    Announcement::factory()->draft()->create(['branch_id' => $this->a->id]);
    Announcement::factory()->draft()->count(2)->create(['branch_id' => $this->b->id]);

    $super = User::factory()->superAdmin()->create();
    $items = inbox($super);

    expect(app(AdminTodo::class)->for($super)->where('kind', 'gear'))->toHaveCount(3)
        ->and($items['announcement-drafts']->title)->toContain('3');
});

it('limits every row to the chosen branch when one is given', function () {
    JoinApplication::factory()->pending()->create(['branch_id' => $this->a->id]);
    JoinApplication::factory()->pending()->count(2)->create(['branch_id' => $this->b->id]);
    claimedSwapIn($this->a);
    claimedSwapIn($this->b);
    eventIn($this->a, 2);
    eventIn($this->b, 5);
    Announcement::factory()->draft()->count(3)->create(['branch_id' => $this->b->id]);
    $item = fn (Branch $branch) => EquipmentItem::factory()->create(['branch_id' => $branch->id])->id;
    EquipmentLoan::factory()->open()->create(['equipment_item_id' => $item($this->a), 'due_at' => now()->subDay()]);
    EquipmentLoan::factory()->open()->create(['equipment_item_id' => $item($this->b), 'due_at' => now()->subDay()]);

    $super = User::factory()->superAdmin()->create();
    $rows = app(AdminTodo::class)->for($super, $this->a);

    expect($rows->where('kind', 'application'))->toHaveCount(1)
        ->and($rows->where('kind', 'cover'))->toHaveCount(1)
        ->and($rows->where('kind', 'gear'))->toHaveCount(1)
        ->and($rows->firstWhere('kind', 'empty-spots')->title)->toContain('2')
        ->and($rows->firstWhere('kind', 'empty-spots')->actionUrl)->toBe(route('roster.board', ['branch' => $this->a->id]))
        ->and($rows->pluck('meta')->unique()->all())->toBe(['Alpha'])
        ->and($rows->where('kind', 'announcement-drafts'))->toHaveCount(0);
});

it('never shows another branch even when a branch admin passes it', function () {
    JoinApplication::factory()->pending()->create(['branch_id' => $this->b->id]);

    expect(app(AdminTodo::class)->for($this->admin, $this->b))->toBeEmpty();
});

it('lets the Approve button of a cover row work end to end', function () {
    $swap = claimedSwapIn($this->a);
    $row = app(AdminTodo::class)->for($this->admin)->firstWhere('kind', 'cover');

    $this->actingAs($this->admin)->post($row->actionUrl)->assertRedirect();

    expect($swap->fresh()->status)->not->toBe(SwapStatus::Claimed);
});
