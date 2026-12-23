<?php

use App\Enums\DutyStatus;
use App\Models\DutyAssignment;

// Small phones (360px): buttons in duty rows are as wide as their word, More hints wrap instead of being cut, nothing sits under the raised Scan button.

it('keeps the member page fixes for small phones', function () {
    $css = file_get_contents(resource_path('css/member-home.css'));
    $phone = substr($css, strpos($css, '@media (max-width: 767.98px) {', strpos($css, '---- Phones (360px and up)')));

    expect($phone)->toContain('.mh .ov-row > .ov-row-btn {')
        // Duty cards are compact at every width: date block, word-wide buttons, two answer buttons side by side.
        ->and($css)->toContain('.mh .mh-duty-acts > .mh-ask {')->toContain('.mh .mh-dateblock')->toContain('.mh .mh-duty-acts.mh-two {')
        ->and($css)->toContain('.mh .ov-card-head {')
        // The boxed list look of the More groups stays on the More groups, not on every list of the member pages.
        ->and($css)->toContain('.mh .mh-group .mh-rows {')->not->toContain("\n.mh .mh-rows {")
        ->and(substr($css, strpos($css, '.mh .mh-row-text small {'), 160))->not->toContain('ellipsis');

    expect(file_get_contents(resource_path('views/layouts/app.blade.php')))->toContain('pb-[calc(7rem+env(safe-area-inset-bottom))]');
});

it('puts the reply tag on a duty that needs an answer, and Yes, I\'ll serve / I can\'t side by side, with the reasons panel after them', function () {
    $html = view('components.duty-row', [
        'duty' => tap(DutyAssignment::factory()->create(['status' => DutyStatus::Assigned]))->load('event.branch', 'dutyRole', 'swaps'),
        'answerUrl' => '/dashboard#todo-heading',
    ])->render();

    expect($html)->toMatch('/class="mh-tag mh-tag-warn"[^>]*data-duty-status="assigned"|data-duty-status="assigned"[^>]*class="mh-tag mh-tag-warn"/')
        ->toMatch('/class="mh-duty-acts mh-two">\s*<form method="POST" action="[^"]*duties[^"]*accept.*?<\/form>\s*<button [^>]*>I can&#039;t<\/button>/s')
        ->toContain('class="mh-panel"');
});
