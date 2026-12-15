<?php

use App\Models\Branch;
use App\Models\User;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->member = User::factory()->member(Branch::factory()->create())->create();
});

test('guests are sent to log in', function () {
    $this->get('/settings/app')->assertRedirect(route('login'));
});

test('settings links to the app page', function () {
    $this->actingAs($this->member)->get(route('settings.edit'))
        ->assertOk()
        ->assertSee('data-settings-app-card', false)
        ->assertSee(route('settings.app'));
});

test('the app page shows the newest android download and its version', function () {
    config([
        'ministry.android.download_url' => 'https://files.example.com/cog-audio-0.4.apk',
        'ministry.android.version' => 4,
        'ministry.android.version_name' => '0.4',
    ]);

    $this->actingAs($this->member)->get(route('settings.app'))
        ->assertOk()
        ->assertSee('https://files.example.com/cog-audio-0.4.apk', false)
        ->assertSee('Newest version: 0.4')
        ->assertSee('Download the newest app')
        ->assertSee(route('settings.edit'));
});

test('a new version in the config shows at once', function () {
    config(['ministry.android.download_url' => 'https://files.example.com/cog-audio-0.4.apk', 'ministry.android.version_name' => '0.4']);
    $this->actingAs($this->member)->get(route('settings.app'))->assertSee('Newest version: 0.4');

    config(['ministry.android.download_url' => 'https://files.example.com/cog-audio-0.5.apk', 'ministry.android.version_name' => '0.5']);
    $this->actingAs($this->member)->get(route('settings.app'))
        ->assertSee('https://files.example.com/cog-audio-0.5.apk', false)
        ->assertSee('Newest version: 0.5')
        ->assertDontSee('cog-audio-0.4.apk', false);
});

test('without a download the page says it is not ready and shows no version', function () {
    config(['ministry.android.download_url' => null, 'ministry.android.version_name' => '0.4', 'ministry.iphone.manifest_url' => null]);

    $this->actingAs($this->member)->get(route('settings.app'))
        ->assertOk()
        ->assertSee('not ready to download yet')
        ->assertDontSee('data-app-version', false)
        ->assertDontSee('data-android-download', false)
        ->assertSee('Add to Home Screen');
});

test('an odd version name is left out', function () {
    config(['ministry.android.download_url' => 'https://files.example.com/a.apk', 'ministry.android.version_name' => '<b>0.4</b>']);

    $this->actingAs($this->member)->get(route('settings.app'))->assertDontSee('data-app-version', false);
});

test('the iphone install button shows when a manifest is set', function () {
    config(['ministry.iphone.manifest_url' => 'https://files.example.com/cog.plist']);

    $this->actingAs($this->member)->get(route('settings.app'))
        ->assertOk()
        ->assertSee('data-iphone-install', false)
        ->assertSee('Install the newest app');
});

test('the page reads in tagalog', function () {
    $this->member->forceFill(['locale' => 'tl'])->save();

    $this->actingAs($this->member)->get(route('settings.app'))->assertOk()->assertSee('Ang COG Audio app');
});
