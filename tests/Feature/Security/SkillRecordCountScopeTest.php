<?php

use App\Filament\Resources\Skills\Pages\ListSkills;
use App\Models\Branch;
use App\Models\Skill;
use App\Models\TrainingRecord;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

// Security audit 2026-12-06, lead 4: the Skills "Records" count only counts the viewer's own branch.
beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->branchA = Branch::factory()->create();
    $this->branchB = Branch::factory()->create();
    $this->skill = Skill::factory()->create(['is_active' => true]);

    TrainingRecord::factory()->create(['user_id' => User::factory()->member($this->branchA)->create()->id, 'skill_id' => $this->skill->id]);
    foreach (range(1, 2) as $_) {
        TrainingRecord::factory()->create(['user_id' => User::factory()->member($this->branchB)->create()->id, 'skill_id' => $this->skill->id]);
    }
});

it('counts only own-branch training records for a branch-admin', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(ListSkills::class)
        ->assertCanSeeTableRecords([$this->skill])
        ->assertTableColumnStateSet('training_records_count', 1, $this->skill);
});

it('counts every branch for the super-admin', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(ListSkills::class)
        ->assertTableColumnStateSet('training_records_count', 3, $this->skill);
});
