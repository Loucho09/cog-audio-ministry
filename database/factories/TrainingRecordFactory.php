<?php

namespace Database\Factories;

use App\Enums\TrainingLevel;
use App\Models\Skill;
use App\Models\TrainingRecord;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<TrainingRecord> */
class TrainingRecordFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            // Copied from the member so record and member always share a branch.
            'branch_id' => fn (array $attrs) => User::query()->find($attrs['user_id'])->branch_id,
            'skill_id' => Skill::factory(),
            'level' => TrainingLevel::Learning,
            'trained_on' => now()->subWeek()->toDateString(),
            'trainer_id' => null,
            'trainer_name' => 'Outside trainer',
            'notes' => null,
            'recorded_by_id' => null,
        ];
    }
}
