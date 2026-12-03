<?php

use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\Event;
use App\Models\JoinApplication;
use App\Models\User;

test('guests are redirected to login', function () {
    $this->get('/dashboard')->assertRedirect(route('login'));
});

test('a branch admin gets the admin dashboard and not the member sections', function () {
    $branch = Branch::factory()->create();

    $this->actingAs(User::factory()->branchAdmin($branch)->create())
        ->get('/dashboard')
        ->assertOk()
        ->assertViewIs('dashboard-admin')
        ->assertSee('Nothing needs you right now')
        ->assertDontSee('Needs attention')
        ->assertDontSee('My upcoming duties')
        ->assertDontSee('Can you cover?')
        ->assertDontSee('My availability');
});

test('a member still gets the member dashboard', function () {
    $this->actingAs(User::factory()->member(Branch::factory()->create())->create())
        ->get('/dashboard')
        ->assertOk()
        ->assertViewIs('dashboard')
        ->assertSee('My upcoming duties')
        ->assertDontSee('Nothing needs you right now');
});

test('a branch admin never sees another branch names or counts', function () {
    $a = Branch::factory()->create(['name' => 'Alpha Branch']);
    $b = Branch::factory()->create(['name' => 'Bravo Branch']);
    JoinApplication::factory()->pending()->count(7)->create(['branch_id' => $b->id]);

    $other = Event::factory()->create(['branch_id' => $b->id, 'name' => 'Bravo Secret Event', 'starts_at' => now()->addDays(2), 'ends_at' => now()->addDays(2)->addHours(2)]);
    DutyAssignment::factory()->create(['event_id' => $other->id, 'user_id' => User::factory()->member($b)->create(['name' => 'Bravo Person'])->id]);

    $this->actingAs(User::factory()->branchAdmin($a)->create())
        ->get('/dashboard')
        ->assertOk()
        ->assertDontSee('Bravo')
        ->assertViewHas('counts', fn ($counts) => $counts->applications === 0)
        ->assertViewHas('branches', fn ($branches) => $branches->isEmpty());
});

test('the super admin sees every branch with its own numbers', function () {
    $a = Branch::factory()->create(['name' => 'Alpha Branch']);
    $b = Branch::factory()->create(['name' => 'Bravo Branch']);
    JoinApplication::factory()->pending()->count(3)->create(['branch_id' => $b->id]);

    $this->actingAs(User::factory()->superAdmin()->create())
        ->get('/dashboard')
        ->assertOk()
        ->assertViewIs('dashboard-admin')
        ->assertSeeInOrder(['Alpha Branch', 'Bravo Branch'])
        ->assertViewHas('branches', fn ($branches) => $branches->count() === 2)
        ->assertViewHas('counts', fn ($counts) => $counts->applications === 3);
});

test('empty states and links render for a quiet branch', function () {
    $branch = Branch::factory()->create();

    $this->actingAs(User::factory()->branchAdmin($branch)->create())
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Nothing needs you right now')
        ->assertSee('No services this week.')
        ->assertSee('Nothing has happened yet.')
        ->assertSee('/admin/events/create', false)
        ->assertSee('/admin/join-applications', false)
        ->assertSee('/admin/duty-swaps', false);
});

test('services this week show the fill and link to the event page', function () {
    $this->travelTo(now()->startOfWeek()->addHours(8));
    $branch = Branch::factory()->create();
    [$event, $role] = rosterEvent(quantity: 2, like: Event::factory()->create(['branch_id' => $branch->id]));
    $event->update(['name' => 'Sunday Gap Service', 'starts_at' => now()->addDays(2), 'ends_at' => now()->addDays(2)->addHours(2)]);

    $this->actingAs(User::factory()->branchAdmin($branch)->create())
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Sunday Gap Service')
        ->assertSee('0/2')
        ->assertSee(e(route('roster.board', ['week' => now()->startOfWeek()->toDateString(), 'branch' => $branch->id])), false);
});

test('a branchless branch admin gets the admin view with an empty state and no admin links', function () {
    $user = User::factory()->branchAdmin(Branch::factory()->create())->create(['branch_id' => null]);

    $this->actingAs($user)->get('/dashboard')
        ->assertOk()
        ->assertViewIs('dashboard-admin')
        ->assertSee('No branch is set up yet')
        ->assertDontSee('data-admin-sidebar', false)
        ->assertDontSee('My upcoming duties');
    $this->get('/admin')->assertRedirect(route('dashboard'))->assertSessionHas('status', 'That area is for admins.');
});

test('services this week show at most 6 with a link to see more', function () {
    $this->travelTo(now()->startOfWeek()->addHours(8));
    $branch = Branch::factory()->create();
    foreach (range(1, 8) as $i) {
        [$event] = rosterEvent(like: Event::factory()->create(['branch_id' => $branch->id]));
        $event->update(['name' => "Gap Event {$i}", 'starts_at' => now()->addDays(1)->addMinutes($i), 'ends_at' => now()->addDays(1)->addHours(2)]);
    }

    $this->actingAs(User::factory()->branchAdmin($branch)->create())
        ->get('/dashboard')->assertOk()
        ->assertSee('Gap Event 6')->assertDontSee('Gap Event 7')
        ->assertSee('+ 2 more on the week board');
});

test('the admin dashboard does not hide content behind scroll reveal', function () {
    $this->actingAs(User::factory()->branchAdmin(Branch::factory()->create())->create())
        ->get('/dashboard')->assertOk()->assertDontSee('data-reveal', false);
});
