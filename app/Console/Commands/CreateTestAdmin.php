<?php

namespace App\Console\Commands;

use App\Models\OrientationProgress;
use App\Models\User;
use Database\Seeders\BranchSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * A ready super-admin for a new, empty test site (a Laravel Cloud preview), where the console cannot ask questions and mail may not work.
 * It refuses any database that already has an account, so it can never add one to the live site.
 */
class CreateTestAdmin extends Command
{
    public const EMAIL = 'test@example.com';

    protected $signature = 'ministry:test-admin';

    protected $description = 'Empty test sites only: create a super-admin with a random password and show it once';

    public function handle(): int
    {
        try {
            if (! Schema::hasTable('users')) {
                $this->call('migrate', ['--force' => true]);
            }
            if (User::exists()) {
                $this->error('STOP: this database already has accounts. Nothing was changed.');

                return self::FAILURE;
            }
        } catch (QueryException $e) {
            $this->error('This site has no working database: '.$e->getPrevious()?->getMessage());

            return self::FAILURE;
        }

        $password = Str::password(16, symbols: false);
        DB::transaction(function () use ($password): void {
            $this->callSilently('db:seed', ['--class' => RoleSeeder::class, '--force' => true]);
            $this->callSilently('db:seed', ['--class' => BranchSeeder::class, '--force' => true]);

            $user = new User(['name' => 'Test Admin', 'email' => self::EMAIL, 'password' => Hash::make($password)]);
            // Past the "secure your account" step and the mixer's orientation: both would stop a tester on a site without mail.
            $user->forceFill(['email_verified_at' => now(), 'recovery_email' => 'recovery-'.self::EMAIL, 'recovery_email_verified_at' => now()])->save();
            $user->assignRole('super-admin');
            OrientationProgress::forceCreate(['user_id' => $user->id, 'sections_read' => [], 'best_score' => 100, 'completed_at' => now()]);
        });

        $this->info('Test admin created.');
        $this->line('Email: '.self::EMAIL);
        $this->line("Password: {$password}");
        $this->line('Sign in: '.route('login').' (if this is not the test site\'s address, set APP_URL to the right one)');

        return self::SUCCESS;
    }
}
