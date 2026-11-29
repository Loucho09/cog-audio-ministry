<?php

namespace App\Jobs;

use App\Models\Announcement;
use App\Models\User;
use App\Notifications\AnnouncementPosted;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

/**
 * Fans an announcement out to its members. Safe to dispatch twice or from
 * overlapping runs: the first thing it does is an atomic "claim" (a conditional
 * UPDATE of notified_at), and only the run that wins the claim sends anything.
 * At-most-once, like the duty reminders (see reminder-delivery-at-most-once).
 */
class NotifyAnnouncementRecipients implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $announcementId)
    {
        $this->afterCommit();
    }

    /** @return int number of members notified */
    public function handle(): int
    {
        $claimed = Announcement::query()
            ->whereKey($this->announcementId)
            ->whereNull('notified_at')
            ->live()
            ->update(['notified_at' => now()]) === 1;

        if (! $claimed) {
            return 0;
        }

        $announcement = Announcement::query()->find($this->announcementId);

        if ($announcement === null) {
            return 0;
        }

        $sent = 0;

        User::query()
            ->whereHas('roles', fn ($q) => $q->where('name', 'member'))
            ->when($announcement->branch_id !== null, fn ($q) => $q->where('users.branch_id', $announcement->branch_id))
            ->when($announcement->user_id !== null, fn ($q) => $q->where('users.id', '!=', $announcement->user_id))
            ->chunkById(200, function ($members) use ($announcement, &$sent) {
                foreach ($members as $member) {
                    try {
                        $member->notify(new AnnouncementPosted($announcement));
                        $sent++;
                    } catch (Throwable $e) {
                        report($e);
                    }
                }
            }, 'users.id', 'id');

        return $sent;
    }
}
