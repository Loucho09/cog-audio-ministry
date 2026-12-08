<?php

use App\Models\Branch;

it('shows "No churches available" instead of an empty church list when there are no branches', function () {
    expect(Branch::count())->toBe(0);

    foreach (['/', '/join'] as $url) {
        $this->get($url)
            ->assertOk()
            ->assertSee('No churches available', false)
            ->assertDontSee('Choose your church', false);
    }
});

it('lists the churches and no empty message when branches exist', function () {
    Branch::factory()->create(['name' => 'COG Trece', 'slug' => 'trece', 'is_main' => false]);

    $this->get('/join')
        ->assertOk()
        ->assertSee('Choose your church', false)
        ->assertSee('COG Trece', false)
        ->assertDontSee('No churches available', false);
});
