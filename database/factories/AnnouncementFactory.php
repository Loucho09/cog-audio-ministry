<?php

namespace Database\Factories;

use App\Models\Announcement;
use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Announcement> */
class AnnouncementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'user_id' => null,
            'title' => fake()->sentence(4),
            'body' => fake()->paragraph(),
            'is_pinned' => false,
            'send_email' => false,
            'is_public' => false,
            'publish_at' => now()->subHour(),
            'expires_at' => null,
            'notified_at' => null,
        ];
    }

    public function allBranches(): static
    {
        return $this->state(['branch_id' => null]);
    }

    /** A private message for one member, in that member's branch. */
    public function privateFor(User $member): static
    {
        return $this->state(['branch_id' => $member->branch_id, 'recipient_id' => $member->id, 'is_public' => false]);
    }

    public function pinned(): static
    {
        return $this->state(['is_pinned' => true, 'pinned_at' => now()]);
    }

    public function draft(): static
    {
        return $this->state(['publish_at' => null]);
    }

    public function scheduled(): static
    {
        return $this->state(['publish_at' => now()->addDay()]);
    }

    public function expired(): static
    {
        return $this->state(['publish_at' => now()->subDays(3), 'expires_at' => now()->subDay()]);
    }
}
