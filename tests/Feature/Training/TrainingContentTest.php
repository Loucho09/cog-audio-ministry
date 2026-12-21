<?php

use App\Exceptions\UnknownLessonException;
use App\Models\Branch;
use App\Models\LessonProgress;
use App\Models\TrainingLesson;
use App\Models\TrainingQuizQuestion;
use App\Models\User;
use App\Services\TrainingLessons;
use Database\Seeders\TrainingContentSeeder;
use Illuminate\Validation\ValidationException;

// Training v2 slice 2: lesson text and questions in the database (TrainingLessons reads them, updateContent writes them).

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->member = User::factory()->member($this->branch)->create();
    $this->lessons = app(TrainingLessons::class);
    (new TrainingContentSeeder)->run(); // the migration is schema only; the Filament list or a deploy step seeds
});

/** The current content of a lesson in updateContent's shape, with overrides. */
function lessonContent(string $key, array $override = []): array
{
    $lesson = TrainingLesson::where('key', $key)->sole();

    return array_merge([
        'title' => $lesson->title, 'summary' => $lesson->summary, 'minutes' => $lesson->minutes,
        'position' => $lesson->position, 'published' => $lesson->published,
        'questions' => $lesson->questions->map(fn ($q) => [
            'question' => $q->question, 'options' => $q->options, 'correct_index' => $q->correct_index, 'active' => $q->active,
        ])->all(),
    ], $override);
}

it('seeds the database with exactly the old config and lang content, idempotently', function () {
    (new TrainingContentSeeder)->run(); // second run: no change

    expect(TrainingLesson::count())->toBe(10)->and(TrainingQuizQuestion::count())->toBe(30)
        ->and(TrainingLesson::orderBy('position')->pluck('key')->all())->toBe(array_keys(config('training.lessons')));

    foreach (config('training.lessons') as $key => $lesson) {
        $row = TrainingLesson::where('key', $key)->sole();
        expect($row->title)->toBe(__("training.lessons.{$key}.title"))
            ->and($row->summary)->toBe(__("training.lessons.{$key}.summary"))
            ->and($row->minutes)->toBe($lesson['minutes'])->and($row->published)->toBeTrue();
        foreach (trans("training.guides.{$key}.quiz") as $i => $q) {
            expect($row->questions[$i]->question)->toBe($q['q'])
                ->and($row->questions[$i]->options)->toBe(array_values($q['options']))
                ->and($row->questions[$i]->correct_index)->toBe(config("training.lesson_quiz.{$key}.{$i}"));
        }
    }
});

it('never overwrites an admin edit when the seeder runs again', function () {
    $this->lessons->updateContent('mic', lessonContent('mic', ['title' => 'Holding the mic']));

    (new TrainingContentSeeder)->run();

    expect(TrainingLesson::where('key', 'mic')->value('title'))->toBe('Holding the mic')
        ->and(TrainingQuizQuestion::count())->toBe(30);
});

it('shows members the database titles on the hub and the guide page', function () {
    $this->lessons->updateContent('gain', lessonContent('gain', ['title' => 'Gain for the worship team', 'summary' => 'Set it while they sing.']));
    passOrientation($this->member);
    $this->actingAs($this->member);

    $this->get(route('training.index'))->assertOk()->assertSee('Gain for the worship team')->assertSee('Set it while they sing.');
    $this->get(route('training.guide', 'gain'))->assertOk()->assertSee('Gain for the worship team');
});

it('renders the database questions on the guide page without the answer key', function () {
    $content = lessonContent('eq');
    $content['questions'][0]['question'] = 'Which band do you cut for mud?';
    $this->lessons->updateContent('eq', $content);
    passOrientation($this->member);

    $this->actingAs($this->member)->get(route('training.guide', 'eq'))->assertOk()
        ->assertSee('Which band do you cut for mud?')
        ->assertSee('name="answers[2]"', false)
        ->assertDontSee('correct_index')
        ->assertDontSee('"correct"', false);
});

