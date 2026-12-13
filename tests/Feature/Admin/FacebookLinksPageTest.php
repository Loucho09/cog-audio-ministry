<?php

use App\Filament\Pages\FacebookLinks;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Branch;
use App\Models\User;
use Livewire\Livewire;

test('a branch admin sees the Facebook links of their own branch only', function () {
    $branch = Branch::factory()->create();
    $admin = User::factory()->branchAdmin($branch)->create();
    User::factory()->create(['branch_id' => $branch->id, 'name' => 'Ana Linked', 'facebook_url' => 'https://www.facebook.com/ana.linked']);
    User::factory()->create(['branch_id' => $branch->id, 'name' => 'Ben Nolink']);
    User::factory()->create(['branch_id' => Branch::factory()->create()->id, 'name' => 'Cara Elsewhere', 'facebook_url' => 'https://www.facebook.com/cara']);

    $this->actingAs($admin)->get(FacebookLinks::getUrl())
        ->assertOk()
        ->assertSee('Facebook links')
        ->assertSee('Ana Linked')
        ->assertSee('https://www.facebook.com/ana.linked', false)
        ->assertSee('Ben Nolink')
        ->assertSee('Not added yet')
        ->assertDontSee('Cara Elsewhere')
        ->assertDontSee('https://www.facebook.com/cara', false);
});

test('the super admin sees every branch', function () {
    $super = User::factory()->superAdmin()->create();
    User::factory()->create(['branch_id' => Branch::factory()->create(['name' => 'North'])->id, 'name' => 'Dan North', 'facebook_url' => 'https://www.facebook.com/dan']);

    $this->actingAs($super)->get(FacebookLinks::getUrl())
        ->assertOk()
        ->assertSee('Dan North')
        ->assertSee('North')
        ->assertSee('https://www.facebook.com/dan', false);
});

test('a link that is not https is not opened', function () {
    $branch = Branch::factory()->create();
    $admin = User::factory()->branchAdmin($branch)->create();
    User::factory()->create(['branch_id' => $branch->id, 'name' => 'Eve Odd', 'facebook_url' => 'javascript:alert(1)']);

    $this->actingAs($admin)->get(FacebookLinks::getUrl())->assertOk()->assertDontSee('javascript:alert', false);
});

test('the filter shows members with or without a link', function () {
    $branch = Branch::factory()->create();
    $admin = User::factory()->branchAdmin($branch)->create();
    $linked = User::factory()->create(['branch_id' => $branch->id, 'facebook_url' => 'https://www.facebook.com/x']);
    $plain = User::factory()->create(['branch_id' => $branch->id]);

    $this->actingAs($admin);
    Livewire::test(FacebookLinks::class)
        ->filterTable('has_facebook', true)
        ->assertCanSeeTableRecords([$linked])
        ->assertCanNotSeeTableRecords([$plain])
        ->filterTable('has_facebook', false)
        ->assertCanSeeTableRecords([$plain])
        ->assertCanNotSeeTableRecords([$linked]);
});

test('members cannot open the page', function () {
    $this->actingAs(User::factory()->create())->get(FacebookLinks::getUrl())->assertRedirect(route('dashboard'));
});

test('the members list links to the page', function () {
    $admin = User::factory()->branchAdmin(Branch::factory()->create())->create();

    $this->actingAs($admin);
    Livewire::test(ListUsers::class)->assertActionVisible('facebookLinks');
});
