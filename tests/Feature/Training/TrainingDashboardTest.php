<?php

use App\Models\Branch;
use App\Models\User;
use App\Services\TrainingLessons;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->member = User::factory()->member($this->branch)->create();
    $this->lessons = app(TrainingLessons::class);
});

$earned = fn (array $dash) => collect($dash['achievements'])->where('earned', true)->pluck('key')->all();

it('starts a member with no progress at stage 1 with everything locked', function () use ($earned) {
    $dash = $this->lessons->dashboard($this->member);

    expect($dash['stage'])->toBe('orientation')
        ->and($dash['fresh'])->toBeTrue()
        ->and([$dash['steps_done'], $dash['steps_total'], $dash['percent']])->toBe([0, 11, 0])
        ->and($dash['continue_url'])->toBe(route('training.orientation').'#section-intro')
        ->and($dash['groups']['completed'])->toBeEmpty()
        ->and($dash['groups']['next'])->toBeEmpty()
        ->and($dash['groups']['pending'])->toHaveCount(10)
        ->and($dash['progress']->every(fn (array $row) => $row['locked'] && $row['url'] === null))->toBeTrue()
        ->and($earned($dash))->toBe([])
        ->and($dash['achievements_earned'])->toBe(0);
});

it('is no longer fresh once a part is read, and continues to the next part', function () {
    $this->lessons->markSectionRead($this->member, 'intro');
    $dash = $this->lessons->dashboard($this->member);

    expect($dash['fresh'])->toBeFalse()
        ->and($dash['stage'])->toBe('orientation')
        ->and($dash['steps_done'])->toBe(0)
        ->and($dash['continue_url'])->toBe(route('training.orientation').'#section-equipment');
});

it('counts the passed orientation as one step and opens the first lesson', function () use ($earned) {
    passOrientation($this->member); // a full-marks quiz
    $dash = $this->lessons->dashboard($this->member);

    expect($dash['stage'])->toBe('practical')
        ->and([$dash['steps_done'], $dash['percent']])->toBe([1, 9])
        ->and($dash['continue_target'])->toBe(['type' => 'lesson', 'key' => 'feedback'])
        ->and($dash['groups']['next']->keys()->all())->toBe(['feedback'])
        ->and($dash['groups']['pending'])->toHaveCount(9)
        ->and($dash['progress']['gain']['url'])->toBe(route('training.guide', 'gain'))
        // Perfect score is for lessons only: a 100% orientation quiz does not earn it.
        ->and($earned($dash))->toBe(['orientation']);
});

it('groups lessons and earns badges partway through', function () use ($earned) {
    passOrientation($this->member);
    $this->lessons->complete($this->member, 'feedback', 80);
    $this->lessons->complete($this->member, 'gain-staging', 100); // practice 100% = the Perfect score badge
    passLesson($this->member, 'feedback');
    passLesson($this->member, 'gain-staging');
    $this->lessons->complete($this->member, 'mic', 40); // tried, not passed
    $dash = $this->lessons->dashboard($this->member);

    expect([$dash['steps_done'], $dash['percent']])->toBe([3, 27])
        ->and($dash['summary'])->toBe(['done' => 2, 'total' => 10, 'quiz_passed' => 2])
        ->and($dash['groups']['completed']->keys()->all())->toBe(['feedback', 'gain-staging'])
        ->and($dash['groups']['next']->keys()->all())->toBe(['gain', 'mic'])
        ->and($dash['groups']['pending'])->toHaveCount(6)
        ->and($dash['progress']['mic']['best_score'])->toBe(40)
        ->and($dash['progress']['feedback']['completed_at'])->not->toBeNull()
        ->and($dash['continue_url'])->toBe(route('training.guide', 'gain'))
        ->and($earned($dash))->toBe(['orientation', 'first-lesson', 'gain-control', 'perfect']);
});

it('floors the percent so it reads 100 only when every step is done', function () {
    passOrientation($this->member);
    collect(config('training.lessons'))->keys()->take(9)->each(fn (string $key) => passLesson($this->member, $key));

    expect($this->lessons->dashboard($this->member))->toMatchArray(['steps_done' => 10, 'percent' => 90, 'stage' => 'practical']);
});

it('finishes with every step done and every badge earned', function () {
    passOrientation($this->member);
    foreach (array_keys(config('training.lessons')) as $key) {
        $this->lessons->complete($this->member, $key, 100);
        passLesson($this->member, $key);
    }
    $dash = $this->lessons->dashboard($this->member);

    expect($dash['stage'])->toBe('done')
        ->and([$dash['steps_done'], $dash['steps_total'], $dash['percent']])->toBe([11, 11, 100])
        ->and($dash['continue_target'])->toBeNull()
        ->and($dash['groups']['next'])->toBeEmpty()
        ->and($dash['groups']['pending'])->toBeEmpty()
        ->and($dash['achievements_earned'])->toBe(count(config('training.achievements')));
});

it('never earns the all lessons badge when no lessons are set up', function () use ($earned) {
    config(['training.lessons' => []]);

    expect($earned($this->lessons->dashboard($this->member)))->not->toContain('all-lessons');
});

