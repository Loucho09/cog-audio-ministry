<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * "Who invited you?" on the public join form. Only members and branch admins can be picked, and only a short name
 * (first name, last initial, branch) ever leaves the server: no email, phone or Facebook link.
 */
final class InviterSearch
{
    public const MIN = 2;

    public const LIMIT = 8;

    /** @return list<array{id: int, label: string}> */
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
            ->map(fn (User $user) => ['id' => (int) $user->id, 'label' => self::label($user)])
            ->all();
    }

    /** The id when it is a member who may be picked, else null. */
    public static function resolve(mixed $id): ?int
    {
        if (! is_numeric($id) || (int) $id < 1) {
            return null;
        }

        return self::eligible()->whereKey((int) $id)->exists() ? (int) $id : null;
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
