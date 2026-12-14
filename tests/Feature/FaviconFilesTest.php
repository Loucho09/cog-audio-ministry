<?php

// Every icon the shared favicon tags point to must exist in public/, or browsers get a 404.
it('only links favicon files that exist', function () {
    $html = view('components.site.favicons')->render();

    preg_match_all('/href="([^"]+)"/', $html, $m);

    expect($m[1])->not->toBeEmpty();

    foreach ($m[1] as $href) {
        $path = public_path(ltrim(parse_url($href, PHP_URL_PATH), '/'));
        expect(is_file($path))->toBeTrue("Missing icon file: {$href}");
    }
});

it('has a real icon image in favicon.ico', function () {
    $bytes = file_get_contents(public_path('favicon.ico'));

    expect(substr($bytes, 0, 4))->toBe("\x00\x00\x01\x00");
});
