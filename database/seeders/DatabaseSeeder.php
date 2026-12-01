<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $seeders = [BranchSeeder::class, RoleSeeder::class];

        // Demo accounts use a known password: never outside local/testing.
        if (app()->environment(['local', 'testing'])) {
            $seeders[] = DemoUserSeeder::class;
            $seeders[] = JoinApplicationSeeder::class; // after DemoUserSeeder: needs real reviewers
        }

        $afterServices = [];
        if (app()->environment(['local', 'testing'])) {
            $afterServices[] = DutyRosterSeeder::class; // needs demo users and services
            $afterServices[] = PastDutySeeder::class; // past duties for the reports demo; needs the duty roles above
            $afterServices[] = AnnouncementSeeder::class; // needs demo users
            $afterServices[] = EquipmentSeeder::class; // needs demo members
            $afterServices[] = TrainingRecordSeeder::class; // needs demo members and skills
        }

        $this->call([
            ...$seeders,
            ServiceSeeder::class,
            SkillSeeder::class,
            ...$afterServices,
            GallerySeeder::class,
            TeamMemberSeeder::class,
        ]);
    }
}
