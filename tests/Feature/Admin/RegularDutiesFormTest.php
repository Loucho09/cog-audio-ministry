<?php

use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\RegularDuty;
use App\Models\Service;
use App\Models\User;
use App\Notifications\DutiesAssigned;
use App\Services\EventGenerator;
use App\Services\RegularVolunteers;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

/*
| Regular volunteers, slice 4: the "Regular duties" section on the member page.
*/

beforeEach(function () {
    Notification::fake();
    Filament::setCurrentPanel('admin');
    $this->travelTo(CarbonImmutable::parse('2026-12-01 08:00', 'Asia/Manila'));
    $this->branch = Branch::factory()->create();
    $this->other = Branch::factory()->create();
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
    $this->super = User::factory()->superAdmin()->create();
    $this->member = User::factory()->member($this->branch)->create(['name' => 'Ana Cruz']);
    $this->role = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Sound']);
    $this->service = Service::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Evening Service', 'day_of_week' => 0, 'start_time' => '19:30:00']);
    $this->service->dutySlots()->create(['duty_role_id' => $this->role->id, 'quantity' => 1]);
    $this->duty = ['service_id' => $this->service->id, 'duty_role_id' => $this->role->id];
    app(EventGenerator::class)->generate($this->branch, CarbonImmutable::parse('2026-12-06', 'Asia/Manila'), CarbonImmutable::parse('2026-12-13', 'Asia/Manila'));
});

function memberPage(User $actor, User $member)
{
    test()->actingAs($actor);

    return Livewire::test(EditUser::class, ['record' => $member->getRouteKey()]);
}

test('a branch-admin and a super-admin see the section on a plain member', function () {
    foreach ([$this->admin, $this->super] as $actor) {
        memberPage($actor, $this->member)
            ->assertOk()
            ->assertSee('Serves here every week. New services fill themselves, already accepted.')
            ->assertFormFieldVisible('regular_duties')
            ->assertFormSet(['regular_duties' => [], 'tell_regular' => true]);
    }
});

test('the section is hidden for admins and for members without a branch', function () {
    foreach ([$this->admin, $this->super, User::factory()->create()] as $person) {
        memberPage($this->super, $person)->assertOk()->assertFormFieldHidden('regular_duties');
    }
});

test('guests, members and another branch\'s admin cannot open the page', function () {
    $url = EditUser::getUrl(['record' => $this->member]);

    $this->get($url)->assertRedirect();
    $this->actingAs($this->member)->get($url)->assertRedirect(route('dashboard')); // members never reach the admin area
    $this->actingAs(User::factory()->branchAdmin($this->other)->create())->get($url)->assertNotFound();
});

test('saving sets the regular duty, fills the calendar and tells the member', function () {
    memberPage($this->admin, $this->member)
        ->fillForm(['name' => 'Ana C.', 'regular_duties' => [$this->duty]])
        ->call('save')
        ->assertHasNoFormErrors()
        ->assertNotified(__('roster.regulars.heading'));

    expect(RegularDuty::sole()->only(['user_id', 'service_id', 'duty_role_id']))->toBe(['user_id' => $this->member->id, ...$this->duty])
        ->and($this->member->fresh()->name)->toBe('Ana C.')
        ->and(DutyAssignment::where('user_id', $this->member->id)->count())->toBe(2);
    Notification::assertSentToTimes($this->member, DutiesAssigned::class, 1);

    // Opening it again shows the duty; taking it off keeps the duties already given.
    memberPage($this->super, $this->member)
        ->assertSee('Sun 7:30 PM · Evening Service')
        ->fillForm(['regular_duties' => []])
        ->call('save')
        ->assertHasNoFormErrors();
    expect(RegularDuty::count())->toBe(0)->and(DutyAssignment::count())->toBe(2);
});

test('with the tick off nobody is told', function () {
    memberPage($this->admin, $this->member)
        ->fillForm(['regular_duties' => [$this->duty], 'tell_regular' => false])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(DutyAssignment::whereNull('notified_at')->count())->toBe(2);
    Notification::assertNothingSent();
});

test('a refused duty shows on its own row and nothing else is saved', function () {
    app(RegularVolunteers::class)->set($this->admin, User::factory()->member($this->branch)->create(), [$this->duty]);

    foreach ([$this->admin, $this->super] as $actor) {
        $page = memberPage($actor, $this->member)->fillForm(['name' => 'Changed', 'regular_duties' => [$this->duty]]);
        $row = array_key_first($page->get('data.regular_duties'));
        $page->call('save')->assertHasErrors(["data.regular_duties.$row.duty_role_id"])
            ->assertSee('it already has a regular');
    }

    expect($this->member->fresh()->name)->toBe('Ana Cruz')->and(RegularDuty::count())->toBe(1);
});

