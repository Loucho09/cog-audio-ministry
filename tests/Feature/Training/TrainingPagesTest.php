<?php

use App\Models\Branch;
use App\Models\LessonProgress;
use App\Models\User;
use App\Services\TrainingLessons;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->member = User::factory()->member($this->branch)->create();
});

it('sends guests to the login page', function (string $method, string $url) {
    $this->{$method}($url)->assertRedirect(route('login'));
    expect(LessonProgress::count())->toBe(0);
})->with([
    ['get', '/training'],
    ['get', '/training/feedback'],
    ['post', '/training/feedback/complete'],
    ['post', '/training/feedback/quiz'],
]);

it('lists every lesson with progress and the coming soon list', function () {
    passOrientation($this->member);
    passLesson($this->member, 'gain');

    $this->actingAs($this->member)->get(route('training.index'))->assertOk()
        ->assertSee('Feedback killer')->assertSee('EQ: mud and harshness')
        ->assertSee('1 of 10 done')
        ->assertSee('data-lesson="signal-flow"', false)
        ->assertSee('data-coming-soon="livestream"', false)
        ->assertDontSee(route('training.show', 'monitors'));
});

it('sends each old lesson link to its guided lesson on the mixer', function (string $key) {
    passOrientation($this->member);
    $this->actingAs($this->member)->get(route('training.show', $key))->assertRedirect(route('training.guide', $key));
    $this->actingAs($this->member)->get(route('training.guide', $key))->assertOk()
        ->assertSee('data-guide-def', false)
        ->assertDontSee('data-training-sim', false)
        ->assertSee(route('training.complete', $key));
})->with(['feedback', 'gain', 'mic', 'mute', 'signal-flow', 'eq']);

it('answers 404 for unknown and coming soon lessons', function (string $key) {
    $this->actingAs($this->member)->get("/training/{$key}")->assertNotFound();
    $this->actingAs($this->member)->post("/training/{$key}/complete", ['score' => 100])->assertNotFound();
    expect(LessonProgress::count())->toBe(0);
})->with(['nope', 'monitors']);

it('saves the practice score for the signed-in member, keeps the best one and never completes the lesson', function () {
    passOrientation($this->member);
    $this->actingAs($this->member)->post(route('training.complete', 'feedback'), ['score' => 80])
        ->assertRedirect(route('training.guide', 'feedback'))
        ->assertSessionHas('status');
    $this->actingAs($this->member)->post(route('training.complete', 'feedback'), ['score' => 20]);

    $row = LessonProgress::sole();
    expect($row->user_id)->toBe($this->member->id)
        ->and($row->branch_id)->toBe($this->branch->id)
        ->and($row->best_score)->toBe(80)
        ->and($row->completed_at)->toBeNull(); // only the server-scored questions finish a lesson
});

it('rejects a score outside 0 to 100', function (mixed $score) {
    passOrientation($this->member);
    $this->actingAs($this->member)->post(route('training.complete', 'gain'), ['score' => $score])
        ->assertSessionHasErrors('score');
    expect(LessonProgress::count())->toBe(0);
})->with([-1, 101, 'abc', null]);

it('never writes for another member, whatever the form says', function () {
    $other = User::factory()->member(Branch::factory()->create())->create();
    passOrientation($other);
    app(TrainingLessons::class)->complete($other, 'mic', 30);
    passOrientation($this->member);

    $this->actingAs($this->member)->post(route('training.complete', 'mic'), [
        'score' => 90, 'user_id' => $other->id, 'branch_id' => $other->branch_id, 'completed_at' => '2020-01-01', 'best_score' => 100,
    ])->assertRedirect();

    $mine = LessonProgress::where('user_id', $this->member->id)->sole();
    $theirs = LessonProgress::where('user_id', $other->id)->sole();
    expect($mine->best_score)->toBe(90)->and($mine->branch_id)->toBe($this->branch->id)
        ->and($theirs->best_score)->toBe(30)->and($theirs->completed_at)->toBeNull();
});

