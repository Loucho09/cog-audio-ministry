<?php

namespace App\Console\Commands;

use App\Actions\NotifyStaffOfJoinApplication;
use App\Models\JoinApplication;
use App\Notifications\ApplicationsWaiting;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Reminds staff once about each application still pending after 3 days (brain/Features/admin-application-reminder.md).
 * Same recipients as the "new application" email. Each application is reminded once.
 */
class RemindWaitingApplications extends Command
{
    protected $signature = 'join:remind-waiting {--days=3}';

    protected $description = 'Remind admins about join applications that have waited 3 days';

    public function handle(NotifyStaffOfJoinApplication $staff): int
    {
        $days = max(1, (int) $this->option('days'));
        $sent = 0;

        JoinApplication::query()->withoutGlobalScopes()
            ->where('status', JoinApplication::STATUS_PENDING)
            ->whereNull('reminded_at')
            ->where('created_at', '<=', now()->subDays($days))
            ->orderBy('id')
            ->limit(50)
            ->get()
            ->each(function (JoinApplication $application) use ($staff, &$sent) {
                // Marked first, so a mail failure never repeats the reminder every day.
                $application->forceFill(['reminded_at' => now()])->save();

                try {
                    $recipients = $staff->recipients($application);

                    if ($recipients->isNotEmpty()) {
                        Notification::send($recipients, new ApplicationsWaiting($application));
                        $sent++;
                    }
                } catch (Throwable $e) {
                    report($e);
                }
            });

        $this->info("Waiting-application reminders sent: {$sent}.");

        return self::SUCCESS;
    }
}
