<?php

use App\Enums\AvailabilityPart;
use App\Enums\DutyStatus;
use App\Enums\SwapStatus;
use App\Exceptions\RosterRuleViolation;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutySwap;
use App\Models\MemberUnavailability;
use App\Models\User;
use App\Notifications\DutySwapUpdated;
use Illuminate\Support\Facades\Notification;

/** @return array{0: DutyAssignment, 1: User} a duty (Assigned unless told otherwise) and its member */
function cvDuty(DutyStatus $status = DutyStatus::Assigned): array
{
    [$event, $role] = rosterEvent();
    $member = rosterMember($event);
    $duty = DutyAssignment::factory()->create([
        'event_id' => $event->id, 'branch_id' => $event->branch_id, 'duty_role_id' => $role->id,
        'user_id' => $member->id, 'status' => $status,
    ]);

    return [$duty, $member];
}

it('asks everyone in the branch and keeps the member on duty', function () {
    [$duty, $member] = cvDuty();

    $swap = swapSvc()->askForCover($duty, $member);

    expect($swap->status)->toBe(SwapStatus::Open)->and($swap->requested_user_id)->toBeNull()
        ->and($duty->fresh()->status)->toBe(DutyStatus::SwapRequested)
        ->and($duty->fresh()->responded_at)->not->toBeNull();
});

it('asks from an already accepted duty too', function () {
    [$duty, $member] = cvDuty(DutyStatus::Accepted);

    expect(swapSvc()->askForCover($duty, $member)->status)->toBe(SwapStatus::Open);
});

it('asks one person, tells them with the reason, and only they can say yes', function () {
    [$duty, $member] = cvDuty();
    $carlo = User::factory()->member($duty->event->branch)->create(['name' => 'Carlo']);
    $other = User::factory()->member($duty->event->branch)->create();
    Notification::fake();

    $swap = swapSvc()->askForCover($duty, $member, $carlo, 'work');

    expect($swap->requested_user_id)->toBe($carlo->id)
        ->and(swapSvc()->coverableBy($carlo)->pluck('id')->all())->toBe([$swap->id])
        ->and(swapSvc()->coverableBy($other))->toBeEmpty();
    Notification::assertSentTo($carlo, DutySwapUpdated::class, fn ($n) => $n->type === DutySwapUpdated::REQUESTED && str_contains($n->toArray($carlo)['message'], 'Work'));
    Notification::assertNotSentTo($other, DutySwapUpdated::class);

    expect(fn () => swapSvc()->claim($swap, $other))->toThrow(RosterRuleViolation::class, 'asked of someone else');
    expect(swapSvc()->claim($swap, $carlo)->status)->toBe(SwapStatus::Claimed);
});

it('does not tell anyone when it asks everyone', function () {
    [$duty, $member] = cvDuty();
    User::factory()->member($duty->event->branch)->create();
    Notification::fake();

    swapSvc()->askForCover($duty, $member);

    Notification::assertNothingSent();
});

it('refuses a person who is self, an admin, away, busy or in another branch', function () {
    [$duty, $member] = cvDuty();
    $branch = $duty->event->branch;
    $away = User::factory()->member($branch)->create();
    MemberUnavailability::create(['user_id' => $away->id, 'branch_id' => $branch->id, 'date' => $duty->event->starts_at->toDateString(), 'part' => AvailabilityPart::WholeDay]);
    $busy = User::factory()->member($branch)->create();
    [$e2, $r2] = rosterEvent(like: $duty->event);
    DutyAssignment::factory()->create(['event_id' => $e2->id, 'branch_id' => $branch->id, 'duty_role_id' => $r2->id, 'user_id' => $busy->id, 'status' => DutyStatus::Accepted]);

    foreach ([$member, User::factory()->branchAdmin($branch)->create(), $away, $busy, User::factory()->member(Branch::factory()->create())->create()] as $bad) {
        expect(fn () => swapSvc()->askForCover($duty, $member, $bad))->toThrow(RosterRuleViolation::class);
    }

    expect($duty->fresh()->status)->toBe(DutyStatus::Assigned)->and(DutySwap::count())->toBe(0);
});

it('refuses someone else, a bad reason, a second request, and a started event', function () {
    [$duty, $member] = cvDuty();
    $other = User::factory()->member($duty->event->branch)->create();

    expect(fn () => swapSvc()->askForCover($duty, $other))->toThrow(RosterRuleViolation::class, 'not yours');
    expect($duty->fresh()->status)->toBe(DutyStatus::Assigned);
    expect(fn () => swapSvc()->askForCover($duty, $member, null, 'bored'))->toThrow(RosterRuleViolation::class);

    swapSvc()->askForCover($duty, $member);
    expect(fn () => swapSvc()->askForCover($duty->fresh(), $member))->toThrow(RosterRuleViolation::class);

    [$old, $oldMember] = cvDuty();
    $old->event->update(['starts_at' => now()->subHour(), 'ends_at' => now()->addHour()]);
    expect(fn () => swapSvc()->askForCover($old->fresh(), $oldMember))->toThrow(RosterRuleViolation::class);
});