it('only shows the signed-in member their own progress', function () {
    $other = User::factory()->member($this->branch)->create();
    passOrientation($other);
    $this->lessons->complete($other, 'feedback', 100);
    passLesson($other, 'feedback');

    expect($this->lessons->dashboard($this->member))->toMatchArray(['steps_done' => 0, 'achievements_earned' => 0]);
});

it('points every lesson badge at a real lesson, with text for each badge', function () {
    foreach (config('training.achievements') as $key => $rule) {
        if ($rule['type'] === 'lesson') {
            expect(config('training.lessons'))->toHaveKey($rule['key']);
        }
        expect(__("training.achievements.{$key}.title"))->not->toBe("training.achievements.{$key}.title");
    }
});

it('shows a friendly start state and no lesson links on the page with zero progress', function () {
    $html = $this->actingAs($this->member)->get(route('training.index'))->assertOk()
        ->assertSee('Welcome to basic training')
        ->assertSee('Start training')
        ->assertSee('0 of 11 steps done')
        ->assertSee('role="progressbar"', false)
        ->assertSee('aria-valuenow="0"', false)
        ->assertSee('data-lesson-locked', false)
        ->assertSee('Opens after the orientation quiz')
        ->assertDontSee('data-lesson-group="completed"', false)
        ->assertSee('data-achievement="orientation" data-earned="false"', false)
        ->getContent();

    foreach (array_keys(config('training.lessons')) as $key) {
        expect($html)->not->toContain($this->lessons->lessonUrl($key));
    }
});

it('shows progress, groups, scores and badges partway through', function () {
    passOrientation($this->member);
    $this->lessons->complete($this->member, 'feedback', 80);
    $this->lessons->complete($this->member, 'gain-staging', 100); // practice 100% = the Perfect score badge
    passLesson($this->member, 'feedback');
    passLesson($this->member, 'gain-staging');
    $this->lessons->complete($this->member, 'mic', 40);

    $this->actingAs($this->member)->get(route('training.index'))->assertOk()
        ->assertSee('Stage 2 · Practice lessons')
        ->assertSee('3 of 11 steps done')
        ->assertSee('aria-valuenow="27"', false)
        ->assertSee('2 of 10 done')
        ->assertSee('Continue training')
        ->assertSee('Up next: Gain for singers')
        ->assertSee(route('training.guide', 'gain'))
        ->assertSeeInOrder(['data-lesson-group="completed"', 'data-lesson-group="next"', 'data-lesson-group="pending"'], false)
        ->assertSee('Done '.now()->translatedFormat('M j, Y'))
        ->assertSee('data-score="mic"', false)
        ->assertSee('40%')
        ->assertSee('Passed '.now()->translatedFormat('M j, Y')) // orientation passed date
        ->assertSee('Quiz 100%, passed '.now()->translatedFormat('M j, Y'))
        ->assertSee('data-quiz-score="feedback"', false)
        ->assertDontSee('data-quiz-score="mic"', false) // practice only, no quiz yet
        ->assertSee('data-achievement="gain-control" data-earned="true"', false)
        ->assertSee('data-achievement="feedback-fighter" data-earned="false"', false)
        ->assertSee('4 of 8 earned');
});

it('shows a failed quiz as not passed yet, never its score or a pass date', function () {
    passOrientation($this->member);
    $right = config('training.lesson_quiz.parametric-eq');
    $this->lessons->submitLessonQuiz($this->member, 'parametric-eq', [0 => $right[0], 1 => 'x']); // 33%, below the pass mark

    $this->actingAs($this->member)->get(route('training.index'))->assertOk()
        ->assertSee('data-quiz-score="parametric-eq"', false)
        ->assertSee('Quiz not passed yet')
        ->assertDontSee('33%');
});

it('opens the dashboard for admins too, before and after orientation', function (string $role) {
    $admin = $role === 'super-admin'
        ? User::factory()->superAdmin()->withVerifiedRecoveryEmail()->create(['branch_id' => null])
        : User::factory()->branchAdmin($this->branch)->withVerifiedRecoveryEmail()->create();

    $this->actingAs($admin)->get(route('training.index'))->assertOk()->assertSee('0 of 11 steps done');
    passOrientation($admin);
    $this->actingAs($admin)->get(route('training.index'))->assertOk()->assertSee('1 of 11 steps done')->assertSee('aria-valuenow="9"', false);
})->with(['branch-admin', 'super-admin']);

// Slice 4: once the questions are done, the card says the practical is next and links the certificate page (no download).
it('shows the certificate card as waiting for the practical once every lesson is done', function () {
    passOrientation($this->member);
    foreach (array_keys(config('training.lessons')) as $key) {
        $this->lessons->complete($this->member, $key, 100);
        passLesson($this->member, $key);
    }

    $html = $this->actingAs($this->member)->get(route('training.index'))->assertOk()
        ->assertSee('All done')
        ->assertSee('Open the mixer')
        ->assertSee('Ask your branch admin to watch your practical in person.')
        ->getContent();

    preg_match('#<section[^>]*data-training-certificate.*?</section>#s', $html, $card);
    expect($card[0])->toContain(route('training.certificate'))->not->toContain('<button')
        ->and(strtolower($card[0]))->not->toContain('download');
});
