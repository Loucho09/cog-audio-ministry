<?php

use App\Models\Branch;
use App\Models\User;
use Symfony\Component\Process\Process;

require_once __DIR__.'/../../Support/duty-alarm.php';

/* The "Duty alarm" card in settings (components/duty-alarm.blade.php). The browser shows it on Android phones only. */

const APK = 'https://files.example.org/cog-audio-3.apk';
const CARD = 'id="duty-alarm"';
const HIDDEN = 'data-android-only hidden';

function settledMember(array $with = []): User
{
    return tap(alarmMember($with))->forceFill(['recovery_email_skipped_at' => now()]);
}

function settledAdmin(string $role): User
{
    $user = $role === 'super-admin' ? User::factory()->superAdmin()->create() : User::factory()->branchAdmin(Branch::factory()->create())->create();

    return tap($user->forceFill(['recovery_email' => 'backup@example.org', 'recovery_email_verified_at' => now()]))->save();
}

beforeEach(fn () => config(['ministry.android.download_url' => APK, 'ministry.android.version' => '3']));

test('without a good download address nobody sees the card', function (?string $url) {
    config(['ministry.android.download_url' => $url]);

    $this->actingAs(settledMember())->get(route('settings.edit'))->assertOk()->assertDontSee(CARD, false)->assertDontSee('intent:', false);
})->with(['not set' => null, 'empty' => '', 'http' => 'http://files.example.org/app.apk', 'script' => 'javascript:alert(1)', 'not an address' => 'https://', 'a path' => '/app.apk']);

test('a member gets the install steps, hidden until the browser says this is an Android phone', function () {
    $this->actingAs(settledMember())->get(route('settings.edit'))->assertOk()
        ->assertSee(CARD, false)->assertSee(HIDDEN, false)
        ->assertSee('href="'.APK.'"', false)->assertSee('Download the app')->assertSee('I already have the app')
        ->assertSee('intent://alarm#Intent;scheme=cogaudio;package=online.cogaudioministry.app;S.browser_fallback_url='.rawurlencode(route('settings.edit').'?app=missing#duty-alarm').';end', false)
        ->assertDontSee('On for this phone')->assertDontSee('data-app-missing', false);
});

test('admins have no duties, so they get no install steps', function (string $role) {
    $this->actingAs(settledAdmin($role))->get(route('settings.edit'))->assertOk()->assertDontSee(CARD, false);
})->with(['branch-admin', 'super-admin']);

test('a guest has to sign in', function () {
    $this->get(route('settings.edit'))->assertRedirect(route('login'));
});

test('a connected phone sees that the alarm is on, and can download a newer app', function () {
    $user = settledMember();
    connectOverHttp($user);

    $this->actingAs($user)->get(route('settings.edit'))->assertOk()
        ->assertSee(CARD, false)->assertDontSee(HIDDEN, false)
        ->assertSee('On for this phone')->assertSee('Open the alarm')->assertSee('intent://alarm#Intent;', false)
        ->assertSee('Download the newest app')->assertSee('href="'.APK.'"', false)
        ->assertDontSee('I already have the app');
});

test('a connected phone keeps its card without a download address, with nothing to download', function () {
    config(['ministry.android.download_url' => null]);
    $user = settledMember();
    connectOverHttp($user);

    $this->actingAs($user)->get(route('settings.edit'))->assertSee('On for this phone')->assertDontSee('newest app');
});

test('an admin who connected a phone can get the newer app too', function () {
    $admin = settledAdmin('branch-admin');
    connectOverHttp($admin);

    $this->actingAs($admin)->get(route('settings.edit'))->assertSee('On for this phone')->assertSee('href="'.APK.'"', false);
});

test('a code that was not used yet, another browser and another person are not "on"', function () {
    $user = settledMember();
    connectPhone($user, 'another-phone');
    sayYes($user);
    $this->actingAs($user)->get(route('settings.edit'))->assertSee(HIDDEN, false)->assertDontSee('On for this phone');

    connectOverHttp($user);
    $this->actingAs(settledMember())->get(route('settings.edit'))->assertSee(HIDDEN, false)->assertDontSee('On for this phone');
});

test('when the browser found no app to open, the card says so', function () {
    $user = settledMember();
    $page = route('settings.edit', ['app' => 'missing']);
    $this->actingAs($user)->get($page)->assertSee('The app is not on this phone. Follow the steps here first.')->assertSee(HIDDEN, false);

    connectOverHttp($user);
    $this->actingAs($user)->get($page)->assertSee('The app is not on this phone any more, so the alarm cannot ring here.')
        ->assertDontSee('On for this phone')->assertSee('Open the alarm');
});

