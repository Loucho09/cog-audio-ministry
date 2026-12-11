<?php

use App\Enums\DutyStatus;
use App\Models\AlarmPhone;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\User;
use App\Services\DutyAlarm;
use App\Support\AlarmBrowser;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

/* Helpers for tests/Feature/DutyAlarm. The verifier is what only the app knows; the challenge is what it shows the site. */

function alarm(): DutyAlarm
{
    return app(DutyAlarm::class);
}

function alarmMember(array $with = [], ?Branch $branch = null): User
{
    return User::factory()->member($branch ?? Branch::factory()->create())->create($with);
}

function verifierOf(string $app = 'one'): string
{
    return str_pad($app, 43, '-verifier');
}

function challengeFor(string $app = 'one'): string
{
    return rtrim(strtr(base64_encode(hash('sha256', verifierOf($app), true)), '+/', '-_'), '=');
}

/** @return string the key of a phone connected through the service */
function connectPhone(User $user, string $browser = 'browser-one'): string
{
    return alarm()->pair(alarm()->startPairing($user, challengeFor(), $browser), verifierOf());
}

/** Says yes on the site's page and keeps the cookie for the next requests, like a browser. @return string the code in the link */
function sayYes(User $user, string $app = 'one'): string
{
    $response = test()->actingAs($user)->post(route('alarm.connect.store'), ['challenge' => challengeFor($app)])->assertOk();
    test()->withCredentials()->withCookie(AlarmBrowser::COOKIE, $response->getCookie(AlarmBrowser::COOKIE)->getValue());
    preg_match('/intent:\/\/connect\?code=([A-Za-z0-9]+)#Intent;scheme=cogaudio;package=online\.cogaudioministry\.app;end"/', $response->getContent(), $found);

    return $found[1];
}

/** Connects a phone the way the app does. @return string its key */
function connectOverHttp(User $user): string
{
    return test()->postJson('/app/pair', ['code' => sayYes($user), 'verifier' => verifierOf()])->assertOk()->json('key');
}

/** @return int status of the phone's next question */
function askDuties(string $key): int
{
    return test()->getJson('/app/duties', ['Authorization' => 'Bearer '.$key])->status();
}

function phonesCount(User $user): int
{
    return AlarmPhone::query()->where('user_id', $user->id)->count();
}

function alarmDuty(User $user, ?CarbonInterface $start = null, DutyStatus $status = DutyStatus::Accepted, array $event = [], string $role = 'Sound'): DutyAssignment
{
    $start ??= now()->addDays(2);
    $event = Event::factory()->create(array_merge(['branch_id' => $user->branch_id, 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(2)], $event));

    return DutyAssignment::factory()->create([
        'event_id' => $event->id,
        'branch_id' => $event->branch_id,
        'duty_role_id' => DutyRole::firstOrCreate(['branch_id' => $event->branch_id, 'name' => $role])->id,
        'user_id' => $user->id,
        'status' => $status,
    ]);
}

/** @return list<int> */
function dutyIds(string $key): array
{
    return array_column(alarm()->duties($key)['duties'], 'id');
}

/** Laravel skips the CSRF check in tests; this puts it back. */
function csrfOn(): void
{
    app()->bind(PreventRequestForgery::class, fn ($app) => new class($app, $app['encrypter']) extends PreventRequestForgery
    {
        protected function runningUnitTests()
        {
            return false;
        }
    });
}
