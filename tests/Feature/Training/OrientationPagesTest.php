<?php

use App\Models\Branch;
use App\Models\User;
use App\Services\TrainingLessons;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->member = User::factory()->member($this->branch)->create();
    $this->lessons = app(TrainingLessons::class);
    $this->readAll = function (): void {
        foreach (config('training.orientation_sections') as $section) {
            $this->lessons->markSectionRead($this->member, $section);
        }
    };
});

it('shows the six parts with progress and resumes at the first unread part', function () {
    $this->lessons->markSectionRead($this->member, 'intro');

    $this->actingAs($this->member)->get(route('training.orientation'))->assertOk()
        ->assertSee('1 of 6 parts read')
        ->assertSee('Safety first')
        ->assertSee('data-orientation-section="guidelines"', false)
        ->assertSee('href="#section-equipment"', false)
        ->assertSee(route('training.orientation.read', 'equipment'))
        ->assertDontSee(route('training.orientation.read', 'intro'));
});

it('keeps the quiz locked with no form until every part is read', function () {
    $this->lessons->markSectionRead($this->member, 'intro');

    $this->actingAs($this->member)->get(route('training.orientation'))->assertOk()
        ->assertSee('data-orientation-quiz-locked', false)
        ->assertDontSee('data-orientation-quiz-form', false)
        ->assertDontSee(route('training.orientation.quiz'));
});

it('shows the quiz questions once every part is read, without the answer key', function () {
    ($this->readAll)();

    $this->actingAs($this->member)->get(route('training.orientation'))->assertOk()
        ->assertSee('data-orientation-quiz-form', false)
        ->assertSee(route('training.orientation.quiz'))
        ->assertSee('name="answers[4]"', false)
        ->assertSee('Where should drinks be kept?')
        ->assertDontSee(json_encode(config('training.orientation_quiz')), false)
        ->assertDontSee('data-orientation-quiz-locked', false);
});

it('shows the pass mark, never the score, and a retry after a failed quiz', function () {
    ($this->readAll)();
    $wrong = array_map(fn (int $a) => $a === 0 ? 1 : 0, config('training.orientation_quiz'));

    $this->actingAs($this->member)->followingRedirects()
        ->post(route('training.orientation.quiz'), ['answers' => $wrong])->assertOk()
        ->assertSee('data-orientation-result="fail"', false)
        ->assertSee('Not passed yet. You need 70% to pass.')
        ->assertDontSee('You scored')
        ->assertSee('Try the quiz again')
        ->assertSee('data-orientation-quiz-form', false)
        ->assertDontSee('data-orientation-unlocked', false);
});

it('unlocks practical training after a pass and opens the lesson links', function () {
    ($this->readAll)();

    $this->actingAs($this->member)->followingRedirects()
        ->post(route('training.orientation.quiz'), ['answers' => config('training.orientation_quiz')])->assertOk()
        ->assertSee('data-orientation-result="pass"', false)
        ->assertSee('Practical training unlocked')
        ->assertDontSee('data-orientation-quiz-form', false);

    $index = $this->actingAs($this->member)->get(route('training.index'))->assertOk()
        ->assertDontSee('data-orientation-locked', false)
        ->assertDontSee('data-lesson-locked', false);
    foreach (array_keys(config('training.lessons')) as $key) {
        $index->assertSee(app(TrainingLessons::class)->lessonUrl($key)); // guided lessons open training.guide
    }
});

it('shows locked lesson cards with no links before the orientation is passed', function () {
    $index = $this->actingAs($this->member)->get(route('training.index'))->assertOk()
        ->assertSee('data-lesson-locked', false)
        ->assertSee('Start orientation')
        ->assertSee(route('training.orientation').'#section-intro', false);
    foreach (array_keys(config('training.lessons')) as $key) {
        $index->assertDontSee(route('training.show', $key));
    }
});

it('points the index button at the quiz once every part is read', function () {
    ($this->readAll)();

    $this->actingAs($this->member)->get(route('training.index'))->assertOk()
        ->assertSee('Take the quiz')
        ->assertSee(route('training.orientation').'#quiz', false);
});

it('sends guests to login and blocks accounts without a ministry role', function () {
    $this->get(route('training.orientation'))->assertRedirect(route('login'));

    $nobody = User::factory()->create(['branch_id' => $this->branch->id]);
    $this->actingAs($nobody)->get(route('training.orientation'))->assertForbidden();
});

it('lets admins open the orientation too', function (string $role) {
    $admin = $role === 'super-admin'
        ? User::factory()->superAdmin()->withVerifiedRecoveryEmail()->create()
        : User::factory()->branchAdmin($this->branch)->withVerifiedRecoveryEmail()->create();

    $this->actingAs($admin)->get(route('training.orientation'))->assertOk()->assertSee('0 of 6 parts read');
})->with(['branch-admin', 'super-admin']);
