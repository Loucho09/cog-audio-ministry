<?php

namespace App\Console\Commands;

use App\Enums\DutyStatus;
use App\Models\DutyAssignment;
use App\Models\ServingMilestone;
use App\Models\User;
use App\Notifications\ServingMilestoneReached;
use Illuminate\Console\Command;
use Throwable;

/**
 * Thanks members at 10, 25 and 50 services served (accepted duties of services that already ended).
 * Each milestone is recorded once. Someone who passed several at once only gets the thank-you for the highest.
 */
class SendServingMilestones extends Command
{
    protected $signature = 'duty:milestones';

    protected $description = 'Thank members who reached 10, 25 or 50 services served';

    public function handle(): int
    {
        $counts = DutyAssignment::query()
            ->join('events', 'events.id', '=', 'duty_assignments.event_id')
            ->whereNotNull('duty_assignments.user_id')
            ->where('duty_assignments.status', DutyStatus::Accepted->value)
            ->where('events.ends_at', '<', now())
            ->groupBy('duty_assignments.user_id')
            ->havingRaw('count(distinct duty_assignments.event_id) >= ?', [min(ServingMilestone::STEPS)])
            ->selectRaw('duty_assignments.user_id as user_id, count(distinct duty_assignments.event_id) as served')
            ->pluck('served', 'user_id');

        $done = ServingMilestone::query()->whereIn('user_id', $counts->keys())->get()->groupBy('user_id');
        $sent = 0;

        foreach ($counts as $userId => $served) {
            $reached = array_filter(ServingMilestone::STEPS, fn (int $step) => $step <= (int) $served);
            $new = array_values(array_diff($reached, $done->get($userId, collect())->pluck('milestone')->all()));

            if ($new === []) {
                continue;
            }

            // Recorded first, so a mail failure never repeats the thank-you.
            foreach ($new as $step) {
                ServingMilestone::query()->firstOrCreate(['user_id' => $userId, 'milestone' => $step], ['reached_at' => now()]);
            }

            try {
                User::query()->find($userId)?->notify(new ServingMilestoneReached(max($new)));
                $sent++;
            } catch (Throwable $e) {
                report($e);
            }
        }

        $this->info("Milestone thank-yous sent: {$sent}.");

        return self::SUCCESS;
    }
}
