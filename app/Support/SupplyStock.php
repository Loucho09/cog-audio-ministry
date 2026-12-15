<?php

namespace App\Support;

use App\Models\Supply;
use App\Models\User;
use App\Notifications\SupplyRunningLow;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Throwable;

/** Changes a supply count and tells the branch admins once when it runs low. */
class SupplyStock
{
    /** Add (positive) or take away (negative). The count never goes below 0. */
    public static function adjust(Supply $supply, int $change): Supply
    {
        $alert = DB::transaction(function () use ($supply, $change) {
            $row = Supply::query()->lockForUpdate()->findOrFail($supply->getKey());
            $row->quantity = max(0, $row->quantity + $change);

            return self::settle($row);
        });

        $supply->refresh();

        if ($alert) {
            self::notify($supply);
        }

        return $supply;
    }

    /** Re-check the alert after the count or low point was edited directly. */
    public static function recheck(Supply $supply): void
    {
        if (self::settle($supply)) {
            self::notify($supply);
        }
    }

    /** Saves the row; true when it has just become low and nobody was told yet. */
    private static function settle(Supply $supply): bool
    {
        $alert = false;

        if (! $supply->isLow()) {
            $supply->alerted_at = null;
        } elseif ($supply->alerted_at === null) {
            $supply->alerted_at = now();
            $alert = true;
        }

        $supply->save();

        return $alert;
    }

    private static function notify(Supply $supply): void
    {
        try {
            $admins = User::query()
                ->where(fn (Builder $q) => $q
                    ->whereHas('roles', fn (Builder $r) => $r->where('name', 'super-admin'))
                    ->orWhere(fn (Builder $q) => $q->where('branch_id', $supply->branch_id)
                        ->whereHas('roles', fn (Builder $r) => $r->where('name', 'branch-admin'))))
                ->get();

            if ($admins->isNotEmpty()) {
                Notification::send($admins, SupplyRunningLow::for($supply));
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
