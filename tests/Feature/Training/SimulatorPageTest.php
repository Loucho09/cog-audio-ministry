<?php

use App\Models\Branch;
use App\Models\LessonProgress;
use App\Models\User;
use Illuminate\Support\Facades\Process;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->member = User::factory()->member($this->branch)->create();
});

it('sends guests to the login page', function () {
    $this->get('/training/simulator')->assertRedirect(route('login'));
});

it('is locked until the orientation is passed, with no link on the index', function () {
    $this->actingAs($this->member)->get(route('training.simulator'))->assertForbidden();
    $this->actingAs($this->member)->get(route('training.index'))->assertOk()
        ->assertDontSee('data-simulator-link', false)
        ->assertDontSee(route('training.simulator'));
});

it('opens the mixer with every control marked for the guided mode', function (string $role) {
    $user = match ($role) {
        'member' => $this->member,
        'branch-admin' => User::factory()->branchAdmin($this->branch)->create(),
        'super-admin' => User::factory()->superAdmin()->create(),
    };
    passOrientation($user);

    $page = $this->actingAs($user)->get(route('training.simulator'))->assertOk()
        ->assertSee('data-mixer', false)
        ->assertSee('Simulated: no real mixer is connected');
    foreach (['ch1.fader', 'ch16.fader', 'ch1.solo', 'ch16.mute', 'ch5.select', 'main.fader', 'main.mute', 'solo.clear', 'screen.eq',
        'ch1.gain', 'ch1.lowcut.on', 'ch1.gate.thr', 'ch1.dyn.ratio', 'ch1.eq.band2.gain', 'ch1.eq.band4.q', 'ch1.eq.band1.type', 'ch1.send3.level', 'ch1.send3.pre'] as $ctl) {
        $page->assertSee('data-ctl="'.$ctl.'"', false);
    }
    expect(LessonProgress::count())->toBe(0);
})->with(['member', 'branch-admin', 'super-admin']);

it('offers "Your song" in free play only, played in the browser and never uploaded', function () {
    passOrientation($this->member);

    $this->actingAs($this->member)->get(route('training.simulator'))->assertOk()
        ->assertSee('data-mx-song', false)
        ->assertSee('type="file" accept="audio/*"', false)
        ->assertSee('It is never uploaded.')
        ->assertSee('<option value="14" selected', false) // Track: the first playback channel
        ->assertSee('data-mx-song-target', false) // says which channel the knobs change while a song plays
        ->assertDontSee('multipart/form-data', false);

    // No route takes a song: the only writes under training are the known lesson and orientation ones, and the share fallback, which never
    // reads the song (tests/Feature/MixerSongSourcesTest.php).
    $writes = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn ($route) => array_diff($route->methods(), ['GET', 'HEAD']) !== [])
        ->filter(fn ($route) => str_starts_with($route->uri(), 'training'))
        ->map->uri()->sort()->values()->all();
    expect($writes)->toBe([
        'training/orientation/quiz',
        'training/orientation/{section}/read',
        'training/simulator/share',
        'training/{lesson}/complete',
        'training/{lesson}/quiz',
    ]);

    foreach (['parametric-eq', 'mixer-basics'] as $guide) {
        $this->actingAs($this->member)->get(route('training.guide', $guide))->assertOk()
            ->assertSee('data-mixer', false)
            ->assertDontSee('data-mx-song', false)
            ->assertDontSee('never uploaded');
    }
});

it('links the mixer from the Stage 2 area once unlocked', function () {
    passOrientation($this->member);
    $this->actingAs($this->member)->get(route('training.index'))->assertOk()
        ->assertSee('data-simulator-link', false)
        ->assertSee(route('training.simulator'));
});

it('does not treat the simulator as a lesson', function () {
    passOrientation($this->member);
    $this->actingAs($this->member)->post('/training/simulator/complete', ['score' => 100])->assertNotFound();
    expect(LessonProgress::count())->toBe(0);
});

// The signal model is pure JavaScript (resources/js/training/mixer); its tests use Node's built-in runner.
it('passes the mixer model JavaScript tests', function () {
    if (! Process::run('node --version')->successful()) {
        $this->markTestSkipped('Node is not installed.');
    }

    $result = Process::path(base_path())->run('node --test tests/js/mixer.test.mjs tests/js/dynamics-worklet.test.mjs');

    expect($result->successful())->toBeTrue($result->output().$result->errorOutput());
});

it('links the mixer simulator from the Me page for members', function () {
    $member = User::factory()->member(Branch::factory()->create())->create();

    $this->actingAs($member)->get(route('member.page', 'me'))
        ->assertOk()
        ->assertSee('data-more-link="simulator"', false)
        ->assertSee(route('training.simulator'), false);
});
