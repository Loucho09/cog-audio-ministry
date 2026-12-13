<?php

use App\Enums\DutyStatus;
use App\Models\DutyAssignment;

// Small phones (360px): buttons in duty rows are as wide as their word, More hints wrap instead of being cut, nothing sits under the raised Scan button.

it('keeps the member page fixes for small phones', function () {
    $css = file_get_contents(resource_path('css/member-home.css'));
    $phone = substr($css, strpos($css, '@media (max-width: 767.98px) {', strpos($css, '---- Phones (360px and up)')));

    expect($phone)->toContain('.mh .mh-duty-acts > .mh-ask {')->toContain('.mh .mh-duty-item .ov-ring {')->toContain('.mh .ov-row > .ov-row-btn {')
        ->and($css)->toContain('.mh .ov-card-head {')
        // The boxed list look of the More groups stays on the More groups, not on every list of the member pages.
        ->and($css)->toContain('.mh .mh-group .mh-rows {')->not->toContain("\n.mh .mh-rows {")
        ->and(substr($css, strpos($css, '.mh .mh-row-text small {'), 160))->not->toContain('ellipsis');

    expect(file_get_contents(resource_path('views/layouts/app.blade.php')))->toContain('pb-[calc(7rem+env(safe-area-inset-bottom))]');
});

it('puts the status and its one button of a duty row together, with the cover panel after them', function () {
    $html = view('components.duty-row', [
        'duty' => tap(DutyAssignment::factory()->create(['status' => DutyStatus::Assigned]))->load('event.branch', 'dutyRole', 'swaps'),
        'answerUrl' => '/dashboard#todo-heading',
    ])->render();

    expect($html)->toMatch('/<div class="mh-duty-acts">\s*<span data-duty-status="assigned"[^>]*>.*?<\/span>\s*<a [^>]*class="ov-btn ov-btn-main mh-ask"/s');
});
