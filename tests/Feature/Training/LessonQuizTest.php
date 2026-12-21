<?php

use App\Exceptions\OrientationRequiredException;
use App\Exceptions\UnknownLessonException;
use App\Models\Branch;
use App\Models\LessonProgress;
use App\Models\User;
use App\Services\TrainingLessons;
use Illuminate\Support\Facades\Route;

// Training v2 slice 1: lesson questions scored on the server (TrainingLessons::submitLessonQuiz, POST training.quiz).

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->member = User::factory()->member($this->branch)->create();
    $this->lessons = app(TrainingLessons::class);
    $this->right = config('training.lesson_quiz.parametric-eq'); // [1, 0, 2]
});

it('scores a full pass on the server and records it', function () {
    passOrientation($this->member);

    $result = $this->lessons->submitLessonQuiz($this->member, 'parametric-eq', $this->right);

    expect($result->score)->toBe(100)->and($result->passed)->toBeTrue()
        ->and($result->correct)->toBe(3)->and($result->total)->toBe(3);
    $row = LessonProgress::sole();
    expect($row->user_id)->toBe($this->member->id)->and($row->branch_id)->toBe($this->branch->id)
        ->and($row->quiz_score)->toBe(100)->and($row->quiz_passed_at)->not->toBeNull()
        ->and($row->completed_at)->not->toBeNull() // passing the questions finishes the lesson
        ->and((int) $row->best_score)->toBe(0); // a quiz-only submit never makes up a practice score (column default 0)
    expect($this->lessons->progressFor($this->member)['parametric-eq'])
        ->quiz_score->toBe(100)->quiz_passed->toBeTrue()->done->toBeTrue();
});

it('fails below the pass mark and counts missing or junk answers as wrong', function () {
    passOrientation($this->member);

    $result = $this->lessons->submitLessonQuiz($this->member, 'parametric-eq', [0 => $this->right[0], 1 => 'x']);

    expect($result->score)->toBe(33)->and($result->passed)->toBeFalse()->and($result->correct)->toBe(1);
    expect(LessonProgress::sole())->quiz_score->toBe(33)->quiz_passed_at->toBeNull()->completed_at->toBeNull();
    expect((int) LessonProgress::sole()->best_score)->toBe(0);
    expect($this->lessons->progressFor($this->member)['parametric-eq']['done'])->toBeFalse();
});

it('keeps the best quiz score and the first pass date', function () {
    passOrientation($this->member);
    $this->lessons->submitLessonQuiz($this->member, 'mic', config('training.lesson_quiz.mic'));
    $first = LessonProgress::sole()->quiz_passed_at;
    $this->travel(1)->day();

    $this->lessons->submitLessonQuiz($this->member, 'mic', [9, 9, 9]);

    $row = LessonProgress::sole();
    expect($row->quiz_score)->toBe(100)->and($row->quiz_passed_at->equalTo($first))->toBeTrue();
});

it('keeps a lesson done before the quiz existed (grandfathered) and leaves its practice score alone', function () {
    passOrientation($this->member);
    $old = now()->subMonth()->startOfSecond();
    $row = new LessonProgress;
    $row->forceFill(['user_id' => $this->member->id, 'branch_id' => $this->branch->id, 'lesson' => 'gain', 'best_score' => 80, 'completed_at' => $old])->save();
    expect($this->lessons->progressFor($this->member)['gain'])->done->toBeTrue()->quiz_score->toBeNull()->quiz_passed->toBeFalse();

    $this->lessons->submitLessonQuiz($this->member, 'gain', [9, 9, 9]);
    $this->travel(61)->seconds(); // past the cooldown after a failed attempt
    passLesson($this->member, 'gain');

    $row = LessonProgress::sole();
    expect($row->best_score)->toBe(80)->and($row->quiz_score)->toBe(100)
        ->and($row->completed_at->equalTo($old))->toBeTrue(); // the first done date stays
    expect($this->lessons->summary($this->member)['done'])->toBe(1);
});

it('does not finish a lesson from the practice score alone', function () {
    passOrientation($this->member);
    $this->lessons->complete($this->member, 'gain', 100);

    expect(LessonProgress::sole()->completed_at)->toBeNull()
        ->and($this->lessons->dashboard($this->member)['summary']['done'])->toBe(0);
});

it('is locked until the orientation is passed', function () {
    $this->lessons->submitLessonQuiz($this->member, 'gain', [0, 1, 1]);
})->throws(OrientationRequiredException::class);

it('rejects unknown and coming soon lessons', function (string $key) {
    passOrientation($this->member);
    $this->lessons->submitLessonQuiz($this->member, $key, [0]);
})->throws(UnknownLessonException::class)->with(['nope', 'monitors']);

it('saves through the route for the session member only and reports the server score', function (string $role) {
    $user = match ($role) {
        'member' => $this->member,
        'branch-admin' => User::factory()->branchAdmin($this->branch)->withVerifiedRecoveryEmail()->create(),
        'super-admin' => User::factory()->superAdmin()->withVerifiedRecoveryEmail()->create(),
    };
    $other = User::factory()->member(Branch::factory()->create())->create();
    passOrientation($user);

    $this->actingAs($user)->post(route('training.quiz', 'parametric-eq'), quizBody('parametric-eq', [
        'answers' => $this->right, 'user_id' => $other->id, 'quiz_score' => 5, 'quiz_passed_at' => '2020-01-01', 'score' => 0,
    ]))->assertRedirect(route('training.guide', 'parametric-eq'))
        ->assertSessionHas('status', 'You got 3 of 3 right (100%). Questions passed. Lesson done.');

    $row = LessonProgress::sole();
    expect($row->user_id)->toBe($user->id)->and($row->quiz_score)->toBe(100)->and((int) $row->best_score)->toBe(0)
        ->and($row->quiz_passed_at->isToday())->toBeTrue()->and($row->completed_at->isToday())->toBeTrue();
    expect(LessonProgress::where('user_id', $other->id)->exists())->toBeFalse();
})->with(['member', 'branch-admin', 'super-admin']);

