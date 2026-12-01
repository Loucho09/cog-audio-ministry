<?php

use App\Enums\TrainingLevel;
use App\Exceptions\TrainingRecordException;
use App\Models\Branch;
use App\Models\Skill;
use App\Models\TrainingRecord;
use App\Models\User;
use App\Services\TrainingRecordService;
use Carbon\CarbonImmutable;

beforeEach(function () {
    $this->service = app(TrainingRecordService::class);
    $this->branchA = Branch::factory()->create();
    $this->branchB = Branch::factory()->create();
    $this->admin = User::factory()->branchAdmin($this->branchA)->create();
    $this->member = User::factory()->member($this->branchA)->create();
    $this->skill = Skill::factory()->create();
    $this->day = CarbonImmutable::today()->subDays(3);
});

it('records a training and copies the branch from the member', function () {
    $record = $this->service->record($this->admin, $this->member, $this->skill, TrainingLevel::Assisted, $this->day, null, 'Pastor Outside', 'Went well');

    expect($record)->toBeInstanceOf(TrainingRecord::class)
        ->and($record->exists)->toBeTrue()
        ->and($record->branch_id)->toBe($this->branchA->id)
        ->and($record->user_id)->toBe($this->member->id)
        ->and($record->recorded_by_id)->toBe($this->admin->id)
        ->and($record->level)->toBe(TrainingLevel::Assisted)
        ->and($record->trained_on->toDateString())->toBe($this->day->toDateString())
        ->and($record->trainer_name)->toBe('Pastor Outside')
        ->and($record->notes)->toBe('Went well');
});

it('accepts a same-branch member as trainer', function () {
    $trainer = User::factory()->member($this->branchA)->create();

    $record = $this->service->record($this->admin, $this->member, $this->skill, TrainingLevel::Learning, $this->day, $trainer);

    expect($record->trainer_id)->toBe($trainer->id);
});

it('accepts today as the training date', function () {
    $record = $this->service->record($this->admin, $this->member, $this->skill, TrainingLevel::Solo, CarbonImmutable::today(), null, 'Outside');

    expect($record->exists)->toBeTrue();
});

it('rejects a member from another branch', function () {
    $other = User::factory()->member($this->branchB)->create();

    $this->service->record($this->admin, $other, $this->skill, TrainingLevel::Solo, $this->day, null, 'Outside');
})->throws(TrainingRecordException::class);

it('rejects a member with no branch', function () {
    $nobody = User::factory()->create(['branch_id' => null]);

    $this->service->record($this->admin, $nobody, $this->skill, TrainingLevel::Solo, $this->day, null, 'Outside');
})->throws(TrainingRecordException::class);

it('rejects an actor with no branch who is not a super-admin', function () {
    $actor = User::factory()->create(['branch_id' => null]);

    $this->service->record($actor, $this->member, $this->skill, TrainingLevel::Solo, $this->day, null, 'Outside');
})->throws(TrainingRecordException::class);

it('rejects an inactive skill', function () {
    $this->service->record($this->admin, $this->member, Skill::factory()->inactive()->create(), TrainingLevel::Solo, $this->day, null, 'Outside');
})->throws(TrainingRecordException::class);

it('rejects a future date', function () {
    $this->service->record($this->admin, $this->member, $this->skill, TrainingLevel::Solo, CarbonImmutable::today()->addDay(), null, 'Outside');
})->throws(TrainingRecordException::class);

it('requires a trainer or a trainer name', function () {
    $this->service->record($this->admin, $this->member, $this->skill, TrainingLevel::Solo, $this->day);
})->throws(TrainingRecordException::class);

it('treats a blank trainer name as missing', function () {
    $this->service->record($this->admin, $this->member, $this->skill, TrainingLevel::Solo, $this->day, null, '   ');
})->throws(TrainingRecordException::class);

it('rejects a trainer from another branch', function () {
    $trainer = User::factory()->member($this->branchB)->create();

    $this->service->record($this->admin, $this->member, $this->skill, TrainingLevel::Solo, $this->day, $trainer);
})->throws(TrainingRecordException::class);

it('allows a super-admin as trainer for any branch', function () {
    $trainer = User::factory()->superAdmin()->create();

    $record = $this->service->record($this->admin, $this->member, $this->skill, TrainingLevel::Solo, $this->day, $trainer);

    expect($record->trainer_id)->toBe($trainer->id);
});

