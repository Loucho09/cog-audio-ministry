<?php

namespace App\Console\Commands;

use App\Models\Branch;
use App\Models\User;
use App\Notifications\EquipmentChecksDue;
use App\Services\EquipmentChecks;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Weekly (Saturday morning): each branch with gear due a check tells its branch-admins once;
 * super-admins get one combined Alert for all branches. Alerts only, never email. Nothing due: nothing sent.
 */
class SendEquipmentCheckReminders extends Command
{
    protected $signature = 'equipment:check-reminders';

    protected $description = 'Tell admins (Alerts only) how many gear items are due for their weekly check';

    public function handle(EquipmentChecks $checks): int
    {
        $counts = $checks->dueCountsByBranch();

        if ($counts->isEmpty()) {
            $this->info('No gear is due for a check.');

            return self::SUCCESS;
        }

        try {
            $supers = User::query()->whereHas('roles', fn (Builder $r) => $r->where('name', 'super-admin'))->get();
            if ($supers->isNotEmpty()) {
                Notification::send($supers, new EquipmentChecksDue($counts->sum()));
            }

            $names = Branch::query()->whereKey($counts->keys())->pluck('name', 'id');

            foreach ($counts as $branchId => $count) {
                $admins = User::query()->where('branch_id', $branchId)
                    ->whereHas('roles', fn (Builder $r) => $r->where('name', 'branch-admin'))
                    ->whereNotIn('id', $supers->modelKeys())
                    ->get();

                if ($admins->isNotEmpty()) {
                    Notification::send($admins, new EquipmentChecksDue($count, (string) $names->get($branchId)));
                }
            }
        } catch (Throwable $e) {
            report($e);
        }

        $this->info("Gear due for a check: {$counts->sum()}.");

        return self::SUCCESS;
    }
}
