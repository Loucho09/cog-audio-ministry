<?php

// Other ways to get a song into the mixer simulator (brain/Features/mixer-song-sources.md): the hint under "Choose a song", Android
// "Share to COG Audio" (web share target + public/sw.js, with a server fallback that never keeps the song) and the iPhone app's
// "From my Music". The song never reaches the server.

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    $this->member = User::factory()->member(Branch::factory()->create())->create();
    passOrientation($this->member);
});

const SHARE_PATH = '/training/simulator/share';

it('says under Choose a song which songs work, and keeps the plain audio file picker', function () {
    $this->actingAs($this->member)->get(route('training.simulator'))->assertOk()
        ->assertSee('data-mx-song-where', false)
        ->assertSee('Use a song saved on your phone, like an MP3.')
        ->assertSee('locked by those apps')
        ->assertSee('type="file" accept="audio/*"', false);
});

it('has a From my Music button that stays hidden until the iPhone app shows it', function () {
    $page = $this->actingAs($this->member)->get(route('training.simulator'))->assertOk()->getContent();

    expect($page)->toMatch('/<button[^>]*data-mx-song-music[^>]*\shidden[\s>]/')
        ->toContain('data-msg-locked="That song is locked by Apple Music.');
});

it('lists the share target in the app file and keeps every earlier field', function () {
    $app = json_decode(file_get_contents(public_path('app.webmanifest')), true, flags: JSON_THROW_ON_ERROR);

    expect(Arr::except($app, 'share_target'))->toBe([
        'id' => '/login',
        'name' => 'COG Audio Ministry',
        'short_name' => 'COG Audio',
        'description' => 'Duties, reminders and news of the COG Audio Ministry.',
        'lang' => 'en',
        'start_url' => '/login',
        'scope' => '/',
        'display' => 'standalone',
        'background_color' => '#E4E8ED',
        'theme_color' => '#E4E8ED',
        'icons' => [
            ['src' => '/images/app-icon-192.png', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => '/images/app-icon-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => '/images/app-icon-maskable-512.png', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
        ],
    ])->and($app['share_target'])->toBe([
        'action' => SHARE_PATH,
        'method' => 'POST',
        'enctype' => 'multipart/form-data',
        'params' => ['files' => [['name' => 'song', 'accept' => ['audio/*', '.mp3', '.m4a', '.wav', '.aac', '.ogg']]]],
    ]);

    // The same target in the Android app, with the full address (android/app/build.gradle.kts).
    $gradle = file_get_contents(base_path('android/app/build.gradle.kts'));
    expect($gradle)->toContain('\"action\":\"$origin'.SHARE_PATH.'\"')
        ->toContain('\"name\":\"song\"');
});

it('answers a share the service worker missed by sending the member back to the mixer, without keeping the song', function () {
    Storage::fake('local');
    Storage::fake('public');

    foreach ([null, $this->member] as $who) {
        if ($who) {
            $this->actingAs($who);
        }
        $this->post(SHARE_PATH, ['song' => UploadedFile::fake()->create('Amazing Grace.mp3', 300, 'audio/mpeg')])
            ->assertStatus(303)
            ->assertRedirect(route('training.simulator', ['shared' => 'again']));
    }

    expect(Storage::disk('local')->allFiles())->toBe([])
        ->and(Storage::disk('public')->allFiles())->toBe([]);
});

it('takes POST only, outside the session and CSRF, throttled', function () {
    $route = Route::getRoutes()->match(request()->create(SHARE_PATH, 'POST'));
    $middleware = Route::gatherRouteMiddleware($route);

    expect($route->methods())->toBe(['POST'])
        ->and($middleware)->not->toContain('web')
        ->and(collect($middleware)->contains(fn ($m) => str_starts_with($m, 'throttle:') || str_contains($m, 'ThrottleRequests')))->toBeTrue()
        ->and(collect($middleware)->contains(fn ($m) => str_contains($m, ValidateCsrfToken::class) || str_contains($m, 'StartSession')))->toBeFalse();

    $this->get(SHARE_PATH)->assertStatus(405);

    for ($i = 0; $i < 20; $i++) {
        $this->post(SHARE_PATH)->assertStatus(303);
    }
    $this->post(SHARE_PATH)->assertStatus(429);
});

it('still sends the member back to the mixer when the shared song is bigger than the server takes', function () {
    $max = ini_parse_quantity(ini_get('post_max_size'));
    if ($max <= 0) {
        $this->markTestSkipped('This PHP has no post_max_size.');
    }

    $this->call('POST', SHARE_PATH, server: ['CONTENT_LENGTH' => $max + 1, 'CONTENT_TYPE' => 'multipart/form-data; boundary=x'])
        ->assertStatus(303)
        ->assertRedirect(route('training.simulator', ['shared' => 'again']));
});

it('asks the member to open the mixer once and share again, only after the server fallback', function () {
    $this->actingAs($this->member)->get(route('training.simulator', ['shared' => 'again']))->assertOk()
        ->assertSee('data-mx-song-share-again', false)
        ->assertSee('Open the mixer once, then share the song again.');

    foreach ([[], ['shared' => '1']] as $query) {
        $this->actingAs($this->member)->get(route('training.simulator', $query))->assertOk()
            ->assertDontSee('data-mx-song-share-again', false);
    }
});

it('registers the service worker on the mixer page without turning on phone messages', function () {
    $ui = file_get_contents(resource_path('js/training/mixer/ui.js'));

    expect($ui)->toContain("navigator.serviceWorker.register('/sw.js', { scope: '/' })")
        ->not->toContain('requestPermission')
        ->not->toContain('pushManager')
        ->not->toContain('subscribe(');
});

it('has every new line in Tagalog too', function () {
    $en = array_keys(trans('training.simulator.song', [], 'en'));
    $tl = array_keys((require lang_path('tl/training.php'))['simulator']['song']);

    expect(array_diff(['where', 'music', 'locked', 'denied', 'share_again'], $tl))->toBe([])
        ->and(array_diff($tl, $en))->toBe([]);
});

it('passes the song sources JavaScript tests', function () {
    if (! Process::run('node --version')->successful()) {
        $this->markTestSkipped('Node is not installed.');
    }

    $result = Process::path(base_path())->run('node --test tests/js/mixer-song-sources.test.mjs');

    expect($result->successful())->toBeTrue($result->output().$result->errorOutput());
});
