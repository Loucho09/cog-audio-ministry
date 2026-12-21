<?php

use App\Models\Branch;
use App\Models\LessonProgress;
use App\Models\User;
use App\Services\TrainingLessons;
use Illuminate\Support\Facades\Process;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->member = User::factory()->member($this->branch)->create();
});

it('sends guests to the login page', function () {
    $this->get('/training/guide/parametric-eq')->assertRedirect(route('login'));
});

it('is locked until the orientation is passed', function () {
    $this->actingAs($this->member)->get(route('training.guide', 'parametric-eq'))->assertForbidden();
    $this->actingAs($this->member)->get(route('training.index'))->assertOk()
        ->assertDontSee(route('training.guide', 'parametric-eq'));
});

it('answers 404 for an unknown guide or a lesson without one', function (string $key) {
    passOrientation($this->member);
    $this->actingAs($this->member)->get("/training/guide/{$key}")->assertNotFound();
})->with(['nope', 'monitors']);

it('answers 404 for an unknown guide even before the orientation is passed', function (string $key) {
    $this->actingAs($this->member)->get("/training/guide/{$key}")->assertNotFound();
})->with(['nope', 'monitors']);

it('locks the guided lesson page before the orientation instead of redirecting to the guide', function () {
    $this->actingAs($this->member)->get(route('training.show', 'parametric-eq'))->assertForbidden();
});

it('has English text for every guide step and every wrong move (no missing lang keys)', function () {
    $isText = fn ($value) => is_string($value) && trim($value) !== '' && ! str_starts_with($value, 'training.');
    foreach (array_keys(config('training.guides')) as $key) {
        $guide = app(TrainingLessons::class)->guide($key);
        $rules = [...$guide['wrong'], ...array_merge(...array_column($guide['steps'], 'wrong'))];
        foreach ($guide['steps'] as $step) {
            expect($isText($step['say']))->toBeTrue("{$key}.{$step['id']}.say")
                ->and($isText($step['why']))->toBeTrue("{$key}.{$step['id']}.why");
            $hints = (array) $step['hint'];
            expect($hints)->not->toBeEmpty("{$key}.{$step['id']}.hint");
            foreach ($hints as $hint) {
                expect($isText($hint))->toBeTrue("{$key}.{$step['id']}.hint");
            }
        }
        foreach ($rules as $rule) {
            expect($isText($rule['say']))->toBeTrue("{$key} wrong: {$rule['say']}");
        }
    }
});

it('opens the coach on the mixer with the guide steps', function (string $role) {
    $user = match ($role) {
        'member' => $this->member,
        'branch-admin' => User::factory()->branchAdmin($this->branch)->withVerifiedRecoveryEmail()->create(),
        'super-admin' => User::factory()->superAdmin()->withVerifiedRecoveryEmail()->create(),
    };
    passOrientation($user);

    $this->actingAs($user)->get(route('training.guide', 'parametric-eq'))->assertOk()
        ->assertSee('data-guide-def', false)
        ->assertSee('data-mixer', false)
        ->assertSee('data-ctl="ch4.select"', false)
        ->assertSee('data-ctl="screen.eq"', false)
        ->assertSee('data-ctl="guide.ack"', false)
        ->assertSee('&quot;target&quot;:&quot;ch4.eq.band1.gain&quot;', false)
        ->assertSee('Tap SEL on channel 4, Pulpit.')
        ->assertSee('data-user="'.$user->id.'"', false)
        ->assertSee(route('training.complete', 'parametric-eq'));
    expect(LessonProgress::count())->toBe(0); // opening never completes the lesson
})->with(['member', 'branch-admin', 'super-admin']);

it('lists the guide as a Stage 2 lesson and sends the lesson link to the guide', function () {
    passOrientation($this->member);
    $this->actingAs($this->member)->get(route('training.index'))->assertOk()
        ->assertSee('Guided: Parametric EQ')
        ->assertSee('data-lesson="parametric-eq"', false)
        ->assertSee(route('training.guide', 'parametric-eq'))
        ->assertSee('0 of 10 done');
    $this->actingAs($this->member)->get(route('training.show', 'parametric-eq'))->assertRedirect(route('training.guide', 'parametric-eq'));
});

it('saves a guide practice score and comes back to the guide without finishing the lesson', function () {
    passOrientation($this->member);
    $this->actingAs($this->member)->post(route('training.complete', 'parametric-eq'), ['score' => 50])
        ->assertRedirect(route('training.guide', 'parametric-eq'));
    expect(LessonProgress::sole()->completed_at)->toBeNull();

    $this->actingAs($this->member)->post(route('training.complete', 'parametric-eq'), ['score' => 85])
        ->assertRedirect(route('training.guide', 'parametric-eq'))
        ->assertSessionHas('status');
    $row = LessonProgress::sole();
    expect($row->user_id)->toBe($this->member->id)->and($row->best_score)->toBe(85)->and($row->completed_at)->toBeNull();
});

