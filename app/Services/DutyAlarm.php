<?php

namespace App\Services;

use App\Enums\DutyStatus;
use App\Exceptions\UnknownAlarmPhone;
use App\Models\AlarmPhone;
use App\Models\DutyAssignment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

/**
 * The duty alarm of the Android app (brain/Features/android-app.md): which phones are connected, and which duties they ring for.
 *
 * Connecting: the app keeps a secret (verifier) and opens the site with its SHA-256 (challenge). The signed-in member says yes, the site
 * hands a one-time code to the app, and the app trades code + verifier for its own key. A code seen by another app is useless.
 */
class DutyAlarm
{
    public const MAX_PHONES = 5;

    public const CODE_MINUTES = 2;

    public const DAYS_AHEAD = 30;

    public function __construct(private readonly AccountSettings $settings) {}

    /** Is this what the app sends: a SHA-256 in base64url, 43 characters? */
    public function isChallenge(mixed $challenge): bool
    {
        return is_string($challenge) && preg_match('/\A[A-Za-z0-9_-]{43}\z/', $challenge) === 1;
    }

    /**
     * Start connecting the app on this phone. A code of this browser that was not used yet stops working; its connected phone stays.
     *
     * @param  string  $browser  random id of this browser (App\Support\AlarmBrowser)
     * @return string the code: works once, for CODE_MINUTES, only together with the verifier of this challenge
     *
     * @throws ValidationException when the challenge is not one
     */
    public function startPairing(User $user, string $challenge, #[SensitiveParameter] string $browser): string
    {
        if (! $this->isChallenge($challenge)) {
            throw ValidationException::withMessages(['challenge' => __('alarm.from_app.text')]);
        }

        // Old codes are cleaned up here, so no scheduled job is needed.
        AlarmPhone::query()->where('code_expires_at', '<=', now())->delete();

        $code = Str::random(40);

        DB::transaction(function () use ($user, $challenge, $browser, $code) {
            $this->ofBrowser($browser)->whereNotNull('code_hash')->delete();

            (new AlarmPhone)->forceFill([
                'user_id' => $user->getKey(),
                'browser_hash' => $this->hash($browser),
                'challenge' => $challenge,
                'code_hash' => $this->hash($code),
                'code_expires_at' => now()->addMinutes(self::CODE_MINUTES),
            ])->save();
        }, 3);

        return $code;
    }

    /**
     * Trade the code for this phone's key. The older phone of the same browser goes, and over MAX_PHONES the one connected longest ago.
     *
     * @return string the key, 64 characters; given only this once
     *
     * @throws ValidationException the same words for a wrong, used or old code and for a wrong verifier
     */
    public function pair(#[SensitiveParameter] string $code, #[SensitiveParameter] string $verifier): string
    {
        $codeHash = $this->hash($code);
        $phone = AlarmPhone::query()->where('code_hash', $codeHash)->where('code_expires_at', '>', now())->first();

        if ($phone === null || ! hash_equals((string) $phone->challenge, $this->challengeOf($verifier))) {
            throw $this->refused();
        }

        $key = Str::random(64);

        DB::transaction(function () use ($phone, $codeHash, $key) {
            // First the lock: two phones of one person connect one after the other, so the count below is right.
            User::query()->whereKey($phone->user_id)->lockForUpdate()->first();

            // Whoever clears the code first wins. Nobody wins when a sign-out or a new password removed it just now.
            $won = AlarmPhone::query()->whereKey($phone->getKey())->where('code_hash', $codeHash)->update([
                'challenge' => null,
                'code_hash' => null,
                'code_expires_at' => null,
                'key_hash' => $this->hash($key),
                'last_seen_at' => now(),
            ]);

            if ($won !== 1) {
                throw $this->refused();
            }

            AlarmPhone::query()->where('browser_hash', $phone->browser_hash)->whereKeyNot($phone->getKey())->delete();

            // updated_at is the moment a phone was connected: nothing else changes it (see seen()).
            $others = fn () => AlarmPhone::query()->where('user_id', $phone->user_id)->whereNotNull('key_hash')->whereKeyNot($phone->getKey());
            $keep = $others()->latest('updated_at')->latest('id')->limit(self::MAX_PHONES - 1)->pluck('id');
            $others()->whereNotIn('id', $keep)->delete();
        }, 3);

        return $key;
    }

    /**
     * The duties this phone rings for: accepted, not started, in the next DAYS_AHEAD days, soonest first. Same rule as DutyReminderService.
     * Never a person's name.
     *
     * @return array{language: string, duties: list<array{id: int, starts_at: string, arrive_at: string, service: string, duty: string, place: string}>}
     *
     * @throws UnknownAlarmPhone
     */
    public function duties(#[SensitiveParameter] string $key): array
    {
        $phone = $this->connected($key);
        $this->seen($phone);

        $duties = DutyAssignment::query()
            ->where('user_id', $phone->user_id)
            ->where('status', DutyStatus::Accepted->value)
            ->whereHas('event', fn (Builder $event) => $event
                ->where('starts_at', '>', now())
                ->where('starts_at', '<=', now()->addDays(self::DAYS_AHEAD)))
            ->with(['event.branch', 'dutyRole'])
            ->orderBy('id')
            ->get()
            ->sortBy(fn (DutyAssignment $duty) => $duty->event->starts_at->getTimestamp())
            ->map(fn (DutyAssignment $duty) => $this->forTheApp($duty))
            ->values()
            ->all();

        return ['language' => $this->settings->for($phone->user)['locale'], 'duties' => $duties];
    }

    /**
     * The app disconnects itself.
     *
     * @throws UnknownAlarmPhone
     */
    public function turnOff(#[SensitiveParameter] string $key): void
    {
        $this->connected($key)->delete();
    }

    /** Did this person connect the app in this browser? A code that was not used yet does not count. */
    public function isConnected(User $user, #[SensitiveParameter] string $browser): bool
    {
        return $this->ofBrowser($browser)->where('user_id', $user->getKey())->whereNotNull('key_hash')->exists();
    }

    /** Remove every phone of this person, and every code that was not used yet. */
    public function turnOffAll(User $user): void
    {
        AlarmPhone::query()->where('user_id', $user->getKey())->delete();
    }

    /** Remove the phone of this browser, whoever connected it, and a code that was not used yet. */
    public function turnOffBrowser(#[SensitiveParameter] string $browser): void
    {
        $this->ofBrowser($browser)->delete();
    }

    /** Someone signed in on this browser: its phone stays only when it is theirs. */
    public function keepBrowserOnlyFor(User $user, #[SensitiveParameter] string $browser): void
    {
        $this->ofBrowser($browser)->where('user_id', '!=', $user->getKey())->delete();
    }

    /** @return array{id: int, starts_at: string, arrive_at: string, service: string, duty: string, place: string} */
    private function forTheApp(DutyAssignment $duty): array
    {
        $start = $duty->event->starts_at->copy()->timezone(config('app.timezone'));
        $branch = $duty->event->branch;

        return [
            'id' => $duty->id,
            'starts_at' => $start->toIso8601String(),
            'arrive_at' => $start->copy()->subMinutes((int) config('ministry.duty_arrive_minutes_before', 30))->toIso8601String(),
            'service' => (string) $duty->event->name,
            'duty' => (string) $duty->dutyRole?->name,
            'place' => filled($branch?->address) ? $branch->address : (string) $branch?->name,
        ];
    }

    /**
     * The member of a connected phone, for the app's other phone features (arrival alerts).
     *
     * @throws UnknownAlarmPhone
     */
    public function userOf(#[SensitiveParameter] string $key): User
    {
        $phone = $this->connected($key);
        $this->seen($phone);

        return $phone->user;
    }

    private function connected(#[SensitiveParameter] string $key): AlarmPhone
    {
        return AlarmPhone::query()->where('key_hash', $this->hash($key))->with('user')->first() ?? throw new UnknownAlarmPhone;
    }

    /** At most one write an hour, and without touching updated_at. */
    private function seen(AlarmPhone $phone): void
    {
        if ($phone->last_seen_at === null || $phone->last_seen_at->lte(now()->subHour())) {
            AlarmPhone::query()->toBase()->where('id', $phone->getKey())->update(['last_seen_at' => now()]);
        }
    }

    /** @return Builder<AlarmPhone> */
    private function ofBrowser(#[SensitiveParameter] string $browser): Builder
    {
        return AlarmPhone::query()->where('browser_hash', $this->hash($browser));
    }

    private function refused(): ValidationException
    {
        return ValidationException::withMessages(['code' => __('alarm.refused')]);
    }

    private function challengeOf(#[SensitiveParameter] string $verifier): string
    {
        return rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
    }

    private function hash(#[SensitiveParameter] string $secret): string
    {
        return hash('sha256', $secret);
    }
}
