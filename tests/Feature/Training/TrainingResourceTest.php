<?php

use App\Enums\TrainingLevel;
use App\Filament\Resources\Skills\Pages\CreateSkill;
use App\Filament\Resources\Skills\Pages\EditSkill;
use App\Filament\Resources\Skills\Pages\ListSkills;
use App\Filament\Resources\TrainingRecords\Pages\CreateTrainingRecord;
use App\Filament\Resources\TrainingRecords\Pages\EditTrainingRecord;
use App\Filament\Resources\TrainingRecords\Pages\ListTrainingRecords;
use App\Models\Branch;
use App\Models\Skill;
use App\Models\TrainingRecord;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->branchA = Branch::factory()->create();
    $this->branchB = Branch::factory()->create();
    $this->admin = User::factory()->branchAdmin($this->branchA)->create();
    $this->memberA = User::factory()->member($this->branchA)->create();
    // Fixed plain name: a Faker name with an apostrophe is HTML-escaped in the page and breaks assertSee.
    $this->memberB = User::factory()->member($this->branchB)->create(['name' => 'Member Bravo']);
    $this->skill = Skill::factory()->create();
    $this->recA = TrainingRecord::factory()->create(['user_id' => $this->memberA->id, 'skill_id' => $this->skill->id]);
    $this->recB = TrainingRecord::factory()->create(['user_id' => $this->memberB->id, 'skill_id' => $this->skill->id]);
});

function trainingForm(array $over = []): array
{
    return array_merge([
        'user_id' => test()->memberA->id,
        'skill_id' => test()->skill->id,
        'level' => TrainingLevel::Assisted->value,
        'trained_on' => now()->subDay()->toDateString(),
        'trainer_is_member' => false,
        'trainer_name' => 'Outside Coach',
    ], $over);
}

it('limits a branch-admin list to their own branch', function () {
    $this->actingAs($this->admin);

    Livewire::test(ListTrainingRecords::class)
        ->assertCanSeeTableRecords([$this->recA])
        ->assertCanNotSeeTableRecords([$this->recB]);
});

it('lets a super-admin see every branch', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(ListTrainingRecords::class)->assertCanSeeTableRecords([$this->recA, $this->recB]);
});

it('hides another branch record edit page', function () {
    $this->actingAs($this->admin);

    $this->get("/admin/training-records/{$this->recB->id}/edit")->assertNotFound();
});

it('blocks members from training admin pages', function () {
    $this->actingAs($this->memberA);

    foreach (['/admin/training-records', '/admin/skills'] as $url) {
        $this->get($url)->assertRedirect(route('dashboard'))->assertSessionHas('status', 'That area is for admins.');
    }
});

it('filters the list by level', function () {
    $this->actingAs($this->admin);
    $solo = TrainingRecord::factory()->create(['user_id' => $this->memberA->id, 'level' => TrainingLevel::Solo]);

    Livewire::test(ListTrainingRecords::class)
        ->filterTable('level', 'solo')
        ->assertCanSeeTableRecords([$solo])
        ->assertCanNotSeeTableRecords([$this->recA]);
});

it('creates through the service and ignores a forged branch', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateTrainingRecord::class)
        ->fillForm(trainingForm(['branch_id' => $this->branchB->id, 'recorded_by_id' => 999]))
        ->call('create')
        ->assertHasNoFormErrors();

    $record = TrainingRecord::where('trainer_name', 'Outside Coach')->firstOrFail();
    expect($record->branch_id)->toBe($this->branchA->id)
        ->and($record->recorded_by_id)->toBe($this->admin->id);
});

it('cannot pick another branch member', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateTrainingRecord::class)
        ->fillForm(trainingForm(['user_id' => $this->memberB->id]))
        ->call('create')
        ->assertHasFormErrors(['user_id']);

    expect(TrainingRecord::where('trainer_name', 'Outside Coach')->exists())->toBeFalse();
});

it('asks for the one visible trainer field and does not save', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateTrainingRecord::class)
        ->fillForm(trainingForm(['trainer_name' => '']))
        ->call('create')
        ->assertHasFormErrors(['trainer_name' => 'required']);

    expect(TrainingRecord::count())->toBe(2);
});

it('rejects a retired skill without saving', function () {
    $this->actingAs($this->admin);
    $retired = Skill::factory()->create(['is_active' => false]);

    Livewire::test(CreateTrainingRecord::class)
        ->fillForm(trainingForm(['skill_id' => $retired->id]))
        ->call('create');

    expect(TrainingRecord::where('trainer_name', 'Outside Coach')->exists())->toBeFalse();
});

it('edits through the service and keeps the branch', function () {
    $this->actingAs($this->admin);

    Livewire::test(EditTrainingRecord::class, ['record' => $this->recA->id])
        ->fillForm(['level' => 'solo', 'branch_id' => $this->branchB->id])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->recA->refresh()->level)->toBe(TrainingLevel::Solo)
        ->and($this->recA->branch_id)->toBe($this->branchA->id);
});

