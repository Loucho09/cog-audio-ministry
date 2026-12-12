<?php

namespace App\Actions;

use App\Models\Branch;
use App\Models\User;
use App\Notifications\WelcomeSetPassword;
use App\Support\FacebookUrl;
use App\Support\PhilippinePhone;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Adds many members at once from a CSV file (super-admin only, Admin > Members > Import members).
 * Columns, in any order, matched by the header row: name, email, phone (optional), facebook (optional).
 * Existing emails and repeats in the file are skipped, never changed. Each new account gets the member role
 * in the chosen branch and a random password; the welcome email with the set-password link is optional.
 */
class ImportMembers
{
    public const MAX_ROWS = 1000;

    private const ALIASES = [
        'name' => ['name', 'full name', 'full_name', 'fullname'],
        'email' => ['email', 'e-mail', 'email address'],
        'phone' => ['phone', 'mobile', 'contact', 'contact number', 'contact_number', 'phone number'],
        'facebook' => ['facebook', 'facebook link', 'facebook_url', 'facebook url', 'fb'],
    ];

    /**
     * @return array{created: int, skipped: int, invalid: list<string>, emailed: int}
     *
     * @throws AuthorizationException
     */
    public function handle(User $actor, string $csv, Branch $branch, bool $sendWelcome = false): array
    {
        if (! $actor->hasRole('super-admin')) {
            throw new AuthorizationException('Only a super-admin can import members.');
        }

        $rows = $this->rows($csv);
        $result = ['created' => 0, 'skipped' => 0, 'invalid' => [], 'emailed' => 0];
        $seen = [];

        foreach ($rows as $line => $row) {
            $name = trim(Str::squish((string) ($row['name'] ?? '')));
            $email = Str::lower(trim((string) ($row['email'] ?? '')));

            if ($name === '' || mb_strlen($name) > 255 || ! filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 255) {
                $result['invalid'][] = "Row {$line}: needs a name and a valid email.";

                continue;
            }

            if (isset($seen[$email]) || User::query()->where('email', $email)->exists()) {
                $seen[$email] = true;
                $result['skipped']++;

                continue;
            }
            $seen[$email] = true;

            try {
                $user = DB::transaction(function () use ($name, $email, $row, $branch): User {
                    $user = new User(['name' => $name, 'email' => $email]);
                    $user->password = Str::password(40);
                    $user->phone = PhilippinePhone::normalize($row['phone'] ?? null);
                    $user->facebook_url = FacebookUrl::normalize($row['facebook'] ?? null);
                    $user->branch_id = $branch->id;
                    $user->save();
                    $user->assignRole('member');

                    return $user;
                });
            } catch (UniqueConstraintViolationException) {
                $result['skipped']++;

                continue;
            }

            $result['created']++;

            if ($sendWelcome) {
                try {
                    $user->notify(new WelcomeSetPassword(Password::broker('invites')->createToken($user)));
                    $result['emailed']++;
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }

        return $result;
    }

    /**
     * @return array<int, array<string, string>> row number in the file => values by column key
     *
     * @throws \InvalidArgumentException
     */
    public function rows(string $csv): array
    {
        $csv = preg_replace('/^\xEF\xBB\xBF/', '', $csv) ?? $csv; // Excel's byte order mark
        $lines = preg_split('/\r\n|\r|\n/', trim($csv)) ?: [];
        $header = array_map(fn ($cell) => Str::lower(trim((string) $cell)), str_getcsv((string) array_shift($lines), escape: ''));

        $columns = [];
        foreach (self::ALIASES as $key => $names) {
            foreach ($header as $index => $cell) {
                if (in_array($cell, $names, true)) {
                    $columns[$key] = $index;
                    break;
                }
            }
        }

        if (! isset($columns['name'], $columns['email'])) {
            throw new \InvalidArgumentException('The first row must name the columns, with at least "name" and "email".');
        }

        $lines = array_filter($lines, fn ($line) => trim($line, " \t,;") !== '');
        if (count($lines) > self::MAX_ROWS) {
            throw new \InvalidArgumentException('Please import up to '.self::MAX_ROWS.' members at a time.');
        }

        $rows = [];
        foreach ($lines as $offset => $line) {
            $cells = str_getcsv($line, escape: '');
            $rows[$offset + 2] = array_map(fn (int $index) => (string) ($cells[$index] ?? ''), $columns);
        }

        return $rows;
    }
}
