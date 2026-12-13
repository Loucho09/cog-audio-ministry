<?php

namespace App\Services;

use App\Contracts\ScheduleRenderer;
use App\Enums\DutyStatus;
use App\Enums\EventKind;
use App\Exceptions\RosterRuleViolation;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\EventDutySlot;
use App\Models\User;
use App\Support\BranchSlots;
use App\Support\CsvCell;
use App\Support\Roster\ScheduleSheet;
use App\Support\Roster\SheetColumn;
use App\Support\Roster\SheetDay;
use App\Support\Roster\SheetRow;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Roster export: the picked services as the familiar monthly schedule sheet, as CSV or PDF.
 * Every event must pass the Event policy (super-admin: any branch, branch-admin: own branch); never a partial sheet.
 */
final class RosterExport
{
    public const MAX_EVENTS = 60;

    public const LOOKS = ['classic', 'ministry'];

    public const FORMATS = ['csv', 'pdf'];

    public function __construct(private ScheduleRenderer $renderer, private Gate $gate) {}

    /**
     * @param  array<int, mixed>  $eventIds  1..60 event ids
     *
     * @throws RosterRuleViolation when no ids or more than 60 are given
     * @throws AuthorizationException when the admin may not see the roster
     * @throws ModelNotFoundException when an id does not exist or is outside the admin's branch
     */
    public function sheet(User $admin, array $eventIds): ScheduleSheet
    {
        $wellFormed = collect($eventIds)->every(fn ($id) => (is_int($id) && $id > 0) || (is_string($id) && ctype_digit($id) && (int) $id > 0));
        $ids = collect($eventIds)->map(fn ($id) => (int) $id)->unique()->values();

        if ($ids->isEmpty() || ! $wellFormed) {
            throw new RosterRuleViolation(__('roster.export.pick'));
        }

        if ($ids->count() > self::MAX_EVENTS) {
            throw new RosterRuleViolation(__('roster.export.too_many', ['max' => self::MAX_EVENTS]));
        }

        $gate = $this->gate->forUser($admin);
        $gate->authorize('viewAny', Event::class);

        // Scoped first: a foreign-branch id is reported exactly like an unknown id (no existence oracle).
        $events = Event::query()->visibleTo($admin)->whereKey($ids->all())
            ->with([
                'dutySlots.dutyRole',
                'assignments' => fn ($q) => $q->active()->orderBy('id'),
                'assignments.user.roles',
            ])
            ->get();

        if ($events->count() !== $ids->count()) {
            throw (new ModelNotFoundException)->setModel(Event::class, $ids->diff($events->modelKeys())->values()->all());
        }

        foreach ($events as $event) {
            $gate->authorize('view', $event);
        }

        return $this->build($events);
    }

    public function csv(ScheduleSheet $sheet): StreamedResponse
    {
        return response()->streamDownload(function () use ($sheet) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows names like Muñoz correctly

            foreach ($this->csvRows($sheet) as $row) {
                // escape: '' = RFC-4180 quote doubling, so a "\"" in a name cannot end the cell early in Excel.
                fputcsv($out, array_map(fn ($cell) => CsvCell::safe($cell), $row), escape: '');
            }

            fclose($out);
        }, $sheet->fileBase.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @throws RosterRuleViolation for an unknown look, or when PDF output is not set up */
    public function pdf(ScheduleSheet $sheet, string $look): Response
    {
        if (! in_array($look, self::LOOKS, true)) {
            throw new RosterRuleViolation(__('roster.export.look'));
        }

        return response($this->renderer->render($sheet, $look), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$sheet->fileBase.'.pdf"',
        ]);
    }

    /** @var array<int, string> branch id => slug, for the events being exported */
    private array $branchSlugs = [];

