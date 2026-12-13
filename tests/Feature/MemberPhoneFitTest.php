<?php

// Small phones (360px): buttons in duty rows are as wide as their word, More hints wrap instead of being cut, nothing sits under the raised Scan button.

it('keeps the member page fixes for small phones', function () {
    $css = file_get_contents(resource_path('css/member-home.css'));
    $phone = substr($css, strpos($css, '@media (max-width: 767.98px) {', strpos($css, '---- Phones (360px and up)')));

    expect($phone)->toContain('.mh .mh-duty-item > .mh-ask {')->toContain('.mh .ov-row > .ov-row-btn {')
        ->and($css)->toContain('.mh .ov-card-head {')
        ->and(substr($css, strpos($css, '.mh .mh-row-text small {'), 160))->not->toContain('ellipsis');

    expect(file_get_contents(resource_path('views/layouts/app.blade.php')))->toContain('pb-[calc(7rem+env(safe-area-inset-bottom))]');
});
