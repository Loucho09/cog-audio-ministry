<?php

use App\Exceptions\QuizCooldownException;
use App\Models\Branch;
use App\Models\LessonProgress;
use App\Models\User;
use App\Services\TrainingLessons;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;

// Training v2 slice 4: the guessing brake. After a failed quiz attempt wait 60 s; after 5 fails in an hour wait for the
// hour to clear. Per member and quiz, inside TrainingLessons, so every caller is covered. A blocked attempt is not scored.

beforeEach(function () {
    $this->member = User::factory()->member(Branch::factory()->create())->create();
    $this->lessons = app(TrainingLessons::class);
    passOrientation($this->member);
});

function failGain(User $member): void
{
    app(TrainingLessons::class)->submitLessonQuiz($member, 'gain', [9, 9, 9]);
}

it('makes the member wait 60 seconds after a failed attempt, without scoring the blocked one', function () {
    failGain($this->member);

    $this->travel(30)->seconds();
    expect(fn () => passLesson($this->member, 'gain'))->toThrow(QuizCooldownException::class);
    expect(LessonProgress::sole()->quiz_passed_at)->toBeNull();

    $this->travel(31)->seconds();
    passLesson($this->member, 'gain');
    expect(LessonProgress::sole()->quiz_passed_at)->not->toBeNull();
});

it('says how long to wait', function () {
    failGain($this->member);

    try {
        failGain($this->member);
    } catch (QuizCooldownException $e) {
        expect($e->seconds)->toBeGreaterThan(55)->toBeLessThanOrEqual(60);

        return;
    }
    $this->fail('No cooldown');
});

it('blocks for the rest of the hour after 5 failed attempts', function () {
    foreach (range(1, 5) as $try) {
        failGain($this->member);
        $this->travel(61)->seconds();
    }

    expect(fn () => passLesson($this->member, 'gain'))->toThrow(QuizCooldownException::class);
    $this->travel(56)->minutes(); // the hour from the first fail has passed
    passLesson($this->member, 'gain');
    expect(LessonProgress::sole()->quiz_passed_at)->not->toBeNull();
});

it('clears the counter on a pass', function () {
    foreach (range(1, 4) as $try) {
        failGain($this->member);
        $this->travel(61)->seconds();
    }
    passLesson($this->member, 'gain');

    failGain($this->member); // a fresh count: one fail is a 60-second wait, not the hour
    $this->travel(61)->seconds();
    expect(fn () => failGain($this->member))->not->toThrow(QuizCooldownException::class);
});

it('keeps each member and each quiz separate', function () {
    $other = User::factory()->member($this->member->branch)->create();
    passOrientation($other);
    failGain($this->member);

    passLesson($other, 'gain');
    passLesson($this->member, 'mic');
    expect(LessonProgress::query()->whereNotNull('quiz_passed_at')->count())->toBe(2);
});

it('covers the orientation quiz too', function () {
    $fresh = User::factory()->member($this->member->branch)->create();
    foreach (config('training.orientation_sections') as $section) {
        $this->lessons->markSectionRead($fresh, $section);
    }
    $this->lessons->submitOrientationQuiz($fresh, []);

    expect(fn () => $this->lessons->submitOrientationQuiz($fresh, config('training.orientation_quiz')))->toThrow(QuizCooldownException::class);
    $this->travel(61)->seconds();
    expect($this->lessons->submitOrientationQuiz($fresh, config('training.orientation_quiz'))->passed)->toBeTrue();
});

it('turns a too-soon lesson quiz into a friendly message', function () {
    failGain($this->member);

    $this->actingAs($this->member)->post(route('training.quiz', 'gain'), quizBody('gain', ['answers' => config('training.lesson_quiz.gain')]))
        ->assertRedirect()
        ->assertSessionHas('status', fn (string $s) => str_starts_with($s, 'Please wait ') && str_contains($s, 'seconds'));
    expect(LessonProgress::sole()->quiz_passed_at)->toBeNull();
});

it('says minutes when the hour limit is reached, on the orientation quiz too', function () {
    $fresh = User::factory()->member($this->member->branch)->create();
    foreach (config('training.orientation_sections') as $section) {
        $this->lessons->markSectionRead($fresh, $section);
    }
    foreach (range(1, 5) as $try) {
        $this->lessons->submitOrientationQuiz($fresh, []);
        $this->travel(61)->seconds();
    }

    $this->actingAs($fresh)->post(route('training.orientation.quiz'), ['answers' => config('training.orientation_quiz')])
        ->assertRedirect(route('training.orientation').'#quiz')
        ->assertSessionHas('status', fn (string $s) => str_contains($s, 'minutes'));
    expect($this->lessons->practicalUnlocked($fresh))->toBeFalse();
});

it('never scores two submits sent together: the second waits for the first, then meets the cooldown', function () {
    failGain($this->member);
    expect(fn () => failGain($this->member))->toThrow(QuizCooldownException::class); // back to back, no time passed
    expect(LessonProgress::sole()->quiz_score)->toBe(0);

});

it('does not score a submit while another one for the same quiz is still being checked', function () {
    // No time travel here: the lock wait uses the clock. Another request holds this member's 'mic' quiz lock.
    $lock = Cache::lock("training-quiz:{$this->member->id}:mic:lock", 10);
    $lock->get();
    expect(fn () => passLesson($this->member, 'mic'))->toThrow(LockTimeoutException::class);
    $lock->release();

    expect(LessonProgress::query()->where('lesson', 'mic')->exists())->toBeFalse();
    passLesson($this->member, 'mic'); // free again once the lock is released
    expect(LessonProgress::query()->where('lesson', 'mic')->sole()->quiz_passed_at)->not->toBeNull();
});

it('shows a failed quiz as not passed on the hub and lesson, with the % only after a pass', function () {
    failGain($this->member);
    $this->actingAs($this->member)->get(route('training.index'))->assertSee('Quiz not passed yet')->assertDontSee('Quiz 0%');
    $this->actingAs($this->member)->get($this->lessons->lessonUrl('gain'))->assertSee('Questions not passed yet');

    $this->travel(61)->seconds();
    passLesson($this->member, 'gain');
    $this->actingAs($this->member)->get(route('training.index'))->assertSee('Quiz 100%, passed');
    $this->actingAs($this->member)->get($this->lessons->lessonUrl('gain'))->assertSee('Questions passed 100%');
});

it('hides a failed orientation score on the hub', function () {
    $fresh = User::factory()->member($this->member->branch)->create();
    foreach (config('training.orientation_sections') as $section) {
        $this->lessons->markSectionRead($fresh, $section);
    }
    $this->lessons->submitOrientationQuiz($fresh, [config('training.orientation_quiz')[0]]); // 1 of 5 right

    $this->actingAs($fresh)->get(route('training.index'))->assertSee('Not passed yet')->assertDontSee('20%');
});
