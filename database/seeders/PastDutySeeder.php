<?php

namespace Database\Seeders;

use App\Enums\DutyStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\Service;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;

/**
 * Demo history for the Reports page: about six weeks of past events per branch with
 * duties in mixed statuses. Runs after DutyRosterSeeder (needs its duty roles) and only
 * in local/testing. Rows are written directly and marked as already notified and
 * reminded, so notification and reminder jobs ignore them. Safe to run twice.
 */
class PastDutySeeder extends Seeder
{
    /** Mostly accepted, some declined, some still unanswered, a couple covered (swapped). */
    private const PATTERN = [
        DutyStatus::Accepted, DutyStatus::Accepted, DutyStatus::Declined, DutyStatus::Accepted,
        DutyStatus::Assigned, DutyStatus::Accepted, DutyStatus::Accepted, DutyStatus::Swapped,
        DutyStatus::Accepted, DutyStatus::Declined, DutyStatus::Accepted, DutyStatus::Assigned,
    ];

    public function run(): void
    {
        if (! app()->environment(['local', 'testing']) && ! config('ministry.seed_demo')) {
            return;
        }

        $today = CarbonImmutable::now(config('app.timezone'))->startOfDay();
        $n = 0;

        foreach (Branch::orderBy('id')->get() as $branch) {
            $roles = DutyRole::where('branch_id', $branch->id)->where('is_active', true)->orderBy('sort_order')->get();
            $members = User::where('branch_id', $branch->id)->role('member')->orderBy('id')->get();
            if ($roles->isEmpty() || $members->isEmpty()) {
                continue;
            }

            $this->createPastEvents($branch, $today);

            $events = Event::where('branch_id', $branch->id)
                ->where('starts_at', '<', $today)
                ->orderBy('starts_at')
                ->get();

            foreach ($events as $i => $event) {
                if ($i % 2 === 1) {
                    continue;
                }

                foreach ($roles as $role) {
                    $member = $members[$n % $members->count()];
                    $status = self::PATTERN[$n % count(self::PATTERN)];
                    $n++;

                    $assignment = DutyAssignment::firstOrCreate(
                        ['event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $member->id],
                        ['branch_id' => $branch->id, 'status' => $status->value],
                    );

                    if ($assignment->wasRecentlyCreated) {
                        $assignment->forceFill([
                            'responded_at' => $status === DutyStatus::Assigned ? null : $event->starts_at->subDays(3),
                            'notified_at' => $event->starts_at->subDays(7),
                            'reminded_day_at' => $event->starts_at->subDay(),
                            'reminded_soon_at' => $event->starts_at->subHours(2),
                        ])->save();
                    }
                }
            }
        }
    }

    /** The generator refuses past dates, so past events are made here, one per matching service day. */
    private function createPastEvents(Branch $branch, CarbonImmutable $today): void
    {
        $tz = config('app.timezone');

        foreach (Service::where('branch_id', $branch->id)->active()->get() as $service) {
            for ($day = $today->subWeeks(6); $day->lessThan($today); $day = $day->addDay()) {
                if ($day->dayOfWeek !== (int) $service->day_of_week) {
                    continue;
                }

                $startsAt = CarbonImmutable::parse($day->format('Y-m-d').' '.$service->start_time, $tz);
                Event::firstOrCreate(
                    ['service_id' => $service->id, 'starts_at' => $startsAt],
                    ['branch_id' => $branch->id, 'name' => $service->name, 'ends_at' => $startsAt->addHours(2)],
                );
            }
        }
    }
}
