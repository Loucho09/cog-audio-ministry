<?php

use App\Filament\Resources\TrainingLessons\Pages\EditTrainingLesson;
use App\Filament\Resources\TrainingLessons\Pages\ListTrainingLessons;
use App\Filament\Resources\TrainingLessons\TrainingLessonResource;
use App\Models\Branch;
use App\Models\TrainingLesson;
use App\Models\User;
use App\Services\TrainingLessons;
use Database\Seeders\TrainingContentSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

// Training v2 slice 2: the lesson text and questions editor. Super-admin only; no create, no delete.

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->branch = Branch::factory()->create();
    $this->super = User::factory()->superAdmin()->create();
    (new TrainingContentSeeder)->run();
    $this->gain = TrainingLesson::where('key', 'gain')->sole();
});

it('lets only the super-admin open the lesson editor', function () {
    $index = TrainingLessonResource::getUrl('index');
    $edit = TrainingLessonResource::getUrl('edit', ['record' => $this->gain]);

    $this->actingAs($this->super)->get($index)->assertOk()->assertSee('Gain for singers');
    $this->actingAs($this->super)->get($edit)->assertOk();

    $admin = User::factory()->branchAdmin($this->branch)->create();
    $this->actingAs($admin)->get($index)->assertForbidden();
    $this->actingAs($admin)->get($edit)->assertForbidden();

    $member = User::factory()->member($this->branch)->create();
    $this->actingAs($member)->get($index)->assertRedirect(route('dashboard'));
    $this->actingAs($member)->get($edit)->assertRedirect(route('dashboard'));

    auth()->logout();
    $this->get($index)->assertRedirect();
});

it('has no way to add or delete a lesson', function () {
    $this->actingAs($this->super);

    expect(TrainingLessonResource::canCreate())->toBeFalse()
        ->and(TrainingLessonResource::canDelete($this->gain))->toBeFalse()
        ->and(array_keys(TrainingLessonResource::getPages()))->toBe(['index', 'edit']);
    Livewire::test(ListTrainingLessons::class)->assertOk()->assertCountTableRecords(10);
});

