<?php

namespace App\Actions;

use App\Models\JoinApplication;
use App\Models\User;
use App\Notifications\NewJoinApplication;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Notification;
use Throwable;

class NotifyStaffOfJoinApplication
{
    /**
     * Branch-admin users of the application's branch, plus all super-admins.
     * One row per user, even when they hold several of these roles.
     *
     * @return Collection<int, User>
     */
    public function recipients(JoinApplication $application): Collection
    {
        return User::query()
            ->where(function ($query) use ($application) {
                $query->whereHas('roles', fn ($roles) => $roles->where('name', 'super-admin'))
                    ->orWhere(function ($query) use ($application) {
                        $query->where('branch_id', $application->branch_id)
                            ->whereHas('roles', fn ($roles) => $roles->where('name', 'branch-admin'));
                    });
            })
            ->get();
    }

    public function handle(JoinApplication $application): void
    {
        // Never break the applicant's redirect because someone could not be notified. The staff send and the inbox
        // send are separate, so one failing does not stop the other.
        $recipients = new Collection;

        try {
            $recipients = $this->recipients($application);

            if ($recipients->isNotEmpty()) {
                Notification::send($recipients, new NewJoinApplication($application));
            }
        } catch (Throwable $e) {
            report($e);
        }

        try {
            // The shared ministry inbox gets one copy, unless it is already a recipient.
            $inbox = config('ministry.email');

            if (filled($inbox) && ! $recipients->contains(fn (User $u) => strcasecmp((string) $u->email, (string) $inbox) === 0)) {
                Notification::route('mail', $inbox)->notify(new NewJoinApplication($application));
            }
        } catch (Throwable $e) {
            report($e);
        }
    }
}
