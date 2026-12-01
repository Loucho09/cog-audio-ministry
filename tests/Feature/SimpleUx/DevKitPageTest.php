<?php

it('returns 404 in the testing environment', function () {
    $this->get('/dev/kit')->assertNotFound();
});

it('returns 404 in production', function () {
    app()['env'] = 'production';

    $this->get(route('dev.kit'))->assertNotFound();
});

it('shows the kit locally without login', function () {
    app()['env'] = 'local';

    $this->get('/dev/kit')
        ->assertOk()
        ->assertSee('noindex', false)
        ->assertSee(__('terms.tone.done'))
        ->assertSee(__('terms.tone.needs_you'))
        ->assertSee(__('terms.tone.waiting'))
        ->assertSee(__('terms.tone.info'))
        ->assertSee(__('terms.step.current'))
        ->assertSee('Ask for cover');
});
