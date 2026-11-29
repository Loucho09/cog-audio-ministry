<?php

namespace App\Console\Commands;

use App\Jobs\NotifyAnnouncementRecipients;
use App\Models\Announcement;
use Illuminate\Console\Command;

class PublishDueAnnouncements extends Command
{
    protected $signature = 'announcements:publish-due';

    protected $description = 'Notify members about announcements that went live and were not announced yet';

    public function handle(): int
    {
        $count = 0;

        // The job claims each row atomically, so a repeat or overlapping run cannot double-send.
        Announcement::query()
            ->live()
            ->whereNull('notified_at')
            ->chunkById(100, function ($due) use (&$count) {
                foreach ($due as $announcement) {
                    NotifyAnnouncementRecipients::dispatch($announcement->id);
                    $count++;
                }
            });

        $this->info("Announcements dispatched: {$count}.");

        return self::SUCCESS;
    }
}
