<?php

use App\Enums\DutyStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\User;
use App\Services\DutyReport;
use App\Support\ReportFilter;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;

function reportDuty(Branch $branch, DutyStatus $status, ?User $user = null, ?DutyRole $role = null, ?CarbonImmutable $at = null, array $extra = []): DutyAssignment
{
    $start = $at ?? CarbonImmutable::now()->startOfMonth()->addDays(2)->setTime(9, 0);
    $event = Event::factory()->create(['branch_id' => $branch->id, 'starts_at' => $start, 'ends_at' => $start->addHours(2)]);
    $role ??= DutyRole::factory()->create(['branch_id' => $branch->id]);

    return DutyAssignment::factory()->create(array_merge([
        'event_id' => $event->id,
        'branch_id' => $branch->id,
        'duty_role_id' => $role->id,
        'user_id' => $user?->id ?? User::factory()->member($branch),
        'status' => $status,
    ], $extra));
}

function monthFilter(?int $branchId = null): ReportFilter
{
    return ReportFilter::fromPreset('this_month', $branchId);
}

beforeEach(function () {
    $this->a = Branch::factory()->create();
    $this->b = Branch::factory()->create();
    $this->report = app(DutyReport::class);
});

it('maps statuses into totals', function () {
    foreach ([DutyStatus::Accepted, DutyStatus::Accepted, DutyStatus::Declined, DutyStatus::Assigned, DutyStatus::SwapRequested, DutyStatus::Swapped] as $s) {
        reportDuty($this->a, $s);
    }
    $admin = User::factory()->branchAdmin($this->a)->create();

    expect($this->report->totals($admin, monthFilter()))->toBe([
        'total' => 6, 'accepted' => 2, 'declined' => 1, 'no_reply' => 1, 'covered' => 2,
    ]);
});

it('limits a branch-admin to their own branch even when asking for another', function () {
    reportDuty($this->a, DutyStatus::Accepted);
    reportDuty($this->b, DutyStatus::Accepted);
    reportDuty($this->b, DutyStatus::Declined);
    $admin = User::factory()->branchAdmin($this->a)->create();

    expect($this->report->totals($admin, monthFilter($this->b->id))['total'])->toBe(1);
});

it('lets a super-admin see all branches or filter to one', function () {
    reportDuty($this->a, DutyStatus::Accepted);
    reportDuty($this->b, DutyStatus::Accepted);
    reportDuty($this->b, DutyStatus::Declined);
    $super = User::factory()->superAdmin()->create();

    expect($this->report->totals($super, monthFilter())['total'])->toBe(3)
        ->and($this->report->totals($super, monthFilter($this->b->id))['total'])->toBe(2);
});

it('refuses members', function () {
    $member = User::factory()->member($this->a)->create();
    reportDuty($this->a, DutyStatus::Accepted, $member);

    $this->report->totals($member, monthFilter());
})->throws(AuthorizationException::class);

it('only counts events inside the period', function () {
    reportDuty($this->a, DutyStatus::Accepted);
    reportDuty($this->a, DutyStatus::Accepted, at: CarbonImmutable::now()->subMonthsNoOverflow(2));
    $admin = User::factory()->branchAdmin($this->a)->create();

    expect($this->report->totals($admin, monthFilter())['total'])->toBe(1);
});

it('groups by member with guests and reply rate', function () {
    $ana = User::factory()->member($this->a)->create(['name' => 'Ana']);
    reportDuty($this->a, DutyStatus::Accepted, $ana);
    reportDuty($this->a, DutyStatus::Assigned, $ana);
    reportDuty($this->a, DutyStatus::Accepted, null, null, null, ['user_id' => null, 'guest_name' => 'Bob']);
    $admin = User::factory()->branchAdmin($this->a)->create();

    $rows = $this->report->byMember($admin, monthFilter());

    expect($rows->pluck('label')->all())->toBe(['Ana', 'Guest: Bob'])
        ->and($rows[0]->total)->toBe(2)
        ->and($rows[0]->replyRate())->toBe(50)
        ->and($rows[1]->accepted)->toBe(1);
});

it('groups by duty type with distinct people serving', function () {
    $role = DutyRole::factory()->create(['branch_id' => $this->a->id, 'name' => 'Sound']);
    $ana = User::factory()->member($this->a)->create();
    reportDuty($this->a, DutyStatus::Accepted, $ana, $role);
    reportDuty($this->a, DutyStatus::Assigned, $ana, $role);
    reportDuty($this->a, DutyStatus::Declined, null, $role);
    $admin = User::factory()->branchAdmin($this->a)->create();

    $row = $this->report->byDutyRole($admin, monthFilter())->first();

    expect($row->label)->toBe('Sound')
        ->and($row->total)->toBe(3)
        ->and($row->people)->toBe(1)
        ->and($row->declined)->toBe(1);
});

