<?php

namespace Database\Seeders;

use App\Models\Skill;
use Illuminate\Database\Seeder;

class SkillSeeder extends Seeder
{
    public function run(): void
    {
        // TODO: starter placeholders. The owner will rename/replace these in Filament.
        $names = ['Mixing console', 'Microphones and stage setup', 'Livestream audio', 'Recording'];

        foreach ($names as $i => $name) {
            Skill::firstOrCreate(['name' => $name], ['sort_order' => $i + 1, 'is_active' => true]);
        }
    }
}