it('lets admins take the lessons too', function (string $role) {
    $admin = $role === 'super-admin'
        ? User::factory()->superAdmin()->withVerifiedRecoveryEmail()->create()
        : User::factory()->branchAdmin($this->branch)->withVerifiedRecoveryEmail()->create();
    passOrientation($admin);

    $this->actingAs($admin)->get(route('training.guide', 'eq'))->assertOk();
    $this->actingAs($admin)->post(route('training.complete', 'eq'), ['score' => 100])->assertRedirect();
    $this->actingAs($admin)->post(route('training.quiz', 'eq'), quizBody('eq', ['answers' => config('training.lesson_quiz.eq')]))->assertRedirect();
    expect(LessonProgress::where('user_id', $admin->id)->sole()->completed_at)->not->toBeNull();
})->with(['branch-admin', 'super-admin']);

it('blocks an account without a ministry role', function () {
    $nobody = User::factory()->create(['branch_id' => $this->branch->id]);

    $this->actingAs($nobody)->get(route('training.index'))->assertForbidden();
    $this->actingAs($nobody)->post(route('training.complete', 'gain'), ['score' => 100])->assertForbidden();
    expect(LessonProgress::count())->toBe(0);
});

it('shows a NEW banner with Start training to a member who has not started', function () {
    $response = $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertSee('data-training-banner', false)
        ->assertSee('Virtual Basic Training is open')
        ->assertSee('Start training')
        ->assertSee('data-training-banner-link', false)
        ->assertSee('href="'.route('training.orientation'), false);

    expect($response->getContent())->not->toMatch('/data-basic-training[\s>]/');
});

it('shows the banner beside the next duty, which leads the member home', function () {
    $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertSeeInOrder(['data-next-duty', 'data-training-banner'], false);
});

it('shows the banner on the home only, not on the menu pages', function () {
    $this->actingAs($this->member)->get(route('member.page', 'training'))->assertOk()
        ->assertDontSee('data-training-banner', false);
});

it('shows the orientation progress in the banner until it is passed', function () {
    app(TrainingLessons::class)->markSectionRead($this->member, 'intro');

    $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertSee('data-training-banner', false)
        ->assertSee('Virtual Basic Training is open')
        ->assertSee('Pick up where you left off')
        ->assertSee('1 of 6 parts read')
        ->assertSee('0 of 11 steps')
        ->assertSee('aria-valuenow="0"', false)
        ->assertSee('Continue training')
        ->assertDontSee('Start training')
        ->assertSee(route('training.orientation').'#section-equipment', false);
});

it('shows the percentage and continues to the next lesson once orientation is passed', function () {
    passOrientation($this->member);
    passLesson($this->member, 'feedback');

    $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertSee('18%')
        ->assertSee('Stage 2 · Practice lessons · 2 of 11 steps') // the label and the bar count the same steps
        ->assertSee('<span>2 of 11 steps</span>', false)
        ->assertSee('aria-valuenow="18"', false)
        ->assertDontSee('1 of 10 done')
        ->assertSee('Continue training')
        ->assertSee(route('training.guide', 'gain'));
});

it('drops the banner and shows the small card when every step is done', function () {
    passOrientation($this->member);
    $lessons = app(TrainingLessons::class);
    foreach ($lessons->progressFor($this->member)->keys() as $key) {
        passLesson($this->member, $key);
    }

    $html = $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertSee('data-basic-training', false)
        ->assertSee('data-basic-training-link', false)
        ->assertSee('All lessons done. Well done!')
        ->assertSee('Open lessons')
        ->getContent();

    expect($html)->not->toMatch('/data-training-banner[\s>]/');
});

it('hides the small card when orientation is passed but no lessons are ready yet', function () {
    passOrientation($this->member);
    config(['training.lessons' => []]);

    $html = $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertDontSee('0 of 0')
        ->getContent();

    expect($html)->not->toMatch('/data-training-banner[\s>]/')
        ->not->toMatch('/data-basic-training[\s>]/');
});

it('shows no training link to an account without a ministry role', function () {
    $nobody = User::factory()->create(['branch_id' => $this->branch->id]);

    $html = $this->actingAs($nobody)->get(route('dashboard'))->assertOk()
        ->assertDontSee(route('training.orientation'), false)
        ->getContent();

    expect($html)->not->toMatch('/data-training-banner[\s>]/')
        ->not->toMatch('/data-basic-training[\s>]/');
});

it('shows the question score, not a practice 0%, for a lesson finished through the questions alone', function () {
    passOrientation($this->member);
    passLesson($this->member, 'gain');

    $this->actingAs($this->member)->get(route('training.index'))->assertOk()
        ->assertSee('Best score 100%')
        ->assertDontSee('Best score 0%')
        ->assertDontSee('Best score %');
});
