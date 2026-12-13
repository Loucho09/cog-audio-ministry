<?php

use App\Models\Branch;
use App\Models\User;
use App\Models\UserDevice;
use App\Services\SignedInDevices;
use App\Support\DeviceLabel;
use App\Support\SignInAs;
use Illuminate\Support\Str;

const PHONE_UA = 'Mozilla/5.0 (Linux; Android 14; Pixel 8) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Mobile Safari/537.36';
const MAC_UA = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_5) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Safari/605.1.15';

beforeEach(fn () => config(['ministry.device_list' => true]));

function deviceRow(User $user, array $attributes = []): UserDevice
{
    return $user->devices()->create($attributes + [
        'key' => Str::random(40),
        'browser' => 'Safari',
        'platform' => 'Mac',
        'kind' => 'computer',
        'last_active_at' => now()->subHour(),
    ]);
}

test('a visit records this device with its browser, system and country, and sets the device cookie', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->withHeaders(['User-Agent' => PHONE_UA, 'CF-IPCountry' => 'PH'])
        ->get('/dashboard')
        ->assertOk()
        ->assertCookie(SignedInDevices::COOKIE);

    $device = $user->devices()->sole();
    expect($device->only(['browser', 'platform', 'kind', 'country']))
        ->toBe(['browser' => 'Chrome', 'platform' => 'Android', 'kind' => 'phone', 'country' => 'PH'])
        ->and($device->label())->toBe('Chrome on Android')
        ->and($device->countryName())->toBe('Philippines');
});

test('the same browser keeps one row', function () {
    $user = User::factory()->create();
    $key = $this->actingAs($user)->get('/dashboard')->getCookie(SignedInDevices::COOKIE)->getValue();

    $this->withCookie(SignedInDevices::COOKIE, $key)->withSession([])->get('/dashboard')->assertOk();
    $this->travel(10)->minutes();
    $this->withCookie(SignedInDevices::COOKIE, $key)->get('/dashboard')->assertOk();

    expect($user->devices()->count())->toBe(1);
});

test('profile lists the devices with this one marked', function () {
    $user = User::factory()->create();
    $mac = deviceRow($user);
    $key = $this->actingAs($user)->withHeaders(['User-Agent' => PHONE_UA])->get('/dashboard')->getCookie(SignedInDevices::COOKIE)->getValue();

    $this->withCookie(SignedInDevices::COOKIE, $key)->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('data-profile-devices', false)
        ->assertSee("Where you're signed in")
        ->assertSee('Chrome on Android')
        ->assertSee('This device')
        ->assertSee('Safari on Mac')
        ->assertSee(route('profile.devices.destroy', $mac), false)
        ->assertSee('Sign out all other devices');
});

test('signing out a device signs it out on its next visit', function () {
    $user = User::factory()->create();
    $other = deviceRow($user);

    $this->actingAs($user)->delete(route('profile.devices.destroy', $other))
        ->assertRedirect(route('profile.edit').'#devices')
        ->assertSessionHas('status', 'device-signed-out');

    expect($other->refresh()->revoked_at)->not->toBeNull();

    // That device comes back with its cookie.
    $this->flushSession();
    $this->actingAs($user)->withCookie(SignedInDevices::COOKIE, $other->key)->get('/dashboard')
        ->assertRedirect(route('login'))
        ->assertSessionHas('status', 'You were signed out on this device. Please sign in again.');

    $this->assertGuest();
    expect(UserDevice::find($other->id))->toBeNull();
});

test('log out takes this browser off the list', function () {
    $user = User::factory()->create();
    $key = $this->actingAs($user)->get('/dashboard')->getCookie(SignedInDevices::COOKIE)->getValue();

    $this->withCookie(SignedInDevices::COOKIE, $key)->post('/logout');

    expect($user->devices()->count())->toBe(0);
});

test('a device of another member cannot be signed out', function () {
    $user = User::factory()->create();
    $theirs = deviceRow(User::factory()->create());

    $this->actingAs($user)->delete(route('profile.devices.destroy', $theirs))->assertNotFound();

    expect($theirs->refresh()->revoked_at)->toBeNull();
});

