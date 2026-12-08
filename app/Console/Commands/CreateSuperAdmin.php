<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\WelcomeSetPassword;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password as PasswordBroker;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;
use Throwable;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateSuperAdmin extends Command
{
    protected $signature = 'ministry:create-super-admin
        {--name= : Full name}
        {--email= : Email address}
        {--send-reset-link : Skip the password prompt and email a set-password link instead (for consoles without typing)}';

    protected $description = 'Create a verified super-admin account';

    public function handle(): int
    {
        $sendLink = (bool) $this->option('send-reset-link');

        $name = $this->option('name') ?: text('Name', required: true);
        $email = $this->option('email') ?: text('Email', required: true);

        if ($sendLink) {
            // Unknown random password; the owner sets a real one from the emailed link.
            $password = $confirmation = Str::password(64);
        } else {
            $password = password('Password', required: true);
            $confirmation = password('Confirm password', required: true);
        }

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $confirmation],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255', 'unique:users,email'],
                'password' => ['required', 'confirmed', Password::defaults()],
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        Role::findOrCreate('super-admin', 'web');

        $user = new User(['name' => $name, 'email' => $email, 'password' => Hash::make($password)]);
        $user->email_verified_at = now();
        $user->save();
        $user->assignRole('super-admin');

        $this->info("Super-admin {$email} created.");

        if ($sendLink) {
            // Sent now (not queued) so a mail problem shows up here, even before the queue worker runs.
            try {
                $user->notifyNow(new WelcomeSetPassword(PasswordBroker::broker('invites')->createToken($user)));
            } catch (Throwable $e) {
                report($e);
                $this->error('The account was created, but the set-password email could not be sent. Fix mail, then use "Forgot password" on the login page.');

                return self::FAILURE;
            }

            $this->info("Set-password link emailed to {$email} (valid for 3 days).");
        }

        return self::SUCCESS;
    }
}