test('services and duties of another branch, and services without spots, are refused', function () {
    $foreignRole = DutyRole::factory()->create(['branch_id' => $this->other->id]);
    $foreign = Service::factory()->create(['branch_id' => $this->other->id]);
    $foreign->dutySlots()->create(['duty_role_id' => $foreignRole->id, 'quantity' => 1]);
    $bare = Service::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Salvation Night', 'day_of_week' => 3]);

    foreach ([
        ['service_id' => $foreign->id, 'duty_role_id' => $foreignRole->id],
        ['service_id' => $this->service->id, 'duty_role_id' => $foreignRole->id],
        ['service_id' => $bare->id, 'duty_role_id' => $this->role->id],
    ] as $duty) {
        memberPage($this->admin, $this->member)
            ->assertSee(__('roster.regulars.no_spots_hint'))
            ->fillForm(['name' => 'Changed', 'regular_duties' => [$duty]])
            ->assertSee('Wed 9:00 AM · Salvation Night (no spots yet)')
            ->call('save')
            ->assertHasErrors();
    }

    expect(RegularDuty::count())->toBe(0)->and($this->member->fresh()->name)->toBe('Ana Cruz');
});

test('picking another service clears a duty it has no spot for', function () {
    $light = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Lights']);
    $tuesday = Service::factory()->create(['branch_id' => $this->branch->id, 'day_of_week' => 2]);
    $tuesday->dutySlots()->create(['duty_role_id' => $light->id, 'quantity' => 1]);

    $page = memberPage($this->admin, $this->member)->fillForm(['regular_duties' => [$this->duty]]);
    $row = array_key_first($page->get('data.regular_duties'));

    $page->set("data.regular_duties.$row.service_id", $tuesday->id)->assertSet("data.regular_duties.$row.duty_role_id", null);
});

test('a kept duty that is no longer used does not block saving the page', function () {
    app(RegularVolunteers::class)->set($this->admin, $this->member, [$this->duty]);

    $this->service->dutySlots()->delete();
    memberPage($this->admin, $this->member)->assertSee('Sound (not used now)')
        ->fillForm(['name' => 'Ana One'])->call('save')->assertHasNoErrors();

    $this->service->update(['is_active' => false]);
    $this->role->update(['is_active' => false]);
    memberPage($this->admin, $this->member)->assertSee('Evening Service (not used now)')
        ->fillForm(['name' => 'Ana Two'])->call('save')->assertHasNoErrors();

    expect($this->member->fresh()->name)->toBe('Ana Two')->and(RegularDuty::count())->toBe(1);
});

test('moving the member or changing the role in the same save removes the regular duties', function () {
    app(RegularVolunteers::class)->set($this->admin, $this->member, [$this->duty]);
    DutyAssignment::query()->delete(); // a member with upcoming duties cannot be moved (existing rule)

    memberPage($this->super, $this->member)
        ->assertSee(__('roster.regulars.removal_hint'))
        ->fillForm(['branch_id' => $this->other->id])
        ->call('save')->assertHasNoErrors();
    expect($this->member->fresh()->branch_id)->toBe($this->other->id)->and(RegularDuty::count())->toBe(0);

    $second = User::factory()->member($this->branch)->create();
    app(RegularVolunteers::class)->set($this->super, $second, [$this->duty]);
    memberPage($this->super, $second)->fillForm(['role' => 'super-admin'])->call('save')->assertHasNoErrors();
    expect($second->fresh()->isAdminRole())->toBeTrue()->and(RegularDuty::count())->toBe(0);
});

test('a blocked move keeps the regular duties', function () {
    app(RegularVolunteers::class)->set($this->admin, $this->member, [$this->duty]);

    memberPage($this->super, $this->member)->fillForm(['branch_id' => $this->other->id])->call('save');

    expect($this->member->fresh()->branch_id)->toBe($this->branch->id)->and(RegularDuty::count())->toBe(1);
});

test('form data never reaches other columns or other people', function () {
    $stranger = User::factory()->member($this->branch)->create();

    memberPage($this->admin, $this->member)
        ->fillForm(['regular_duties' => [[...$this->duty, 'user_id' => $stranger->id, 'assigned_by' => $stranger->id]]])
        ->set('data.branch_id', $this->other->id)
        ->set('data.role', 'super-admin')
        ->call('save')->assertHasNoErrors();

    expect(RegularDuty::sole()->only(['user_id', 'assigned_by']))->toBe(['user_id' => $this->member->id, 'assigned_by' => $this->admin->id])
        ->and($this->member->fresh()->branch_id)->toBe($this->branch->id)
        ->and($this->member->fresh()->isAdminRole())->toBeFalse();
});