it('stops an edit with no trainer', function () {
    $this->actingAs($this->admin);

    Livewire::test(EditTrainingRecord::class, ['record' => $this->recA->id])
        ->fillForm(['trainer_name' => ''])
        ->call('save')
        ->assertHasFormErrors(['trainer_name' => 'required']);

    expect($this->recA->refresh()->trainer_name)->toBe('Outside trainer');
});

it('keeps skill management for super-admin', function () {
    $this->actingAs($this->admin);

    Livewire::test(ListSkills::class)->assertSuccessful();
    $this->get('/admin/skills/create')->assertForbidden();
    $this->get("/admin/skills/{$this->skill->id}/edit")->assertForbidden();

    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(CreateSkill::class)
        ->fillForm(['name' => 'Stage Box', 'sort_order' => 3, 'is_active' => true])
        ->call('create')
        ->assertHasNoFormErrors();
    expect(Skill::where('name', 'Stage Box')->exists())->toBeTrue();
});

it('does not allow deleting a skill that has records', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(EditSkill::class, ['record' => $this->skill->id])
        ->assertActionHidden(DeleteAction::class);

    $unused = Skill::factory()->create();
    Livewire::test(EditSkill::class, ['record' => $unused->id])
        ->callAction(DeleteAction::class);

    expect(Skill::find($this->skill->id))->not->toBeNull()
        ->and(Skill::find($unused->id))->toBeNull();
});

it('halts a forged other-branch member without saving', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateTrainingRecord::class)
        ->fillForm(trainingForm(['user_id' => $this->memberB->id]))
        ->call('create');

    expect(TrainingRecord::where('trainer_name', 'Outside Coach')->exists())->toBeFalse()
        ->and(TrainingRecord::count())->toBe(2);
});

it('halts a forged other-branch trainer without saving', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateTrainingRecord::class)
        ->fillForm(trainingForm(['trainer_is_member' => true, 'trainer_id' => $this->memberB->id, 'trainer_name' => null]))
        ->call('create');

    expect(TrainingRecord::count())->toBe(2);
});

it('stores no trainer name when a trainer account is picked', function () {
    $this->actingAs($this->admin);
    $trainer = User::factory()->member($this->branchA)->create();

    Livewire::test(CreateTrainingRecord::class)
        ->fillForm(trainingForm(['trainer_is_member' => true, 'trainer_id' => $trainer->id, 'trainer_name' => 'Ignored']))
        ->call('create')
        ->assertHasNoFormErrors();

    $record = TrainingRecord::where('trainer_id', $trainer->id)->firstOrFail();
    expect($record->trainer_name)->toBeNull();
});

it('lets an old record keep a member who is no longer a member', function () {
    $this->actingAs($this->admin);
    $this->memberA->syncRoles(['branch-admin']);

    Livewire::test(EditTrainingRecord::class, ['record' => $this->recA->id])
        ->assertSchemaStateSet(['user_id' => $this->memberA->id])
        ->fillForm(['level' => 'solo'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->recA->refresh()->level)->toBe(TrainingLevel::Solo);
});

it('labels accounts with the branch for a super-admin', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(EditTrainingRecord::class, ['record' => $this->recB->id])
        ->assertSee("{$this->memberB->name} ({$this->branchB->name})");
});

it('shows only one trainer field at a time', function () {
    $this->actingAs($this->admin);

    Livewire::test(CreateTrainingRecord::class)
        ->assertFormFieldIsVisible('trainer_id')
        ->assertFormFieldIsHidden('trainer_name')
        ->fillForm(['trainer_is_member' => false])
        ->assertFormFieldIsHidden('trainer_id')
        ->assertFormFieldIsVisible('trainer_name');
});

it('keeps only the visible trainer even if both are sent', function () {
    $this->actingAs($this->admin);
    $trainer = User::factory()->member($this->branchA)->create();

    Livewire::test(CreateTrainingRecord::class)
        ->fillForm(trainingForm(['trainer_is_member' => false, 'trainer_id' => $trainer->id, 'trainer_name' => 'Outside Coach']))
        ->call('create')
        ->assertHasNoFormErrors();

    $record = TrainingRecord::where('trainer_name', 'Outside Coach')->firstOrFail();
    expect($record->trainer_id)->toBeNull();
});

it('opens an edit with the switch matching the saved trainer', function () {
    $this->actingAs($this->admin);
    $trainer = User::factory()->member($this->branchA)->create();
    $withAccount = TrainingRecord::factory()->create(['user_id' => $this->memberA->id, 'skill_id' => $this->skill->id, 'trainer_id' => $trainer->id, 'trainer_name' => null]);

    Livewire::test(EditTrainingRecord::class, ['record' => $withAccount->id])
        ->assertSchemaStateSet(['trainer_is_member' => true]);
});

it('uses plain level words', function () {
    expect(TrainingLevel::Learning->label())->toBe('Still learning')
        ->and(TrainingLevel::Assisted->label())->toBe('Can do with help')
        ->and(TrainingLevel::Solo->label())->toBe('Can do alone');
});
