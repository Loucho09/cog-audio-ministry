<?php

use Illuminate\Support\Facades\Blade;

// Splits the rendered list into one chunk per <li> so each step can be checked on its own.
function stepItems(string $html): array
{
    return array_slice(explode('<li', $html), 1);
}

// Blade wraps errors thrown inside a component in ViewException, keeping the original message.
function stepTrackerError(string $template): Throwable
{
    try {
        Blade::render($template);
    } catch (Throwable $e) {
        return $e;
    }

    test()->fail('Expected the step tracker to throw.');
}

it('marks steps before current as done, current as current, and later steps as next', function () {
    $html = Blade::render('<x-step-tracker :steps="[\'Ask\', \'Confirm\', \'Serve\']" :current="2" />');
    $items = stepItems($html);

    expect($items)->toHaveCount(3);

    // First step: done (check icon and hidden "done").
    expect($items[0])->toContain('M9 12l2 2l4 -4')
        ->and($items[0])->toContain('Ask')
        ->and($items[0])->toContain('(done)')
        ->and($items[0])->not->toContain('aria-current');

    // Second step: current, marked for assistive tech.
    expect($items[1])->toContain('aria-current="step"')
        ->and($items[1])->toContain('Confirm')
        ->and($items[1])->toContain('(current step)')
        ->and($items[1])->not->toContain('M9 12l2 2l4 -4');

    // Third step: next, no check icon, no aria-current.
    expect($items[2])->toContain('Serve')
        ->and($items[2])->toContain('(next)')
        ->and($items[2])->not->toContain('aria-current')
        ->and($items[2])->not->toContain('M9 12l2 2l4 -4');
});

it('marks every step done and sets no aria-current when current is past the last step', function () {
    $html = Blade::render('<x-step-tracker :steps="[\'One\', \'Two\']" :current="3" />');
    $items = stepItems($html);

    expect($items)->toHaveCount(2)
        ->and($html)->not->toContain('aria-current')
        ->and($html)->not->toContain('(current step)')
        ->and($html)->not->toContain('(next)');

    foreach ($items as $item) {
        expect($item)->toContain('M9 12l2 2l4 -4')->toContain('(done)');
    }
});

it('marks the first step current when current is 1', function () {
    $html = Blade::render('<x-step-tracker :steps="[\'One\', \'Two\', \'Three\']" :current="1" />');
    $items = stepItems($html);

    expect($items[0])->toContain('aria-current="step"')
        ->and($items[1])->toContain('(next)')
        ->and($items[2])->toContain('(next)');
});

it('escapes step text and the label', function () {
    $html = Blade::render('<x-step-tracker :steps="[\'<script>alert(1)</script>\', \'Next\']" :current="1" :label="\'Set <b>up</b>\'" />');

    expect($html)->not->toContain('<script>alert(1)</script>')
        ->and($html)->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->and($html)->toContain('aria-label="Set &lt;b&gt;up&lt;/b&gt;"')
        ->and($html)->not->toContain('<b>up</b>');
});

it('throws for a single step', function () {
    $error = stepTrackerError('<x-step-tracker :steps="[\'Only\']" :current="1" />');

    expect($error->getMessage())->toContain('2 to 5 string steps');
});

it('throws for six steps', function () {
    $error = stepTrackerError('<x-step-tracker :steps="[\'a\', \'b\', \'c\', \'d\', \'e\', \'f\']" :current="1" />');

    expect($error->getMessage())->toContain('2 to 5 string steps');
});

it('accepts five steps', function () {
    $html = Blade::render('<x-step-tracker :steps="[\'a\', \'b\', \'c\', \'d\', \'e\']" :current="1" />');

    expect(stepItems($html))->toHaveCount(5);
});

it('throws for a current below 1', function () {
    $error = stepTrackerError('<x-step-tracker :steps="[\'a\', \'b\']" :current="0" />');

    expect($error->getMessage())->toContain('whole number of 1 or more');
});

it('uses Progress as the default aria-label', function () {
    $html = Blade::render('<x-step-tracker :steps="[\'a\', \'b\']" :current="1" />');

    expect($html)->toContain('<ol')
        ->and($html)->toContain('aria-label="Progress"');
});

it('uses a custom aria-label when given', function () {
    $html = Blade::render('<x-step-tracker :steps="[\'a\', \'b\']" :current="1" label="Duty steps" />');

    expect($html)->toContain('aria-label="Duty steps"')
        ->and($html)->not->toContain('aria-label="Progress"');
});
