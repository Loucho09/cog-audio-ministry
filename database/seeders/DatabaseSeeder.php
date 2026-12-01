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
        $demo = $this->seedsDemoData();

        // Demo accounts use a known password: only local/testing, or SEED_DEMO=true (never on production).
        if ($demo) {
            $seeders[] = DemoUserSeeder::class;
            $seeders[] = JoinApplicationSeeder::class; // after DemoUserSeeder: needs real reviewers
        }

        $afterServices = [];
        if ($demo) {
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

    /**
     * Demo data = fake members with a known password, events, applications, past duties.
     * Production seeds only branches, roles, services, skills, gallery and team placeholders.
     */
    private function seedsDemoData(): bool
    {
        if (config('ministry.seed_demo')) {
            return true;
        }

        return ! app()->isProduction() && app()->environment(['local', 'testing']);
    }
}
