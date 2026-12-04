<?php

use App\Enums\AvailabilityPart;
use App\Enums\DutyStatus;
use App\Enums\SwapStatus;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutySwap;
use App\Models\MemberUnavailability;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

function qaDuty(DutyStatus $status = DutyStatus::Assigned): DutyAssignment
{
    [$event, $role] = rosterEvent();

    return DutyAssignment::factory()->create([
        'event_id' => $event->id,
        'duty_role_id' => $role->id,
        'user_id' => rosterMember($event)->id,
        'status' => $status,
    ]);
}

test('super-admin cannot accept or decline another member duty', function () {
    $duty = qaDuty();
    $sa = User::factory()->superAdmin()->create();

    $this->actingAs($sa)->post(route('duties.accept', $duty))->assertForbidden();
    $this->actingAs($sa)->post(route('duties.decline', $duty))->assertForbidden();
    expect($duty->fresh()->status)->toBe(DutyStatus::Assigned);
});

test('super-admin cannot offer a swap or ask cover for another member duty', function () {
    $duty = qaDuty(DutyStatus::Accepted);
    $sa = User::factory()->superAdmin()->create();

    $this->actingAs($sa)->post(route('swaps.store', $duty))->assertForbidden();
    $this->actingAs($sa)->post(route('swaps.ask', $duty), ['who' => 'everyone'])->assertForbidden();
    expect($duty->fresh()->status)->toBe(DutyStatus::Accepted);
});

test('super-admin cannot claim or cancel a member swap', function () {
    [$swap] = openSwap();
    $sa = User::factory()->superAdmin()->create();

    $this->actingAs($sa)->post(route('swaps.claim', $swap))->assertForbidden();
    $this->actingAs($sa)->post(route('swaps.cancel', $swap))->assertForbidden();
    $this->actingAs($sa)->post(route('swaps.ask-everyone', $swap))->assertForbidden();

    expect(DutySwap::count())->toBe(1)
        ->and($swap->fresh()->status)->toBe(SwapStatus::Open)
        ->and($swap->fresh()->claimed_by)->toBeNull();
});

test('super-admin can still approve and reject swaps and update duties', function () {
    $sa = User::factory()->superAdmin()->create();

    [$swap] = claimedSwap();
    $this->actingAs($sa)->post(route('swaps.approve', $swap))->assertRedirect();
    expect($swap->fresh()->status)->toBe(SwapStatus::Approved);

    [$swap2] = claimedSwap();
    $this->actingAs($sa)->post(route('swaps.reject', $swap2))->assertRedirect();
    expect($swap2->fresh()->status)->not->toBe(SwapStatus::Claimed);

    $other = qaDuty();
    expect(Gate::forUser($sa)->allows('update', $other))->toBeTrue()
        ->and(Gate::forUser($sa)->allows('delete', $other))->toBeTrue();
});

test('super-admin cannot delete or create member availability', function () {
    $member = User::factory()->member(Branch::factory()->create())->create();
    $entry = MemberUnavailability::create([
        'user_id' => $member->id, 'branch_id' => $member->branch_id,
        'date' => now()->addDays(3)->toDateString(), 'part' => AvailabilityPart::WholeDay,
    ]);
    $sa = User::factory()->superAdmin()->create();

    $this->actingAs($sa)->delete(route('availability.destroy', $entry))->assertForbidden();
    expect(MemberUnavailability::count())->toBe(1);
    $this->actingAs($sa)->post(route('availability.store'), [
        'date' => now()->addDays(2)->toDateString(), 'part' => 'whole_day',
    ])->assertForbidden();
});

test('member cannot delete another member availability', function () {
    $branch = Branch::factory()->create();
    $a = User::factory()->member($branch)->create();
    $b = User::factory()->member($branch)->create();
    $entry = MemberUnavailability::create([
        'user_id' => $a->id, 'branch_id' => $branch->id,
        'date' => now()->addDays(3)->toDateString(), 'part' => AvailabilityPart::WholeDay,
    ]);

    $this->actingAs($b)->delete(route('availability.destroy', $entry))->assertForbidden();
    expect(MemberUnavailability::count())->toBe(1);
});

test('member cannot unpin a branch announcement or another member message', function () {
    $branch = Branch::factory()->create();
    $member = User::factory()->member($branch)->create();
    $other = User::factory()->member($branch)->create();
    $post = Announcement::factory()->create(['branch_id' => $branch->id, 'is_pinned' => true, 'pinned_at' => now()]);
    $private = Announcement::factory()->create(['branch_id' => $branch->id, 'recipient_id' => $other->id, 'is_pinned' => true, 'pinned_at' => now()]);

    $this->actingAs($member)->post(route('announcements.unpin', $post))->assertForbidden();
    $this->actingAs($member)->post(route('announcements.unpin', $private))->assertForbidden();
    expect($post->fresh()->is_pinned)->toBeTrue();
});

test('owner can still accept their own duty', function () {
    $duty = qaDuty();

    $this->actingAs($duty->user)->post(route('duties.accept', $duty))->assertRedirect();
    expect($duty->fresh()->status)->toBe(DutyStatus::Accepted);
});