it('saves an edit that members then see', function () {
    $this->actingAs($this->super);

    Livewire::test(EditTrainingLesson::class, ['record' => $this->gain->getRouteKey()])
        ->assertSchemaStateSet(['title' => 'Gain for singers'])
        ->fillForm([
            'title' => 'Gain for the worship team',
            'minutes' => 7,
            'questions' => [
                ['question' => 'What does gain set?', 'options' => [['option' => 'Input level'], ['option' => 'Room level']], 'correct' => 1, 'active' => true],
                ['question' => 'Red on the meter means?', 'options' => [['option' => 'Fine'], ['option' => 'Clipping'], ['option' => 'Muted']], 'correct' => 2, 'active' => true],
            ],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    $lessons = app(TrainingLessons::class);
    expect($lessons->find('gain')->title)->toBe('Gain for the worship team')
        ->and($lessons->find('gain')->minutes)->toBe(7)
        ->and($lessons->questions('gain'))->toBe([
            ['q' => 'What does gain set?', 'options' => ['Input level', 'Room level']],
            ['q' => 'Red on the meter means?', 'options' => ['Fine', 'Clipping', 'Muted']],
        ])
        ->and($this->gain->questions()->pluck('correct_index')->all())->toBe([0, 1]);
});

it('saves an untouched lesson without changing it (the form fills from the database)', function () {
    $this->actingAs($this->super);
    $before = app(TrainingLessons::class)->questions('gain');
    $answers = $this->gain->questions()->pluck('correct_index')->all();

    Livewire::test(EditTrainingLesson::class, ['record' => $this->gain->getRouteKey()])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(TrainingLessons::class)->questions('gain'))->toBe($before)
        ->and($this->gain->questions()->pluck('correct_index')->all())->toBe($answers);
});

it('refuses invalid lesson content in the form', function (array $data, array $errors) {
    $this->actingAs($this->super);

    Livewire::test(EditTrainingLesson::class, ['record' => $this->gain->getRouteKey()])
        ->fillForm($data)
        ->call('save')
        ->assertHasFormErrors($errors);

    expect($this->gain->fresh()->title)->toBe('Gain for singers');
})->with([
    'empty title' => [['title' => ''], ['title']],
    'html in title' => [['title' => '<b>Gain</b>'], ['title']],
    'minutes too high' => [['minutes' => 99], ['minutes']],
    'no questions' => [['questions' => []], ['questions']],
    'one option' => [['questions' => [['question' => 'Q?', 'options' => [['option' => 'Only']], 'correct' => 1, 'active' => true]]], ['questions.0.options']],
    'repeated answer' => [['questions' => [['question' => 'Q?', 'options' => [['option' => 'Yes'], ['option' => ' yes']], 'correct' => 1, 'active' => true]]], ['questions.0.options']],
    'blank question' => [['questions' => [['question' => '   ', 'options' => [['option' => 'a'], ['option' => 'b']], 'correct' => 1, 'active' => true]]], ['questions.0.question']],
    'published, no question asked' => [['published' => true, 'questions' => [['question' => 'Q?', 'options' => [['option' => 'a'], ['option' => 'b']], 'correct' => 1, 'active' => false]]], ['questions']],
]);

it('refuses a right answer that is not one of the answers', function () {
    $this->actingAs($this->super);

    Livewire::test(EditTrainingLesson::class, ['record' => $this->gain->getRouteKey()])
        ->fillForm(['questions' => [['question' => 'Q?', 'options' => [['option' => 'a'], ['option' => 'b']], 'correct' => 4, 'active' => true]]])
        ->call('save')
        ->assertHasFormErrors(['questions.0.correct']);

    expect($this->gain->questions()->count())->toBe(3);
});

it('hides a lesson from members when the super-admin unpublishes it on the list', function () {
    $this->actingAs($this->super);

    Livewire::test(ListTrainingLessons::class)->call('updateTableColumnState', 'published', (string) $this->gain->getKey(), false);

    expect($this->gain->fresh()->published)->toBeFalse()
        ->and(app(TrainingLessons::class)->all()->pluck('key'))->not->toContain('gain');
});

it('forbids the list and edit pages to a branch-admin and a member', function (string $role) {
    $user = $role === 'branch-admin' ? User::factory()->branchAdmin($this->branch)->create() : User::factory()->member($this->branch)->create();
    TrainingLesson::where('key', '!=', 'gain')->delete(); // a forbidden visit must not seed them back

    Livewire::actingAs($user)->test(ListTrainingLessons::class)->assertForbidden();
    Livewire::actingAs($user)->test(EditTrainingLesson::class, ['record' => $this->gain->getRouteKey()])->assertForbidden();

    expect(TrainingLesson::count())->toBe(1)->and($this->gain->fresh()->published)->toBeTrue();
})->with(['branch-admin', 'member']);

it('adds any missing lesson rows when the super-admin opens the list', function () {
    TrainingLesson::where('key', 'gain')->delete();

    Livewire::actingAs($this->super)->test(ListTrainingLessons::class)->assertOk()->assertCountTableRecords(10);
    expect(TrainingLesson::where('key', 'gain')->exists())->toBeTrue();
});

it('refuses to publish from the list a lesson with no question asked', function () {
    $this->actingAs($this->super);
    $this->gain->update(['published' => false]);
    $this->gain->questions()->update(['active' => false]);

    Livewire::test(ListTrainingLessons::class)
        ->call('updateTableColumnState', 'published', (string) $this->gain->getKey(), true)
        ->assertNotified(__('training.admin.not_published'));

    expect($this->gain->fresh()->published)->toBeFalse();
});

it('clears the right answer when an answer is deleted, so the admin picks it again', function () {
    $this->actingAs($this->super);

    $page = Livewire::test(EditTrainingLesson::class, ['record' => $this->gain->getRouteKey()])
        ->fillForm(['questions' => [['question' => 'Q?', 'options' => [['option' => 'a'], ['option' => 'b'], ['option' => 'c']], 'correct' => 3, 'active' => true]]]);
    $question = array_key_first($page->get('data.questions'));
    $option = array_key_first($page->get("data.questions.{$question}.options"));

    $page->assertSchemaStateSet(["questions.{$question}.correct" => 3])
        ->callAction(TestAction::make('delete')->schemaComponent("questions.{$question}.options")->arguments(['item' => $option]))
        ->assertSchemaStateSet(["questions.{$question}.correct" => null]);
});

it('refuses toggle, reorder and save when the session is no longer a super-admin', function (string $role) {
    $user = $role === 'branch-admin' ? User::factory()->branchAdmin($this->branch)->create() : User::factory()->member($this->branch)->create();
    $order = TrainingLesson::orderBy('position')->pluck('id')->map(fn ($id) => (string) $id)->all();

    $list = Livewire::actingAs($this->super)->test(ListTrainingLessons::class);
    $edit = Livewire::actingAs($this->super)->test(EditTrainingLesson::class, ['record' => $this->gain->getRouteKey()])->fillForm(['title' => 'Hacked']);
    $this->actingAs($user);

    $list->call('updateTableColumnState', 'published', (string) $this->gain->getKey(), false)->assertForbidden();
    Livewire::actingAs($this->super)->test(ListTrainingLessons::class)->tap(fn () => $this->actingAs($user))
        ->call('reorderTable', array_reverse($order))->assertForbidden();
    $edit->call('save')->assertForbidden();

    expect($this->gain->fresh())->published->toBeTrue()->title->toBe('Gain for singers')
        ->and(TrainingLesson::orderBy('position')->pluck('id')->map(fn ($id) => (string) $id)->all())->toBe($order);
})->with(['branch-admin', 'member']);

it('lets the super-admin reorder lessons on the list', function () {
    $order = TrainingLesson::orderBy('position')->pluck('id')->map(fn ($id) => (string) $id)->all();

    Livewire::actingAs($this->super)->test(ListTrainingLessons::class)->call('reorderTable', array_reverse($order));

    expect(TrainingLesson::orderBy('position')->pluck('id')->map(fn ($id) => (string) $id)->all())->toBe(array_reverse($order));
});
