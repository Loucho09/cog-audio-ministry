<?php

namespace Database\Seeders;

use App\Enums\TrainingLevel;
use App\Models\Branch;
use App\Models\Skill;
use App\Models\TrainingRecord;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Demo training history (local/testing only). Needs demo members and skills. */
class TrainingRecordSeeder extends Seeder
{
    public function run(): void
    {
        if (TrainingRecord::query()->exists()) {
            return;
        }

        $skills = Skill::query()->active()->orderBy('sort_order')->get();
        if ($skills->isEmpty()) {
            return;
        }

        foreach (Branch::all() as $branch) {
            $members = User::query()->where('branch_id', $branch->id)->role('member')->orderBy('id')->take(3)->get();

            foreach ($members as $i => $member) {
                $skill = $skills[$i % $skills->count()];
                $rows = [
                    [TrainingLevel::Learning, now()->subDays(60)],
                    [TrainingLevel::Assisted, now()->subDays(30)],
                ];
                if ($i === 0) {
                    $rows[] = [TrainingLevel::Solo, now()->subDays(5)];
                }

                foreach ($rows as [$level, $date]) {
                    TrainingRecord::create([
                        'branch_id' => $branch->id,
                        'user_id' => $member->id,
                        'skill_id' => $skill->id,
                        'level' => $level,
                        'trained_on' => $date->toDateString(),
                        'trainer_name' => 'Demo trainer',
                    ]);
                }
            }
        }
    }
}
