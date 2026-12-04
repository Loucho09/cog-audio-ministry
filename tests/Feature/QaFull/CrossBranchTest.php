<?php

use App\Enums\DutyStatus;
use App\Enums\EquipmentStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutySwap;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\User;
use App\Services\EquipmentLoanService;

beforeEach(function () {
    $this->a = Branch::factory()->create();
    $this->b = Branch::factory()->create();
});

test('/dev/kit is 404 outside local', function () {
    foreach (['testing', 'production', 'staging'] as $env) {
        app()['env'] = $env;
        $this->get('/dev/kit')->assertNotFound();
    }
    app()['env'] = 'local';
    $this->get('/dev/kit')->assertOk();
});

test('equipment labels: member forbidden, other-branch admin sees nothing of another branch', function () {
    $item = EquipmentItem::factory()->create(['branch_id' => $this->a->id]);
    $url = route('equipment.labels', ['ids' => $item->id]);

    $this->actingAs(User::factory()->member($this->a)->create())->get($url)->assertForbidden();
    $this->actingAs(User::factory()->branchAdmin($this->b)->create())->get($url)->assertNotFound();
    $this->actingAs(User::factory()->branchAdmin($this->a)->create())->get($url)->assertOk()->assertSee($item->name);
    $this->actingAs(User::factory()->superAdmin()->create())->get($url)->assertOk();
});

test('board assign rejects a member from another branch', function () {
    [$event, $role] = rosterEvent();
    $admin = User::factory()->branchAdmin($event->branch)->create();
    $foreign = User::factory()->member($this->b)->create();

    $this->actingAs($admin)->post(route('roster.assign'), [
        'event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $foreign->id,
    ])->assertRedirect();

    expect(DutyAssignment::where('user_id', $foreign->id)->count())->toBe(0);
});

test('board assign and guest on another branch event are forbidden', function () {
    [$event, $role] = rosterEvent();
    $otherAdmin = User::factory()->branchAdmin($this->b)->create();
    $member = rosterMember($event);

    $this->actingAs($otherAdmin)->post(route('roster.assign'), [
        'event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $member->id,
    ])->assertForbidden();
    $this->actingAs($otherAdmin)->post(route('roster.guest'), [
        'event_id' => $event->id, 'duty_role_id' => $role->id, 'guest_name' => 'Juan',
    ])->assertForbidden();

    expect(DutyAssignment::count())->toBe(0);
});

test('ask cover rejects a person from another branch', function () {
    [$event, $role] = rosterEvent();
    $duty = DutyAssignment::factory()->create([
        'event_id' => $event->id, 'duty_role_id' => $role->id,
        'user_id' => rosterMember($event)->id, 'status' => DutyStatus::Accepted,
    ]);
    $foreign = User::factory()->member($this->b)->create();

    $this->actingAs($duty->user)->post(route('swaps.ask', $duty), ['who' => 'one', 'person' => $foreign->id])
        ->assertRedirect()->assertSessionHas('error');

    expect($duty->fresh()->status)->toBe(DutyStatus::Accepted)
        ->and(DutySwap::count())->toBe(0);
});

test('equipment of another branch cannot be scanned, borrowed or returned', function () {
    $item = EquipmentItem::factory()->create(['branch_id' => $this->a->id]);
    $foreign = User::factory()->member($this->b)->create();

    $this->actingAs($foreign)->get(route('equipment.scan', $item))->assertOk();
    $this->actingAs($foreign)->post(route('equipment.borrow', $item))->assertRedirect()->assertSessionHas('error');
    expect(EquipmentLoan::count())->toBe(0)->and($item->fresh()->status)->toBe(EquipmentStatus::Available);

    $owner = User::factory()->member($this->a)->create();
    app(EquipmentLoanService::class)->borrow($owner, $item);
    $this->actingAs($foreign)->post(route('equipment.return', $item), ['condition' => 'ok'])->assertRedirect();
    expect(EquipmentLoan::open()->count())->toBe(1)->and($item->fresh()->status)->toBe(EquipmentStatus::Borrowed);
});

test('branch-admin forging ?branch= on the overview gets 403, own branch ok', function () {
    $admin = User::factory()->branchAdmin($this->a)->create();

    $this->actingAs($admin)->get('/admin?branch='.$this->b->id)->assertForbidden();
    $this->actingAs($admin)->get('/admin?branch='.$this->a->id)->assertOk();
});
