<?php

use Illuminate\Support\Facades\Blade;

// Icon path fragments from components/tabler-icon.blade.php, one per tone.
$tones = [
    'done' => ['class' => 'tone-done', 'icon' => 'M9 12l2 2l4 -4', 'word' => 'Done'],
    'needs-you' => ['class' => 'tone-needs-you', 'icon' => 'M12 8v4', 'word' => 'Needs you'],
    'waiting' => ['class' => 'tone-waiting', 'icon' => 'M12 7v5l3 3', 'word' => 'Waiting'],
    'info' => ['class' => 'tone-info', 'icon' => 'M12 9h.01', 'word' => 'Info'],
];

it('renders the tone class, icon and default word for each tone', function (string $tone, array $expected) {
    $html = Blade::render('<x-status-pill tone="'.$tone.'" />');

    expect($html)
        ->toContain('<span')
        ->toContain($expected['class'])
        ->toContain('<svg')
        ->toContain($expected['icon'])
        ->toContain('aria-hidden="true"')
        ->toContain($expected['word']);
})->with(array_map(fn ($tone, $expected) => [$tone, $expected], array_keys($tones), $tones));

it('uses the icon for each tone', function () {
    expect(Blade::render('<x-status-pill tone="done" />'))->toContain('M9 12l2 2l4 -4')
        ->and(Blade::render('<x-status-pill tone="needs-you" />'))->toContain('M12 8v4')
        ->and(Blade::render('<x-status-pill tone="waiting" />'))->toContain('M12 7v5l3 3')
        ->and(Blade::render('<x-status-pill tone="info" />'))->toContain('M12 9h.01');
});

it('uses a custom label instead of the default word', function () {
    $html = Blade::render('<x-status-pill tone="waiting" label="Waiting for admin OK" />');

    expect($html)->toContain('Waiting for admin OK')
        ->and($html)->not->toContain('>Waiting<');
});

it('escapes the label', function () {
    $html = Blade::render('<x-status-pill tone="info" label="<script>alert(1)</script>" />');

    expect($html)->not->toContain('<script>')
        ->and($html)->toContain('&lt;script&gt;');
});

it('renders the small size with smaller icon classes', function () {
    $html = Blade::render('<x-status-pill tone="done" size="sm" />');

    expect($html)->toContain('h-3.5 w-3.5')
        ->and($html)->toContain('py-0.5');
});

// Blade wraps errors thrown inside a component in ViewException, keeping the original message.
function statusPillError(string $template): Throwable
{
    try {
        Blade::render($template);
    } catch (Throwable $e) {
        return $e;
    }

    test()->fail('Expected the status pill to throw.');
}

it('fails loudly on an unknown tone', function () {
    $e = statusPillError('<x-status-pill tone="green" />');

    expect($e->getMessage())->toContain('Unknown status pill tone [green]');
});

it('fails loudly when no tone is given', function () {
    $e = statusPillError('<x-status-pill />');

    expect($e->getMessage())->toContain('Unknown status pill tone [NULL]');
});

it('fails loudly on an unknown size', function () {
    $e = statusPillError('<x-status-pill tone="done" size="xl" />');

    expect($e->getMessage())->toContain('Unknown status pill size [xl]');
});

it('writes every tone class out in full so the Tailwind build keeps it', function () {
    // A built-up name like "tone-{$tone}" is not seen by Tailwind's content scan and gets purged.
    $source = file_get_contents(resource_path('views/components/status-pill.blade.php'));

    foreach (['tone-done', 'tone-needs-you', 'tone-waiting', 'tone-info'] as $class) {
        expect($source)->toContain("'{$class}'");
    }
});
