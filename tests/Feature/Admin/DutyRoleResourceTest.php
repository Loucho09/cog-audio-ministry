<?php

use App\Filament\Resources\DutyRoles\DutyRoleResource;
use App\Filament\Resources\DutyRoles\Pages\CreateDutyRole;
use App\Filament\Resources\DutyRoles\Pages\EditDutyRole;
use App\Filament\Resources\DutyRoles\Pages\ListDutyRoles;
use App\Filament\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Services\Pages\EditService;
use App\Models\Branch;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\Service;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel('admin');
    $this->branchA = Branch::factory()->create();
    $this->branchB = Branch::factory()->create();
    $this->roleA = DutyRole::factory()->create(['branch_id' => $this->branchA->id, 'name' => 'Sound A']);
    $this->roleB = DutyRole::factory()->create(['branch_id' => $this->branchB->id, 'name' => 'Sound B']);
});

it('lists only own-branch roles', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(ListDutyRoles::class)
        ->assertCanSeeTableRecords([$this->roleA])
        ->assertCanNotSeeTableRecords([$this->roleB]);
});

it('lets a branch-admin create a role in own branch', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(CreateDutyRole::class)
        ->fillForm(['name' => 'Lights', 'sort_order' => 1, 'branch_id' => $this->branchB->id])
        ->call('create')
        ->assertHasNoFormErrors();

    expect(DutyRole::where('name', 'Lights')->firstOrFail()->branch_id)->toBe($this->branchA->id);
});

it('hides another branch role edit page', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    $this->get(DutyRoleResource::getUrl('edit', ['record' => $this->roleB]))->assertNotFound();
});

it('edits an own-branch role', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(EditDutyRole::class, ['record' => $this->roleA->id])
        ->fillForm(['name' => 'Renamed'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->roleA->fresh()->name)->toBe('Renamed');
});

it('refuses a duplicate role name in the same branch with a form error', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(CreateDutyRole::class)
        ->fillForm(['name' => 'Sound A'])
        ->call('create')
        ->assertHasFormErrors(['name']);
});

it('allows the same role name in another branch', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(CreateDutyRole::class)
        ->fillForm(['name' => 'Sound B'])
        ->call('create')
        ->assertHasNoFormErrors();
});

it('allows saving a role without tripping its own name', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(EditDutyRole::class, ['record' => $this->roleA->id])
        ->fillForm(['sort_order' => 5])
        ->call('save')
        ->assertHasNoFormErrors();
});

it('forbids members and branchless admins', function () {
    $this->actingAs(User::factory()->member($this->branchA)->create());
    $this->get('/admin/duty-roles')->assertRedirect(route('dashboard'))->assertSessionHas('status', 'That area is for admins.');

    $admin = User::factory()->branchAdmin($this->branchA)->create();
    $admin->forceFill(['branch_id' => null])->save();
    $this->actingAs($admin->fresh());
    $this->get('/admin/duty-roles')->assertRedirect(route('dashboard'))->assertSessionHas('status', 'That area is for admins.');
});

it('puts duty roles in the Roster navigation group', function () {
    expect(DutyRoleResource::getNavigationGroup())->toBe('Roster');
});

it('saves default slots on a service form', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(CreateService::class)
        ->fillForm([
            'name' => 'Slots', 'day_of_week' => 3, 'start_time' => '19:00',
            'dutySlots' => [['duty_role_id' => $this->roleA->id, 'quantity' => 2]],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $slot = Service::where('name', 'Slots')->firstOrFail()->dutySlots()->firstOrFail();
    expect($slot->duty_role_id)->toBe($this->roleA->id)->and($slot->quantity)->toBe(2);
});

it('refuses out of range quantities', function (int $qty) {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(CreateService::class)
        ->fillForm([
            'name' => 'Bad', 'day_of_week' => 3, 'start_time' => '19:00',
            'dutySlots' => [['duty_role_id' => $this->roleA->id, 'quantity' => $qty]],
        ])
        ->call('create')
        ->assertHasFormErrors();

    expect(Service::where('name', 'Bad')->exists())->toBeFalse();
})->with([0, 21]);

it('refuses a role id from another branch', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(CreateService::class)
        ->fillForm([
            'name' => 'Cross', 'day_of_week' => 3, 'start_time' => '19:00',
            'dutySlots' => [['duty_role_id' => $this->roleB->id, 'quantity' => 1]],
        ])
        ->call('create')
        ->assertHasFormErrors();

    expect(Service::where('name', 'Cross')->exists())->toBeFalse();
});

it('refuses an inactive role', function () {
    $this->roleA->update(['is_active' => false]);
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(CreateService::class)
        ->fillForm([
            'name' => 'Inactive', 'day_of_week' => 3, 'start_time' => '19:00',
            'dutySlots' => [['duty_role_id' => $this->roleA->id, 'quantity' => 1]],
        ])
        ->call('create')
        ->assertHasFormErrors();
});

it('refuses duplicate roles in one repeater', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(CreateService::class)
        ->fillForm([
            'name' => 'Dupes', 'day_of_week' => 3, 'start_time' => '19:00',
            'dutySlots' => [
                ['duty_role_id' => $this->roleA->id, 'quantity' => 1],
                ['duty_role_id' => $this->roleA->id, 'quantity' => 2],
            ],
        ])
        ->call('create')
        ->assertHasFormErrors();
});

