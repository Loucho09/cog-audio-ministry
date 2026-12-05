<?php

// Production rehearsal 2026-12-05: the admin brand logo URL was built with asset() while the panel was registered,
// before the request (HTTPS, trusted proxy) was known, so live pages asked for http://.../images/logo.png (mixed content).

it('builds the admin brand logo URL from the current request scheme', function () {
    if (! file_exists(public_path('images/logo.png'))) {
        $this->markTestSkipped('public/images/logo.png is not present.');
    }

    $this->get('https://localhost/admin/login')
        ->assertOk()
        ->assertSee('https://localhost/images/logo.png', false)
        ->assertDontSee('http://localhost/images/logo.png', false);
});
