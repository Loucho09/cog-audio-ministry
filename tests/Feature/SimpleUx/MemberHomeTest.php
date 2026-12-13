<?php

use App\Enums\DutyStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\User;

it('redirects guests to login', function () {
    $this->get('/dashboard')->assertRedirect(route('login'));
});

it('shows the all-set message when there is nothing to do', function () {
    $member = User::factory()->member(Branch::factory()->create())->create();

    $this->actingAs($member)->get('/dashboard')
        ->assertOk()
        ->assertSee("You're all set for today. Thank you!")
        ->assertDontSee('data-todo=', false);
});

it('shows a duty card with one Yes button that works', function () {
    $member = User::factory()->member(Branch::factory()->create())->create();
    [$event, $role] = rosterEvent();
    $event->update(['branch_id' => $member->branch_id]);
    $duty = DutyAssignment::factory()->create([
        'event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $member->id, 'status' => DutyStatus::Assigned,
    ]);

    $response = $this->actingAs($member)->get('/dashboard')->assertOk();

    $response->assertSee('data-duty-card="'.$duty->id.'"', false)
        ->assertDontSee("You're all set for today")
        ->assertSee('action="'.route('duties.accept', $duty).'"', false);

    $this->actingAs($member)->post(route('duties.accept', $duty))->assertRedirect();
    expect($duty->fresh()->status)->toBe(DutyStatus::Accepted);
});

it('does not show another member duty on this home', function () {
    $branch = Branch::factory()->create();
    $member = User::factory()->member($branch)->create();
    $other = User::factory()->member($branch)->create();
    [$event, $role] = rosterEvent();
    $event->update(['branch_id' => $branch->id]);
    DutyAssignment::factory()->create(['event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $other->id]);

    $this->actingAs($member)->get('/dashboard')->assertSee("You're all set for today")->assertDontSee('data-duty-card', false);
});

it('uses the Platinum cards on the member dashboard', function () {
    $member = User::factory()->member(Branch::factory()->create())->create();

    $this->actingAs($member)->get('/dashboard')->assertOk()
        ->assertDontSee('rounded-2xl border border-text/15', false)
        ->assertDontSee('rounded-console border', false)
        ->assertSee('class="ov-card ', false)
        ->assertSee('<body class="cog-platinum', false);
});

it('shows the gear and schedule shortcuts to a member', function () {
    $member = User::factory()->member(Branch::factory()->create())->create();

    $this->actingAs($member)->get('/my/me')->assertOk()
        ->assertSee('Borrow or return gear')
        ->assertSee('href="'.route('equipment.scanner').'"', false)
        ->assertSee('My schedule')
        ->assertSee('href="'.route('member.page', 'duties').'"', false);

    $this->get('/dashboard')->assertOk()->assertSee("Nothing to do right now. We'll show it here when something needs you.");
});
