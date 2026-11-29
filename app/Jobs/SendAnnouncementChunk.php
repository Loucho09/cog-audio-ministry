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
use Illuminate\Support\Facades\Log;
use Throwable;

/** Sends one announcement to one small chunk of member ids (made by NotifyAnnouncementRecipients). */
class SendAnnouncementChunk implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 120;

    /** @param array<int, int> $userIds */
    public function __construct(public int $announcementId, public array $userIds)
    {
        $this->afterCommit();
    }

    public function handle(): int
    {
        $announcement = Announcement::query()->find($this->announcementId);

        if ($announcement === null) {
            return 0;
        }

        $sent = 0;

        foreach (User::query()->whereIn('id', $this->userIds)->get() as $member) {
            try {
                $member->notify(new AnnouncementPosted($announcement));
                $sent++;
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $sent;
    }

    public function failed(?Throwable $e): void
    {
        Log::error('Announcement chunk failed', [
            'announcement_id' => $this->announcementId,
            'user_ids' => $this->userIds,
            'error' => $e?->getMessage(),
        ]);
    }
}
