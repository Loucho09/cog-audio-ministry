<?php

use App\Models\ChurchArrival;
use App\Models\GalleryImage;
use App\Support\GalleryThumbnail;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Backfill: new and replaced photos get a thumbnail automatically; run this once for older ones.
Artisan::command('gallery:thumbnails', function () {
    $made = 0;

    GalleryImage::query()->withoutGlobalScopes()->whereNotNull('path')->each(function (GalleryImage $image) use (&$made) {
        $made += GalleryThumbnail::generate($image->path) ? 1 : 0;
    });

    $this->info("Gallery thumbnails created: {$made}.");
})->purpose('Create small grid copies of gallery photos');

// Duty reminders (day before and shortly before). Needs the scheduler cron + a queue worker.
Schedule::command('duty:send-reminders')->everyFiveMinutes()->withoutOverlapping();

// Announcements that went live (scheduled ones especially) get their bell/email fan-out here.
Schedule::command('announcements:publish-due')->everyFiveMinutes()->withoutOverlapping();

// Applications still waiting after 3 days get one reminder to staff (brain/Features/admin-application-reminder.md).
Schedule::command('join:remind-waiting')->dailyAt('09:00')->withoutOverlapping();

// Members with no duty and no sign-in for 60 days: one friendly list to admins on the 1st of each month.
Schedule::command('members:check-quiet')->monthlyOn(1, '09:00')->withoutOverlapping();

// Thank-you at 10, 25 and 50 services served, once each.
Schedule::command('duty:milestones')->dailyAt('18:00')->withoutOverlapping();

// Church arrival times older than 90 days are removed (brain/Features/arrival-alerts.md).
Schedule::command('model:prune', ['--model' => [ChurchArrival::class]])->dailyAt('03:30')->withoutOverlapping();

// Weekly gear check reminder: Saturday 8 AM Manila, Alerts only (brain/Features/equipment-weekly-check.md).
Schedule::command('equipment:check-reminders')->saturdays()->at('08:00')->timezone('Asia/Manila')->withoutOverlapping();
