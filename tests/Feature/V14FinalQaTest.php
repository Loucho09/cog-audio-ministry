<?php

use App\Models\Branch;
use App\Models\User;
use Database\Seeders\RoleSeeder;

// V14 S7 final QA polish: live pop-ups use the app card radius + lift shadow, every app sheet and phone menu dims the
// page with the --scrim token (visible on the navy dark page), and the admin skin fixes keyboard focus on filter tabs
// and the select "clear" x. Look only: no routes, logic or permissions changed.

it('renders live pop-ups and the phone menu backdrop in the V14 look for a signed-in member', function () {
    $this->seed(RoleSeeder::class);
    $member = User::factory()->member(Branch::factory()->create())->create();

    $html = $this->actingAs($member)->get('/dashboard')->assertOk()->getContent();
    $toasts = str($html)->after('data-live-notices')->before('</section>')->toString();

    expect($toasts)->toContain('rounded-card')->toContain('shadow-lift')->not->toContain('rounded-console')
        ->and($html)->toContain('bg-scrim')->not->toContain('bg-console/40');
});

it('uses the scrim token in every app sheet and admin nav backdrop', function () {
    foreach (['sheet', 'admin-nav', 'app-shell'] as $component) {
        $view = file_get_contents(resource_path("views/components/{$component}.blade.php"));

        expect($view)->toContain('bg-scrim')->not->toContain('bg-console/40');
    }

    expect(file_get_contents(base_path('tailwind.config.js')))->toContain("scrim: 'var(--scrim)'");
});

it('gives filter tabs and the select clear button a visible keyboard focus in the admin skin', function () {
    $s7 = str(file_get_contents(resource_path('css/filament/admin-skin.css')))
        ->after('---- 19. Final QA (V14 S7)')->before('/* Print')->toString();

    expect($s7)->toContain('.fi-tabs-item:focus-visible')
        ->toContain('.fi-select-input-value-remove-btn::after')
        ->toContain('.fi-select-input-value-remove-btn:focus-visible')
        ->and(preg_match('/#[0-9a-fA-F]{3,8}\b/', $s7))->toBe(0);
});

it('still sends a visitor to the login page', function () {
    $this->get('/dashboard')->assertRedirect('/login');
});
