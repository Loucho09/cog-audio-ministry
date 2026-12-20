<?php

namespace App\Services;

use App\Enums\EquipmentCheckResult;
use App\Enums\EquipmentStatus;
use App\Models\EquipmentCheck;
use App\Models\EquipmentItem;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Weekly gear checks: the one place that decides when an item is due and records a check.
 *
 * Due = 7 days after the last check (now if never checked). Retired gear is never due; borrowed gear
 * waits until it is back. Gear in Maintenance stays due like the rest (it needs attention).
 */
class EquipmentChecks
{
    public const DAYS = 7;

    /** Statuses that are never due. */
    private const NOT_DUE = [EquipmentStatus::Retired, EquipmentStatus::Borrowed];

    /** Limits an EquipmentItem query to items due a check now. */
    public function due(Builder $query): Builder
    {
        return $query
            ->whereNotIn($query->qualifyColumn('status'), array_column(self::NOT_DUE, 'value'))
            ->where(fn (Builder $q) => $q
                ->whereNull($query->qualifyColumn('last_checked_at'))
                ->orWhere($query->qualifyColumn('last_checked_at'), '<=', now()->subDays(self::DAYS)));
    }

    public function isDue(EquipmentItem $item): bool
    {
        $next = $this->nextCheckAt($item);

        return $next !== null && $next->lte(now());
    }

    /** When the next check is due; null for retired gear and gear that is out (checks after return). */
    public function nextCheckAt(EquipmentItem $item): ?CarbonInterface
    {
        if (in_array($item->status, self::NOT_DUE, true)) {
            return null;
        }

        return $item->last_checked_at?->copy()->addDays(self::DAYS) ?? now();
    }

    /**
     * Records a check now. Needs repair also moves the item to Maintenance, unless it is out or retired.
     *
     * @throws AuthorizationException when $admin may not check this item
     */
    public function markChecked(User $admin, EquipmentItem $item, EquipmentCheckResult $result, ?string $note = null): EquipmentCheck
    {
        Gate::forUser($admin)->authorize('check', $item);

        $check = DB::transaction(function () use ($admin, $item, $result, $note) {
            $row = EquipmentItem::query()->lockForUpdate()->findOrFail($item->getKey());
            $row->last_checked_at = now();

            if ($result === EquipmentCheckResult::NeedsRepair && ! in_array($row->status, self::NOT_DUE, true)) {
                $row->status = EquipmentStatus::Maintenance;
            }

            $row->save();

            return $row->checks()->create([
                'branch_id' => $row->branch_id,
                'checked_by' => $admin->id,
                'result' => $result,
                'note' => filled($note) ? trim($note) : null,
                'checked_at' => $row->last_checked_at,
            ]);
        });

        $item->refresh();

        return $check;
    }

    /** @return Collection<int, int> due item count per branch id, branches with nothing due left out */
    public function dueCountsByBranch(): Collection
    {
        return $this->due(EquipmentItem::query())
            ->selectRaw('branch_id, count(*) as aggregate')
            ->groupBy('branch_id')
            ->pluck('aggregate', 'branch_id')
            ->map(fn ($count) => (int) $count);
    }
}
