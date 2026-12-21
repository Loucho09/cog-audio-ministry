<?php

use App\Filament\Pages\AppVersions;
use App\Models\AppVersion;
use App\Models\Branch;
use App\Models\User;
use App\Support\AndroidApp;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

require_once __DIR__.'/../../Support/duty-alarm.php';

function androidRules(array $with = []): AppVersion
{
    return AppVersion::query()->create([
        'platform' => 'android', 'latest_version' => 5, 'latest_version_name' => '0.5', 'minimum_version' => 4,
        'download_url' => 'https://example.org/cog-audio-5.apk', 'message' => 'Arrival alerts are here.', 'force_update' => false, ...$with,
    ]);
}

function versionCheck(string $platform, int|string $version): TestResponse
{
    return test()->get('/api/app/version-check?platform='.$platform.'&version='.$version);
}

test('below the minimum must update, below the latest may, otherwise nothing', function () {
    androidRules();

    versionCheck('android', 3)->assertOk()->assertExactJson([
        'status' => 'force', 'latest_version' => 5, 'latest_version_name' => '0.5', 'minimum_version' => 4,
        'message' => 'Arrival alerts are here.', 'download_url' => 'https://example.org/cog-audio-5.apk',
    ]);
    versionCheck('android', 4)->assertJsonPath('status', 'optional');
    versionCheck('android', 5)->assertJsonPath('status', 'up_to_date');
    versionCheck('android', 9)->assertJsonPath('status', 'up_to_date');
});

test('requiring the latest version makes every older phone update', function () {
    androidRules(['force_update' => true]);

    versionCheck('android', 4)->assertJsonPath('status', 'force')->assertJsonPath('minimum_version', 5);
    // The app builds that ask /app/version get the version they must have.
    $this->get('/app/version')->assertJsonPath('version', 5);
});

test('nothing to download asks no one to update', function () {
    androidRules(['latest_version' => 0, 'minimum_version' => 0, 'download_url' => null]);

    versionCheck('android', 1)->assertJsonPath('status', 'up_to_date')->assertJsonPath('download_url', null);
});

test('without saved rules the environment counts: Android must update, iPhone may', function () {
    config(['ministry.android.download_url' => 'https://example.org/a.apk', 'ministry.android.version' => 4, 'ministry.android.version_name' => '0.4']);
    config(['ministry.iphone.manifest_url' => 'https://example.org/app.plist', 'ministry.iphone.version' => 3]);

    versionCheck('android', 3)->assertJsonPath('status', 'force');
    versionCheck('ios', 2)->assertJsonPath('status', 'optional')
        ->assertJsonPath('download_url', 'itms-services://?action=download-manifest&url='.rawurlencode('https://example.org/app.plist'));
});

test('the saved rules also drive the download button and the old newer-version notice', function () {
    config(['ministry.android.download_url' => 'https://example.org/old.apk', 'ministry.android.version' => 3]);
    androidRules();

    expect(AndroidApp::downloadUrl())->toBe('https://example.org/cog-audio-5.apk')
        ->and(AndroidApp::latestVersion())->toBe(5);
});

test('a bad question gets a plain 422', function (string $query) {
    $this->get('/api/app/version-check'.$query)->assertStatus(422)->assertJsonStructure(['message']);
})->with(['nothing' => [''], 'unknown app' => ['?platform=windows&version=1'], 'not a number' => ['?platform=android&version=0.5'], 'negative' => ['?platform=android&version=-1']]);

test('the check needs no sign-in and is never stored', function () {
    $answer = versionCheck('ios', 1)->assertOk();

    expect($answer->headers->getCookies())->toBe([])->and($answer->headers->get('Cache-Control'))->toContain('no-store');
});

test('only the super admin opens App versions, and a bad minimum or link is refused', function () {
    // A member has no admin panel at all.
    $this->actingAs(User::factory()->create())->get(AppVersions::getUrl())->assertRedirect();

    $this->actingAs(User::factory()->superAdmin()->create());
    $this->get(AppVersions::getUrl())->assertOk()->assertSee('App versions');

    Livewire::test(AppVersions::class)
        ->fillForm(['android' => ['latest_version' => 5, 'minimum_version' => 6, 'download_url' => 'http://example.org/a.apk']])
        ->call('save')
        ->assertHasFormErrors(['android.minimum_version', 'android.download_url']);
    expect(AppVersion::query()->count())->toBe(0);

    Livewire::test(AppVersions::class)
        ->fillForm([
            'android' => ['latest_version' => 5, 'latest_version_name' => '0.5', 'minimum_version' => 4, 'download_url' => 'https://example.org/a.apk', 'message' => 'New!', 'force_update' => false],
            'ios' => ['latest_version' => 0, 'minimum_version' => 0, 'download_url' => null, 'force_update' => false],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(AppVersion::for('android'))->minimum_version->toBe(4)->message->toBe('New!')
        ->and(AppVersion::for('ios'))->latest_version->toBe(0);
    versionCheck('android', 4)->assertJsonPath('status', 'optional');
});

test('a branch admin does not see App versions', function () {
    $this->actingAs(User::factory()->branchAdmin(Branch::factory()->create())->create())->get(AppVersions::getUrl())->assertForbidden();
});

test('the update prompt is on member pages and does nothing outside the apps', function () {
    $this->actingAs(alarmMember())->get(route('settings.edit'))->assertOk()
        ->assertSee('data-update-check', false)
        ->assertSee("searchParams.get('cog_app_version')", false)
        ->assertSee('android-app:\/\/online.cogaudioministry.app', false)
        ->assertSee("sessionStorage.setItem('cog-app-version', '3')", false);
});

test('the app version survives the redirect from the app start page', function () {
    $member = alarmMember();

    $target = $this->actingAs($member)->get('/login?cog_app_version=4')->assertRedirect()->headers->get('Location');
    expect($target)->toContain('cog_app_version=4')
        ->and(parse_url($target, PHP_URL_HOST))->toBe(parse_url(config('app.url'), PHP_URL_HOST));

    expect($this->actingAs($member)->get('/login')->headers->get('Location'))->not->toContain('cog_app_version')
        ->and($this->actingAs($member)->get('/login?cog_app_version=4x')->headers->get('Location'))->not->toContain('cog_app_version');
});

test('the app version is never added to a redirect to another site', function () {
    Route::middleware('web')->get('/_test/away', fn () => redirect()->away('https://example.com/page'));

    expect($this->get('/_test/away?cog_app_version=4')->headers->get('Location'))->toBe('https://example.com/page');
});
