<?php

namespace App\Services;

use App\Exceptions\UnknownAlarmPhone;
use App\Models\Branch;
use App\Models\ChurchArrival;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use SensitiveParameter;

/**
 * Church arrival alerts (brain/Features/arrival-alerts.md). The app watches the church areas below on the phone itself; when the member walks
 * into one, it asks arrived(), and shows the welcome only when the answer says so. The site never gets a location, only "arrived at church X".
 */
final class ArrivalAlerts
{
    public function __construct(private readonly DutyAlarm $alarm, private readonly AccountSettings $settings) {}

    /**
     * The churches the app should watch for this member. Empty while the member has not turned arrival alerts on.
     *
     * @return array{on: bool, areas: list<array{id: int, latitude: float, longitude: float, radius: int}>}
     *
     * @throws UnknownAlarmPhone
     */
    public function areas(#[SensitiveParameter] string $key): array
    {
        return self::areasFor($this->alarm->userOf($key));
    }

    /**
     * The same for a signed-in member on the website (the iPhone home-screen app checks while it is open, components/arrival-check).
     *
     * @return array{on: bool, areas: list<array{id: int, latitude: float, longitude: float, radius: int}>}
     */
    public static function areasFor(User $user): array
    {
        if (! $user->arrival_alerts) {
            return ['on' => false, 'areas' => []];
        }

        $areas = self::watched()->get()->map(fn (Branch $branch) => [
            'id' => (int) $branch->getKey(),
            'latitude' => (float) $branch->latitude,
            'longitude' => (float) $branch->longitude,
            'radius' => self::radiusOf($branch),
        ])->values()->all();

        return ['on' => true, 'areas' => $areas];
    }

    /**
     * The phone says the member arrived. At most one welcome per member and church in the church's cooldown, also when the phone asks twice.
     *
     * @return array{show: false}|array{show: true, title: string, message: string, link: string|null}
     *
     * @throws UnknownAlarmPhone
     */
    public function arrived(#[SensitiveParameter] string $key, mixed $branchId): array
    {
        return $this->arrivedFor($this->alarm->userOf($key), $branchId);
    }

    /**
     * The same for a signed-in member on the website. Shares the cooldown with the apps, so one arrival never welcomes twice.
     *
     * @return array{show: false}|array{show: true, title: string, message: string, link: string|null}
     */
    public function arrivedFor(User $user, mixed $branchId): array
    {
        $id = filter_var($branchId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $branch = $id === false ? null : self::watched()->find($id);
        if (! $user->arrival_alerts || $branch === null) {
            return ['show' => false];
        }

        // Two quick calls (the phone retried) must not both win.
        $lock = Cache::lock('arrival:'.$user->getKey().':'.$branch->getKey(), 10);
        if (! $lock->get()) {
            return ['show' => false];
        }

        try {
            $recent = ChurchArrival::query()
                ->where('user_id', $user->getKey())
                ->where('branch_id', $branch->getKey())
                ->where('arrived_at', '>', now()->subHours(self::cooldownOf($branch)))
                ->exists();
            if ($recent) {
                return ['show' => false];
            }

            ChurchArrival::query()->create(['user_id' => $user->getKey(), 'branch_id' => $branch->getKey(), 'arrived_at' => now()]);
        } finally {
            $lock->release();
        }

        return ['show' => true, ...self::welcome($branch, $this->settings->for($user)['locale'])];
    }

    /**
     * What the phone shows. Blank title or message: a plain welcome with the church's name.
     *
     * @return array{title: string, message: string, link: string|null}
     */
    public static function welcome(Branch $branch, ?string $locale = null): array
    {
        $title = trim((string) $branch->arrival_title);
        $message = trim((string) $branch->arrival_message);

        return [
            'title' => $title !== '' ? $title : __('arrival.default_title', ['church' => $branch->name], $locale),
            'message' => $message !== '' ? $message : __('arrival.default_message', [], $locale),
            'link' => self::linkOf($branch),
        ];
    }

    /** How many members turned arrival alerts on. */
    public static function subscribers(): int
    {
        return User::query()->where('arrival_alerts', true)->count();
    }

    /** Churches with alerts on and a map pin. */
    private static function watched()
    {
        return Branch::query()->where('arrival_alerts_on', true)->whereNotNull('latitude')->whereNotNull('longitude')->orderBy('id');
    }

    private static function radiusOf(Branch $branch): int
    {
        return in_array($branch->arrival_radius, Branch::ARRIVAL_RADII, true) ? $branch->arrival_radius : 100;
    }

    private static function cooldownOf(Branch $branch): int
    {
        return in_array($branch->arrival_cooldown_hours, Branch::ARRIVAL_COOLDOWNS, true) ? $branch->arrival_cooldown_hours : 12;
    }

    /** A page of this site ("/schedule") or an https address. */
    public static function isAllowedLink(string $link): bool
    {
        $link = trim($link);

        return preg_match('#\A/(?!/)[A-Za-z0-9/_\-.?=&%\#]*\z#', $link) === 1
            || (preg_match('#\Ahttps://#i', $link) === 1 && filter_var($link, FILTER_VALIDATE_URL) !== false);
    }

    /** The link as a full address; anything not allowed is left out. */
    private static function linkOf(Branch $branch): ?string
    {
        $link = trim((string) $branch->arrival_link);
        if ($link === '' || ! self::isAllowedLink($link)) {
            return null;
        }

        return str_starts_with($link, '/') ? url($link) : $link;
    }
}
