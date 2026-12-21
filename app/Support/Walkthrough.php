<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\Request;

/**
 * The member walkthrough (brain/Features/walkthrough.md, components/walkthrough, resources/js/walkthrough.js).
 * Two short tours: "home" on the member home and "settings" on Settings. Each starts by itself once for a member who has not finished or
 * skipped it, and again whenever the address asks for it (?tour=home). Admins have their own home, so the tours never start for them.
 */
final class Walkthrough
{
    public const TOURS = ['home', 'settings'];

    /**
     * The steps in order. Which part of the page each one points at is in resources/js/walkthrough.js (TARGETS), so the page itself never
     * repeats a card's marker; a step whose part is not on the page (another screen size, a card the member does not have) is left out.
     *
     * @var array<string, list<string>>
     */
    private const STEPS = [
        'home' => ['welcome', 'next_duty', 'duties', 'scan', 'alerts', 'tiles', 'me', 'phone', 'end'],
        'settings' => ['welcome', 'language', 'appearance', 'account', 'emails', 'app', 'arrival', 'phone', 'alarm', 'security', 'end'],
    ];

    public static function isTour(string $tour): bool
    {
        return in_array($tour, self::TOURS, true);
    }

    /** Admins and guests never get a tour. */
    public static function isFor(?User $user): bool
    {
        return $user !== null && ! $user->hasAdminAccess();
    }

    public static function done(User $user, string $tour): bool
    {
        return in_array($tour, (array) $user->tours_done, true);
    }

    /** Start by itself: not finished yet, or the address asks for this tour. */
    public static function autostart(User $user, string $tour, Request $request): bool
    {
        return $request->query('tour') === $tour || ! self::done($user, $tour);
    }

    public static function markDone(User $user, string $tour): void
    {
        if (! self::isTour($tour) || self::done($user, $tour)) {
            return;
        }

        $user->forceFill(['tours_done' => array_values([...(array) $user->tours_done, $tour])])->save();
    }

    /**
     * The steps with their words, in the member's language.
     *
     * @return list<array{key: string, title: string, body: string, action?: array{label: string, url: string}}>
     */
    public static function steps(string $tour): array
    {
        return array_map(function (string $key) use ($tour) {
            $out = [
                'key' => $key,
                'title' => __("walkthrough.{$tour}.{$key}.title"),
                'body' => __("walkthrough.{$tour}.{$key}.body"),
            ];
            if ($tour === 'home' && $key === 'end') {
                $out['action'] = ['label' => __('walkthrough.settings_tour'), 'url' => route('settings.edit', ['tour' => 'settings'])];
            }

            return $out;
        }, self::STEPS[$tour] ?? []);
    }
}
