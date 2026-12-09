<?php

namespace Database\Factories;

use App\Enums\EventKind;
use App\Models\Branch;
use App\Models\Event;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Event> */
class EventFactory extends Factory
{
    public function definition(): array
    {
        $start = now()->addWeek()->setTime(9, 0);

        return [
            'branch_id' => Branch::factory(),
            'service_id' => null,
            'name' => fake()->words(3, true),
            'starts_at' => $start,
            'ends_at' => $start->copy()->addHours(2),
            'notes' => null,
        ];
    }

    public function special(): static
    {
        return $this->state(['kind' => EventKind::Special, 'host_ministry' => null]);
    }

    public function ministry(string $host = 'Youth'): static
    {
        return $this->state(['kind' => EventKind::Ministry, 'host_ministry' => $host]);
    }
}