it('tells the member to try again on a fail', function () {
    passOrientation($this->member);
    $this->actingAs($this->member)->post(route('training.quiz', 'parametric-eq'), quizBody('parametric-eq', ['answers' => [2, 2, 0]]))
        ->assertSessionHas('status', 'Not passed yet. You need 60% to pass. Read the steps again and try once more.'); // never the right count
});

it('answers 404 for an unknown lesson and 403 before the orientation', function () {
    $this->actingAs($this->member)->post('/training/nope/quiz', ['answers' => [0, 1, 2]])->assertNotFound();
    $this->actingAs($this->member)->post('/training/monitors/quiz', ['answers' => [0]])->assertNotFound();
    $this->actingAs($this->member)->post(route('training.quiz', 'gain'), ['answers' => [0, 1, 1]])->assertForbidden();
    expect(LessonProgress::count())->toBe(0);
});

it('validates the answers', function (mixed $answers) {
    passOrientation($this->member);
    $this->actingAs($this->member)->post(route('training.quiz', 'gain'), quizBody('gain', ['answers' => $answers]))
        ->assertSessionHasErrors();
    expect(LessonProgress::count())->toBe(0);
})->with([
    'missing' => [null],
    'not a list' => ['1'],
    'too many' => [[0, 1, 1, 0]],
    'not a number' => [['a', 1, 1]],
    'out of range' => [[0, 1, 10]],
    'nested array' => [[[1], 1, 1]],
    'negative' => [[-1, 0, 0]],
    'huge number' => [[99999999999, 0, 0]],
    'partial answers' => [[0, 1]],
    'empty' => [[]],
    'extra key' => [[0 => 0, 1 => 1, 2 => 1, 5 => 0]],
    'keys not 0 to N-1' => [[1 => 0, 2 => 1, 3 => 1]],
    'named keys' => [['a' => 0, 'b' => 1, 'c' => 1]],
]);

it('ignores a foreign user and branch in the quiz body', function () {
    $otherBranch = Branch::factory()->create();
    $other = User::factory()->member($otherBranch)->create();
    passOrientation($this->member);

    $this->actingAs($this->member)->post(route('training.quiz', 'gain'), quizBody('gain', [
        'answers' => config('training.lesson_quiz.gain'), 'user_id' => $other->id, 'branch_id' => $otherBranch->id,
    ]))->assertRedirect();

    expect(LessonProgress::sole())->user_id->toBe($this->member->id)->branch_id->toBe($this->branch->id);
});

it('answers 429 after 30 quiz posts in a minute', function () {
    passOrientation($this->member);
    $wrong = [9, 9, 9];

    for ($i = 0; $i < 30; $i++) {
        $this->actingAs($this->member)->post(route('training.quiz', 'gain'), quizBody('gain', ['answers' => $wrong]))->assertRedirect();
    }
    $this->actingAs($this->member)->post(route('training.quiz', 'gain'), quizBody('gain', ['answers' => $wrong]))->assertTooManyRequests();
});

it('has a server answer for every lesson question, in step with the lang questions', function () {
    expect(array_keys(config('training.lesson_quiz')))->toEqualCanonicalizing(array_keys(config('training.lessons')));

    foreach (config('training.lesson_quiz') as $key => $answers) {
        $questions = trans("training.guides.{$key}.quiz");
        expect($questions)->toBeArray()->and($answers)->toHaveCount(count($questions));
        foreach ($answers as $i => $answer) {
            expect($answer)->toBeInt()->toBeGreaterThanOrEqual(0)->toBeLessThan(count($questions[$i]['options']));
        }
    }
});

it('throttles the quiz route like the other training writes', function () {
    expect(Route::getRoutes()->getByName('training.quiz')->gatherMiddleware())
        ->toContain('auth', 'verified', 'throttle:30,1');
});

it('never sends the answer key to the guide page', function () {
    passOrientation($this->member);

    $this->actingAs($this->member)->get(route('training.guide', 'parametric-eq'))->assertOk()
        ->assertDontSee('key: JSON.parse', false) // the old Alpine answer key (@js)
        ->assertDontSee(__('training.wrong'))
        ->assertDontSee('answer&quot;', false)
        ->assertDontSee('"answer"', false)
        ->assertSee(route('training.quiz', 'parametric-eq'))
        ->assertSee('name="answers[0]"', false);
});

it('shows the best practice and quiz scores on the guide page', function () {
    passOrientation($this->member);
    $this->lessons->complete($this->member, 'eq', 70);
    $this->lessons->submitLessonQuiz($this->member, 'eq', [1, 0, 0]);

    $this->actingAs($this->member)->get(route('training.guide', 'eq'))->assertOk()
        ->assertSee('Practice best 70%')->assertSee('Questions passed 67%'); // 2 of 3 passes; a fail never shows its %
});

it('counts passed quizzes on the training dashboard', function () {
    passOrientation($this->member);
    $this->lessons->submitLessonQuiz($this->member, 'gain', config('training.lesson_quiz.gain'));
    $this->lessons->submitLessonQuiz($this->member, 'mic', [9, 9, 9]);

    expect($this->lessons->dashboard($this->member)['summary'])->toBe(['done' => 1, 'total' => 10, 'quiz_passed' => 1]);
});
