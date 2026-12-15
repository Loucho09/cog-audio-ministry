<?php

use App\Filament\Support\Ring;
use App\Models\Branch;
use App\Models\User;

test('the members list shows a member photo in the ring', function () {
    $branch = Branch::factory()->create();
    $admin = User::factory()->branchAdmin($branch)->create();
    User::factory()->create(['branch_id' => $branch->id, 'name' => 'Ana Photo', 'avatar_path' => 'avatars/ana.webp']);
    User::factory()->create(['branch_id' => $branch->id, 'name' => 'Ben Plain']);

    $this->actingAs($admin)->get(route('filament.admin.resources.users.index'))
        ->assertOk()
        ->assertSee('cog-ring cog-ring-photo', false)
        ->assertSee('avatars/ana.webp', false)
        ->assertSee('Ben Plain');
});

test('the ring keeps the initials when there is no photo', function () {
    expect(Ring::photo(null, 'Ben Plain'))->toBe(Ring::person('Ben Plain'))
        ->and(Ring::photo('https://example.test/a.webp?x=1&y="2"', 'Ana'))
        ->toContain('class="cog-ring cog-ring-photo"')
        ->toContain('&amp;y=&quot;2&quot;')
        ->toContain('alt=""');
});
