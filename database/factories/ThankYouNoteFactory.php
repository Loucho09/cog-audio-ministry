<?php

namespace Database\Factories;

use App\Models\Branch;
use App\Models\ThankYouNote;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ThankYouNote> */
class ThankYouNoteFactory extends Factory
{
    public function definition(): array
    {
        return [
            'branch_id' => Branch::factory(),
            'sender_id' => User::factory(),
            'recipient_id' => User::factory(),
            'event_id' => null,
            'body' => fake()->sentence(),
        ];
    }
}
