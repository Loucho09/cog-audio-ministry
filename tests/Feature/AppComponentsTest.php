<?php

use Illuminate\Support\Facades\Blade;

// V14 app components (brain/Decisions/app-redesign-v14-mix.md): stat tile, toggle row, sheet, and the look="app" variants.

it('prints the real number in a stat tile and marks it for count-up', function () {
    $html = Blade::render('<x-stat-tile label="Duties this month" :value="1234" trend="+3 this week" trend-direction="up" hint="Keep it up." />');

    expect($html)->toContain('data-stat-tile')
        ->and($html)->toContain('Duties this month')
        ->and($html)->toContain('<span class="sr-only">1,234</span>')
        ->and($html)->toContain('data-count-up="1234"')
        ->and($html)->toContain('>1,234</span>')
        ->and($html)->toContain('+3 this week')
        ->and($html)->toContain('text-primary-dark dark:text-primary')
        ->and($html)->toContain('Keep it up.')
        ->and($html)->not->toContain('green');
});

it('formats decimals and skips count-up for a non-numeric value', function () {
    expect(Blade::render('<x-stat-tile label="Rate" :value="92.5" :decimals="1" suffix="%" />'))
        ->toContain('<span class="sr-only">92.5%</span>')
        ->toContain('data-decimals="1"');

    $text = Blade::render('<x-stat-tile label="Status" value="n/a" />');

    expect($text)->toContain('n/a')->not->toContain('data-count-up');
});

it('renders a toggle row as a real switch that posts with a form', function () {
    $html = Blade::render('<x-toggle-row name="email_alerts" title="Email alerts" description="Get an email." icon="mail" checked off-value="0" />');

    expect($html)->toContain('type="checkbox"')
        ->and($html)->toContain('role="switch"')
        ->and($html)->toContain('name="email_alerts"')
        ->and($html)->toContain('value="1"')
        ->and($html)->toMatch('/role="switch"[^>]*\schecked[\s>]/')
        ->and($html)->toContain('<input type="hidden" name="email_alerts" value="0">')
        ->and($html)->toContain('for="toggle-email-alerts"')
        ->and($html)->toContain('aria-labelledby="toggle-email-alerts-title"')
        ->and($html)->toContain('aria-describedby="toggle-email-alerts-desc"')
        ->and($html)->toContain('min-h-11')
        ->and($html)->toContain('peer-focus-visible:ring-2');
});

it('leaves a toggle row unchecked with no hidden field by default', function () {
    $html = Blade::render('<x-toggle-row name="prefs[reminders]" title="Reminders" />');

    expect($html)->not->toMatch('/\schecked[\s>]/')
        ->and($html)->not->toContain('type="hidden"')
        ->and($html)->toContain('id="toggle-prefs-reminders"')
        ->and($html)->not->toContain('aria-describedby');
});

it('renders a sheet as a modal dialog with a close button', function () {
    $html = Blade::render(<<<'BLADE'
        <x-sheet id="filters" title="Filters">
            <x-slot:trigger><button type="button" x-on:click="show($el)">Open</button></x-slot:trigger>
            Body text
            <x-slot:footer><button type="button">Apply</button></x-slot:footer>
        </x-sheet>
        BLADE);

    expect($html)->toContain('x-data="sheet(')
        ->and($html)->toContain('x-teleport="body"')
        ->and($html)->toContain('role="dialog"')
        ->and($html)->toContain('aria-modal="true"')
        ->and($html)->toContain('aria-labelledby="filters-title"')
        ->and($html)->toContain('id="filters-title"')
        ->and($html)->toContain('x-on:keydown.escape.window="hide()"')
        ->and($html)->toContain('aria-label="'.__('terms.sheet.close').'"')
        ->and($html)->toContain('Body text')
        ->and($html)->toContain('Apply')
        ->and($html)->toContain('Open');
});

it('keeps the default x-card output unchanged for the homepage', function () {
    expect(Blade::render('<x-card class="gap-4">Hi</x-card>'))->toBe(
        '<div class="flex h-full flex-col rounded-console border border-border bg-surface p-6 transition-colors hover:border-primary/40 lg:p-8 gap-4">'."\n    Hi\n</div>\n"
    );
});

it('renders the app card look with an optional hover lift', function () {
    $plain = Blade::render('<x-card look="app">Hi</x-card>');
    $lift = Blade::render('<x-card look="app" interactive>Hi</x-card>');

    expect($plain)->toContain('data-card="app"')
        ->and($plain)->toContain('rounded-card')
        ->and($plain)->toContain('shadow-card')
        ->and($plain)->not->toContain('rounded-console')
        ->and($plain)->not->toContain('app-lift')
        ->and($lift)->toContain('app-lift');
});

it('keeps the homepage button look and gives the app look a full pill', function () {
    $home = Blade::render('<x-button href="/x" variant="ghost">Go</x-button>');
    $app = Blade::render('<x-button look="app">Save</x-button>');

    expect($home)->toContain('rounded-console')
        ->and($home)->toContain('btn-underline')
        ->and($app)->toContain('rounded-full')
        ->and($app)->not->toContain('rounded-console')
        ->and($app)->not->toContain('btn-underline');
});

it('keeps the homepage skeleton look and adds the app look', function () {
    expect(Blade::render('<x-skeleton variant="card" />'))->toContain('rounded-console border border-text/15')
        ->and(Blade::render('<x-skeleton look="app" variant="card" />'))->toContain('rounded-card')->toContain('shadow-card')
        ->and(Blade::render('<x-skeleton look="app" variant="block" />'))->toContain('rounded-card')->not->toContain('rounded-console');
});

it('shows the app components on the local dev kit', function () {
    app()['env'] = 'local';

    $this->get('/dev/kit')
        ->assertOk()
        ->assertSee('role="switch"', false)
        ->assertSee('role="dialog"', false)
        ->assertSee('data-stat-tile', false)
        ->assertSee('data-enter', false);
});
