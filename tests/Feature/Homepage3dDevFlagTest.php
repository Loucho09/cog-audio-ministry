<?php

// The console hero's dev-only 3D override (data-dev-3d) was retired with the immersive homepage
// (brain/Features/homepage-immersive.md): the 3D stage now runs for everyone, so no override is rendered anywhere.

it('does not expose the dev-only 3D override outside the local environment', function () {
    $this->get('/')
        ->assertOk()
        ->assertDontSee('data-dev-3d', false);
});

it('does not expose the retired dev-only 3D override when the app runs locally either', function () {
    $this->app['env'] = 'local';

    $this->get('/')
        ->assertOk()
        ->assertDontSee('data-dev-3d', false);
});