    /** @param  EloquentCollection<int, Event>  $events */
    private function build(EloquentCollection $events): ScheduleSheet
    {
        $this->branchSlugs = Branch::query()->whereIn('id', $events->pluck('branch_id')->filter()->unique())->pluck('slug', 'id')->all();
        $tz = (string) config('app.timezone');
        $local = fn (Event $e) => CarbonImmutable::instance($e->starts_at)->setTimezone($tz);

        $byDay = $events
            ->sortBy(fn (Event $e) => [$e->starts_at->getTimestamp(), $e->id])
            ->groupBy(fn (Event $e) => $local($e)->toDateString())
            ->sortKeys();

        $days = [];
        $people = [];
        $emptySpots = 0;

        foreach ($byDay as $date => $dayEvents) {
            $dayEvents = $dayEvents->values();
            $day = CarbonImmutable::parse($date, $tz);

            $columns = $dayEvents->map(fn (Event $e, int $i) => new SheetColumn(
                $e->id,
                $this->header($dayEvents, $i, $day, $local($e)),
                filled($e->preacher) ? mb_strtoupper(trim((string) $e->preacher)) : null,
            ))->all();

            $roles = $dayEvents->flatMap(fn (Event $e) => $e->dutySlots->map(fn (EventDutySlot $s) => $s->dutyRole))
                ->filter()->unique('id')
                ->sortBy(fn (DutyRole $r) => [$r->sort_order, $r->id])->values();

            $rows = [];
            foreach ($roles as $role) {
                $cells = [];
                $gaps = [];

                foreach ($dayEvents as $event) {
                    $slot = $event->dutySlots->firstWhere('duty_role_id', $role->id);
                    $serving = $slot ? $this->serving($event, $role) : collect();

                    foreach ($serving as $a) {
                        $people[$a->user_id ? 'u'.$a->user_id : 'g'.mb_strtolower(trim((string) $a->guest_name))] = true;
                    }

                    $cells[] = $serving->map(fn (DutyAssignment $a) => $this->name($a))->implode(' / ');
                    $gaps[] = $slot ? max(0, (int) $slot->quantity - $serving->count()) : 0;
                }

                $emptySpots += array_sum($gaps);
                $rows[] = new SheetRow(mb_strtoupper($role->name), $cells, $gaps);
            }

            $days[] = new SheetDay($date, $this->label($day, $dayEvents), $columns, $rows);
        }

        $first = CarbonImmutable::parse(array_key_first($byDay->all()), $tz);
        $last = CarbonImmutable::parse(array_key_last($byDay->all()), $tz);
        $sameMonth = $first->format('Y-m') === $last->format('Y-m');

        return new ScheduleSheet(
            title: $sameMonth
                ? __('roster.export.title_month', ['month' => mb_strtoupper($first->format('F Y'))])
                : __('roster.export.title_range', ['from' => mb_strtoupper($first->format('F Y')), 'to' => mb_strtoupper($last->format('F Y'))]),
            fileBase: 'cog-audio-schedule-'.$first->format('Y-m').($sameMonth ? '' : '-to-'.$last->format('Y-m')),
            emptySpots: $emptySpots,
            people: count($people),
            days: $days,
            updated: CarbonImmutable::now($tz)->format('F j, Y'),
        );
    }

    /**
     * Still serving in this role: not declined or covered, and never an admin (admins do not serve), "said yes" first.
     *
     * @return Collection<int, DutyAssignment>
     */
    private function serving(Event $event, DutyRole $role): Collection
    {
        return $event->assignments
            ->where('duty_role_id', $role->id)
            ->reject(fn (DutyAssignment $a) => $a->user !== null && $a->user->isAdminRole())
            ->filter(fn (DutyAssignment $a) => $a->user !== null || filled($a->guest_name))
            ->sortBy(fn (DutyAssignment $a) => [$a->status === DutyStatus::Accepted ? 0 : 1, $a->id])
            ->values();
    }

    /** Titles skipped before the first name ("Bro. Jun Santos" → JUN). */
    private const TITLES = ['bro', 'sis', 'ptr', 'pastor', 'rev', 'dr', 'prof', 'mr', 'mrs', 'ms', 'engr', 'atty'];

