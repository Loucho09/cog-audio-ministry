<?php

use App\Enums\DutyStatus;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\ServingMilestone;
use App\Models\User;
use App\Services\ServingHistory;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

/*
 * "My serving history" on My schedule and the Served column in /admin Members (brain/Features/serving-history.md).
 * Served = accepted duties of services that already ended, one per event.
 */

beforeEach(function () {
    $this->branch = Branch::factory()->create(['name' => 'History Branch']);
    $this->member = User::factory()->member($this->branch)->create();
});

/** One event of $branch from $start (2 hours long) where $user holds a duty with $status. */
function historyDuty(User $user, CarbonImmutable|Carbon\Carbon $start, DutyStatus $status = DutyStatus::Accepted, array $event = [], ?string $role = null): Event
{
    $model = Event::factory()->create(['branch_id' => $user->branch_id, 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(2)] + $event);
    historyRole($model, $user, $status, $role);

    return $model;
}

function historyRole(Event $event, User $user, DutyStatus $status = DutyStatus::Accepted, ?string $role = null): DutyAssignment
{
    $extra = $role === null ? [] : ['duty_role_id' => DutyRole::factory()->create(['branch_id' => $event->branch_id, 'name' => $role])->id];

    return DutyAssignment::factory()->create(['event_id' => $event->id, 'branch_id' => $event->branch_id, 'user_id' => $user->id, 'status' => $status] + $extra);
}

function historyPage(User $user, array $query = []): string
{
    return test()->actingAs($user)->get(route('member.page', ['page' => 'duties'] + $query))->assertOk()->getContent();
}

describe('totals', function () {
    it('counts all-time and this year in Manila time', function () {
        $this->travelTo(CarbonImmutable::parse('2027-01-01 01:00', 'Asia/Manila'));
        historyDuty($this->member, CarbonImmutable::parse('2026-12-31 20:00', 'Asia/Manila')); // ends 22:00, last year
        historyDuty($this->member, CarbonImmutable::parse('2026-06-01 09:00', 'Asia/Manila'));
        historyDuty($this->member, CarbonImmutable::parse('2026-12-31 22:30', 'Asia/Manila')); // starts last year, ended 00:30
        historyDuty($this->member, CarbonImmutable::parse('2027-01-01 00:00', 'Asia/Manila')); // ends 02:00: not yet ended

        expect(app(ServingHistory::class)->totals($this->member))->toBe(['all' => 3, 'year' => 0]);

        $this->travelTo(CarbonImmutable::parse('2027-01-01 03:00', 'Asia/Manila'));
        expect(app(ServingHistory::class)->totals($this->member))->toBe(['all' => 4, 'year' => 1]);

        $html = historyPage($this->member);
        expect($html)->toContain(e(trans_choice('serving_history.total', 4, ['count' => 4])))
            ->toContain(e(trans_choice('serving_history.year', 1, ['count' => 1])));
    });

    it('counts only accepted duties of services that already ended', function () {
        foreach ([DutyStatus::Declined, DutyStatus::Assigned, DutyStatus::SwapRequested, DutyStatus::Swapped] as $i => $status) {
            historyDuty($this->member, now()->subDays($i + 2), $status);
        }
        historyDuty($this->member, now()->addDay());
        historyDuty($this->member, now()->subHour()); // started, still running
        historyDuty($this->member, now()->subDays(9));

        expect(app(ServingHistory::class)->totals($this->member)['all'])->toBe(1);
    });

    it('counts an event once when the member held two roles', function () {
        $event = historyDuty($this->member, now()->subDays(3), role: 'Front of house');
        historyRole($event, $this->member, role: 'Monitors');

        expect(app(ServingHistory::class)->totals($this->member)['all'])->toBe(1);
        expect(historyPage($this->member))->toContain('Front of house, Monitors');
    });

    it('matches what the milestone command counts', function () {
        $other = User::factory()->member($this->branch)->create();
        foreach (range(1, 12) as $i) {
            $event = historyDuty($this->member, now()->subDays($i * 7));
            if ($i % 3 === 0) {
                historyRole($event, $this->member);
            }
        }
        historyDuty($this->member, now()->subDays(100), DutyStatus::Declined);
        historyDuty($this->member, now()->addDays(2));
        historyDuty($other, now()->subDays(2));

        $this->artisan('duty:milestones')->assertSuccessful();

        expect(app(ServingHistory::class)->totals($this->member)['all'])->toBe(12)
            ->and(ServingMilestone::where('user_id', $this->member->id)->pluck('milestone')->all())->toBe([10]);
    });
});