test('the card speaks the member\'s language', function () {
    $user = settledMember();
    $user->forceFill(['locale' => 'tl'])->save();

    $this->actingAs($user)->get(route('settings.edit'))->assertSee('I-download ang app')->assertSee('Nasa akin na ang app');
    connectOverHttp($user);
    $this->actingAs($user)->get(route('settings.edit'))->assertSee('Naka-on sa phone na ito');
});

test('the card does not depend on phone messages', function () {
    config(['webpush.vapid.private_key' => null]);

    $this->actingAs(settledMember())->get(route('settings.edit'))->assertSee(CARD, false)->assertDontSee('data-phone-push', false);
});

const IPHONE_APP = 'Mozilla/5.0 (iPhone; CPU iPhone OS 26_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Mobile/15E148 COGAudioApp-iOS/1';
const IPHONE_MANIFEST = 'https://files.example.org/cog-audio/manifest.plist';

test('in iPhone Safari a member gets the iPhone install steps, hidden until the browser says this is an iPhone', function () {
    config(['ministry.iphone.manifest_url' => IPHONE_MANIFEST]);

    $this->actingAs(settledMember())->get(route('settings.edit'))->assertOk()
        ->assertSee('id="duty-alarm-iphone"', false)->assertSee('data-iphone-only hidden', false)
        ->assertSee('href="'.e('itms-services://?action=download-manifest&url='.rawurlencode(IPHONE_MANIFEST)).'"', false)
        ->assertSee('Ask your branch admin to register your iPhone first.')
        // Android stays as it was.
        ->assertSee(CARD, false)->assertSee(HIDDEN, false);
});

test('without a manifest there are no iPhone install steps', function () {
    config(['ministry.iphone.manifest_url' => null]);

    $this->actingAs(settledMember())->get(route('settings.edit'))->assertDontSee('duty-alarm-iphone', false)->assertDontSee('itms-services:', false);
});

test('the iPhone install steps show without an Android file too', function () {
    config(['ministry.android.download_url' => null, 'ministry.iphone.manifest_url' => IPHONE_MANIFEST]);

    $this->actingAs(settledMember())->get(route('settings.edit'))->assertSee('duty-alarm-iphone', false)->assertDontSee(CARD, false);
});

test('admins never get the iPhone install steps', function (string $role) {
    config(['ministry.iphone.manifest_url' => IPHONE_MANIFEST]);

    $this->actingAs(settledAdmin($role))->get(route('settings.edit'))->assertOk()->assertDontSee('duty-alarm-iphone', false)->assertDontSee('itms-services:', false);
})->with(['branch-admin', 'super-admin']);

test('inside the iPhone app the card opens the app\'s alarm, never the Android steps', function (string $who) {
    config(['ministry.iphone.manifest_url' => IPHONE_MANIFEST]);
    $user = $who === 'member' ? settledMember() : settledAdmin($who);

    $this->actingAs($user)->withHeader('User-Agent', IPHONE_APP)->get(route('settings.edit'))->assertOk()
        ->assertSee(CARD, false)->assertSee('data-iphone-app', false)->assertDontSee(HIDDEN, false)
        ->assertSee('href="cogaudio://alarm"', false)->assertSee('Open the alarm')
        ->assertDontSee('intent:', false)->assertDontSee('href="'.APK.'"', false)
        ->assertDontSee('I already have the app')->assertDontSee('duty-alarm-iphone', false);
})->with(['member', 'branch-admin', 'super-admin']);

test('inside the iPhone app a member can get the newest iPhone app when there is one', function () {
    config(['ministry.iphone.manifest_url' => IPHONE_MANIFEST]);
    $this->actingAs(settledMember())->withHeader('User-Agent', IPHONE_APP)->get(route('settings.edit'))
        ->assertSee('Download the newest app')->assertSee('itms-services:', false);

    config(['ministry.iphone.manifest_url' => null]);
    $this->actingAs(settledMember())->withHeader('User-Agent', IPHONE_APP)->get(route('settings.edit'))
        ->assertSee('Open the alarm')->assertDontSee('Download the newest app');
});

test('the browser code only counts Android as Android', function () {
    $node = new Process(['node', '--test', base_path('tests/js/android-app.test.mjs')]);
    $node->run();
    if ($node->getExitCode() === 127 || str_contains($node->getErrorOutput(), 'not recognized')) {
        $this->markTestSkipped('Node is not installed.');
    }

    expect($node->isSuccessful())->toBeTrue($node->getOutput().$node->getErrorOutput());
});
