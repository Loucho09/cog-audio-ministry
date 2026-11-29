<?php

namespace App\Jobs;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Fans an announcement out to its members. Safe to dispatch twice or from
 * overlapping runs: the first thing it does is an atomic "claim" (a conditional
 * UPDATE of notified_at), and only the run that wins the claim does anything.
 * It then queues one small SendAnnouncementChunk job per chunk of member ids, so
 * a worker dying mid-way loses at most one chunk (logged by failed()).
 * At-most-once, like the duty reminders (see reminder-delivery-at-most-once).
 */
class NotifyAnnouncementRecipients implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Recipients per chunk job (tests lower it). */
    public static int $chunkSize = 200;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(public int $announcementId)
    {
        $this->afterCommit();
    }

    /** @return int number of members queued for notification */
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

        $queued = 0;

        User::query()
            ->select('users.id')
            ->whereHas('roles', fn ($q) => $q->where('name', 'member'))
            ->when($announcement->branch_id !== null, fn ($q) => $q->where('users.branch_id', $announcement->branch_id))
            ->when($announcement->user_id !== null, fn ($q) => $q->where('users.id', '!=', $announcement->user_id))
            ->chunkById(self::$chunkSize, function ($members) use ($announcement, &$queued) {
                $ids = $members->pluck('id')->map(fn ($id) => (int) $id)->all();
                SendAnnouncementChunk::dispatch($announcement->id, $ids);
                $queued += count($ids);
            }, 'users.id', 'id');

        return $queued;
    }

    public function failed(?Throwable $e): void
    {
        Log::error('Announcement fan-out failed after claim', [
            'announcement_id' => $this->announcementId,
            'error' => $e?->getMessage(),
        ]);
    }
}
