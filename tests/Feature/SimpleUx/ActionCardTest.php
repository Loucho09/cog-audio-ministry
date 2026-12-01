<?php

use Illuminate\Support\Facades\Blade;

it('renders the title as an h3 by default', function () {
    $html = Blade::render('<x-action-card title="Your duty on Sunday" />');

    expect($html)->toContain('<h3')
        ->and($html)->toContain('Your duty on Sunday')
        ->and($html)->toContain('rounded-console border border-border bg-surface');
});

it('renders the title as an h2 when heading-level is 2', function () {
    $html = Blade::render('<x-action-card title="Your duties" :heading-level="2" />');

    expect($html)->toContain('<h2')
        ->and($html)->toContain('Your duties')
        ->and($html)->not->toContain('<h3');
});

it('renders the hint line', function () {
    $html = Blade::render('<x-action-card title="Duty" hint="Tap below to reply." />');

    expect($html)->toContain('Tap below to reply.');
});

it('omits the hint when it is not given', function () {
    $html = Blade::render('<x-action-card title="Duty" />');

    expect($html)->not->toContain('<p class="mt-1 text-sm text-text">');
});

it('renders the meta line', function () {
    $html = Blade::render('<x-action-card title="Duty"><x-slot:meta>Sun 5:30 AM · Main hall</x-slot:meta></x-action-card>');

    expect($html)->toContain('Sun 5:30 AM · Main hall')
        ->and($html)->toContain('font-mono');
});

it('renders a status pill when a tone is given', function () {
    $html = Blade::render('<x-action-card title="Duty" tone="needs-you" />');

    expect($html)->toContain('tone-needs-you')
        ->and($html)->toContain('Needs you');
});

it('uses the status word as the pill label when status is given', function () {
    $html = Blade::render('<x-action-card title="Duty" tone="needs-you" status="Please reply" />');

    expect($html)->toContain('Please reply')
        ->and($html)->not->toContain('>Needs you<');
});

it('renders no pill when no tone is given', function () {
    $html = Blade::render('<x-action-card title="Duty" />');

    expect($html)->not->toContain('tone-base');
});

it('renders the main action slot in the footer', function () {
    $html = Blade::render('<x-action-card title="Duty"><x-slot:action><button type="button">I can serve</button></x-slot:action></x-action-card>');

    expect($html)->toContain('I can serve')
        ->and($html)->toContain('w-full sm:w-auto');
});

it('renders the secondary link only when given', function () {
    $without = Blade::render('<x-action-card title="Duty"><x-slot:action><button type="button">Go</button></x-slot:action></x-action-card>');
    $with = Blade::render('<x-action-card title="Duty"><x-slot:action><button type="button">Go</button></x-slot:action><x-slot:secondary><a href="#">Ask someone to cover</a></x-slot:secondary></x-action-card>');

    expect($without)->not->toContain('Ask someone to cover')
        ->and($with)->toContain('Ask someone to cover')
        ->and($with)->toContain('Go');
});

it('renders the default slot as the body', function () {
    $html = Blade::render('<x-action-card title="Duty">Bring the in-ear monitors.</x-action-card>');

    expect($html)->toContain('Bring the in-ear monitors.');
});

it('omits the footer when there is no action or secondary slot', function () {
    $html = Blade::render('<x-action-card title="Duty" hint="Nothing to do." />');

    expect($html)->not->toContain('mt-4 flex flex-col');
});

it('shows a status word without a tone as an info pill', function () {
    $html = Blade::render('<x-action-card title="Duty" status="Posted" />');

    expect($html)->toContain('tone-info')
        ->and($html)->toContain('Posted');
});