it('lets a super-admin record for any branch', function () {
    $super = User::factory()->superAdmin()->create();
    $other = User::factory()->member($this->branchB)->create();

    $record = $this->service->record($super, $other, $this->skill, TrainingLevel::Solo, $this->day, null, 'Outside');

    expect($record->branch_id)->toBe($this->branchB->id)->and($record->recorded_by_id)->toBe($super->id);
});

it('updates a record under the same rules', function () {
    $record = $this->service->record($this->admin, $this->member, $this->skill, TrainingLevel::Learning, $this->day, null, 'Outside');

    $updated = $this->service->update($this->admin, $record, ['level' => TrainingLevel::Solo, 'notes' => 'Fixed']);

    expect($updated->level)->toBe(TrainingLevel::Solo)
        ->and($updated->notes)->toBe('Fixed')
        ->and($record->fresh()->level)->toBe(TrainingLevel::Solo);
});

it('accepts a level given as a string when updating', function () {
    $record = TrainingRecord::factory()->create(['user_id' => $this->member->id]);

    $updated = $this->service->update($this->admin, $record, ['level' => 'assisted']);

    expect($updated->level)->toBe(TrainingLevel::Assisted);
});

it('rejects an update by an admin of another branch', function () {
    $record = TrainingRecord::factory()->create(['user_id' => $this->member->id]);
    $outsider = User::factory()->branchAdmin($this->branchB)->create();

    $this->service->update($outsider, $record, ['notes' => 'Hijack']);
})->throws(TrainingRecordException::class);

it('rejects an update that breaks a rule', function (array $changes) {
    $record = TrainingRecord::factory()->create(['user_id' => $this->member->id]);

    $this->service->update($this->admin, $record, $changes);
})->with([
    'future date' => [fn () => ['trained_on' => CarbonImmutable::today()->addDays(2)]],
    'inactive skill' => [fn () => ['skill_id' => Skill::factory()->inactive()->create()->id]],
    'no trainer at all' => [fn () => ['trainer_id' => null, 'trainer_name' => null]],
])->throws(TrainingRecordException::class);

it('rejects moving a record to a member of another branch', function () {
    $record = TrainingRecord::factory()->create(['user_id' => $this->member->id]);
    $other = User::factory()->member($this->branchB)->create();

    $this->service->update($this->admin, $record, ['user_id' => $other->id]);
})->throws(TrainingRecordException::class);

it('lets a super-admin update a record in any branch', function () {
    $super = User::factory()->superAdmin()->create();
    $record = TrainingRecord::factory()->create(['user_id' => User::factory()->member($this->branchB)->create()->id]);

    $updated = $this->service->update($super, $record, ['notes' => 'ok']);

    expect($updated->notes)->toBe('ok')->and($updated->branch_id)->toBe($this->branchB->id);
});

it('returns the latest record per skill from currentSkills', function () {
    $mixing = Skill::factory()->create(['name' => 'Mixing', 'sort_order' => 1]);
    $mics = Skill::factory()->create(['name' => 'Mics', 'sort_order' => 2]);

    TrainingRecord::factory()->create(['user_id' => $this->member->id, 'skill_id' => $mixing->id, 'level' => TrainingLevel::Learning, 'trained_on' => '2026-01-01']);
    TrainingRecord::factory()->create(['user_id' => $this->member->id, 'skill_id' => $mixing->id, 'level' => TrainingLevel::Solo, 'trained_on' => '2026-03-01', 'trainer_name' => 'Latest Trainer']);
    TrainingRecord::factory()->create(['user_id' => $this->member->id, 'skill_id' => $mixing->id, 'level' => TrainingLevel::Assisted, 'trained_on' => '2026-02-01']);
    TrainingRecord::factory()->create(['user_id' => $this->member->id, 'skill_id' => $mics->id, 'level' => TrainingLevel::Learning, 'trained_on' => '2026-02-01']);
    // Another member must never leak in.
    TrainingRecord::factory()->create(['user_id' => User::factory()->member($this->branchA)->create()->id, 'skill_id' => $mics->id, 'level' => TrainingLevel::Solo]);

    $rows = $this->service->currentSkills($this->member);

    expect($rows)->toHaveCount(2)
        ->and($rows[0]['skill']->id)->toBe($mixing->id)
        ->and($rows[0]['level'])->toBe(TrainingLevel::Solo)
        ->and($rows[0]['trained_on']->toDateString())->toBe('2026-03-01')
        ->and($rows[0]['trainer'])->toBe('Latest Trainer')
        ->and($rows[1]['skill']->id)->toBe($mics->id)
        ->and($rows[1]['level'])->toBe(TrainingLevel::Learning);
});

