<?php

use App\Enums\EquipmentStatus;
use App\Enums\TrainingLevel;
use App\Filament\Resources\Equipment\Pages\ListEquipment;
use App\Filament\Resources\Skills\Pages\ListSkills;
use App\Filament\Resources\TrainingRecords\Pages\ListTrainingRecords;
use App\Models\Branch;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\Skill;
use App\Models\TrainingRecord;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

// Admin restyle v2 S5: Gear, Training and Skills lists.

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->branchA = Branch::factory()->create();
    $this->branchB = Branch::factory()->create();
    $this->admin = User::factory()->branchAdmin($this->branchA)->create();
});

function lendItem(EquipmentItem $item, array $loan = []): EquipmentLoan
{
    $made = EquipmentLoan::factory()->create(array_merge([
        'equipment_item_id' => $item->id,
        'user_id' => User::factory()->member($item->branch)->create()->id,
    ], $loan));
    $item->update(['status' => EquipmentStatus::Borrowed]);

    return $made;
}

it('shows one row button per gear item: Mark returned while out, Edit on the shelf', function () {
    $shelf = EquipmentItem::factory()->create(['branch_id' => $this->branchA->id, 'name' => 'Shelf Mic']);
    $out = EquipmentItem::factory()->create(['branch_id' => $this->branchA->id, 'name' => 'Out Mic']);
    lendItem($out);
    $this->actingAs($this->admin);

    Livewire::test(ListEquipment::class)
        ->assertTableActionVisible('edit', $shelf)
        ->assertTableActionHidden('markReturned', $shelf)
        ->assertTableActionVisible('markReturned', $out)
        ->assertTableActionHidden('edit', $out)
        ->assertTableActionVisible('editItem', $out)
        ->assertTableActionVisible('qrLabel', $shelf)
        ->assertSee('New gear')
        ->assertSee('cog-mono', false);
});

it('marks overdue gear with the problem pill and the due date', function () {
    $out = EquipmentItem::factory()->create(['branch_id' => $this->branchA->id]);
    lendItem($out, ['borrowed_at' => now()->subDays(6), 'due_at' => now()->subDay()]);
    $this->actingAs($this->admin);

    Livewire::test(ListEquipment::class)
        ->assertTableColumnFormattedStateSet('status', 'Overdue', $out)
        ->assertSee('Since '.now()->subDays(6)->timezone(config('app.timezone'))->format('M j'));
});

it('shows gear that is out but not due as Borrowed', function () {
    $out = EquipmentItem::factory()->create(['branch_id' => $this->branchA->id]);
    lendItem($out, ['due_at' => now()->addDay()]);
    $this->actingAs($this->admin);

    Livewire::test(ListEquipment::class)->assertTableColumnFormattedStateSet('status', 'Borrowed', $out);
});

it('shows a friendly empty gear state with an Add gear button', function () {
    $this->actingAs($this->admin);

    Livewire::test(ListEquipment::class)
        ->assertSee('No gear yet')
        ->assertSee('Add gear');
});

it('keeps gear from another branch out of a branch-admin list', function () {
    $mine = EquipmentItem::factory()->create(['branch_id' => $this->branchA->id]);
    $theirs = EquipmentItem::factory()->create(['branch_id' => $this->branchB->id]);
    $this->actingAs($this->admin);

    Livewire::test(ListEquipment::class)
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$theirs]);
});

it('shows training with a level pill, mono date and one Edit button', function () {
    $member = User::factory()->member($this->branchA)->create();
    $record = TrainingRecord::factory()->create([
        'user_id' => $member->id,
        'skill_id' => Skill::factory()->create()->id,
        'level' => TrainingLevel::Solo,
    ]);
    $other = TrainingRecord::factory()->create([
        'user_id' => User::factory()->member($this->branchB)->create()->id,
        'skill_id' => Skill::factory()->create()->id,
    ]);
    $this->actingAs($this->admin);

    Livewire::test(ListTrainingRecords::class)
        ->assertTableActionVisible('edit', $record)
        ->assertTableColumnFormattedStateSet('level', 'Can do alone', $record)
        ->assertCanNotSeeTableRecords([$other])
        ->assertSee('cog-mono', false)
        ->assertSee('Add training');
});

it('shows a friendly empty training state', function () {
    $this->actingAs($this->admin);

    Livewire::test(ListTrainingRecords::class)
        ->assertSee('No training yet')
        ->assertSee('Add training');
});

it('gives a branch-admin See training on skills and Add training in the header', function () {
    $skill = Skill::factory()->create(['is_active' => true]);
    $this->actingAs($this->admin);

    Livewire::test(ListSkills::class)
        ->assertTableActionHidden('edit', $skill)
        ->assertTableActionVisible('seeTraining', $skill)
        ->assertActionHidden('create')
        ->assertActionVisible('addTraining')
        ->assertSee('Active')
        ->assertSee('No records');
});

it('gives a super-admin Edit on skills and New skill in the header', function () {
    $skill = Skill::factory()->create();
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(ListSkills::class)
        ->assertTableActionVisible('edit', $skill)
        ->assertTableActionHidden('seeTraining', $skill)
        ->assertActionVisible('create')
        ->assertActionHidden('addTraining')
        ->assertSee('New skill');
});

it('shows a friendly empty skills state', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(ListSkills::class)
        ->assertSee('No skills yet')
        ->assertSee('Add a skill');
});

it('keeps members and visitors out of the gear, training and skills lists', function () {
    foreach (['/admin/equipment', '/admin/training-records', '/admin/skills'] as $url) {
        $this->get($url)->assertRedirect('/admin/login');
    }

    $this->actingAs(User::factory()->member($this->branchA)->create());
    foreach (['/admin/equipment', '/admin/training-records', '/admin/skills'] as $url) {
        $this->get($url)->assertRedirect(route('dashboard'));
    }
});
