<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing']) && ! config('ministry.seed_demo')) {
            $this->command?->warn('DemoUserSeeder skipped: only runs in local/testing.');

            return;
        }

        $this->make('Demo Super Admin', 'superadmin@cogdasma.audio', null, 'super-admin');

        foreach (Branch::all() as $branch) {
            $this->make("Admin {$branch->name}", "admin@cog{$branch->slug}.audio", $branch, 'branch-admin');

            // The main branch has a second admin (see branch_admin_limit in config/ministry.php).
            if ($branch->slug === 'dasma') {
                $this->make("Head {$branch->name}", 'head@cogdasma.audio', $branch, 'branch-admin');
            }

            for ($i = 1; $i <= 3; $i++) {
                $this->make(fake()->name(), "member{$i}@cog{$branch->slug}.audio", $branch, 'member');
            }
        }
    }

    private function make(string $name, string $email, ?Branch $branch, string $role): void
    {
        $user = User::firstOrCreate(
            ['email' => $email],
            ['name' => $name, 'password' => Hash::make('password')],
        );

        $user->forceFill(['branch_id' => $branch?->id, 'email_verified_at' => $user->email_verified_at ?? now()]);

        // Demo logins skip the "secure your account" step: a confirmed recovery email (brain/Features/recovery-email.md).
        if ($user->recovery_email === null) {
            $user->forceFill(['recovery_email' => 'recovery-'.$email, 'recovery_email_verified_at' => now()]);
        }

        $user->save();
        $user->syncRoles([$role]);
    }
}