it('hides an unpublished lesson from members but keeps their progress', function () {
    passOrientation($this->member);
    passLesson($this->member, 'mic');
    $this->lessons->updateContent('mic', lessonContent('mic', ['published' => false]));

    $dash = $this->lessons->dashboard($this->member);
    expect($this->lessons->all()->where('comingSoon', false)->pluck('key'))->not->toContain('mic')
        ->and($dash['summary'])->toMatchArray(['done' => 0, 'total' => 9])
        ->and($dash['steps_total'])->toBe(10)
        ->and($this->lessons->summary($this->member))->toBe(['done' => 0, 'total' => 9])
        ->and(LessonProgress::where('lesson', 'mic')->sole()->completed_at)->not->toBeNull();

    $this->actingAs($this->member);
    $this->get(route('training.index'))->assertOk()->assertDontSee(route('training.guide', 'mic'));
    $this->get(route('training.guide', 'mic'))->assertNotFound();
    $this->get(route('training.show', 'mic'))->assertNotFound();
    $this->post(route('training.quiz', 'mic'), ['answers' => [0, 1, 0]])->assertNotFound();
    expect(fn () => $this->lessons->find('mic'))->toThrow(UnknownLessonException::class);

    // Published again: the old progress counts once more.
    $this->lessons->updateContent('mic', lessonContent('mic', ['published' => true]));
    expect($this->lessons->summary($this->member))->toBe(['done' => 1, 'total' => 10]);
});

it('scores against the database answer key, so a changed right answer applies to the next attempt', function () {
    passOrientation($this->member);
    $content = lessonContent('gain'); // right answers [0, 1, 1]
    $content['questions'][0]['correct_index'] = 2;
    $this->lessons->updateContent('gain', $content);

    expect($this->lessons->submitLessonQuiz($this->member, 'gain', [0, 1, 1])->correct)->toBe(2)
        ->and($this->lessons->submitLessonQuiz($this->member, 'gain', [2, 1, 1])->passed)->toBeTrue();
});

it('asks only the active questions, and the request needs an answer for each one', function () {
    passOrientation($this->member);
    $content = lessonContent('gain');
    $content['questions'][2]['active'] = false;
    $this->lessons->updateContent('gain', $content);

    expect($this->lessons->questions('gain'))->toHaveCount(2);
    $this->actingAs($this->member);
    $this->post(route('training.quiz', 'gain'), quizBody('gain', ['answers' => [0, 1, 1]]))->assertSessionHasErrors('answers');
    $this->post(route('training.quiz', 'gain'), quizBody('gain', ['answers' => [0, 1]]))->assertRedirect()->assertSessionHasNoErrors();
    expect(LessonProgress::sole()->completed_at)->not->toBeNull();
});

it('never completes a lesson with no active questions, and hides its form', function () {
    passOrientation($this->member);
    // The editor refuses this for a published lesson; written straight to the table to check the defensive path.
    TrainingLesson::where('key', 'gain')->sole()->questions()->update(['active' => false]);

    expect($this->lessons->questions('gain'))->toBe([])
        ->and($this->lessons->submitLessonQuiz($this->member, 'gain', [])->passed)->toBeFalse()
        ->and(LessonProgress::sole()->completed_at)->toBeNull();
    $this->actingAs($this->member)->get(route('training.guide', 'gain'))->assertOk()
        ->assertDontSee('data-guide-quiz', false)->assertSee(__('training.guide.quiz_none'));
});

it('keeps members\' saved quiz scores when a quiz is edited', function () {
    passOrientation($this->member);
    passLesson($this->member, 'gain');
    $content = lessonContent('gain');
    $content['questions'][] = ['question' => 'A new question?', 'options' => ['Yes', 'No'], 'correct_index' => 0];
    $this->lessons->updateContent('gain', $content);

    $row = LessonProgress::sole();
    expect($row->quiz_score)->toBe(100)->and($row->quiz_passed_at)->not->toBeNull()->and($row->completed_at)->not->toBeNull()
        ->and($this->lessons->questions('gain'))->toHaveCount(4);
});

