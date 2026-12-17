<?php

use Illuminate\Support\Facades\View;

it('has no doubled word in the admin tutorials', function () {
    expect(file_get_contents(lang_path('en/admin_learn.php')))->not->toContain('Open Open');
});

it('labels both homepage header sign-in buttons "Log in" from one key', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect(substr_count($html, '>'.__('auth.log_in').'</a>'))->toBeGreaterThanOrEqual(2)
        ->and($html)->not->toContain('data-imm-mobile-account>Login</a>');
});

it('keeps the app install steps a numbered list for screen readers', function () {
    $this->get('/app')->assertOk()->assertSee('<ol role="list" class="imm-app-steps"', false);
});

it('removed the unused glow and eq-bars components', function () {
    expect(View::exists('components.site.glow'))->toBeFalse()
        ->and(View::exists('components.site.eq-bars'))->toBeFalse();
});
