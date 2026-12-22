<?php

// The compact homepage footer: the wordmark, every link it had before, and the bottom row.
it('keeps every footer link with the wordmark and the bottom row', function () {
    $html = $this->get('/')->assertOk()->getContent();

    $footer = substr($html, strpos($html, '<footer class="imm-footer">'));
    $footer = substr($footer, 0, strpos($footer, '</footer>'));

    expect($footer)
        ->toContain('imm-footer-mark')
        ->toContain('aria-label="'.e(config('ministry.name')).'"')
        ->toContain('href="'.route('join.create').'"')
        ->toContain('href="'.route('serve').'"')
        ->toContain('href="'.route('churches.index').'"')
        ->toContain('href="'.route('privacy').'"')
        ->toContain('href="'.route('terms').'"')
        ->toContain('href="'.route('login').'"')
        ->toContain('href="#contact"')
        ->toContain('href="#top"')
        ->toContain('Back to the mixer')
        ->toContain('&copy; '.e(config('ministry.name')))
        // Contact block (config/ministry.php).
        ->toContain('href="'.config('ministry.facebook_url').'"')
        ->toContain('href="mailto:'.config('ministry.email').'"');

    expect(is_file(public_path('images/logo-wordmark.webp')))->toBeTrue();
});
