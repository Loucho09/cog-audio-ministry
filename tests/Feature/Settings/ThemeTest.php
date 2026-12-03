<?php

use App\Models\Branch;
use App\Models\User;
use App\Services\AccountSettings;
use Database\Seeders\RoleSeeder;

beforeEach(function () {
    $this->seed(RoleSeeder::class);
    $this->branch = Branch::factory()->create();
});

test('the page applies the account theme before paint', function (string $theme) {
    $member = User::factory()->member($this->branch)->create();
    app(AccountSettings::class)->update($member, ['theme' => $theme]);

    $this->actingAs($member)->get('/settings')
        ->assertOk()
        ->assertSee("var account = '{$theme}';", false);
})->with(['light', 'dark', 'system']);

test('the navbar toggle saves to the account when signed in', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();

    $this->actingAs($admin)->get('/settings')
        ->assertSee('data-theme-save-url="'.route('settings.update').'"', false);

    $this->patchJson('/settings', ['theme' => 'light'])->assertOk();
    expect($admin->fresh()->theme)->toBe('light');
});

test('visitors keep the browser-only theme', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('var account = null;', false)
        ->assertDontSee('data-theme-save-url', false);
});
