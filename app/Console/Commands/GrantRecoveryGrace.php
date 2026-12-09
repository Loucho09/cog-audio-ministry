<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AccountSecurity;
use DomainException;
use Illuminate\Console\Command;

/**
 * Break-glass for the "secure your account" gate: admins must verify a recovery email before /admin, so if mail
 * is down an admin would be locked out. This lets one admin in for a few hours. Console only, logged.
 */
class GrantRecoveryGrace extends Command
{
    protected $signature = 'ministry:recovery-grace
        {email : The admin account\'s sign-in email}
        {--hours=24 : How long the pass lasts (1 to 72)}';

    protected $description = 'Emergency: let one admin into /admin without a verified recovery email for a few hours';

    public function handle(AccountSecurity $security): int
    {
        $user = User::where('email', (string) $this->argument('email'))->first();

        if ($user === null) {
            $this->error('No account with that email.');

            return self::FAILURE;
        }

        try {
            $until = $security->grantAdminGrace($user, (int) $this->option('hours'));
        } catch (DomainException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("{$user->name} can use /admin without a recovery email until {$until->toDayDateTimeString()} ({$until->timezoneName}).");
        $this->line('They will be asked again after that. Fix mail and have them add a recovery email.');

        return self::SUCCESS;
    }
}
