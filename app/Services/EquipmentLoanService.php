<?php

namespace App\Services;

use App\Enums\EquipmentStatus;
use App\Enums\ReturnCondition;
use App\Enums\ScanState;
use App\Enums\UnavailableReason;
use App\Exceptions\Equipment\EquipmentNotAvailable;
use App\Exceptions\Equipment\EquipmentOtherBranch;
use App\Exceptions\Equipment\NoOpenLoan;
use App\Exceptions\Equipment\NotAllowed;
use App\Exceptions\Equipment\NotYourLoan;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\User;
use App\Notifications\GearReturnReminder;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class EquipmentLoanService
{
    private const NOTE_MAX = 500;

    public function stateFor(User $user, EquipmentItem $item): ScanState
    {
        $open = $this->openLoanFor($item);

        if ($open !== null && (int) $open->user_id === (int) $user->id) {
            return ScanState::CanReturn;
        }

        if (! $this->mayUseBranch($user, $item)) {
            return ScanState::OtherBranch;
        }

        if ($open !== null) {
            return ScanState::BorrowedByOther;
        }

        if ($item->status !== EquipmentStatus::Available) {
            return ScanState::Unavailable;
        }

        return ScanState::CanBorrow;
    }

    /**
     * Plain reason this user cannot borrow the item, or null when they can borrow it
     * or already hold it. Branch is checked first so outsiders never learn who has it.
     */
    public function unavailableReason(User $user, EquipmentItem $item): ?UnavailableReason
    {
        return match ($this->stateFor($user, $item)) {
            ScanState::CanBorrow, ScanState::CanReturn => null,
            ScanState::OtherBranch => UnavailableReason::OtherBranch,
            ScanState::BorrowedByOther => UnavailableReason::BorrowedByOther,
            ScanState::Unavailable => $item->status === EquipmentStatus::Retired
                ? UnavailableReason::NotInUse
                : UnavailableReason::BeingFixed,
        };
    }

    public function borrow(User $user, EquipmentItem $item): EquipmentLoan
    {
        return DB::transaction(function () use ($user, $item) {
            $current = EquipmentItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();

            if (! $this->mayUseBranch($user, $current)) {
                throw new EquipmentOtherBranch;
            }

            if ($current->status !== EquipmentStatus::Available || $current->loans()->open()->exists()) {
                throw new EquipmentNotAvailable;
            }

            $loan = EquipmentLoan::create([
                'equipment_item_id' => $current->id,
                'user_id' => $user->id,
                'borrowed_at' => now(),
                'due_at' => null,
            ]);

            $current->update(['status' => EquipmentStatus::Borrowed]);

            return $loan;
        });
    }

    public function return(User $actor, EquipmentItem $item, ReturnCondition $condition, ?string $note = null): EquipmentLoan
    {
        return DB::transaction(function () use ($actor, $item, $condition, $note) {
            $current = EquipmentItem::query()->whereKey($item->id)->lockForUpdate()->firstOrFail();
            $loan = $this->openLoanFor($current);

            if ($loan === null) {
                throw new NoOpenLoan;
            }

            if ((int) $loan->user_id !== (int) $actor->id && ! $this->isAdminOf($actor, (int) $current->branch_id)) {
                throw new NotYourLoan;
            }

            $note = trim((string) $note);

            $loan->update([
                'returned_at' => now(),
                'returned_by_id' => $actor->id,
                'return_condition' => $condition,
                'return_note' => $note === '' ? null : mb_substr($note, 0, self::NOTE_MAX),
            ]);

            // Only a borrowed item goes back on the shelf; a retired item stays retired
            // and an item already in maintenance stays there.
            $status = match (true) {
                $current->status === EquipmentStatus::Retired => EquipmentStatus::Retired,
                $condition === ReturnCondition::Damaged => EquipmentStatus::Maintenance,
                $current->status === EquipmentStatus::Borrowed => EquipmentStatus::Available,
                default => $current->status,
            };

            $current->update(['status' => $status]);

            return $loan;
        });
    }

    public function setDueAt(User $admin, EquipmentLoan $loan, ?CarbonInterface $dueAt): EquipmentLoan
    {
        return DB::transaction(function () use ($admin, $loan, $dueAt) {
            // Same lock order as borrow/return: item first, then the loan.
            EquipmentItem::query()->whereKey($loan->equipment_item_id)->lockForUpdate()->firstOrFail();
            $current = EquipmentLoan::query()->whereKey($loan->id)->lockForUpdate()->firstOrFail();

            if (! $this->isAdminOf($admin, (int) $current->branch_id)) {
                throw new NotAllowed;
            }

            if ($current->returned_at !== null) {
                throw new NoOpenLoan;
            }

            $current->update(['due_at' => $dueAt]);

            return $current;
        });
    }

    /**
     * Nudge the borrower of an open, overdue loan. Returns false (and sends nothing) when the loan is
     * returned, has no due date, is not due yet, or the borrower was reminded in the last 24 hours.
     *
     * @throws AuthorizationException when the admin is not an admin of the loan's branch
     */
    public function remind(User $admin, EquipmentLoan $loan): bool
    {
        Gate::forUser($admin)->authorize('remind', $loan);

        $loan->loadMissing('item', 'borrower');

        if ($loan->returned_at !== null || $loan->due_at === null || ! $loan->due_at->isPast()
            || $loan->borrower === null || $loan->item === null) {
            return false;
        }

        $key = "gear-remind:{$loan->id}";

        // Claim the 24h slot first so two clicks at once send one reminder; free it again if the send fails.
        if (! Cache::add($key, true, now()->addDay())) {
            return false;
        }

        try {
            $loan->borrower->notify(new GearReturnReminder($loan));
        } catch (\Throwable $e) {
            Cache::forget($key);

            throw $e;
        }

        return true;
    }

    /** @return Collection<int, EquipmentLoan> */
    public function openLoansOf(User $user): Collection
    {
        return EquipmentLoan::query()
            ->open()
            ->where('user_id', $user->id)
            ->with('item')
            ->orderBy('borrowed_at')
            ->get();
    }

    private function openLoanFor(EquipmentItem $item): ?EquipmentLoan
    {
        return $item->loans()->open()->latest('borrowed_at')->orderByDesc('id')->first();
    }

    /** Super-admin (no branch) may use any branch; everyone else only their own. */
    private function mayUseBranch(User $user, EquipmentItem $item): bool
    {
        return $user->hasRole('super-admin') || $item->belongsToBranch($user->branch_id);
    }

    private function isAdminOf(User $user, int $branchId): bool
    {
        return $user->hasRole('super-admin')
            || ($user->hasRole('branch-admin') && $user->branch_id !== null && (int) $user->branch_id === $branchId);
    }
}