it('breaks a same-day tie in currentSkills by the newest record', function () {
    TrainingRecord::factory()->create(['user_id' => $this->member->id, 'skill_id' => $this->skill->id, 'level' => TrainingLevel::Learning, 'trained_on' => '2026-02-01']);
    TrainingRecord::factory()->create(['user_id' => $this->member->id, 'skill_id' => $this->skill->id, 'level' => TrainingLevel::Assisted, 'trained_on' => '2026-02-01']);

    expect($this->service->currentSkills($this->member)->sole()['level'])->toBe(TrainingLevel::Assisted);
});

it('returns an empty collection when the member has no records', function () {
    expect($this->service->currentSkills($this->member))->toBeEmpty();
});

it('rejects an account that does not have the member role', function () {
    $admin2 = User::factory()->branchAdmin($this->branchA)->create();

    $this->service->record($this->admin, $admin2, $this->skill, TrainingLevel::Solo, $this->day, null, 'Outside');
})->throws(TrainingRecordException::class, 'only be recorded for members');

it('rejects an update by a branch-admin when the record branch differs from its member branch', function () {
    $record = TrainingRecord::factory()->create(['user_id' => $this->member->id, 'branch_id' => $this->branchB->id]);

    $this->service->update($this->admin, $record, ['notes' => 'x']);
})->throws(TrainingRecordException::class);

it('rejects an update that clears both trainer fields', function () {
    $record = TrainingRecord::factory()->create(['user_id' => $this->member->id]);

    $this->service->update($this->admin, $record, ['trainer_id' => null, 'trainer_name' => null]);
})->throws(TrainingRecordException::class, 'Choose a trainer');

it('allows updating a record whose skill is unchanged but now inactive', function () {
    $record = TrainingRecord::factory()->create(['user_id' => $this->member->id, 'skill_id' => Skill::factory()->inactive()->create()->id]);

    $updated = $this->service->update($this->admin, $record, ['notes' => 'typo fix']);

    expect($updated->notes)->toBe('typo fix');
});

it('rejects an update to a new member combined with a trainer from another branch', function () {
    $record = TrainingRecord::factory()->create(['user_id' => $this->member->id]);
    $newMember = User::factory()->member($this->branchA)->create();
    $trainerB = User::factory()->member($this->branchB)->create();

    $this->service->update($this->admin, $record, ['user_id' => $newMember->id, 'trainer_id' => $trainerB->id]);
})->throws(TrainingRecordException::class, 'another branch');

it('orders currentSkills by sort order and then name', function () {
    $zed = Skill::factory()->create(['name' => 'Zed', 'sort_order' => 1]);
    $alpha = Skill::factory()->create(['name' => 'Alpha', 'sort_order' => 2]);
    $beta = Skill::factory()->create(['name' => 'Beta', 'sort_order' => 2]);

    foreach ([$beta, $zed, $alpha] as $skill) {
        TrainingRecord::factory()->create(['user_id' => $this->member->id, 'skill_id' => $skill->id]);
    }

    expect($this->service->currentSkills($this->member)->map(fn ($r) => $r['skill']->name)->all())->toBe(['Zed', 'Alpha', 'Beta']);
});

it('drops the typed trainer name when a trainer account is given', function () {
    $trainer = User::factory()->member($this->branchA)->create();

    $record = $this->service->record($this->admin, $this->member, $this->skill, TrainingLevel::Learning, $this->day, $trainer, 'Typed Name');

    expect($record->trainer_id)->toBe($trainer->id)
        ->and($record->trainer_name)->toBeNull();
});

it('drops the typed trainer name on update when a trainer account is set', function () {
    $record = $this->service->record($this->admin, $this->member, $this->skill, TrainingLevel::Learning, $this->day, null, 'Typed Name');
    $trainer = User::factory()->member($this->branchA)->create();

    $updated = $this->service->update($this->admin, $record, ['trainer_id' => $trainer->id]);

    expect($updated->trainer_id)->toBe($trainer->id)
        ->and($updated->trainer_name)->toBeNull();
});
