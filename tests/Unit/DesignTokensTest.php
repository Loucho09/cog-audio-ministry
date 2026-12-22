<?php

/** Shared style values (brain/Features/site-unify-polish.md, section 1). Reads the source CSS; no app boot needed. */
function cssSource(string $file): string
{
    return preg_replace('#/\*.*?\*/#s', '', file_get_contents(dirname(__DIR__, 2)."/resources/css/{$file}"));
}

it('defines every shared token in tokens.css', function () {
    $css = cssSource('tokens.css');

    $names = [
        'r-xs', 'r-sm', 'r-md', 'r-pill',
        'fs-xs', 'fs-sm', 'fs-base', 'fs-lg', 'fs-xl', 'fs-2xl', 'fs-display',
        'sec-y', 'pad', 'gutter',
        'e-0', 'e-1', 'e-2',
        't-fast', 't-base', 't-slow', 'ease-out', 'ease-spring',
    ];

    foreach ($names as $name) {
        expect($css)->toContain("--{$name}:");
    }
});

it('uses only token radii in immersive.css', function () {
    preg_match_all('/border(?:-[a-z]+)*-radius\s*:\s*([^;}]+)/', cssSource('immersive.css'), $matches);

    expect($matches[1])->not->toBeEmpty();

    $token = 'var\(--r-(?:xs|sm|md|pill)\)';
    $part = "#^(?:{$token}|calc\\((?:{$token}|[\\s+*/-])+\\)|50%|inherit|0)$#";

    foreach ($matches[1] as $value) {
        // Split a shorthand on spaces that are not inside calc().
        foreach (preg_split('/\s+(?![^()]*(?:\([^()]*\)[^()]*)*\))/', trim($value)) as $piece) {
            expect($piece)->toMatch($part);
        }
    }
});

it('uses only token durations in immersive.css', function () {
    preg_match_all('/(?<![\w-])(?:transition|animation)(?:-duration|-delay)?\s*:\s*([^;}]+)/', cssSource('immersive.css'), $matches);

    expect($matches[1])->not->toBeEmpty();

    foreach ($matches[1] as $value) {
        expect($value)->not->toMatch('/(?<![\w.-])(?:\d*\.)?\d+m?s\b/');
    }
});