it('lists free teammates only, for the owner only', function () {
    [$duty, $member] = cvDuty();
    $branch = $duty->event->branch;
    $free = User::factory()->member($branch)->create(['name' => 'Carlo']);
    $away = User::factory()->member($branch)->create(['name' => 'Paul']);
    MemberUnavailability::create(['user_id' => $away->id, 'branch_id' => $branch->id, 'date' => $duty->event->starts_at->toDateString(), 'part' => AvailabilityPart::WholeDay]);
    User::factory()->branchAdmin($branch)->create();
    User::factory()->member(Branch::factory()->create())->create();

    expect(swapSvc()->coverCandidates($duty, $member)->pluck('id')->all())->toBe([$free->id]);
    expect(fn () => swapSvc()->coverCandidates($duty, $free))->toThrow(RosterRuleViolation::class);
});

it('sends the cover form to everyone or one person', function () {
    [$duty, $member] = cvDuty();
    $carlo = User::factory()->member($duty->event->branch)->create();

    $this->actingAs($member)->post(route('swaps.ask', $duty), ['who' => 'one', 'person' => $carlo->id, 'reason' => 'family'])
        ->assertRedirect(route('dashboard'))->assertSessionHas('status');

    expect(DutySwap::first()->requested_user_id)->toBe($carlo->id);
});

it('asks for a person when "one person" is chosen', function () {
    [$duty, $member] = cvDuty();

    $this->actingAs($member)->post(route('swaps.ask', $duty), ['who' => 'one'])->assertSessionHasErrors('person');
    expect(DutySwap::count())->toBe(0);
});

it('shows the rule message for a person in another branch, and forbids other members', function () {
    [$duty, $member] = cvDuty();
    $stranger = User::factory()->member(Branch::factory()->create())->create();

    $this->actingAs($member)->post(route('swaps.ask', $duty), ['who' => 'one', 'person' => $stranger->id])->assertSessionHas('error');
    expect(DutySwap::count())->toBe(0);

    $other = User::factory()->member($duty->event->branch)->create();
    $this->actingAs($other)->post(route('swaps.ask', $duty), ['who' => 'everyone'])->assertForbidden();
    $this->actingAs(User::factory()->branchAdmin($duty->event->branch)->create())->post(route('swaps.ask', $duty), ['who' => 'everyone'])->assertForbidden();
});

it('shows the cover form on the duty card and the tracker once asked', function () {
    [$duty, $member] = cvDuty();
    $carlo = User::factory()->member($duty->event->branch)->create(['name' => 'Carlo']);

    $this->actingAs($member)->get(route('dashboard'))->assertOk()
        ->assertSee('Ask someone to cover')->assertSee('Ask everyone in my branch')->assertSee('Send request')->assertSee('Carlo');

    $swap = swapSvc()->askForCover($duty, $member, $carlo);
    $this->get(route('member.page', 'duties'))->assertOk()
        ->assertSee('Your cover request')->assertSee('Asked')->assertSee('Carlo said yes')->assertSee('Admin OK')
        ->assertSee('still on duty until the admin approves');

    swapSvc()->claim($swap, $carlo);
    $this->get(route('member.page', 'duties'))->assertOk()->assertSee('Carlo said yes');
});

it('leaves the duty unanswered when the cover request fails', function () {
    [$duty, $member] = cvDuty();
    $duty->event->update(['starts_at' => now()->subHour(), 'ends_at' => now()->addHour()]);

    expect(fn () => swapSvc()->askForCover($duty->fresh(), $member))->toThrow(RosterRuleViolation::class);
    expect($duty->fresh()->status)->toBe(DutyStatus::Assigned)->and(DutySwap::count())->toBe(0);
});

it('asks everyone instead when the person asked does not answer', function () {
    [$duty, $member] = cvDuty();
    $carlo = User::factory()->member($duty->event->branch)->create();
    $old = swapSvc()->askForCover($duty, $member, $carlo);

    $new = swapSvc()->askEveryoneInstead($old, $member);

    expect($old->fresh()->status)->toBe(SwapStatus::Cancelled)
        ->and($new->status)->toBe(SwapStatus::Open)->and($new->requested_user_id)->toBeNull()
        ->and($duty->fresh()->status)->toBe(DutyStatus::SwapRequested);
    expect(fn () => swapSvc()->askEveryoneInstead($new, $carlo))->toThrow(RosterRuleViolation::class);
});

it('shows the ask-everyone button on a targeted request', function () {
    [$duty, $member] = cvDuty();
    swapSvc()->askForCover($duty, $member, User::factory()->member($duty->event->branch)->create());

    $this->actingAs($member)->get(route('member.page', 'duties'))->assertSee('Ask everyone instead');
});
