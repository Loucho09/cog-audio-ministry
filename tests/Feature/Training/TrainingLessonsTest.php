<?php

use App\Exceptions\OrientationRequiredException;
use App\Exceptions\UnknownLessonException;
use App\Models\Branch;
use App\Models\LessonProgress;
use App\Models\User;
use App\Services\TrainingLessons;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->member = User::factory()->member($this->branch)->create();
    $this->lessons = app(TrainingLessons::class);
});

it('lists the seven lessons first, then the coming soon ones', function () {
    $all = $this->lessons->all();

    expect($all->pluck('key')->all())->toBe(['feedback', 'gain', 'mic', 'mute', 'signal-flow', 'eq', 'parametric-eq', 'mixer-basics', 'gain-staging', 'feedback-killer', 'monitors', 'in-ear', 'livestream', 'recording'])
        ->and($all->first()->title)->toBe('Feedback: the quick fix')
        ->and($all->first()->number)->toBe(1)
        ->and($all->where('comingSoon', true))->toHaveCount(4);
});

it('finds a lesson and refuses unknown or coming soon keys', function (string $key) {
    expect($this->lessons->find('gain')->title)->toBe('Gain for singers');
    $this->lessons->find($key);
})->with(['nope', 'monitors'])->throws(UnknownLessonException::class);

it('marks a lesson done with the date when its questions are passed and counts it in the summary', function () {
    passOrientation($this->member);
    passLesson($this->member, 'feedback');
    $progress = LessonProgress::sole();

    expect($progress->user_id)->toBe($this->member->id)
        ->and($progress->branch_id)->toBe($this->branch->id)
        ->and($progress->completed_at)->not->toBeNull()
        ->and($this->lessons->summary($this->member))->toBe(['done' => 1, 'total' => 10])
        ->and($this->lessons->progressFor($this->member)['feedback']['done'])->toBeTrue()
        ->and($this->lessons->progressFor($this->member)['gain']['done'])->toBeFalse();
});

it('saves a practice score without marking the lesson done, even at 100%', function (int $score) {
    passOrientation($this->member);
    $progress = $this->lessons->complete($this->member, 'gain', $score);

    expect($progress->best_score)->toBe($score)->and($progress->completed_at)->toBeNull()
        ->and($this->lessons->summary($this->member)['done'])->toBe(0);
})->with([59, 100]);

it('keeps the best practice score and the first done date', function () {
    passOrientation($this->member);
    $this->travelTo(now()->subDay());
    $this->lessons->complete($this->member, 'mic', 100);
    passLesson($this->member, 'mic');
    $first = LessonProgress::sole()->completed_at;
    $this->travelBack();

    $progress = $this->lessons->complete($this->member, 'mic', 40);
    $this->lessons->submitLessonQuiz($this->member, 'mic', [9, 9, 9]);
    $this->travel(61)->seconds(); // past the cooldown after a failed attempt
    passLesson($this->member, 'mic');

    expect($progress->best_score)->toBe(100)
        ->and(LessonProgress::sole()->completed_at->equalTo($first))->toBeTrue()
        ->and(LessonProgress::where('user_id', $this->member->id)->count())->toBe(1);
});

it('marks done later when a failed quiz is followed by a pass', function () {
    passOrientation($this->member);
    $this->lessons->submitLessonQuiz($this->member, 'eq', [9, 9, 9]);
    expect(LessonProgress::sole()->completed_at)->toBeNull();

    $this->travel(61)->seconds(); // past the cooldown after a failed attempt
    passLesson($this->member, 'eq');
    expect(LessonProgress::sole()->completed_at)->not->toBeNull();
});

it('refuses an unknown lesson when saving', function () {
    passOrientation($this->member);
    $this->lessons->complete($this->member, 'monitors', 100);
})->throws(UnknownLessonException::class);

it('refuses to save before the orientation is passed', function () {
    $this->lessons->complete($this->member, 'feedback', 100);
})->throws(OrientationRequiredException::class);

it('keeps progress separate per member', function () {
    $other = User::factory()->member($this->branch)->create();
    passOrientation($other);
    passLesson($other, 'feedback');

    expect($this->lessons->summary($this->member)['done'])->toBe(0)
        ->and($this->lessons->summary($other)['done'])->toBe(1);
});

it('saves progress for a super-admin without a branch', function () {
    $admin = User::factory()->superAdmin()->create(['branch_id' => null]);
    passOrientation($admin);

    expect($this->lessons->complete($admin, 'feedback', 90)->branch_id)->toBeNull();
});

it('never mass assigns the owner, branch or completion date', function () {
    $progress = (new LessonProgress)->fill(['user_id' => 99, 'branch_id' => 99, 'completed_at' => now(), 'lesson' => 'gain', 'best_score' => 10]);

    expect($progress->user_id)->toBeNull()
        ->and($progress->branch_id)->toBeNull()
        ->and($progress->completed_at)->toBeNull()
        ->and($progress->lesson)->toBe('gain');
});
