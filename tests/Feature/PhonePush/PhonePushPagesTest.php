<?php

use App\Models\Branch;
use App\Models\User;
use App\Support\ThisPhone;
use Illuminate\Support\Arr;
use Symfony\Component\Process\Process;

require_once __DIR__.'/../../Support/phone-push.php';

beforeEach(fn () => pushReady());

function readyMember(): User
{
    return pushMember(['recovery_email_skipped_at' => now()]);
}

function readySuperAdmin(): User
{
    return tap(User::factory()->superAdmin()->create())->forceFill(['recovery_email' => 'backup@example.org', 'recovery_email_verified_at' => now()]);
}

test('the dashboard card is on the member and admin home, hidden until the browser says it can be offered', function () {
    Branch::factory()->create(['is_main' => true]);

    $this->actingAs(readyMember())->get(route('dashboard'))->assertOk()
        ->assertSee('data-phone-push="card"', false)->assertSee('hidden aria-label="Phone messages"', false)
        ->assertSee(__('phone_push.offer.title'));

    $admin = readySuperAdmin();
    $admin->save();
    $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('data-phone-push="card"', false)->assertSee('app.webmanifest');
});

test('settings has the "This phone" card, in the account\'s language', function () {
    $user = readyMember();
    $this->actingAs($user)->get(route('settings.edit'))->assertOk()
        ->assertSee('data-phone-push="settings"', false)->assertSee('This phone')->assertSee('Send a test message');

    $user->forceFill(['locale' => 'tl'])->save();
    $this->actingAs($user)->get(route('settings.edit'))->assertSee('Ang phone na ito')->assertSee('I-on');
});

test('without push keys nothing is shown', function () {
    config(['webpush.vapid.private_key' => null]);
    $user = readyMember();

    $this->actingAs($user)->get(route('dashboard'))->assertOk()->assertDontSee('data-phone-push', false);
    $this->actingAs($user)->get(route('settings.edit'))->assertOk()->assertDontSee('data-phone-push', false);
});

test('the page only calls this phone "saved" while the server has it for this very user', function () {
    $user = readyMember();
    $cookie = [ThisPhone::COOKIE => phone()['endpoint']];
    $saved = 'data-saved="'.hash('sha256', phone()['endpoint']).'"';
    push()->turnOn($user, phone());

    $this->actingAs($user)->get(route('settings.edit'))->assertSee('data-saved=""', false);
    $this->withCookies($cookie)->get(route('settings.edit'))->assertSee($saved, false)->assertDontSee(phone()['endpoint'])->assertCookie(ThisPhone::COOKIE);

    $this->actingAs(readyMember())->get(route('settings.edit'))->assertSee('data-saved=""', false);

    push()->turnOffAll($user);
    $this->actingAs($user)->get(route('settings.edit'))->assertSee('data-saved=""', false);
});

test('only the login page and signed-in pages link the app file', function () {
    foreach (['home', 'join.create', 'password.request'] as $public) {
        $this->get(route($public))->assertOk()->assertDontSee('app.webmanifest');
    }
    $this->get(route('login'))->assertOk()->assertSee('rel="manifest"', false);
    $this->actingAs(readyMember())->get(route('dashboard'))->assertSee('rel="manifest"', false)
        ->assertHeader('Cache-Control', 'no-store, private');
});

test('the app file opens at login and its icons have the size they say', function () {
    $app = json_decode(file_get_contents(public_path('app.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

    expect($app['start_url'])->toBe('/login')->and($app['scope'])->toBe('/')->and($app['display'])->toBe('standalone')
        ->and(array_column($app['icons'], 'purpose'))->toContain('maskable');

    foreach ($app['icons'] as $icon) {
        [$width, $height] = getimagesize(public_path($icon['src']));
        expect("{$width}x{$height}")->toBe($icon['sizes']);
    }
});

// Its one fetch handler only takes a song shared to the app (brain/Features/mixer-song-sources.md); tests/js/mixer-song-sources.test.mjs
// runs it and checks that every other request is left alone.
test('the service worker never touches or keeps pages', function () {
    $code = preg_replace('#/\*.*?\*/|//[^\n]*#s', '', file_get_contents(public_path('sw.js')));

    expect(substr_count($code, 'respondWith('))->toBe(1)
        ->and(substr_count($code, 'caches.'))->toBe(1)
        ->and($code)->toContain("request.method !== 'POST' || request.url !== new URL(SHARE_PATH, self.location.origin).href) return;")
        ->toContain('caches.open(SHARED_CACHE)')
        ->not->toMatch('/fetch\(|clone\(\)/')
        ->toContain('showNotification');
});

test('English and Tagalog have the same lines', function () {
    expect(array_keys(Arr::dot(require lang_path('tl/phone_push.php'))))->toBe(array_keys(Arr::dot(require lang_path('en/phone_push.php'))));
});

test('the browser code picks the right state', function () {
    $node = new Process(['node', '--test', base_path('tests/js/phone-push.test.mjs')]);
    $node->run();
    if ($node->getExitCode() === 127 || str_contains($node->getErrorOutput(), 'not recognized')) {
        $this->markTestSkipped('Node is not installed.');
    }

    expect($node->isSuccessful())->toBeTrue($node->getOutput().$node->getErrorOutput());
});
