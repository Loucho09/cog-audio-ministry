<?php

use App\Models\User;
use App\Services\AccountSettings;

function acctSettings(): AccountSettings
{
    return app(AccountSettings::class);
}

test('a new account reads as english, device theme and every email on', function () {
    $user = User::factory()->create()->fresh();

    expect(acctSettings()->for($user))->toBe([
        'locale' => 'en',
        'theme' => 'system',
        'emails' => ['duty' => true, 'swaps' => true, 'reminders' => true, 'announcements' => true],
    ]);
});

test('update saves only the keys given', function () {
    $user = User::factory()->create();

    $result = acctSettings()->update($user, ['locale' => 'tl']);

    expect($result['locale'])->toBe('tl')
        ->and($result['theme'])->toBe('system')
        ->and($user->fresh()->locale)->toBe('tl');

    acctSettings()->update($user, ['theme' => 'dark', 'emails' => ['reminders' => false]]);

    expect(acctSettings()->for($user->fresh()))->toBe([
        'locale' => 'tl',
        'theme' => 'dark',
        'emails' => ['duty' => true, 'swaps' => true, 'reminders' => false, 'announcements' => true],
    ]);
});

test('turning one email type back on keeps the others as they were', function () {
    $user = User::factory()->create();
    acctSettings()->update($user, ['emails' => ['duty' => false, 'swaps' => false]]);

    acctSettings()->update($user, ['emails' => ['duty' => true]]);

    expect(acctSettings()->for($user->fresh())['emails'])
        ->toBe(['duty' => true, 'swaps' => false, 'reminders' => true, 'announcements' => true]);
});

test('unknown keys like role or branch are ignored', function () {
    $user = User::factory()->create(['branch_id' => null]);

    acctSettings()->update($user, ['theme' => 'light', 'branch_id' => 99, 'role' => 'super-admin', 'is_admin' => true]);

    $user->refresh();
    expect($user->theme)->toBe('light')
        ->and($user->branch_id)->toBeNull()
        ->and($user->getRoleNames())->toBeEmpty();
});

test('bad values throw', function (array $input) {
    acctSettings()->update(User::factory()->create(), $input);
})->with([
    'locale' => [['locale' => 'fr']],
    'theme' => [['theme' => 'neon']],
    'email type' => [['emails' => ['marketing' => false]]],
])->throws(InvalidArgumentException::class);

test('settings columns are not mass assignable', function () {
    $user = User::factory()->create();

    $user->fill(['locale' => 'tl', 'theme' => 'dark', 'notification_prefs' => ['duty' => false]])->save();

    $user->refresh();
    expect($user->locale)->toBe('en')
        ->and($user->theme)->toBe('system')
        ->and($user->notification_prefs)->toBeNull();
});

test('wantsEmail follows the type and the profile master switch', function () {
    $user = User::factory()->create(['email_notifications' => true]);
    acctSettings()->update($user, ['emails' => ['swaps' => false]]);
    $user->refresh();

    expect(acctSettings()->wantsEmail($user, 'duty'))->toBeTrue()
        ->and(acctSettings()->wantsEmail($user, 'swaps'))->toBeFalse();

    $user->forceFill(['email_notifications' => false])->save();

    expect(acctSettings()->wantsEmail($user->fresh(), 'duty'))->toBeFalse();
});

test('wantsEmail is true for a non-account notifiable and throws on an unknown type', function () {
    expect(acctSettings()->wantsEmail(new stdClass, 'duty'))->toBeTrue();

    acctSettings()->wantsEmail(User::factory()->create(), 'password');
})->throws(InvalidArgumentException::class);