    /** Member: first name in upper case (titles skipped). Guest: the name as typed, in upper case. */
    private function name(DutyAssignment $a): string
    {
        if ($a->user !== null) {
            $words = preg_split('/\s+/u', trim((string) $a->user->name)) ?: [];
            // Skip leading titles, but never the last word ("Rev" alone stays REV).
            while (count($words) > 1 && in_array(mb_strtolower(rtrim($words[0], '.')), self::TITLES, true)) {
                array_shift($words);
            }
            $first = $words[0] ?? '';

            return mb_strtoupper($first);
        }

        return mb_strtoupper(trim((string) $a->guest_name));
    }

    /**
     * The event's own slot label in upper case ("PM", "YOUTH SLOT") when set. Otherwise the branch's own slot names on a Sunday
     * of weekly services (config ministry.branch_slots), or MAIN SLOT / MID SLOT when a Sunday has
     * exactly two weekly-service events and neither has a label; else the start time ("8:30 AM").
     *
     * @param  Collection<int, Event>  $dayEvents
     */
    private function header(Collection $dayEvents, int $index, CarbonImmutable $day, CarbonImmutable $start): string
    {
        $label = trim((string) $dayEvents[$index]->slot_label);

        if ($label !== '') {
            $same = $dayEvents->filter(fn (Event $e) => mb_strtoupper(trim((string) $e->slot_label)) === mb_strtoupper($label))->count();

            // Two events with the same label on one day ("PM" twice): add the time so the columns stay apart.
            return $same > 1 ? mb_strtoupper($label).' · '.$start->format('g:i A') : mb_strtoupper($label);
        }

        // A Sunday whose unlabelled weekly services match the branch's own slots, one each (Jabez: WHOLE DAY; Trece and
        // Silang: AM / PM; Dasma: MAIN SLOT / MID SLOT), takes those names in start-time order.
        $branchIds = $dayEvents->pluck('branch_id')->unique();
        $named = $branchIds->count() === 1 ? BranchSlots::named($this->branchSlugs[$branchIds->first()] ?? null) : null;

        if ($named !== null
            && $day->isSunday()
            && $dayEvents->count() === count($named)
            && $dayEvents->every(fn (Event $e) => $e->service_id !== null && blank($e->slot_label))) {
            return mb_strtoupper($named[$index]);
        }

        $twoSundaySlots = $day->isSunday()
            && $dayEvents->count() === 2
            && $dayEvents->every(fn (Event $e) => $e->service_id !== null && blank($e->slot_label));

        if ($twoSundaySlots) {
            return $index === 0 ? __('roster.export.main_slot') : __('roster.export.mid_slot');
        }

        return $start->format('g:i A');
    }

    /** "December 24, 2026", plus " · CHRISTMAS CANTATA" when the day has one non-regular event. */
    private function label(CarbonImmutable $day, Collection $dayEvents): string
    {
        $label = $day->format('F j, Y');
        $special = $dayEvents->filter(fn (Event $e) => $e->kind !== EventKind::Regular);

        return $special->count() === 1 ? $label.' · '.mb_strtoupper((string) $special->first()->name) : $label;
    }

    /** @return list<list<string>> title, blank, then per day: date, headers, PREACHER (if any), roles, blank */
    private function csvRows(ScheduleSheet $sheet): array
    {
        $rows = [[$sheet->title], []];

        foreach ($sheet->days as $day) {
            $rows[] = [$day->label];
            $rows[] = ['', ...array_map(fn (SheetColumn $c) => $c->header, $day->columns)];

            if ($day->hasPreacher()) {
                $rows[] = [__('roster.export.preacher'), ...array_map(fn (SheetColumn $c) => (string) $c->preacher, $day->columns)];
            }

            foreach ($day->rows as $row) {
                $rows[] = [$row->role, ...$row->cells];
            }

            $rows[] = [];
        }

        return $rows;
    }
}
