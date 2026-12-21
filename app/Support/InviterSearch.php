<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

/**
 * "Who invited you?" on the public join form. Only members and branch admins can be picked, and only a short name
 * (first name, last initial, branch) ever leaves the server: no email, phone, Facebook link or user id. Each match
 * carries an encrypted token instead of the id (token / resolve).
 */
final class InviterSearch
{
    public const MIN = 2;

    public const LIMIT = 8;

    /** @return list<array{id: string, label: string}> */
    public static function search(string $query): array
    {
        $query = trim($query);

        if (mb_strlen($query) < self::MIN) {
            return [];
        }

        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $query).'%';

        return self::eligible()
            ->where('name', 'like', $like)
            ->with('branch:id,name')
            ->orderBy('name')
            ->limit(self::LIMIT)
            ->get(['id', 'name', 'branch_id'])
            ->map(fn (User $user) => ['id' => self::token($user), 'label' => self::label($user)])
            ->all();
    }

    /** Opaque, tamper-proof stand-in for the user id that the join form sends back. */
    public static function token(User $user): string
    {
        return Crypt::encryptString('inviter:'.$user->id);
    }

    /** The user id behind a token from search(), when it is a member who may be picked; else null (raw ids too). */
    public static function resolve(mixed $token): ?int
    {
        if (! is_string($token) || $token === '' || strlen($token) > 1000) {
            return null;
        }

        try {
            $plain = Crypt::decryptString($token);
        } catch (DecryptException) {
            return null;
        }

        if (! preg_match('/^inviter:(\d+)$/', $plain, $m) || (int) $m[1] < 1) {
            return null;
        }

        return self::eligible()->whereKey((int) $m[1])->exists() ? (int) $m[1] : null;
    }

    public static function label(User $user): string
    {
        $parts = preg_split('/\s+/', trim((string) $user->name)) ?: [];
        $first = $parts[0] ?? '';
        $last = count($parts) > 1 ? ' '.Str::upper(mb_substr(end($parts), 0, 1)).'.' : '';

        return $first.$last.($user->branch ? ' · '.$user->branch->name : '');
    }

    /** @return Builder<User> */
    private static function eligible(): Builder
    {
        return User::query()->whereHas('roles', fn (Builder $roles) => $roles->whereIn('name', ['member', 'branch-admin']));
    }
}
