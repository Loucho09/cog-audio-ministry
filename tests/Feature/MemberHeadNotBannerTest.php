<?php

use App\Http\Controllers\DashboardController;
use App\Models\Branch;
use App\Models\User;

beforeEach(function () {
    $this->withoutVite();
    $this->actingAs(User::factory()->member(Branch::factory()->create())->create());
});

// QA L10: the greeting block sits inside <main>, so a <header> there read as a second banner to screen readers (axe).
it('draws the member home greeting as a plain block, not a header landmark', function () {
    $html = noLeakMain($this->get(route('dashboard'))->assertOk()->getContent());

    expect($html)->toContain('<div data-enter class="cog-head mh-hello">')
        ->and($html)->not->toMatch('/<header[^>]*cog-head/');
});

it('draws each member page heading as a plain block, not a header landmark', function () {
    foreach (DashboardController::PAGES as $page) {
        $html = noLeakMain($this->get(route('member.page', $page))->assertOk()->getContent());

        expect($html)->toContain('<div data-enter class="cog-head">')
            ->and($html)->not->toMatch('/<header[^>]*cog-head/');
    }
});
