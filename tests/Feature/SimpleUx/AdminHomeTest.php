<?php

use App\Models\Branch;
use App\Models\JoinApplication;
use App\Models\User;

it('shows the inbox first with a count and one button', function () {
    $branch = Branch::factory()->create(['name' => 'Alpha Branch']);
    JoinApplication::factory()->pending()->count(2)->create(['branch_id' => $branch->id]);

    $html = $this->actingAs(User::factory()->branchAdmin($branch)->create())->get('/dashboard')
        ->assertOk()
        ->assertViewIs('dashboard-admin')
        ->assertSee('What needs you today?')
        ->assertSee('2 people want to join')
        ->assertSee('Review requests')
        ->assertSee('/admin/join-applications', false)
        ->assertDontSee('Nothing needs you right now')
        ->getContent();

    expect(strpos($html, 'What needs you today?'))->toBeLessThan(strpos($html, 'Needs attention'));
    expect($html)->not->toContain('text-green')->not->toContain('text-amber');
});

it('shows the warm empty state when nothing is waiting', function () {
    $this->actingAs(User::factory()->branchAdmin(Branch::factory()->create())->create())->get('/dashboard')
        ->assertOk()
        ->assertSee('Nothing needs you right now. Thank you!');
});

it('never shows another branch to a branch admin and everything to the super-admin', function () {
    $a = Branch::factory()->create();
    $b = Branch::factory()->create();
    JoinApplication::factory()->pending()->count(4)->create(['branch_id' => $b->id]);

    $this->actingAs(User::factory()->branchAdmin($a)->create())->get('/dashboard')
        ->assertDontSee('data-inbox="join-requests"', false);

    $this->actingAs(User::factory()->superAdmin()->create())->get('/dashboard')
        ->assertSee('data-inbox="join-requests"', false)
        ->assertSee('4 people want to join')
        ->assertSee('All branches');
});

it('does not show the inbox to a member', function () {
    $branch = Branch::factory()->create();
    JoinApplication::factory()->pending()->create(['branch_id' => $branch->id]);

    $this->actingAs(User::factory()->member($branch)->create())->get('/dashboard')
        ->assertOk()
        ->assertViewIs('dashboard')
        ->assertDontSee('What needs you today?')
        ->assertDontSee('data-inbox', false);
});

it('keeps members out of the admin panel and sends guests to login', function () {
    $this->actingAs(User::factory()->member(Branch::factory()->create())->create())->get('/admin')->assertRedirect(route('dashboard'));
    auth()->logout();
    $this->get('/dashboard')->assertRedirect(route('login'));
});
