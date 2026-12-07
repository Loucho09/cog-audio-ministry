<?php

namespace App\Services;

use App\Enums\DutyStatus;
use App\Models\DutyAssignment;
use App\Models\User;
use App\Support\ReportFilter;
use App\Support\ReportRow;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Reply-based duty report (accepted / declined / no reply / covered).
 * Only admins can ask for it; branch scoping comes from DutyAssignment::visibleTo().
 */
class DutyReport
{
    public const TABLES = ['members', 'duty-roles'];

    /** @var array<string, EloquentCollection<int, DutyAssignment>> one fetch per viewer and filter */
    private array $fetched = [];

    /** @return array{total:int, accepted:int, declined:int, no_reply:int, covered:int} */
    public function totals(User $viewer, ReportFilter $filter): array
    {
        $rows = $this->assignments($viewer, $filter);

        return [
            'total' => $rows->count(),
            'accepted' => $rows->where('status', DutyStatus::Accepted)->count(),
            'declined' => $rows->where('status', DutyStatus::Declined)->count(),
            'no_reply' => $rows->where('status', DutyStatus::Assigned)->count(),
            'covered' => $rows->filter(fn ($d) => $this->isCovered($d))->count(),
        ];
    }

    /** @return Collection<int, ReportRow> */
    public function byMember(User $viewer, ReportFilter $filter): Collection
    {
        return $this->assignments($viewer, $filter)
            ->groupBy(fn ($d) => $d->user_id ? 'u'.$d->user_id : 'g'.mb_strtolower((string) $d->guest_name))
            ->map(fn ($group) => $this->row(
                $group->first()->user_id ? (string) ($group->first()->user?->name ?? 'Unknown member') : 'Guest: '.($group->first()->guest_name ?: 'Unknown'),
                $group,
            ))
            ->sortBy(fn (ReportRow $r) => mb_strtolower($r->label))
            ->values();
    }

    /** @return Collection<int, ReportRow> */
    public function byDutyRole(User $viewer, ReportFilter $filter): Collection
    {
        return $this->assignments($viewer, $filter)
            ->groupBy('duty_role_id')
            ->map(fn ($group) => $this->row(
                (string) ($group->first()->dutyRole?->name ?? 'Unknown duty'),
                $group,
                // Distinct members still serving (not declined). Guests have no account, so they are not counted.
                $group->filter(fn ($d) => $d->user_id && $d->status !== DutyStatus::Declined)->pluck('user_id')->unique()->count(),
            ))
            ->sortBy(fn (ReportRow $r) => mb_strtolower($r->label))
            ->values();
    }

    /**
     * @param  string  $table  'members' or 'duty-roles'
     *
     * @throws InvalidArgumentException for any other value
     */
    public function csv(User $viewer, ReportFilter $filter, string $table): StreamedResponse
    {
        if (! in_array($table, self::TABLES, true)) {
            throw new InvalidArgumentException("Unknown report table: {$table}");
        }

        $isMembers = $table === 'members';
        $rows = $isMembers ? $this->byMember($viewer, $filter) : $this->byDutyRole($viewer, $filter);
        $header = $isMembers
            ? ['Member', 'Total duties', "You're serving", "Can't make it", 'Please reply', 'Covered', 'Reply rate %']
            : ['Duty type', 'Total duties', 'People serving', "You're serving", "Can't make it"];

        return response()->streamDownload(function () use ($rows, $header, $isMembers) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows names like Muñoz correctly
            fputcsv($out, $header, escape: "\\");
            foreach ($rows as $r) {
                $cells = $isMembers
                    ? [$r->label, $r->total, $r->accepted, $r->declined, $r->noReply, $r->covered, $r->replyRate()]
                    : [$r->label, $r->total, $r->people, $r->accepted, $r->declined];
                fputcsv($out, array_map([$this, 'safeCell'], $cells), escape: "\\");
            }
            fclose($out);
        }, "report-{$table}-{$filter->from->toDateString()}-{$filter->to->toDateString()}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Stops spreadsheet apps from running a cell as a formula. */
    private function safeCell(mixed $value): mixed
    {
        if (is_string($value) && in_array(self::withoutLeadingSpace($value)[0] ?? '', ['=', '+', '-', '@'], true)) {
            return "'".$value;
        }

        if (is_string($value) && in_array($value[0] ?? '', ["\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }

    /** Drops leading ASCII and Unicode spaces (NBSP, em space, zero-width space, BOM...) that spreadsheet apps skip. */
    private static function withoutLeadingSpace(string $value): string
    {
        return preg_replace('/^[\s\p{Z}\x{200B}-\x{200D}\x{2060}\x{FEFF}]+/u', '', $value) ?? ltrim($value, " \t\r\n");
    }

    /** @return EloquentCollection<int, DutyAssignment> */
    private function assignments(User $viewer, ReportFilter $filter): EloquentCollection
    {
        if (! $viewer->hasAdminAccess()) {
            throw new AuthorizationException('Reports are for admins only.');
        }

        $key = $viewer->getKey().'|'.$filter->from->toDateString().'|'.$filter->to->toDateString().'|'.($filter->branchId ?? 'all');
        if (isset($this->fetched[$key])) {
            return $this->fetched[$key];
        }

        $query = DutyAssignment::query()
            ->visibleTo($viewer)
            ->join('events', 'events.id', '=', 'duty_assignments.event_id')
            ->whereBetween('events.starts_at', [$filter->from, $filter->to])
            ->select('duty_assignments.*')
            ->with(['user:id,name', 'dutyRole:id,name']);

        // Only a super-admin may pick a branch; a branch-admin is already limited by visibleTo().
        if ($filter->branchId !== null && $viewer->hasRole('super-admin')) {
            $query->where('duty_assignments.branch_id', $filter->branchId);
        }

        return $this->fetched[$key] = $query->get();
    }

    private function isCovered(DutyAssignment $duty): bool
    {
        return in_array($duty->status, [DutyStatus::SwapRequested, DutyStatus::Swapped], true);
    }

    private function row(string $label, Collection $group, int $people = 0): ReportRow
    {
        return new ReportRow(
            $label,
            $group->count(),
            $group->where('status', DutyStatus::Accepted)->count(),
            $group->where('status', DutyStatus::Declined)->count(),
            $group->where('status', DutyStatus::Assigned)->count(),
            $group->filter(fn ($d) => $this->isCovered($d))->count(),
            $people,
        );
    }
}