it('lets a branch-admin open and save the edit page for an own service', function () {
    $service = Service::factory()->create(['branch_id' => $this->branchA->id]);
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(EditService::class, ['record' => $service->id])
        ->assertSuccessful()
        ->fillForm(['dutySlots' => [['duty_role_id' => $this->roleA->id, 'quantity' => 3]]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($service->dutySlots()->first()->quantity)->toBe(3);
});

it('hides another branch service edit page from a branch-admin', function () {
    $service = Service::factory()->create(['branch_id' => $this->branchB->id]);
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    $this->get("/admin/services/{$service->id}/edit")->assertNotFound();
});

it('denies a branch-admin with no branch on services', function () {
    $admin = User::factory()->branchAdmin($this->branchA)->create();
    $admin->forceFill(['branch_id' => null])->save();
    $this->actingAs($admin->fresh());

    $this->get('/admin/services')->assertRedirect(route('dashboard'))->assertSessionHas('status', 'That area is for admins.');
    $this->get('/admin/services/create')->assertRedirect(route('dashboard'))->assertSessionHas('status', 'That area is for admins.');
});

it('keeps a service slot with a deactivated role editable', function () {
    $service = Service::factory()->create(['branch_id' => $this->branchA->id]);
    $service->dutySlots()->create(['duty_role_id' => $this->roleA->id, 'quantity' => 1]);
    $this->roleA->update(['is_active' => false]);
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(EditService::class, ['record' => $service->id])
        ->fillForm(['name' => 'Renamed service'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($service->fresh()->name)->toBe('Renamed service')
        ->and($service->dutySlots()->count())->toBe(1);
});

it('refuses a deactivated role as a new service slot', function () {
    $service = Service::factory()->create(['branch_id' => $this->branchA->id]);
    $this->roleA->update(['is_active' => false]);
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(EditService::class, ['record' => $service->id])
        ->fillForm(['dutySlots' => [['duty_role_id' => $this->roleA->id, 'quantity' => 1]]])
        ->call('save')
        ->assertHasFormErrors(['dutySlots.0.duty_role_id']);
});

it('refuses to delete a role in use and says why', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());
    $service = Service::factory()->create(['branch_id' => $this->branchA->id]);
    $service->dutySlots()->create(['duty_role_id' => $this->roleA->id, 'quantity' => 1]);

    Livewire::test(EditDutyRole::class, ['record' => $this->roleA->id])
        ->callAction('delete')
        ->assertNotified('Cannot delete');

    expect(DutyRole::find($this->roleA->id))->not->toBeNull();
});

it('bulk delete keeps roles in use and removes unused ones', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());
    $service = Service::factory()->create(['branch_id' => $this->branchA->id]);
    $service->dutySlots()->create(['duty_role_id' => $this->roleA->id, 'quantity' => 1]);
    $unused = DutyRole::factory()->create(['branch_id' => $this->branchA->id]);

    Livewire::test(ListDutyRoles::class)
        ->selectTableRecords([$this->roleA->id, $unused->id])
        ->callAction(TestAction::make('delete')->table()->bulk());

    expect(DutyRole::find($this->roleA->id))->not->toBeNull()
        ->and(DutyRole::find($unused->id))->toBeNull();
});

it('does not let a super-admin move a role to another branch on edit', function () {
    $this->actingAs(User::factory()->superAdmin()->create());

    Livewire::test(EditDutyRole::class, ['record' => $this->roleA->id])
        ->assertFormFieldDisabled('branch_id')
        ->fillForm(['name' => 'Renamed', 'branch_id' => $this->branchB->id])
        ->call('save');

    expect($this->roleA->fresh()->branch_id)->toBe($this->branchA->id)
        ->and($this->roleA->fresh()->name)->toBe('Renamed');
});

it('rejects an oversized sort order', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(CreateDutyRole::class)
        ->fillForm(['name' => 'Big', 'sort_order' => 99999999999])
        ->call('create')
        ->assertHasFormErrors(['sort_order']);
});

it('explains which roles were kept on bulk delete', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());
    $event = Event::factory()->create(['branch_id' => $this->branchA->id]);
    $event->dutySlots()->create(['duty_role_id' => $this->roleA->id, 'quantity' => 1]);

    Livewire::test(ListDutyRoles::class)
        ->selectTableRecords([$this->roleA->id])
        ->callAction(TestAction::make('delete')->table()->bulk())
        ->assertNotified('1 role was kept because it is used on events.');

    expect(DutyRole::find($this->roleA->id))->not->toBeNull();
});

it('shows how many events use a role', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());
    Event::factory()->count(2)->create(['branch_id' => $this->branchA->id])
        ->each(fn ($e) => $e->dutySlots()->create(['duty_role_id' => $this->roleA->id, 'quantity' => 1]));

    Livewire::test(ListDutyRoles::class)->assertTableColumnStateSet('used_on_count', 2, $this->roleA);
});

it('warns when deactivating a role used on upcoming events', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());
    $event = Event::factory()->create(['branch_id' => $this->branchA->id, 'starts_at' => now()->addWeek(), 'ends_at' => now()->addWeek()->addHours(2)]);
    $event->dutySlots()->create(['duty_role_id' => $this->roleA->id, 'quantity' => 1]);

    Livewire::test(EditDutyRole::class, ['record' => $this->roleA->id])
        ->fillForm(['is_active' => false])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified('This role is still on 1 upcoming event.');

    expect($this->roleA->fresh()->is_active)->toBeFalse();
});

it('shows an outline row Edit, an Active pill and mono counts (restyle v2)', function () {
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(ListDutyRoles::class)
        ->assertTableActionVisible('edit', $this->roleA)
        ->assertSee('Active')
        ->assertSee('0 events')
        ->assertSee('cog-mono', false)
        ->assertSee('New duty role')
        ->assertDontSee('Sound B');
});

it('shows a friendly empty state with an Add a duty role button', function () {
    DutyRole::query()->delete();
    $this->actingAs(User::factory()->branchAdmin($this->branchA)->create());

    Livewire::test(ListDutyRoles::class)
        ->assertSee('No duty roles yet')
        ->assertSee('Add a duty role');
});