it('rejects a bad period', function () {
    new ReportFilter(CarbonImmutable::parse('2026-05-10'), CarbonImmutable::parse('2026-05-01'));
})->throws(InvalidArgumentException::class);

it('caps the period at 366 days', function () {
    new ReportFilter(CarbonImmutable::parse('2025-01-01'), CarbonImmutable::parse('2026-06-01'));
})->throws(InvalidArgumentException::class);

it('rejects an unknown preset', function () {
    ReportFilter::fromPreset('forever');
})->throws(InvalidArgumentException::class);

it('streams a CSV and escapes formula cells', function () {
    $evil = User::factory()->member($this->a)->create(['name' => '=HYPERLINK("x")']);
    reportDuty($this->a, DutyStatus::Accepted, $evil);
    $admin = User::factory()->branchAdmin($this->a)->create();

    $response = $this->report->csv($admin, monthFilter(), 'members');
    ob_start();
    $response->sendContent();
    $body = ob_get_clean();

    expect($response->headers->get('content-disposition'))->toContain('.csv')
        ->and($body)->toContain("'=HYPERLINK")
        ->and($body)->not->toContain("\n=HYPERLINK")
        ->and($body)->not->toContain('"=HYPERLINK');
});

it('throws for an unknown CSV table', function () {
    $admin = User::factory()->branchAdmin($this->a)->create();

    $this->report->csv($admin, monthFilter(), 'secrets');
})->throws(InvalidArgumentException::class);

function csvBody($response): string
{
    ob_start();
    $response->sendContent();

    return ob_get_clean();
}

it('gives a branch-admin only their own branch in the CSV even when asking for another', function () {
    $ana = User::factory()->member($this->a)->create(['name' => 'Ana Alpha']);
    $ben = User::factory()->member($this->b)->create(['name' => 'Ben Beta']);
    reportDuty($this->a, DutyStatus::Accepted, $ana);
    reportDuty($this->b, DutyStatus::Accepted, $ben);
    $admin = User::factory()->branchAdmin($this->a)->create();

    $body = csvBody($this->report->csv($admin, monthFilter($this->b->id), 'members'));

    expect($body)->toContain('Ana Alpha')->not->toContain('Ben Beta')->and(str_starts_with($body, "\xEF\xBB\xBF"))->toBeTrue();
});

it('gives a branch-admin without a branch nothing', function () {
    reportDuty($this->a, DutyStatus::Accepted);
    $admin = User::factory()->branchAdmin($this->a)->create(['branch_id' => null]);

    expect(fn () => $this->report->totals($admin, monthFilter()))->toThrow(AuthorizationException::class);
});

it('includes 23:59 on the last day and excludes midnight after', function () {
    $day = CarbonImmutable::parse('2026-03-10');
    reportDuty($this->a, DutyStatus::Accepted, at: $day->setTime(23, 59));
    reportDuty($this->a, DutyStatus::Accepted, at: $day->addDay()->setTime(0, 0));
    $admin = User::factory()->branchAdmin($this->a)->create();

    expect($this->report->totals($admin, new ReportFilter($day->subDay(), $day))['total'])->toBe(1);
});

it('accepts exactly 366 days but not 367', function () {
    $from = CarbonImmutable::parse('2025-01-01');

    expect(new ReportFilter($from, $from->addDays(366)))->toBeInstanceOf(ReportFilter::class);
    expect(fn () => new ReportFilter($from, $from->addDays(367)))->toThrow(InvalidArgumentException::class);
});

it('escapes a formula cell that starts with a space', function () {
    $evil = User::factory()->member($this->a)->create(['name' => '  =1+1']);
    reportDuty($this->a, DutyStatus::Accepted, $evil);
    $admin = User::factory()->branchAdmin($this->a)->create();

    expect(csvBody($this->report->csv($admin, monthFilter(), 'members')))->toContain("'  =1+1");
});

it('labels a guest without a name', function () {
    reportDuty($this->a, DutyStatus::Accepted, null, null, null, ['user_id' => null, 'guest_name' => null]);
    $admin = User::factory()->branchAdmin($this->a)->create();

    expect($this->report->byMember($admin, monthFilter())->first()->label)->toBe('Guest: Unknown');
});
