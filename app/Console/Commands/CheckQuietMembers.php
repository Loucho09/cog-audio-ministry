<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\QuietMembersFound;
use App\Services\QuietMembers;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Notification;
use Throwable;

/** Monthly: branch admins get their branch's quiet members, super-admins get everyone (App\Services\QuietMembers). */
class CheckQuietMembers extends Command
{
    protected $signature = 'members:check-quiet';

    protected $description = 'Email admins the members who had no duty and no sign-in for 60 days';

    public function handle(QuietMembers $quiet): int
    {
        $all = $quiet->list();

        if ($all->isEmpty()) {
            $this->info('No quiet members.');

            return self::SUCCESS;
        }

        try {
            $supers = User::query()->whereHas('roles', fn (Builder $r) => $r->where('name', 'super-admin'))->get();
            if ($supers->isNotEmpty()) {
                Notification::send($supers, QuietMembersFound::for($all));
            }

            $all->groupBy('branch_id')->each(function ($members, $branchId) use ($supers) {
                if ($branchId === '' || $branchId === null) {
                    return;
                }

                $admins = User::query()->where('branch_id', $branchId)
                    ->whereHas('roles', fn (Builder $r) => $r->where('name', 'branch-admin'))
                    ->whereNotIn('id', $supers->modelKeys())
                    ->get();

                if ($admins->isNotEmpty()) {
                    Notification::send($admins, QuietMembersFound::for($members));
                }
            });
        } catch (Throwable $e) {
            report($e);
        }

        $this->info("Quiet members found: {$all->count()}.");

        return self::SUCCESS;
    }
}
