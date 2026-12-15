<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\SecurityEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Super-admin "Sign in as" a branch admin (2026-12-13): the super-admin sees the site exactly as that branch admin does,
 * and anything they change is saved under the branch admin's name. The super-admin's id waits in the session until
 * "Back to my account". Both switches are written to security_events (signed_in_as / signed_back).
 * While it is on, the branch admin's own password, email and recovery settings cannot be changed (BlockWhileSignedInAs).
 */
final class SignInAs
{
    public const SESSION_KEY = 'signed_in_as_admin';

    /** Only a super-admin, only into another account that is a branch-admin with a branch (never a super-admin). */
    public static function allowed(?User $admin, ?User $target): bool
    {
        return $admin !== null
            && $target !== null
            && ! $admin->is($target)
            && $admin->hasRole('super-admin')
            && $target->branch_id !== null
            && $target->hasRole('branch-admin')
            && ! $target->hasRole('super-admin');
    }

    /** @return Collection<int, User> the branch's admins (never a super-admin), by name */
    public static function adminsFor(Branch|int|null $branch): Collection
    {
        $id = $branch instanceof Branch ? $branch->id : $branch;

        if (! $id) {
            return new Collection;
        }

        return User::query()->where('branch_id', $id)->role('branch-admin')->withoutRole('super-admin')->orderBy('name')->get();
    }

    /** Every branch by name; a branch with no branch admin yet says so and cannot be picked. @return array<int, string> */
    public static function branchOptions(): array
    {
        $withAdmins = User::query()->whereNotNull('branch_id')->role('branch-admin')->withoutRole('super-admin')
            ->distinct()->pluck('branch_id')->all();

        return Branch::query()->orderBy('name')->get(['id', 'name'])
            ->mapWithKeys(fn (Branch $b) => [$b->id => in_array($b->id, $withAdmins, true) ? $b->name : __('sign_in_as.no_admin', ['branch' => $b->name])])
            ->all();
    }

    /** The branch admin to sign in as: the one picked, or the branch's only admin. Null when there is none or a pick is needed. */
    public static function targetFor(Branch|int|null $branch, ?int $userId = null): ?User
    {
        $admins = self::adminsFor($branch);

        if ($userId !== null) {
            return $admins->firstWhere('id', $userId);
        }

        return $admins->count() === 1 ? $admins->first() : null;
    }

    public static function start(Request $request, User $admin, User $target): void
    {
        if (! self::allowed($admin, $target)) {
            abort(403);
        }

        self::log($target, 'signed_in_as', $admin, $request);

        // The session store, not $request->session(): this also runs inside a Livewire action (Filament's user list).
        // A fresh, empty session: the super-admin's saved table filters and the like stay behind. A full session can
        // grow past what a browser keeps in one cookie, and a new session id with too much in it signed them out.
        session()->invalidate();
        Auth::login($target);
        session()->put(self::SESSION_KEY, $admin->id);
    }

    /** The super-admin behind the current session, or null when nobody is signed in as someone else. */
    public static function originalAdmin(?Request $request = null): ?User
    {
        $request ??= request();

        if (! $request->hasSession()) {
            return null;
        }

        $id = $request->session()->get(self::SESSION_KEY);

        if (! is_int($id)) {
            return null;
        }

        $current = $request->user();

        if ($current === null || $current->id === $id) {
            $request->session()->forget(self::SESSION_KEY);

            return null;
        }

        $admin = User::query()->find($id);

        return $admin?->hasRole('super-admin') ? $admin : null;
    }

    public static function active(?Request $request = null): bool
    {
        return self::originalAdmin($request) !== null;
    }

    /** Back to the super-admin's own account. Returns them, or null when there was nothing to go back to. */
    public static function stop(Request $request): ?User
    {
        $admin = self::originalAdmin($request);
        $request->session()->forget(self::SESSION_KEY);

        if ($admin === null) {
            return null;
        }

        if ($request->user() !== null) {
            self::log($request->user(), 'signed_back', $admin, $request);
        }

        // A fresh, empty session here too (see start()).
        $request->session()->invalidate();
        Auth::login($admin);

        return $admin;
    }

    private static function log(User $target, string $action, User $admin, Request $request): void
    {
        SecurityEvent::create([
            'user_id' => $target->id,
            'actor_id' => $admin->id,
            'action' => $action,
            'ip' => $request->ip(),
        ]);
    }
}
