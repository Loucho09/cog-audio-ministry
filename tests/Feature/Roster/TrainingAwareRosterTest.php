<?php

use App\Enums\TrainingLevel;
use App\Models\Branch;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\Skill;
use App\Models\TrainingRecord;
use App\Models\User;
use App\Services\WeekBoard;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
    $this->monday = WeekBoard::mondayOf(now()->addWeeks(2)->toDateString());
    $start = $this->monday->addDays(6)->setTime(10, 30);
    $this->skill = Skill::factory()->create(['name' => 'Front of house mixing']);
    $this->role = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Sound', 'skill_id' => $this->skill->id]);
    $this->event = Event::factory()->create(['branch_id' => $this->branch->id, 'starts_at' => $start, 'ends_at' => $start->addHours(2)]);
    $this->event->dutySlots()->create(['duty_role_id' => $this->role->id, 'quantity' => 2]);

    $this->learner = User::factory()->member($this->branch)->create(['name' => 'Lea Learner']);
    $this->pro = User::factory()->member($this->branch)->create(['name' => 'Sam Solo']);
    $this->fresh = User::factory()->member($this->branch)->create(['name' => 'Nina New']);
    TrainingRecord::factory()->create(['user_id' => $this->learner->id, 'skill_id' => $this->skill->id, 'level' => TrainingLevel::Learning]);
    TrainingRecord::factory()->create(['user_id' => $this->pro->id, 'skill_id' => $this->skill->id, 'level' => TrainingLevel::Assisted, 'trained_on' => now()->subMonth()->toDateString()]);
    TrainingRecord::factory()->create(['user_id' => $this->pro->id, 'skill_id' => $this->skill->id, 'level' => TrainingLevel::Solo, 'trained_on' => now()->subDay()->toDateString()]);

    $this->form = ['week' => $this->monday->toDateString(), 'event_id' => $this->event->id, 'duty_role_id' => $this->role->id];
});

it('shows each person their latest training level in the picker', function () {
    $html = $this->actingAs($this->admin)
        ->get(route('roster.board', ['week' => $this->monday->toDateString(), 'pick' => $this->event->id.'-'.$this->role->id]))
        ->assertOk()->getContent();

    expect($html)->toContain('data-training="learning"')
        ->toContain('data-training="solo"')
        ->toContain('data-training="none"')
        ->toContain('Pair with someone trained');
});

it('shows no training labels when the duty needs no skill', function () {
    $this->role->update(['skill_id' => null]);

    $this->actingAs($this->admin)
        ->get(route('roster.board', ['week' => $this->monday->toDateString(), 'pick' => $this->event->id.'-'.$this->role->id]))
        ->assertOk()->assertDontSee('data-training=', false);
});

it('warns after putting a learner on alone, but still adds them', function () {
    $this->actingAs($this->admin)->post(route('roster.assign'), $this->form + ['user_ids' => [$this->learner->id]])
        ->assertRedirect()
        ->assertSessionHas('status', fn (string $status) => str_contains($status, 'nobody on Sound is trained to do it alone'));

    expect($this->event->assignments()->count())->toBe(1);
});

it('does not warn when someone on the duty can do it alone', function () {
    $this->actingAs($this->admin)->post(route('roster.assign'), $this->form + ['user_ids' => [$this->learner->id, $this->pro->id]])
        ->assertSessionHas('status', fn (string $status) => ! str_contains($status, 'Heads up'));
});

it('lets an admin pick the skill a duty role needs', function () {
    $role = DutyRole::factory()->create(['branch_id' => $this->branch->id]);
    $role->update(['skill_id' => $this->skill->id]);

    expect($role->fresh()->skill->name)->toBe('Front of house mixing');
});
