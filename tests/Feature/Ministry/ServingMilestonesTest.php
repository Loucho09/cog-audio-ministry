<?php

use App\Enums\DutyStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\Event;
use App\Models\ServingMilestone;
use App\Models\User;
use App\Notifications\ServingMilestoneReached;
use Illuminate\Support\Facades\Notification;

function serveTimes(User $user, int $times, DutyStatus $status = DutyStatus::Accepted): void
{
    for ($i = 1; $i <= $times; $i++) {
        $start = now()->subDays($i * 7);
        $event = Event::factory()->create(['branch_id' => $user->branch_id, 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(2)]);
        DutyAssignment::factory()->create(['event_id' => $event->id, 'user_id' => $user->id, 'status' => $status]);
    }
}

beforeEach(function () {
    Notification::fake();
    $this->branch = Branch::factory()->create();
});

it('thanks a member once at 10 services served', function () {
    $member = User::factory()->member($this->branch)->create();
    serveTimes($member, 10);

    $this->artisan('duty:milestones')->assertSuccessful();
    $this->artisan('duty:milestones')->assertSuccessful();

    Notification::assertSentToTimes($member, ServingMilestoneReached::class, 1);
    Notification::assertSentTo($member, ServingMilestoneReached::class, fn ($n) => $n->milestone === 10);
});

it('sends only the highest milestone when several are passed at once', function () {
    $member = User::factory()->member($this->branch)->create();
    serveTimes($member, 26);

    $this->artisan('duty:milestones');

    Notification::assertSentToTimes($member, ServingMilestoneReached::class, 1);
    Notification::assertSentTo($member, ServingMilestoneReached::class, fn ($n) => $n->milestone === 25);
    expect(ServingMilestone::where('user_id', $member->id)->pluck('milestone')->sort()->values()->all())->toBe([10, 25]);
});

it('does not count declined duties or services still to come', function () {
    $member = User::factory()->member($this->branch)->create();
    serveTimes($member, 9);
    serveTimes($member, 3, DutyStatus::Declined);
    $future = Event::factory()->create(['branch_id' => $this->branch->id, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHours(2)]);
    DutyAssignment::factory()->create(['event_id' => $future->id, 'user_id' => $member->id, 'status' => DutyStatus::Accepted]);

    $this->artisan('duty:milestones');

    Notification::assertNothingSent();
});