test('this device is not signed out from the list', function () {
    $user = User::factory()->create();
    $key = $this->actingAs($user)->get('/dashboard')->getCookie(SignedInDevices::COOKIE)->getValue();
    $here = $user->devices()->sole();

    $this->withCookie(SignedInDevices::COOKIE, $key)->delete(route('profile.devices.destroy', $here))->assertNotFound();
});

test('sign out all other devices covers listed ones and ones not seen yet, and keeps this one', function () {
    $user = User::factory()->create(['remember_token' => 'old-token']);
    $other = deviceRow($user);
    $key = $this->actingAs($user)->get('/dashboard')->getCookie(SignedInDevices::COOKIE)->getValue();

    $this->withCookie(SignedInDevices::COOKIE, $key)->post(route('profile.devices.others'))
        ->assertRedirect(route('profile.edit').'#devices')
        ->assertSessionHas('status', 'devices-signed-out');

    $user->refresh();
    expect($other->refresh()->revoked_at)->not->toBeNull()
        ->and($user->devices()->where('key', $key)->sole()->revoked_at)->toBeNull()
        ->and($user->remember_token)->not->toBe('old-token')
        ->and($user->devices_signed_out_at)->not->toBeNull();

    // This device carries on.
    $this->withCookie(SignedInDevices::COOKIE, $key)->get('/dashboard')->assertOk();

    // A device signed in before, with no row yet, is signed out.
    $this->flushSession();
    $this->defaultCookies = [];
    $this->travel(1)->minutes();
    $this->actingAs($user)->withSession([SignedInDevices::LOGIN_AT => now()->subDay()->getTimestamp()])
        ->get('/dashboard')->assertRedirect(route('login'));
});

test('a fresh sign-in after sign out all other devices works', function () {
    $user = User::factory()->create(['devices_signed_out_at' => now()->subMinute()]);

    $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    $this->assertAuthenticatedAs($user);

    $this->get('/dashboard')->assertOk();
    expect($user->devices()->count())->toBe(1);
});

test('nothing is tracked while a super admin is signed in as a branch admin', function () {
    $super = User::factory()->superAdmin()->create();
    $user = User::factory()->branchAdmin(Branch::factory()->create())->create();

    $this->actingAs($user)->withSession([SignInAs::SESSION_KEY => $super->id])->get('/dashboard');

    expect($user->devices()->count())->toBe(0);
});

test('the admin panel signs out a device that was signed out', function () {
    $admin = User::factory()->branchAdmin(Branch::factory()->create())->create();
    $device = deviceRow($admin, ['revoked_at' => now()]);

    $this->actingAs($admin)->withCookie(SignedInDevices::COOKIE, $device->key)
        ->get(route('filament.admin.pages.overview'))
        ->assertRedirect(route('login'));
});

test('when the device list is off nothing changes', function () {
    config(['ministry.device_list' => false]);
    $user = User::factory()->create();

    $this->actingAs($user)->get('/dashboard')->assertOk()->assertCookieMissing(SignedInDevices::COOKIE);
    $this->get(route('profile.edit'))->assertOk()->assertDontSee('data-profile-devices', false);

    expect(UserDevice::count())->toBe(0);
});

test('user agents read into plain words', function (string $agent, string $label, string $kind) {
    $parsed = DeviceLabel::parse($agent);

    expect(DeviceLabel::text($parsed['browser'], $parsed['platform']))->toBe($label)
        ->and($parsed['kind'])->toBe($kind);
})->with([
    [PHONE_UA, 'Chrome on Android', 'phone'],
    [MAC_UA, 'Safari on Mac', 'computer'],
    ['Mozilla/5.0 (iPhone; CPU iPhone OS 18_0 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.0 Mobile/15E148 Safari/604.1', 'Safari on iPhone', 'phone'],
    ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0 Safari/537.36 Edg/131.0', 'Edge on Windows', 'computer'],
    ['Mozilla/5.0 (Windows NT 10.0; rv:133.0) Gecko/20100101 Firefox/133.0', 'Firefox on Windows', 'computer'],
    ['curl/8.0', 'A device', 'computer'],
]);