describe('the list on My schedule', function () {
    it('shows past services newest first with date, name, role and branch', function () {
        historyDuty($this->member, CarbonImmutable::parse('2026-11-03 19:00'), event: ['name' => 'Older Revival'], role: 'Mixer');
        historyDuty($this->member, CarbonImmutable::parse('2026-12-06 17:30'), event: ['name' => 'Newer Empowered'], role: 'Stage');
        historyDuty($this->member, now()->addDays(3), event: ['name' => 'Future Service']);
        historyDuty($this->member, now()->subDays(2), DutyStatus::Declined, ['name' => 'Said No Service']);
        historyDuty($this->member, now()->subDays(4), DutyStatus::Swapped, ['name' => 'Covered Service']);

        $html = historyPage($this->member);
        $section = str($html)->after('id="served-heading"')->toString();

        expect($section)->toContain('Newer Empowered')->toContain('Older Revival')
            ->toContain('Sun, Dec 6, 2026')->toContain('Tue, Nov 3, 2026')
            ->toContain('Mixer')->toContain('Stage')->toContain('History Branch')
            ->not->toContain('Future Service')->not->toContain('Said No Service')->not->toContain('Covered Service')
            ->and(strpos($section, 'Newer Empowered'))->toBeLessThan(strpos($section, 'Older Revival'));
    });

    it('shows 10 at first and more behind Show more', function () {
        foreach (range(1, 12) as $i) {
            historyDuty($this->member, now()->subDays($i), event: ['name' => sprintf('Served %02d', $i)]);
        }

        $first = historyPage($this->member);
        expect($first)->toContain('Served 10')->not->toContain('Served 11')
            ->toContain('href="'.e(route('member.page', ['page' => 'duties', 'served' => 2])).'#served-heading"');

        $more = historyPage($this->member, ['served' => 2]);
        expect($more)->toContain('Served 01')->toContain('Served 12')
            ->not->toContain(e(route('member.page', ['page' => 'duties', 'served' => 3])));
    });

    it('ignores a bad page number', function () {
        historyDuty($this->member, now()->subDays(2), event: ['name' => 'Only One']);

        expect(historyPage($this->member, ['served' => 'abc']))->toContain('Only One');
        expect(historyPage($this->member, ['served' => -4]))->toContain('Only One');
    });

    it('never shows another member\'s services', function () {
        $other = User::factory()->member($this->branch)->create();
        historyDuty($other, now()->subDays(2), event: ['name' => 'Someone Else Served']);
        historyDuty($this->member, now()->subDays(3), event: ['name' => 'Mine Served']);

        $html = historyPage($this->member, ['served' => 2]);
        expect($html)->toContain('Mine Served')->not->toContain('Someone Else Served')
            ->and(app(ServingHistory::class)->totals($this->member)['all'])->toBe(1);
    });

    it('shows a friendly line before the first service', function () {
        historyDuty($this->member, now()->addDays(2));

        expect(historyPage($this->member))->toContain(e(__('serving_history.empty')))
            ->toContain(e(trans_choice('serving_history.total', 0, ['count' => 0])));
    });
});

describe('the Served column in admin Members', function () {
    it('shows each member\'s count, scoped to the admin\'s branch, and sorts', function () {
        $busy = User::factory()->member($this->branch)->create();
        foreach (range(1, 3) as $i) {
            $event = historyDuty($busy, now()->subDays($i * 7));
            historyRole($event, $busy);
        }
        historyDuty($busy, now()->addDay());
        historyDuty($this->member, now()->subDays(2));
        $elsewhere = User::factory()->member(Branch::factory()->create())->create();
        historyDuty($elsewhere, now()->subDays(2));

        $this->actingAs(User::factory()->branchAdmin($this->branch)->create());

        Livewire::test(ListUsers::class)
            ->assertTableColumnStateSet('served_count', 3, $busy)
            ->assertTableColumnStateSet('served_count', 1, $this->member)
            ->assertCanNotSeeTableRecords([$elsewhere])
            ->sortTable('served_count', 'desc')
            ->assertCanSeeTableRecords([$busy, $this->member], inOrder: true);
    });

    it('shows every branch to the super-admin', function () {
        $elsewhere = User::factory()->member(Branch::factory()->create())->create();
        historyDuty($elsewhere, now()->subDays(2));
        historyDuty($elsewhere, now()->subDays(9));

        $this->actingAs(User::factory()->superAdmin()->create());

        Livewire::test(ListUsers::class)->assertTableColumnStateSet('served_count', 2, $elsewhere);
    });
});
