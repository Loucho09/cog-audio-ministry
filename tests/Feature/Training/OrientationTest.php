<?php

use App\Exceptions\OrientationRequiredException;
use App\Exceptions\UnknownLessonException;
use App\Models\Branch;
use App\Models\LessonProgress;
use App\Models\OrientationProgress;
use App\Models\User;
use App\Services\TrainingLessons;
use Illuminate\Database\Eloquent\MassAssignmentException;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->member = User::factory()->member($this->branch)->create();
    $this->lessons = app(TrainingLessons::class);
    $this->readAll = function (User $user): void {
        foreach (config('training.orientation_sections') as $section) {
            $this->lessons->markSectionRead($user, $section);
        }
    };
});

it('lists the six sections a to f without the quiz answers', function () {
    $sections = $this->lessons->orientation();

    expect($sections->keys()->all())->toBe(['a', 'b', 'c', 'd', 'e', 'f'])
        ->and($sections->pluck('key')->all())->toBe(['intro', 'equipment', 'audio-basics', 'safety', 'platform', 'guidelines'])
        ->and($sections['d']['title'])->toBe('Safety first')
        ->and($sections->first())->not->toHaveKey('answer');
});

it('tracks sections read once each and refuses unknown ones', function () {
    $this->lessons->markSectionRead($this->member, 'intro');
    $this->lessons->markSectionRead($this->member, 'intro');
    $this->lessons->markSectionRead($this->member, 'safety');

    $status = $this->lessons->orientationStatus($this->member);
    expect($status['sections_read'])->toBe(['intro', 'safety'])
        ->and($status['read'])->toBe(2)->and($status['total'])->toBe(6)
        ->and(OrientationProgress::count())->toBe(1);

    $this->lessons->markSectionRead($this->member, 'nope');
})->throws(UnknownLessonException::class);

it('refuses the quiz until every section is read', function () {
    $this->lessons->markSectionRead($this->member, 'intro');
    $this->lessons->submitOrientationQuiz($this->member, config('training.orientation_quiz'));
})->throws(OrientationRequiredException::class);

it('scores right and wrong answers on the server', function () {
    ($this->readAll)($this->member);
    $key = config('training.orientation_quiz');

    $all = $this->lessons->submitOrientationQuiz($this->member, $key);
    expect($all->score)->toBe(100)->and($all->passed)->toBeTrue();

    $wrong = array_map(fn (int $a) => $a === 0 ? 1 : 0, $key);
    $none = $this->lessons->submitOrientationQuiz($this->member, $wrong);
    expect($none->score)->toBe(0)->and($none->passed)->toBeFalse();
    $this->travel(61)->seconds(); // past the cooldown after a failed attempt

    $partial = $this->lessons->submitOrientationQuiz($this->member, array_slice($key, 0, 3)); // 3 of 5, rest missing
    expect($partial->score)->toBe(60)->and($partial->passed)->toBeFalse()
        ->and($this->lessons->orientationStatus($this->member)['best_score'])->toBe(100);
});

it('uses the configured pass mark', function () {
    config(['training.orientation_pass' => 60]);
    ($this->readAll)($this->member);

    $result = $this->lessons->submitOrientationQuiz($this->member, array_slice(config('training.orientation_quiz'), 0, 3));

    expect($result->passed)->toBeTrue()->and($this->lessons->practicalUnlocked($this->member))->toBeTrue();
});

it('keeps the first pass date and never un-completes', function () {
    ($this->readAll)($this->member);
    $this->travelTo(now()->subDay());
    $this->lessons->submitOrientationQuiz($this->member, config('training.orientation_quiz'));
    $first = OrientationProgress::sole()->completed_at;
    $this->travelBack();

    $this->lessons->submitOrientationQuiz($this->member, []);
    $this->travel(61)->seconds(); // past the cooldown after a failed attempt
    $this->lessons->submitOrientationQuiz($this->member, config('training.orientation_quiz'));

    expect(OrientationProgress::sole()->completed_at->equalTo($first))->toBeTrue()
        ->and($this->lessons->practicalUnlocked($this->member))->toBeTrue();
});

it('keeps orientation separate per member', function () {
    $other = User::factory()->member(Branch::factory()->create())->create();
    passOrientation($other);

    expect($this->lessons->practicalUnlocked($this->member))->toBeFalse()
        ->and($this->lessons->orientationStatus($this->member)['read'])->toBe(0)
        ->and($this->lessons->practicalUnlocked($other))->toBeTrue();
});

it('points Continue at the next section, then the quiz, then the next lesson', function () {
    expect($this->lessons->continueTarget($this->member))->toBe(['type' => 'orientation', 'key' => 'intro']);

    $this->lessons->markSectionRead($this->member, 'intro');
    expect($this->lessons->continueTarget($this->member))->toBe(['type' => 'orientation', 'key' => 'equipment']);

    ($this->readAll)($this->member);
    expect($this->lessons->continueTarget($this->member))->toBe(['type' => 'quiz', 'key' => null]);

    $this->lessons->submitOrientationQuiz($this->member, config('training.orientation_quiz'));
    passLesson($this->member, 'feedback');
    expect($this->lessons->continueTarget($this->member))->toBe(['type' => 'lesson', 'key' => 'gain']);

    foreach (config('training.lessons') as $key => $lesson) {
        passLesson($this->member, $key);
    }
    expect($this->lessons->continueTarget($this->member))->toBeNull()
        ->and($this->lessons->continueUrl($this->member))->toBe(route('training.index'));
});

