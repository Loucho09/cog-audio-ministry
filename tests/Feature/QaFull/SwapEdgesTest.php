<?php

use App\Enums\DutyStatus;
use App\Enums\SwapStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutySwap;
use App\Models\User;
use App\Notifications\DutySwapUpdated;
use Illuminate\Support\Facades\Notification;

function qaAcceptedDuty(): DutyAssignment
{
    [$event, $role] = rosterEvent();

    return DutyAssignment::factory()->create(['event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => rosterMember($event)->id, 'status' => DutyStatus::Accepted]);
}

test('ask cover validates who, person and reason, and double submit makes one request', function () {
    Notification::fake();
    $duty = qaAcceptedDuty();
    $other = User::factory()->member(Branch::factory()->create())->create();
    $mate = User::factory()->member($duty->event->branch)->create();
    $url = route('swaps.ask', $duty);

    $this->actingAs($duty->user)->post($url, ['who' => 'nobody'])->assertSessionHasErrors('who');
    $this->actingAs($duty->user)->post($url, ['who' => 'one'])->assertSessionHasErrors('person');
    $this->actingAs($duty->user)->post($url, ['who' => 'one', 'person' => 999999])->assertSessionHasErrors('person');
    $this->actingAs($duty->user)->post($url, ['who' => 'everyone', 'reason' => '<script>x</script>'])->assertSessionHasErrors('reason');
    $this->actingAs($duty->user)->post($url, ['who' => 'one', 'person' => $other->id])->assertSessionHas('error');
    $this->actingAs($duty->user)->post($url, ['who' => 'one', 'person' => $duty->user_id])->assertSessionHas('error');
    expect(DutySwap::count())->toBe(0)->and($duty->fresh()->status)->toBe(DutyStatus::Accepted);

    $this->actingAs($duty->user)->post($url, ['who' => 'one', 'person' => $mate->id, 'reason' => 'sick'])->assertSessionHas('status');
    $this->actingAs($duty->user)->post($url, ['who' => 'one', 'person' => $mate->id, 'reason' => 'sick'])->assertSessionHas('error');
    expect(DutySwap::count())->toBe(1);
    Notification::assertSentToTimes($mate, DutySwapUpdated::class, 1);
});

test('two members claiming the same open cover: one wins, the other is told kindly, admins hear once', function () {
    Notification::fake();
    [$swap, $duty] = openSwap();
    $admin = branchAdminFor($duty);
    $a = rosterMember($duty->event);
    $b = rosterMember($duty->event);

    $this->actingAs($a)->post(route('swaps.claim', $swap))->assertSessionHas('status');
    $this->actingAs($b)->post(route('swaps.claim', $swap))->assertSessionHas('error');
    expect($swap->fresh()->claimed_by)->toBe($a->id);
    Notification::assertSentToTimes($admin, DutySwapUpdated::class, 1);
});

test('two admins approving or rejecting the same claim: second is refused, nobody is told twice', function () {
    [$swap, $duty, $claimer] = claimedSwap();
    $a1 = branchAdminFor($duty);
    $a2 = User::factory()->branchAdmin($duty->event->branch)->create();
    Notification::fake();

    $this->actingAs($a1)->post(route('swaps.approve', $swap))->assertSessionHas('status');
    $this->actingAs($a2)->post(route('swaps.approve', $swap))->assertSessionHas('error');
    $this->actingAs($a2)->post(route('swaps.reject', $swap))->assertSessionHas('error');

    expect($swap->fresh()->status)->toBe(SwapStatus::Approved);
    expect(DutyAssignment::where('event_id', $duty->event_id)->where('user_id', $claimer->id)->count())->toBe(1);
    Notification::assertSentToTimes($claimer, DutySwapUpdated::class, 1);
    Notification::assertSentToTimes($duty->user, DutySwapUpdated::class, 1);
});

test('offerer cannot cancel after approval and cannot ask again for a covered duty', function () {
    [$swap, $duty] = claimedSwap();
    $admin = branchAdminFor($duty);
    $this->actingAs($admin)->post(route('swaps.approve', $swap));

    $this->actingAs($duty->user)->post(route('swaps.cancel', $swap))->assertSessionHas('error');
    $this->actingAs($duty->user)->post(route('swaps.ask', $duty), ['who' => 'everyone'])->assertSessionHas('error');
    expect($duty->fresh()->status)->toBe(DutyStatus::Swapped);
});

test('cover request is closed once the service has started', function () {
    [$swap, $duty] = openSwap();
    $m = rosterMember($duty->event);
    $this->travelTo($duty->event->starts_at->copy()->addMinute());

    $this->actingAs($m)->post(route('swaps.claim', $swap))->assertSessionHas('error');
    $this->actingAs($duty->user)->post(route('swaps.cancel', $swap))->assertSessionHas('error');
    expect($swap->fresh()->status)->toBe(SwapStatus::Open);
});

test('unauthenticated and guest answers do not reach swap routes', function () {
    [$swap] = openSwap();
    $this->post(route('swaps.claim', $swap))->assertRedirect(route('login'));
    $this->post(route('swaps.claim', 999999))->assertRedirect(route('login'));
});
