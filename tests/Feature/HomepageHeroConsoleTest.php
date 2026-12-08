<?php

/**
 * The controllable hero console (spec: brain/Features/hero-controllable-console.md) is no longer on the homepage: the
 * immersive 3D homepage replaced it (brain/Features/homepage-immersive.md). Its files stay on disk, unused, so only the
 * file-level checks remain here.
 */
it('keeps the 16 channels and their join roles in the console config (STREAM is livestream, the rest sound)', function () {
    $config = file_get_contents(resource_path('js/console/config.js'));
    preg_match_all("/\['([A-Z0-9 ]+)', '[^']+', '[^']+', '([a-z_]+)'\]/", $config, $m);

    expect($m[1])->toBe(['KICK', 'SNARE', 'BASS', 'AG', 'KEYS', 'PASTOR', 'WL 1', 'WL 2', 'CHOIR L', 'CHOIR R', 'EG', 'PAD', 'PLAYBK', 'HOST', 'STREAM', 'FX'])
        ->and(array_combine($m[1], $m[2])['STREAM'])->toBe('livestream')
        ->and(array_unique(array_values(array_diff_key(array_combine($m[1], $m[2]), ['STREAM' => 0]))))->toBe(['sound']);
});

it('keeps green out of the console stylesheet (amber SOLO and red MUTE/CLIP are the scoped hero exception)', function () {
    $css = strtolower(file_get_contents(resource_path('css/console.css')));

    expect($css)->not->toMatch('/green|emerald|lime|#22c55e|#10b981/');
});