it('rejects bad content in the service, without saving', function (array $override) {
    $before = lessonContent('gain');
    $content = $before;
    foreach ($override as $path => $value) {
        data_set($content, $path, $value);
    }

    expect(fn () => $this->lessons->updateContent('gain', $content))->toThrow(ValidationException::class);
    expect(lessonContent('gain'))->toBe($before);
})->with([
    'empty title' => [['title' => '']],
    'html in title' => [['title' => '<b>Gain</b>']],
    'long summary' => [['summary' => str_repeat('a', 301)]],
    'minutes zero' => [['minutes' => 0]],
    'one option' => [['questions.0.options' => ['Only one']]],
    'six options' => [['questions.0.options' => ['a', 'b', 'c', 'd', 'e', 'f']]],
    'empty option' => [['questions.0.options.0' => '']],
    'right answer out of range' => [['questions.0.correct_index' => 3]],
    'html in question' => [['questions.0.question' => '<script>x</script>']],
    'blank title' => [['title' => '   ']],
    'blank question' => [['questions.0.question' => "  \t "]],
    'blank option' => [['questions.0.options.1' => '   ']],
    'repeated option' => [['questions.0.options.1' => ' input LEVEL ', 'questions.0.options.0' => 'Input level']],
    'published with every question off' => [['questions.0.active' => false, 'questions.1.active' => false, 'questions.2.active' => false]],
]);

it('trims text and allows the same answers in different questions', function () {
    $content = lessonContent('gain', ['title' => '  Gain basics  ']);
    $content['questions'][0]['options'] = ['Yes', 'No'];
    $content['questions'][0]['correct_index'] = 0;
    $content['questions'][1]['options'] = [' Yes', 'No '];
    $content['questions'][1]['correct_index'] = 1;
    $this->lessons->updateContent('gain', $content);

    expect(TrainingLesson::where('key', 'gain')->value('title'))->toBe('Gain basics')
        ->and($this->lessons->questions('gain')[1]['options'])->toBe(['Yes', 'No']);
});

it('saves an unpublished lesson with every question off, but will not publish it', function () {
    $content = lessonContent('gain', ['published' => false]);
    $content['questions'] = array_map(fn ($q) => ['active' => false] + $q, $content['questions']);
    $this->lessons->updateContent('gain', $content);

    expect(fn () => $this->lessons->setPublished('gain', true))->toThrow(ValidationException::class)
        ->and(TrainingLesson::where('key', 'gain')->value('published'))->toBeFalse();
});

it('rejects a quiz with no questions or more than eight', function () {
    expect(fn () => $this->lessons->updateContent('gain', lessonContent('gain', ['questions' => []])))->toThrow(ValidationException::class);

    $nine = array_fill(0, 9, ['question' => 'Q?', 'options' => ['a', 'b'], 'correct_index' => 0]);
    expect(fn () => $this->lessons->updateContent('gain', lessonContent('gain', ['questions' => $nine])))->toThrow(ValidationException::class);
});

it('never mass assigns the lesson key', function () {
    expect((new TrainingLesson)->fill(['key' => 'hacked', 'title' => 'T'])->key)->toBeNull()
        ->and(TrainingQuizQuestion::make(['correct_index' => 1])->toArray())->not->toHaveKey('correct_index');
});

it('falls back to config and lang when the content tables are empty', function () {
    TrainingLesson::query()->delete(); // questions cascade
    $lessons = app(TrainingLessons::class);
    passOrientation($this->member);

    expect($lessons->all()->where('comingSoon', false)->pluck('title', 'key')->all())
        ->toBe(collect(config('training.lessons'))->map(fn ($l, $key) => __("training.lessons.{$key}.title"))->all())
        ->and($lessons->questions('mic'))->toBe(array_map(fn ($q) => ['q' => $q['q'], 'options' => $q['options']], trans('training.guides.mic.quiz')))
        ->and($lessons->submitLessonQuiz($this->member, 'mic', config('training.lesson_quiz.mic'))->passed)->toBeTrue();
});

it('falls back to code for a lesson whose row was deleted, after the database lessons', function () {
    TrainingLesson::where('key', 'gain')->delete();
    $this->lessons->updateContent('mic', lessonContent('mic', ['title' => 'Holding the mic']));
    $lessons = app(TrainingLessons::class);
    passOrientation($this->member);

    $keys = $lessons->all()->where('comingSoon', false)->pluck('key');
    expect($keys)->toHaveCount(10)->and($keys->last())->toBe('gain')
        ->and($lessons->find('gain')->title)->toBe(__('training.lessons.gain.title'))
        ->and($lessons->find('mic')->title)->toBe('Holding the mic')
        ->and($lessons->questions('gain'))->toHaveCount(count(trans('training.guides.gain.quiz')))
        ->and($lessons->submitLessonQuiz($this->member, 'gain', config('training.lesson_quiz.gain'))->passed)->toBeTrue();
});

