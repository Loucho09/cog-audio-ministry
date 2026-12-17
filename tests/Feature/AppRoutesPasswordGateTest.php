<?php

use App\Services\AccountSecurity;
use App\Services\DutyAlarm;

require_once __DIR__.'/../Support/duty-alarm.php';

// Why /app/* may skip the "secure your account" gate: brain/Decisions/app-routes-skip-password-gate.md.

test('a member with a step due cannot get a pairing code', function (array $with) {
    $user = alarmMember($with);
    expect(app(AccountSecurity::class)->nextStep($user))->not->toBeNull();

    $this->actingAs($user)->get(route('alarm.connect', ['challenge' => challengeFor()]))->assertRedirect(route('security.setup'));
    $this->post(route('alarm.connect.store'), ['challenge' => challengeFor()])->assertRedirect(route('security.setup'));

    expect(phonesCount($user))->toBe(0);
})->with([
    'temporary password' => [['must_change_password' => true]],
    'no recovery email' => [['recovery_email' => null, 'recovery_email_verified_at' => null, 'recovery_email_skipped_at' => null]],
]);

test('a temporary password from an admin unpairs the phone, so /app stops answering for it', function () {
    $user = alarmMember();
    alarmDuty($user);
    $key = connectPhone($user);
    expect(askDuties($key))->toBe(200);

    // What the admin "Set temporary password" action saves (UserResource::temporaryPasswordAction).
    $user->forceFill(['password' => 'Temporary-pass-9', 'must_change_password' => true])->save();

    expect(phonesCount($user))->toBe(0)
        ->and(askDuties($key))->toBe(401);
    $this->getJson('/app/arrival-areas', ['Authorization' => 'Bearer '.$key])->assertUnauthorized();
    $this->postJson('/app/arrivals', ['church' => 1], ['Authorization' => 'Bearer '.$key])->assertUnauthorized();
});

test('a paired phone keeps its duty alarm when the only due step is a missing recovery email', function () {
    $user = alarmMember();
    $duty = alarmDuty($user);
    $key = connectPhone($user);

    $user->forceFill(['recovery_email' => null, 'recovery_email_verified_at' => null, 'recovery_email_skipped_at' => null])->save();
    expect(app(AccountSecurity::class)->nextStep($user->fresh()))->toBe(AccountSecurity::STEP_RECOVERY);

    $this->getJson('/app/duties', ['Authorization' => 'Bearer '.$key])->assertOk()->assertJsonPath('duties.0.id', $duty->id);
    expect(app(DutyAlarm::class)->userOf($key)->is($user))->toBeTrue();
});
