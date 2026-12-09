<?php

use Filament\Facades\Filament;
use Illuminate\Http\Request;

// Production rehearsal 2026-12-05: the admin brand logo URL was built with asset() while the panel was registered,
// before the request (HTTPS, trusted proxy) was known, so live pages asked for http://.../images/logo.png (mixed content).
// /admin/login (the only page that rendered it) was removed 2026-12-09, so the URL is checked on the panel directly.

it('builds the admin brand logo URL from the current request scheme', function () {
    if (! file_exists(public_path('images/logo.png'))) {
        $this->markTestSkipped('public/images/logo.png is not present.');
    }

    url()->setRequest(Request::create('https://localhost/admin'));

    expect(Filament::getPanel('admin')->getBrandLogo())->toBe('https://localhost/images/logo.png');
});