it('does not 500 on reading a section once orientation is passed and every lesson is done', function () {
    passOrientation($this->member);
    foreach (config('training.lessons') as $key => $lesson) {
        passLesson($this->member, $key);
    }

    $this->actingAs($this->member)->post(route('training.orientation.read', 'intro'))
        ->assertRedirect(route('training.orientation').'#quiz');
});

it('never mass assigns orientation progress', function () {
    (new OrientationProgress)->fill(['user_id' => 9, 'sections_read' => ['intro'], 'best_score' => 100, 'completed_at' => now()]);
})->throws(MassAssignmentException::class);

// HTTP

it('blocks lesson pages and saving until orientation is passed, then allows them', function () {
    $this->actingAs($this->member)->get(route('training.show', 'gain'))->assertForbidden();
    $this->actingAs($this->member)->post(route('training.complete', 'gain'), ['score' => 100])->assertForbidden();
    expect(LessonProgress::count())->toBe(0);

    passOrientation($this->member);

    $this->actingAs($this->member)->get(route('training.show', 'gain'))->assertRedirect(route('training.guide', 'gain'));
    $this->actingAs($this->member)->get(route('training.guide', 'gain'))->assertOk();
    $this->actingAs($this->member)->post(route('training.complete', 'gain'), ['score' => 100])->assertRedirect();
    expect(LessonProgress::count())->toBe(1);
});

it('still loads the lesson list before orientation, with the locked note', function () {
    $this->actingAs($this->member)->get(route('training.index'))->assertOk()
        ->assertSee('data-orientation-locked', false)
        ->assertSee('0 of 6 parts read');

    passOrientation($this->member);
    $this->actingAs($this->member)->get(route('training.index'))->assertOk()
        ->assertDontSee('data-orientation-locked', false);
});

it('marks sections and scores the quiz for the signed-in member only', function () {
    $other = User::factory()->member($this->branch)->create();

    $sections = array_values(config('training.orientation_sections'));
    foreach ($sections as $i => $section) {
        $next = isset($sections[$i + 1]) ? 'section-'.$sections[$i + 1] : 'quiz';
        $this->actingAs($this->member)->post(route('training.orientation.read', $section), ['user_id' => $other->id])
            ->assertRedirect(route('training.orientation').'#'.$next);
    }
    $this->actingAs($this->member)->post(route('training.orientation.quiz'), [
        'answers' => config('training.orientation_quiz'), 'user_id' => $other->id, 'score' => 0,
    ])->assertRedirect(route('training.orientation').'#quiz')->assertSessionHas('status');

    expect($this->lessons->practicalUnlocked($this->member))->toBeTrue()
        ->and(OrientationProgress::where('user_id', $other->id)->exists())->toBeFalse();
});

it('answers 403 for the quiz before every section is read, 404 for an unknown section', function () {
    $this->actingAs($this->member)->post(route('training.orientation.quiz'), ['answers' => [0, 0, 0, 0, 0]])->assertForbidden();
    $this->actingAs($this->member)->post('/training/orientation/nope/read')->assertNotFound();
    expect(OrientationProgress::count())->toBe(0);
});

it('rejects a quiz without answers', function (mixed $answers) {
    ($this->readAll)($this->member);
    $this->actingAs($this->member)->post(route('training.orientation.quiz'), ['answers' => $answers])->assertSessionHasErrors();
    expect(OrientationProgress::sole()->best_score)->toBeNull();
})->with([null, 'abc', [['x']]]);

it('sends guests to login and blocks accounts without a ministry role', function () {
    $this->post(route('training.orientation.read', 'intro'))->assertRedirect(route('login'));
    $this->post(route('training.orientation.quiz'))->assertRedirect(route('login'));

    $nobody = User::factory()->create(['branch_id' => $this->branch->id]);
    $this->actingAs($nobody)->post(route('training.orientation.read', 'intro'))->assertForbidden();
    $this->actingAs($nobody)->post(route('training.orientation.quiz'), ['answers' => [0]])->assertForbidden();
    expect(OrientationProgress::count())->toBe(0);
});

it('lets admins take the orientation too', function (string $role) {
    $admin = $role === 'super-admin'
        ? User::factory()->superAdmin()->withVerifiedRecoveryEmail()->create()
        : User::factory()->branchAdmin($this->branch)->withVerifiedRecoveryEmail()->create();

    $this->actingAs($admin)->post(route('training.orientation.read', 'intro'))->assertRedirect();
    expect($this->lessons->orientationStatus($admin)['read'])->toBe(1);
})->with(['branch-admin', 'super-admin']);
