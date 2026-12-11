<?php

namespace Database\Seeders;

use App\Enums\AvailabilityPart;
use App\Enums\DutyStatus;
use App\Exceptions\RosterRuleViolation;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\Service;
use App\Models\User;
use App\Services\AvailabilityService;
use App\Services\DutyRosterService;
use App\Services\DutySwapService;
use App\Services\EventGenerator;
use App\Services\RegularVolunteers;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Demo roster. Needs demo users, so DatabaseSeeder only runs it in local/testing.
 * Goes through the services so roster rules hold; rule violations are skipped.
 */
class DutyRosterSeeder extends Seeder
{
    public function run(EventGenerator $generator, DutyRosterService $roster, AvailabilityService $availability, DutySwapService $swaps, RegularVolunteers $regulars): void
    {
        if (! app()->environment(['local', 'testing']) && ! config('ministry.seed_demo')) {
            $this->command?->warn('Skipping demo duty roster outside local/testing.');

            return;
        }

        // TODO: real roles from owner
        // TODO: real counts from owner
        $roleCounts = ['Duty role A' => 1, 'Duty role B' => 1, 'Duty role C' => 2];

        $from = CarbonImmutable::now(config('app.timezone'))->startOfDay();
        $to = $from->addWeeks(4);
        $n = 0; // rotation counter across the whole seed

        foreach (Branch::orderBy('id')->get() as $branch) {
            $roles = [];
            $sort = 1;
            foreach ($roleCounts as $name => $qty) {
                $roles[$name] = DutyRole::firstOrCreate(
                    ['branch_id' => $branch->id, 'name' => $name],
                    ['sort_order' => $sort++, 'is_active' => true],
                );
            }

            $services = Service::where('branch_id', $branch->id)->get();
            foreach ($services as $service) {
                foreach ($roleCounts as $name => $qty) {
                    $service->dutySlots()->firstOrCreate(
                        ['duty_role_id' => $roles[$name]->id],
                        ['quantity' => $qty],
                    );
                }
            }

            if ($services->isEmpty()) {
                continue;
            }

            $created = $generator->generate($branch, $from, $to);

            $members = User::where('branch_id', $branch->id)
                ->role('member')->orderBy('id')->get();
            if ($members->isEmpty()) {
                continue;
            }
            $head = User::where('branch_id', $branch->id)->role('branch-admin')->first();

            $this->seedRegulars($regulars, $head, $members, $services, $roles, $created);

            $events = Event::where('branch_id', $branch->id)->upcoming()->orderBy('starts_at')->get();
            foreach ($events as $i => $event) {
                if ($i % 2 === 1) {
                    continue; // leave every other event empty (its regulars aside)
                }

                foreach ($roles as $name => $role) {
                    // Fill one seat per role, so Duty role C keeps an empty seat.
                    $member = $members[$n % $members->count()];

                    try {
                        $assignment = $roster->assign($event, $role, $member, $head, notify: false);
                    } catch (RosterRuleViolation) {
                        continue;
                    }

                    $answer = match ($n % 3) {
                        1 => DutyStatus::Accepted,
                        2 => DutyStatus::Declined,
                        default => null, // stays assigned
                    };
                    $n++;

                    if ($answer) {
                        try {
                            $roster->respond($assignment, $member, $answer);
                        } catch (RosterRuleViolation) {
                            // skip
                        }
                    }
                }

                // One demo guest per branch on the first event; Duty role C has a spare seat.
                if ($i === 0) {
                    try {
                        $roster->assignGuest($event, $roles['Duty role C'], 'Guest Volunteer', $head);
                    } catch (RosterRuleViolation) {
                        // no room, skip
                    }
                }
            }

            // Demo availability: AM, PM and whole day on different upcoming dates.
            // mark() refuses members who are on duty then, so try the next member.
            $demo = [
                [AvailabilityPart::Am, 9, 'Morning commitment'],
                [AvailabilityPart::Pm, 10, 'Family event'],
                [AvailabilityPart::WholeDay, 11, 'Out of town'],
            ];
            foreach ($demo as $k => [$part, $days, $note]) {
                foreach ($members->slice($k)->concat($members->take($k)) as $candidate) {
                    try {
                        $availability->mark($candidate, $from->addDays($days), $part, $note);
                        break;
                    } catch (RosterRuleViolation) {
                        // on duty or already marked, try the next member
                    }
                }
            }

            $this->seedSwaps($branch, $members, $roster, $swaps);
        }
    }

    /**
     * Regular volunteers: the first two members serve the same duty at the same service every week, accepted automatically. Set before
     * the fill, like an admin would, and nobody is messaged. Seeding again changes nothing.
     *
     * @param  array<string, DutyRole>  $roles
     */
    private function seedRegulars(RegularVolunteers $regulars, ?User $head, Collection $members, Collection $services, array $roles, Collection $created): void
    {
        if ($head === null) {
            return;
        }

        // Services that run now go first, so the demo shows these duties this month.
        $active = $services->where('is_active', true)->sortBy(fn (Service $s) => $s->starts_on?->isFuture() ? 1 : 0)->values();
        $roles = array_values($roles);

        foreach ($members->take(2)->values() as $i => $member) {
            $service = $active->get($i);

            if ($service !== null && $member->regularDuties()->doesntExist()) {
                $regulars->set($head, $member, [['service_id' => $service->id, 'duty_role_id' => $roles[$i]->id]], tell: false);
            }
        }

        $regulars->fill($head, $created, tell: false);
    }

    /** One open and one claimed demo swap on future duties; skipped quietly when the branch lacks members or duties. */
    private function seedSwaps($branch, $members, DutyRosterService $roster, DutySwapService $swaps): void
    {
        $assignments = DutyAssignment::query()
            ->where('branch_id', $branch->id)
            ->whereNotNull('user_id')
            ->whereIn('status', [DutyStatus::Assigned, DutyStatus::Accepted])
            ->whereHas('event', fn ($q) => $q->where('starts_at', '>', now()))
            ->with('event')
            ->get()
            ->sortBy(fn ($a) => $a->event->starts_at)
            ->values();

        $made = 0;
        foreach ($assignments as $assignment) {
            if ($made >= 2) {
                return;
            }

            try {
                if ($assignment->status === DutyStatus::Assigned) {
                    $roster->respond($assignment, $assignment->user, DutyStatus::Accepted);
                }

                $swap = $swaps->offer($assignment->fresh(), $assignment->user);

                if ($made === 1) {
                    $claimed = false;
                    foreach ($members->where('id', '!=', $assignment->user_id) as $candidate) {
                        try {
                            $swaps->claim($swap, $candidate);
                            $claimed = true;
                            break;
                        } catch (RosterRuleViolation) {
                            // busy or unavailable, try the next member
                        }
                    }

                    if (! $claimed) {
                        $swaps->cancel($swap, $assignment->user);

                        continue;
                    }
                }
            } catch (RosterRuleViolation) {
                continue;
            }

            $made++;
        }
    }
}
