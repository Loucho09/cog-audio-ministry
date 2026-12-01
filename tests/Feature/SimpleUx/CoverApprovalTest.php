<?php

use App\Enums\DutyStatus;
use App\Enums\SwapStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutySwap;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

/** @return array{0: DutySwap, 1: User, 2: User, 3: User} claimed cover, admin, member who asked, member who said yes */
function caClaimed(): array
{
    [$event, $role] = rosterEvent();
    $ben = User::factory()->member($event->branch)->create(['name' => 'Ben']);
    $carlo = User::factory()->member($event->branch)->create(['name' => 'Carlo']);
    $duty = DutyAssignment::factory()->create([
        'event_id' => $event->id, 'branch_id' => $event->branch_id, 'duty_role_id' => $role->id,
        'user_id' => $ben->id, 'status' => DutyStatus::Assigned,
    ]);
    $admin = User::factory()->branchAdmin($event->branch)->create();
    $swap = swapSvc()->askForCover($duty, $ben, $carlo);
    swapSvc()->claim($swap, $carlo);

    return [$swap->fresh(), $admin, $ben, $carlo];
}

it('shows the admin a row "Ben to Carlo" with Approve and Not this time', function () {
    [, $admin] = caClaimed();

    $this->actingAs($admin)->get(route('roster.board'))->assertOk()
        ->assertSee('Covers waiting for your OK')->assertSee('Ben')->assertSee('Carlo')
        ->assertSee('Approve')->assertSee('Not this time');
});

it('does not show another branch its covers', function () {
    caClaimed();
    $other = User::factory()->branchAdmin(Branch::factory()->create())->create();

    $this->actingAs($other)->get(route('roster.board'))->assertOk()->assertDontSee('Covers waiting for your OK');
});

it('approves: the cover gets the duty and the asker is released', function () {
    [$swap, $admin, $ben, $carlo] = caClaimed();
    Notification::fake();

    $this->actingAs($admin)->post(route('swaps.approve', $swap))
        ->assertRedirect(route('roster.board'))->assertSessionHas('status');

    expect($swap->fresh()->status)->toBe(SwapStatus::Approved)
        ->and(DutyAssignment::query()->where('user_id', $ben->id)->value('status'))->toBe(DutyStatus::Swapped)
        ->and(DutyAssignment::query()->where('user_id', $carlo->id)->value('status'))->toBe(DutyStatus::Accepted);
});

it('says not this time: the asker stays on duty', function () {
    [$swap, $admin, $ben] = caClaimed();

    $this->actingAs($admin)->post(route('swaps.reject', $swap))->assertSessionHas('status');

    expect($swap->fresh()->status)->toBe(SwapStatus::Rejected)
        ->and(DutyAssignment::query()->where('user_id', $ben->id)->value('status'))->toBe(DutyStatus::Accepted);
});

it('keeps members and other-branch admins from deciding', function () {
    [$swap, , $ben, $carlo] = caClaimed();
    $other = User::factory()->branchAdmin(Branch::factory()->create())->create();

    foreach ([$ben, $carlo, $other] as $nobody) {
        $this->actingAs($nobody)->post(route('swaps.approve', $swap))->assertForbidden();
        $this->actingAs($nobody)->post(route('swaps.reject', $swap))->assertForbidden();
    }

    expect($swap->fresh()->status)->toBe(SwapStatus::Claimed);
});

it('lets the super-admin decide', function () {
    [$swap] = caClaimed();

    $this->actingAs(User::factory()->superAdmin()->create())->post(route('swaps.approve', $swap))->assertSessionHas('status');

    expect($swap->fresh()->status)->toBe(SwapStatus::Approved);
});

it('shows the rule message when the cover can no longer be decided', function () {
    [$swap, $admin] = caClaimed();
    swapSvc()->approve($swap, $admin);

    $this->actingAs($admin)->post(route('swaps.approve', $swap))->assertSessionHas('error');
});
