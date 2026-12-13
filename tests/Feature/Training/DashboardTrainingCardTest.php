<?php

use App\Enums\TrainingLevel;
use App\Models\Branch;
use App\Models\Skill;
use App\Models\TrainingRecord;
use App\Models\User;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->member = User::factory()->member($this->branch)->create();
});

it('shows the member own skills with level, date and trainer', function () {
    $mixing = Skill::factory()->create(['name' => 'Mixing console', 'sort_order' => 1]);
    $stage = Skill::factory()->create(['name' => 'Stage setup', 'sort_order' => 2]);

    TrainingRecord::create([
        'branch_id' => $this->branch->id,
        'user_id' => $this->member->id,
        'skill_id' => $mixing->id,
        'level' => TrainingLevel::Solo,
        'trained_on' => now()->subDays(5)->toDateString(),
        'trainer_name' => 'Outside Trainer',
    ]);
    TrainingRecord::create([
        'branch_id' => $this->branch->id,
        'user_id' => $this->member->id,
        'skill_id' => $stage->id,
        'level' => TrainingLevel::Learning,
        'trained_on' => now()->subDays(2)->toDateString(),
        'trainer_name' => 'Branch Trainer',
    ]);

    $this->actingAs($this->member)->get('/my/training')
        ->assertOk()
        ->assertSee('My training')
        ->assertSee('Mixing console')
        ->assertSee('Stage setup')
        ->assertSee('Can do alone')
        ->assertSee('Still learning')
        ->assertSee('Outside Trainer')
        ->assertSee('Branch Trainer')
        ->assertSee(now()->subDays(5)->format('M j, Y'))
        ->assertDontSee('No training recorded yet');
});

it('does not show another members training records', function () {
    $recording = Skill::factory()->create(['name' => 'Recording']);
    $other = User::factory()->member($this->branch)->create();

    TrainingRecord::create([
        'branch_id' => $this->branch->id,
        'user_id' => $other->id,
        'skill_id' => $recording->id,
        'level' => TrainingLevel::Solo,
        'trained_on' => now()->subDays(1)->toDateString(),
        'trainer_name' => 'Secret Trainer',
    ]);

    $this->actingAs($this->member)->get('/my/training')
        ->assertOk()
        ->assertDontSee('Recording')
        ->assertDontSee('Secret Trainer')
        ->assertSee('No training recorded yet. Your branch admin adds it after a session.');
});

it('shows the empty state when no training is recorded', function () {
    $this->actingAs($this->member)->get('/my/training')
        ->assertOk()
        ->assertSee('My training')
        ->assertSee('No training recorded yet. Your branch admin adds it after a session.');
});
