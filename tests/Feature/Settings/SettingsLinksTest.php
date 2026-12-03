<?php

use App\Models\Branch;
use App\Models\User;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->branch = Branch::factory()->create();
});

test('member dashboard links to settings', function () {
    $member = User::factory()->member($this->branch)->create();

    $this->actingAs($member)->get('/dashboard')
        ->assertOk()
        ->assertSee(route('settings.edit'))
        ->assertSee('data-settings-link', false);
});

test('admin dashboard links to settings', function (string $role) {
    $admin = $role === 'super-admin'
        ? User::factory()->superAdmin()->create()
        : User::factory()->branchAdmin($this->branch)->create();

    $this->actingAs($admin)->get('/dashboard')
        ->assertOk()
        ->assertSee(route('settings.edit'));
})->with(['branch-admin', 'super-admin']);

test('the filament user menu links to settings', function () {
    $admin = User::factory()->superAdmin()->create();

    $this->actingAs($admin)->get('/admin')
        ->assertOk()
        ->assertSee(route('settings.edit'));
});

test('profile page navbar links to settings', function () {
    $member = User::factory()->member($this->branch)->create();

    $this->actingAs($member)->get('/profile')->assertSee(route('settings.edit'));
});