it('lists every new guided lesson and opens each one once unlocked', function (string $key, string $title, string $firstStep) {
    $this->actingAs($this->member)->get(route('training.guide', $key))->assertForbidden();
    passOrientation($this->member);
    $this->actingAs($this->member)->get(route('training.index'))->assertOk()
        ->assertSee($title)
        ->assertSee(route('training.guide', $key));
    $this->actingAs($this->member)->get(route('training.guide', $key))->assertOk()
        ->assertSee('data-guide-def', false)
        ->assertSee($firstStep)
        ->assertSee(route('training.complete', $key));
})->with([
    ['mixer-basics', 'Guided: Mixer basics', 'Tap SEL on channel 4, Pulpit.'],
    ['gain-staging', 'Guided: Gain staging', 'Tap SEL on channel 4, Pulpit.'],
    ['feedback-killer', 'Guided: Feedback killer', 'The Pulpit mic is ringing.'],
    ['feedback', 'Feedback: the quick fix', 'The Pulpit mic is ringing.'],
    ['gain', 'Gain for singers', 'Tap SEL on channel 2, Vox 2.'],
    ['mic', 'Mic technique', 'Tap SEL on channel 3, Vox 3.'],
    ['mute', 'Mute and unmute', 'The worship team starts.'],
    ['signal-flow', 'Signal flow', 'Nobody hears Vox 2.'],
    ['eq', 'EQ: mud and harshness', 'Tap SEL on channel 3, Vox 3.'],
]);

it('teaches every lesson on the coach, so no lesson is left on the old page', function () {
    $lessons = app(TrainingLessons::class);
    foreach (array_keys(config('training.lessons')) as $key) {
        expect($lessons->hasGuide($key))->toBeTrue($key)
            ->and(count(config("training.guides.{$key}.steps")))->toBeBetween(4, 9, $key);
    }
});

it('shows the RING lights only on the guide with simulated feedback', function () {
    passOrientation($this->member);
    $this->actingAs($this->member);

    $this->get(route('training.guide', 'feedback-killer'))->assertSee('data-ring="4"', false);
    $this->get(route('training.guide', 'mixer-basics'))->assertDontSee('data-ring="', false);
    $this->get(route('training.simulator'))->assertDontSee('data-ring="', false);
});

it('has a 3-question check and common mistakes for every guide', function () {
    foreach (array_keys(config('training.guides')) as $key) {
        $quiz = trans("training.guides.{$key}.quiz");
        expect($quiz)->toHaveCount(3, $key)->and(trans("training.guides.{$key}.mistakes"))->toBeArray()->not->toBeEmpty();
        // The answer key lives in config only, one right option per lang question.
        $answers = config("training.lesson_quiz.{$key}");
        expect($answers)->toHaveCount(count($quiz), $key);
        foreach ($quiz as $i => $q) {
            expect($q)->not->toHaveKey('answer')->and($q['options'])->toHaveKey($answers[$i]);
        }
        expect(trans("training.lessons.{$key}.title"))->not->toStartWith('training.')
            ->and(config("training.lessons.{$key}.minutes"))->toBeInt();
    }
});

it('continues to the guide once the other lessons are done', function () {
    passOrientation($this->member);
    $lessons = app(TrainingLessons::class);
    foreach (['feedback', 'gain', 'mic', 'mute', 'signal-flow', 'eq'] as $key) {
        passLesson($this->member, $key);
    }

    expect($lessons->continueUrl($this->member))->toBe(route('training.guide', 'parametric-eq'));

    // Then the new guided lessons, in config order.
    passLesson($this->member, 'parametric-eq');
    expect($lessons->continueUrl($this->member))->toBe(route('training.guide', 'mixer-basics'));
    passLesson($this->member, 'mixer-basics');
    passLesson($this->member, 'gain-staging');
    expect($lessons->continueUrl($this->member))->toBe(route('training.guide', 'feedback-killer'));
});

// The engine is pure JavaScript; this runs its Node tests with the real guide definitions (config + lang) and the
// real channel sources, so each guide is played through to the end against the real mixer model.
it('passes the guide engine JavaScript tests with the real guides', function () {
    if (! Process::run('node --version')->successful()) {
        $this->markTestSkipped('Node is not installed.');
    }
    $lessons = app(TrainingLessons::class);
    $file = tempnam(sys_get_temp_dir(), 'guide');
    file_put_contents($file, json_encode([
        'guides' => collect(config('training.guides'))->keys()->mapWithKeys(fn (string $key) => [$key => $lessons->guide($key)]),
        'sources' => collect(config('training.simulator_channels'))->pluck('source')->values(),
    ]));

    $result = Process::path(base_path())->env(['GUIDE_JSON' => $file])->run('node --test tests/js/guide.test.mjs');
    unlink($file);

    expect($result->successful())->toBeTrue($result->output().$result->errorOutput())
        ->and($result->output())->toContain('skipped 0');
});
