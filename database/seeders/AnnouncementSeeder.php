<?php

namespace Database\Seeders;

use App\Models\Announcement;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Demo announcements (local/testing only). Placeholder copy, no church facts. */
class AnnouncementSeeder extends Seeder
{
    public function run(): void
    {
        $main = Branch::query()->where('is_main', true)->first() ?? Branch::query()->first();

        if ($main === null) {
            return;
        }

        // Existing demo DB: never re-seed or delete, only make sure both demo pins exist.
        if (Announcement::query()->exists()) {
            $this->ensurePin(null, 'Welcome to the new members page', "Duties, swaps and news now live in one place.\nCheck your dashboard each week.");
            $this->ensurePin($main->id, 'Sound check moved to 6:30 PM this Sunday', 'Please arrive a little earlier so we can finish setup together. Thank you!');

            return;
        }

        $super = User::query()->where('email', 'superadmin@cogdasma.audio')->first();
        $admin = User::query()->where('email', "admin@cog{$main->slug}.audio")->first();

        // notified_at is set for past posts so seeding never queues bell items or emails.
        // At most one pin per scope (all branches, and each branch); pinned_at is set with it.
        $make = function (array $attrs, ?User $author, bool $pinned = false): void {
            $post = new Announcement($attrs);
            $publishAt = $attrs['publish_at'] ?? null;
            $post->forceFill([
                'is_pinned' => $pinned,
                'pinned_at' => $pinned ? ($publishAt ?? now()) : null,
                'user_id' => $author?->id,
                'notified_at' => $publishAt !== null && $publishAt->isPast() ? now() : null,
            ])->save();
        };

        $make([
            'branch_id' => null,
            'title' => 'Welcome to the new members page',
            'body' => "Duties, swaps and news now live in one place.\nCheck your dashboard each week.",
            'is_public' => true,
            'publish_at' => now()->subDays(2),
        ], $super, pinned: true);

        $make([
            'branch_id' => $main->id,
            'title' => 'Sound check moved to 6:30 PM this Sunday',
            'body' => 'Please arrive a little earlier so we can finish setup together. Thank you!',
            'send_email' => true,
            'is_public' => true,
            'publish_at' => now()->subHours(5),
        ], $admin, pinned: true);

        $make([
            'branch_id' => $main->id,
            'title' => 'Equipment check next week',
            'body' => 'We will check cables and microphones after the service. Everyone is welcome to help.',
            'publish_at' => now()->addDays(3),
        ], $admin);

        $make([
            'branch_id' => $main->id,
            'title' => 'Volunteers needed for last month outreach',
            'body' => 'This was needed last month and has now ended.',
            'publish_at' => now()->subDays(20),
            'expires_at' => now()->subDays(10),
        ], $admin);

        $make([
            'branch_id' => $main->id,
            'title' => 'Draft: training night ideas',
            'body' => 'Still being written.',
            'publish_at' => null,
        ], $admin);
    }

    /**
     * Pin a live post in this scope (branch id, or null = all branches) when the scope has no live pin.
     * Reuses the newest live post with the demo title, else creates it. Other pins in the scope are unpinned.
     */
    private function ensurePin(?int $branchId, string $title, string $body): void
    {
        $scope = fn () => Announcement::query()
            ->when($branchId === null, fn ($q) => $q->whereNull('branch_id'), fn ($q) => $q->where('branch_id', $branchId));

        if ($scope()->live()->where('is_pinned', true)->exists()) {
            return;
        }

        $post = $scope()->live()->where('title', $title)->latest('publish_at')->first();

        if ($post === null) {
            $post = new Announcement(['branch_id' => $branchId, 'title' => $title, 'body' => $body, 'is_public' => true]);
            $post->forceFill(['publish_at' => now()->subHour(), 'notified_at' => now()]);
        }

        $scope()->where('is_pinned', true)->update(['is_pinned' => false, 'pinned_at' => null]);
        $post->forceFill(['is_pinned' => true, 'pinned_at' => now()])->save();
    }
}
