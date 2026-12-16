<?php

use App\Models\Announcement;
use App\Models\Branch;
use App\Models\DutyRole;
use App\Models\EquipmentItem;
use App\Models\Event;
use App\Models\GalleryImage;
use App\Models\JoinApplication;
use App\Models\Service;
use App\Models\TeamMember;
use App\Models\TrainingRecord;
use App\Models\User;
use Filament\Facades\Filament;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->a = Branch::factory()->create(['name' => 'Alphaville Branch']);
    $this->b = Branch::factory()->create(['name' => 'Zulutown Branch']);
    $this->admin = User::factory()->branchAdmin($this->a)->create();
});

/** @return array<string, array{0: string, 1: Closure}> */
function tamperTargets(): array
{
    return [
        'announcements.edit' => ['announcements.edit', fn ($b) => Announcement::factory()->create(['branch_id' => $b->id])],
        'branches.edit' => ['branches.edit', fn ($b) => $b],
        'duty-roles.edit' => ['duty-roles.edit', fn ($b) => DutyRole::factory()->create(['branch_id' => $b->id])],
        'equipment.edit' => ['equipment.edit', fn ($b) => EquipmentItem::factory()->create(['branch_id' => $b->id])],
        'events.view' => ['events.view', fn ($b) => Event::factory()->create(['branch_id' => $b->id])],
        'events.edit' => ['events.edit', fn ($b) => Event::factory()->create(['branch_id' => $b->id])],
        'gallery-images.edit' => ['gallery-images.edit', fn ($b) => GalleryImage::factory()->create(['branch_id' => $b->id])],
        'join-applications.view' => ['join-applications.view', fn ($b) => JoinApplication::factory()->create(['branch_id' => $b->id])],
        'services.edit' => ['services.edit', fn ($b) => Service::factory()->create(['branch_id' => $b->id])],
        'team-members.edit' => ['team-members.edit', fn ($b) => TeamMember::factory()->create(['branch_id' => $b->id])],
        'training-records.edit' => ['training-records.edit', fn ($b) => TrainingRecord::factory()->create(['branch_id' => $b->id])],
        'users.edit' => ['users.edit', fn ($b) => User::factory()->member($b)->create()],
    ];
}

it('hides another branch record from a branch-admin on every resource URL', function (string $name, Closure $make) {
    $record = $make($this->b);

    $status = $this->actingAs($this->admin)->get(route("filament.admin.resources.$name", ['record' => $record]))->status();

    expect($status)->toBeIn([403, 404]);
})->with(tamperTargets());

it('hides another branch record from a plain member (admin panel closed)', function (string $name, Closure $make) {
    $record = $make($this->a);
    $member = User::factory()->member($this->a)->create();

    $status = $this->actingAs($member)->get(route("filament.admin.resources.$name", ['record' => $record]))->status();

    expect($status)->toBeIn([302, 403, 404]);
})->with(tamperTargets());

it('keeps members out of /admin', function () {
    $member = User::factory()->member($this->a)->create();

    expect($this->actingAs($member)->get('/admin')->status())->toBeIn([302, 403]);
});

it('does not render the super-admin widgets or other branches to a branch-admin on /admin', function () {
    User::factory()->member($this->b)->create(['name' => 'Zed Foreign']);
    JoinApplication::factory()->create(['branch_id' => $this->b->id, 'full_name' => 'Foreign Applicant']);

    $this->actingAs($this->admin)->get('/admin')->assertOk()
        ->assertDontSee('Zed Foreign')
        ->assertDontSee('Foreign Applicant')
        ->assertDontSee($this->b->name);
});

it('control: the same URLs work for the own-branch admin', function (string $name, Closure $make) {
    if ($name === 'branches.edit') {
        $this->markTestSkipped('Branch admins may not edit branches.');
    }
    $record = $make($this->a);

    $response = $this->actingAs($this->admin)->get(route("filament.admin.resources.$name", ['record' => $record]));

    // Events live on the week board now: the old event pages send their own admin there.
    str_starts_with($name, 'events.') ? $response->assertRedirect() : $response->assertOk();
})->with(tamperTargets());
