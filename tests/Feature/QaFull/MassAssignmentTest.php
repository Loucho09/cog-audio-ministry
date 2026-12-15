<?php

use App\Enums\DutyStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutySwap;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\JoinApplication;
use App\Models\MemberUnavailability;
use App\Models\User;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(function () {
    RateLimiter::clear(md5('join-form'.'join:127.0.0.1'));
    $this->a = Branch::factory()->create(['is_main' => false]);
    $this->b = Branch::factory()->create(['is_main' => false]);
    $this->member = User::factory()->member($this->a)->create();
    $this->sneaky = [
        'role' => 'super-admin', 'roles' => ['super-admin'], 'branch_id' => $this->b->id, 'status' => 'approved',
        'user_id' => 999999, 'assigned_by' => 999999, 'is_main' => true, 'must_change_password' => 0,
        'offered_by' => 999999, 'claimed_by' => 999999, 'decided_by' => 999999, 'returned_by_id' => 999999,
    ];
});

function assertMemberUntouched(User $user, Branch $branch): void
{
    $user = $user->fresh();
    expect($user->hasRole('member'))->toBeTrue()
        ->and($user->hasRole('super-admin'))->toBeFalse()
        ->and($user->branch_id)->toBe($branch->id)
        ->and(Branch::where('is_main', true)->count())->toBe(0);
}

it('ignores sneaky fields on profile update', function () {
    $this->actingAs($this->member)->patch(route('profile.update'), $this->sneaky + ['name' => 'New Name', 'email' => $this->member->email])
        ->assertSessionHasNoErrors();

    expect($this->member->fresh()->name)->toBe('New Name');
    assertMemberUntouched($this->member, $this->a);
});

it('ignores sneaky fields on notification prefs and settings', function () {
    $this->actingAs($this->member)->patch(route('profile.notifications.update'), $this->sneaky);
    $this->actingAs($this->member)->patch(route('settings.update'), $this->sneaky + ['theme' => 'dark']);

    assertMemberUntouched($this->member, $this->a);
});

it('ignores sneaky fields on the public join form', function () {
    $this->post(route('join.store'), [
        'full_name' => 'Juan Dela Cruz', 'roles' => ['sound'], 'special_events' => '1', 'experience' => 'some',
        'contact_number' => '09171234567', 'facebook_url' => 'https://www.facebook.com/juan.test', 'email' => 'juan@example.com', 'branch_id' => $this->a->id,
        'consent' => '1', 'website' => '',
        'status' => 'approved', 'user_id' => 999999, 'reviewed_by' => 999999, 'is_main' => true,
    ])->assertSessionHasNoErrors();

    $app = JoinApplication::where('email', 'juan@example.com')->firstOrFail();
    expect($app->status)->toBe(JoinApplication::STATUS_PENDING)
        ->and($app->user_id)->toBeNull()
        ->and($app->reviewed_by)->toBeNull()
        ->and($app->branch_id)->toBe($this->a->id)
        ->and(User::where('email', 'juan@example.com')->exists())->toBeFalse();
});

it('ignores sneaky fields on respond and swap', function () {
    [$event, $role] = rosterEvent();
    $owner = rosterMember($event);
    $duty = DutyAssignment::factory()->create([
        'event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $owner->id, 'status' => DutyStatus::Assigned,
    ]);

    $this->actingAs($owner)->post(route('duties.accept', $duty), $this->sneaky);
    $duty->refresh();
    expect($duty->status)->toBe(DutyStatus::Accepted)->and($duty->user_id)->toBe($owner->id)
        ->and($duty->branch_id)->toBe($event->branch_id)->and($duty->assigned_by)->not->toBe(999999);

    $this->actingAs($owner)->post(route('swaps.store', $duty), $this->sneaky);
    $swap = DutySwap::firstOrFail();
    expect($swap->offered_by)->toBe($owner->id)->and($swap->claimed_by)->toBeNull()
        ->and($swap->decided_by)->toBeNull()->and($swap->branch_id)->toBe($event->branch_id);
});

it('ignores sneaky fields on availability', function () {
    $this->actingAs($this->member)->post(route('availability.store'), $this->sneaky + [
        'date' => now()->addDays(3)->toDateString(), 'part' => 'whole_day',
    ])->assertSessionHasNoErrors();

    $entry = MemberUnavailability::firstOrFail();
    expect($entry->user_id)->toBe($this->member->id)->and($entry->branch_id)->toBe($this->a->id);
});

it('ignores sneaky fields on borrow', function () {
    $item = EquipmentItem::factory()->create(['branch_id' => $this->a->id]);

    $this->actingAs($this->member)->post(route('equipment.borrow', $item), $this->sneaky);

    $loan = EquipmentLoan::firstOrFail();
    expect($loan->user_id)->toBe($this->member->id)->and($loan->returned_by_id)->toBeNull();
});

it('ignores a forged user_id and branch_id on the member profile delete path', function () {
    $this->actingAs($this->member)->delete(route('profile.destroy'), $this->sneaky + ['password' => 'wrong']);

    expect(User::find($this->member->id))->not->toBeNull();
});
