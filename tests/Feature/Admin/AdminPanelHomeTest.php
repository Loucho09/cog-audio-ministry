<?php

use App\Filament\Pages\Overview;
use App\Filament\Widgets\PendingApplicationsWidget;
use App\Http\Middleware\RedirectNonAdminsFromPanel;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\Event;
use App\Models\JoinApplication;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

/*
 * The /admin home (App\Filament\Pages\Overview): the same overview as /dashboard, from App\Services\AdminHome,
 * with the existing dashboard widgets below it. Scoping comes from AdminOverview; these tests check what each role gets.
 */

beforeEach(function () {
    $this->alpha = Branch::factory()->create(['name' => 'Alpha Branch']);
    $this->bravo = Branch::factory()->create(['name' => 'Bravo Branch']);

    $this->travelTo(now()->startOfWeek()->addHours(8));

    JoinApplication::factory()->pending()->count(2)->create(['branch_id' => $this->alpha->id, 'full_name' => 'Alpha Applicant']);
    JoinApplication::factory()->pending()->count(3)->create(['branch_id' => $this->bravo->id, 'full_name' => 'Bravo Applicant']);

    foreach ([[$this->alpha, 'Alpha Sunday'], [$this->bravo, 'Bravo Secret Event']] as [$branch, $name]) {
        [$event] = rosterEvent(like: Event::factory()->create(['branch_id' => $branch->id]));
        $event->update(['name' => $name, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHours(2)]);
        DutyAssignment::factory()->create(['event_id' => $event->id, 'user_id' => User::factory()->member($branch)->create()->id]);
    }
});

it('sends a guest to the admin login', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('sends a member back to their dashboard with the admins-only note', function () {
    $this->actingAs(User::factory()->member($this->alpha)->create())->get('/admin')
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('status', RedirectNonAdminsFromPanel::MESSAGE);
});

it('shows a branch admin the design-locked overview for their own branch only, with no widgets', function () {
    $this->actingAs(User::factory()->branchAdmin($this->alpha)->create())->get('/admin')
        ->assertOk()
        ->assertSee('data-admin-overview', false)
        ->assertSee('Alpha Sunday')
        ->assertDontSee('Bravo Secret Event')
        ->assertDontSee('Bravo Applicant')
        ->assertDontSee('data-branch-switcher', false)
        ->assertSee('data-admin-shell', false)
        ->assertDontSeeLivewire(PendingApplicationsWidget::class);
});

it('refuses a branch admin asking for another branch', function () {
    $this->actingAs(User::factory()->branchAdmin($this->alpha)->create())
        ->get('/admin?branch='.$this->bravo->id)
        ->assertForbidden();
});

it('shows the super admin every branch with the switcher, and one branch when chosen', function () {
    $super = User::factory()->superAdmin()->create();

    $this->actingAs($super)->get('/admin')
        ->assertOk()
        ->assertSee('data-branch-switcher', false)
        ->assertSee('Alpha Sunday')
        ->assertSee('Bravo Secret Event')
        ->assertSee('/admin?branch='.$this->bravo->id, false);

    $this->actingAs($super)->get('/admin?branch='.$this->bravo->id)
        ->assertOk()
        ->assertSee('Bravo Secret Event')
        ->assertDontSee('Alpha Sunday');
});

it('answers 404 for a branch that does not exist', function () {
    $this->actingAs(User::factory()->superAdmin()->create())->get('/admin?branch=999999')->assertNotFound();
});

it('sends a branch admin without a branch to /dashboard (no panel access), never in a loop', function () {
    $this->actingAs(User::factory()->branchAdmin(Branch::factory()->create())->create(['branch_id' => null]))->get('/admin')
        ->assertRedirect(route('dashboard'));
});

it('lands admins on /admin after login and members on /dashboard', function () {
    $admin = User::factory()->branchAdmin($this->alpha)->create();
    $member = User::factory()->member($this->alpha)->create();

    $this->post('/login', ['email' => $admin->email, 'password' => 'password'])->assertRedirect(url('/admin'));
    $this->post('/logout');
    $this->post('/login', ['email' => $member->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
});

it('still shows admins the same overview on /dashboard', function () {
    $this->actingAs(User::factory()->branchAdmin($this->alpha)->create())->get('/dashboard')
        ->assertOk()
        ->assertViewIs('dashboard-admin')
        ->assertSee('Alpha Sunday');
});

it('ignores a branch value that is not a number instead of failing', function () {
    $this->actingAs(User::factory()->branchAdmin($this->alpha)->create())->get('/admin?branch=abc')
        ->assertOk()
        ->assertSee('Alpha Sunday')
        ->assertDontSee('Bravo Secret Event');

    $this->actingAs(User::factory()->superAdmin()->create())->get('/admin?branch=-2')
        ->assertOk()
        ->assertSee('Bravo Secret Event');
});

it('re-checks the branch on every render: a branch admin setting another branch id gets 403', function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs(User::factory()->branchAdmin($this->alpha)->create());

    Livewire::test(Overview::class)
        ->assertOk()
        ->set('branch', (string) $this->bravo->id)
        ->assertForbidden();
});
