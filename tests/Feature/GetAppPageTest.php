<?php

use App\Models\Branch;
use App\Models\User;
use App\Support\IphoneApp;
use Illuminate\Http\Request;

/* The public "Get the COG Audio app" page (/app) and App\Support\IphoneApp (brain/Features/iphone-app.md). */

const IOS_MANIFEST = 'https://files.example.org/cog-audio/manifest.plist';
const ANDROID_APK = 'https://files.example.org/cog-audio-3.apk';

test('the iPhone install link takes only an https .plist manifest', function (?string $manifest, ?string $link) {
    config(['ministry.iphone.manifest_url' => $manifest]);

    expect(IphoneApp::installUrl())->toBe($link);
})->with([
    'not set' => [null, null],
    'empty' => ['', null],
    'http' => ['http://files.example.org/manifest.plist', null],
    'an ipa' => ['https://files.example.org/cog-audio.ipa', null],
    'plist only in the query' => ['https://files.example.org/app?file=manifest.plist', null],
    'script' => ['javascript:alert(1)//.plist', null],
    'not an address' => ['https://.plist', null],
    'good' => [IOS_MANIFEST, 'itms-services://?action=download-manifest&url='.rawurlencode(IOS_MANIFEST)],
    'capitals and spaces' => [' https://files.example.org/Manifest.PLIST ', 'itms-services://?action=download-manifest&url='.rawurlencode('https://files.example.org/Manifest.PLIST')],
]);

test('the iPhone app is known by its user agent, and its links use cogaudio://', function () {
    $app = Request::create('/', server: ['HTTP_USER_AGENT' => 'Mozilla/5.0 (iPhone) Mobile/15E148 COGAudioApp-iOS/1']);
    $safari = Request::create('/', server: ['HTTP_USER_AGENT' => 'Mozilla/5.0 (iPhone) Version/18.0 Mobile/15E148 Safari/604.1']);

    expect(IphoneApp::isApp($app))->toBeTrue()
        ->and(IphoneApp::isApp($safari))->toBeFalse()
        ->and(IphoneApp::isApp(Request::create('/')))->toBeFalse()
        ->and(IphoneApp::connectUrl('ab c/d'))->toBe('cogaudio://connect?code=ab%20c%2Fd')
        ->and(IphoneApp::alarmUrl())->toBe('cogaudio://alarm');
});

test('the iPhone version is 0 without a manifest', function () {
    config(['ministry.iphone.manifest_url' => null, 'ministry.iphone.version' => '5']);
    expect(IphoneApp::latestVersion())->toBe(0);

    config(['ministry.iphone.manifest_url' => IOS_MANIFEST]);
    expect(IphoneApp::latestVersion())->toBe(5);
});

test('guests can open the page, with its title and description', function () {
    $this->get(route('app.get'))->assertOk()
        ->assertSee('<title>Get the COG Audio app | '.config('ministry.name').'</title>', false)
        ->assertSee('<meta name="description"', false)
        ->assertDontSee('<meta name="robots" content="noindex">', false)
        ->assertSee('data-app-shell-detect', false)
        ->assertSee(route('app.get'))
        ->assertSee('href="'.route('login').'"', false);
});

test('Android gets the download button when the file is set, and "coming soon" when not', function () {
    config(['ministry.android.download_url' => ANDROID_APK]);
    $this->get(route('app.get'))->assertSee('href="'.ANDROID_APK.'"', false)->assertSee('Download the app')->assertDontSee('coming soon');

    config(['ministry.android.download_url' => null]);
    $this->get(route('app.get'))->assertSee('The Android app is coming soon.')->assertDontSee('data-android-download', false);
});

test('iPhone gets the install button only when the manifest is set, and the home screen steps otherwise', function () {
    config(['ministry.iphone.manifest_url' => IOS_MANIFEST]);
    $this->get(route('app.get'))
        ->assertSee('href="'.e('itms-services://?action=download-manifest&url='.rawurlencode(IOS_MANIFEST)).'"', false)
        ->assertSee('Install the app')->assertSee('Ask your branch admin to register your iPhone first.')
        ->assertDontSee('Add to Home Screen');

    config(['ministry.iphone.manifest_url' => null]);
    $this->get(route('app.get'))
        ->assertDontSee('itms-services:', false)->assertDontSee('data-iphone-install', false)
        ->assertSee('Add to Home Screen')->assertSee('no loud duty alarm');
});

test('the page has no admin content, for anyone', function (?string $role) {
    $branch = Branch::factory()->create(['is_main' => true]);
    if ($role !== null) {
        $user = match ($role) {
            'member' => User::factory()->member($branch)->create(),
            'branch-admin' => User::factory()->branchAdmin($branch)->create(),
            'super-admin' => User::factory()->superAdmin()->create(),
        };
        $this->actingAs($user->forceFill(['recovery_email' => 'backup@example.org', 'recovery_email_verified_at' => now(), 'recovery_email_skipped_at' => now()]));
        $user->save();
    }

    $this->get(route('app.get'))->assertOk()->assertDontSee('href="'.url('/admin'), false)->assertDontSee('/roster', false);
})->with(['guest' => null, 'member' => 'member', 'branch-admin' => 'branch-admin', 'super-admin' => 'super-admin']);

test('inside an app the page only says you already have it', function () {
    $this->get(route('app.get'))->assertSee('You already have the app.')->assertSee('class="imm-app-parts" data-get-app data-app-hide', false);
});

test('the page is in the sitemap', function () {
    expect($this->get('/sitemap.xml')->getContent())->toContain('<loc>'.route('app.get').'</loc>');
});

test('the page is throttled', function () {
    for ($i = 0; $i < 60; $i++) {
        $this->get(route('app.get'))->assertOk();
    }
    $this->get(route('app.get'))->assertTooManyRequests();
});