it('mixes partial rows with code lessons, database rows sorted by position first', function () {
    $keep = ['mic', 'gain'];
    TrainingLesson::whereNotIn('key', $keep)->delete();
    TrainingLesson::where('key', 'mic')->update(['position' => 9]);
    TrainingLesson::where('key', 'gain')->update(['position' => 1]);
    $code = array_values(array_diff(array_keys(config('training.lessons')), $keep));

    expect(app(TrainingLessons::class)->all()->where('comingSoon', false)->pluck('key')->all())->toBe(['gain', 'mic', ...$code]);
});

it('keeps every lesson number when another lesson is unpublished', function () {
    $before = $this->lessons->all()->pluck('number', 'key');
    $first = $before->keys()->first();
    $this->lessons->setPublished($first, false);

    $after = app(TrainingLessons::class)->all()->pluck('number', 'key');
    expect($after->has($first))->toBeFalse()
        ->and($after->all())->toBe($before->except($first)->all());
});

it('sends back a quiz answered on questions that changed meanwhile, without scoring', function () {
    passOrientation($this->member);
    $old = quizBody('gain', ['answers' => config('training.lesson_quiz.gain')]);
    $content = lessonContent('gain');
    $content['questions'][] = ['question' => 'A new question?', 'options' => ['Yes', 'No'], 'correct_index' => 0];
    $this->lessons->updateContent('gain', $content);
    $this->actingAs($this->member);

    $this->post(route('training.quiz', 'gain'), $old)
        ->assertRedirect(route('training.guide', 'gain'))->assertSessionHasNoErrors()
        ->assertSessionHas('status', __('training.guide.quiz_changed'));
    $this->post(route('training.quiz', 'gain'), ['answers' => config('training.lesson_quiz.gain')])
        ->assertSessionHas('status', __('training.guide.quiz_changed'));
    expect(LessonProgress::count())->toBe(0);

    $this->get(route('training.guide', 'gain'))->assertSee('name="version" value="'.app(TrainingLessons::class)->questionsVersion('gain').'"', false);
});

it('keys the quiz version with the app key, so it cannot be brute-forced into the answers', function () {
    $questions = TrainingLesson::where('key', 'gain')->sole()->questions
        ->map(fn ($q) => ['q' => $q->question, 'options' => $q->options, 'correct' => $q->correct_index])->all();

    expect($this->lessons->questionsVersion('gain'))
        ->toBe(hash_hmac('sha256', json_encode($questions), config('app.key')))
        ->not->toBe(hash('sha256', json_encode($questions)));
});

it('makes no all-done claim when no lesson is published', function () {
    passOrientation($this->member);
    foreach (array_keys(config('training.lessons')) as $key) {
        $this->lessons->setPublished($key, false);
    }

    $dash = app(TrainingLessons::class)->dashboard($this->member);
    expect($dash['stage'])->toBe('practical')->and($dash['continue_target'])->toBeNull()->and($dash['summary']['total'])->toBe(0);

    $this->actingAs($this->member);
    $this->get(route('training.index'))->assertOk()
        ->assertSee(__('training.hub.no_lessons'))
        ->assertDontSee(__('training.hub.done_note'))->assertDontSee(__('training.hub.stage_done'))
        ->assertDontSee('data-continue-link', false);
    $home = $this->get(route('dashboard'))->assertOk()->assertDontSee('data-training-banner', false);
    expect($home->getContent())->not->toMatch('/data-basic-training[\s>]/');
});

it('stops the seeder with a clear message when config and lang drift, saving nothing for that lesson', function () {
    TrainingLesson::where('key', 'gain')->delete();
    config(['training.lesson_quiz.gain' => [0]]);

    expect(fn () => (new TrainingContentSeeder)->run())->toThrow(RuntimeException::class, "lesson 'gain' question 2");
    expect(TrainingLesson::where('key', 'gain')->exists())->toBeFalse();
});
