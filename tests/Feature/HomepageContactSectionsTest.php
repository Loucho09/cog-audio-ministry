<?php

use App\Models\Branch;
use App\Models\TeamMember;
use Database\Seeders\BranchSeeder;

beforeEach(fn () => $this->withoutVite());

it('hides the team section when the only featured person is not published', function () {
    TeamMember::factory()->create(['name' => 'Test Person', 'is_featured' => true, 'is_published' => false]);

    $this->get('/')->assertOk()->assertDontSee('id="team"', false)->assertDontSee('Test Person');
});

it('shows featured team members, full-time first', function () {
    TeamMember::factory()->create(['name' => 'Part Timer', 'is_featured' => true, 'is_full_time' => false, 'sort_order' => 1]);
    TeamMember::factory()->create(['name' => 'Full Timer', 'is_featured' => true, 'is_full_time' => true, 'sort_order' => 2]);
    TeamMember::factory()->create(['name' => 'Hidden One', 'is_featured' => false]);

    $this->get('/')->assertOk()
        ->assertSee('id="team"', false)
        ->assertSeeInOrder(['Full Timer', 'Part Timer'])
        ->assertDontSee('Hidden One');
});

it('shows no team section and no placeholder cards when nobody is featured', function () {
    $this->get('/')->assertOk()
        ->assertDontSee('id="team"', false)
        ->assertDontSee('TODO: team member')
        ->assertDontSee('Role to be added');
});

it('links the join button to the application form in the same tab', function () {
    $html = $this->get('/')->assertOk()->getContent();
    $url = preg_quote(route('join.create'), '/');

    preg_match('/<section[^>]*id="join".*?(<a href="'.$url.'"[^>]*>)(.*?)<\/a>/s', $html, $m);

    expect($m)->not->toBeEmpty()
        ->and($m[1])->not->toContain('target=')->not->toContain('rel=')
        ->and($m[2])->toContain('Apply to join');
});

it('points the other join calls to action at the application form', function () {
    $this->get('/')->assertOk()->assertSee('href="'.route('join.create').'"', false);
});

it('shows the map only when an address is set', function () {
    config()->set('ministry.address', null);
    $this->get('/')->assertOk()->assertDontSee('<iframe', false);

    config()->set('ministry.address', '123 Sample St, Dasmariñas');
    $this->get('/')->assertOk()
        ->assertSee('maps.google.com/maps?q='.urlencode('123 Sample St, Dasmariñas'), false)
        ->assertSee('loading="lazy"', false)
        ->assertSee('referrerpolicy="no-referrer-when-downgrade"', false);
});

it('shows the same COG Dasma address in Contact as on the churches page', function () {
    (new BranchSeeder)->run();
    $address = Branch::query()->where('is_main', true)->value('address');

    expect(config('ministry.address'))->toBe($address);

    $this->get('/')->assertOk()
        ->assertDontSee('Address: coming soon')
        ->assertSee('maps.google.com/maps?q='.urlencode($address), false);
    $this->get('/churches')->assertOk()->assertSee($address);
});

it('encodes special characters in the map address', function () {
    config()->set('ministry.address', 'Lot 1 & 2 "Sample" St');

    $this->get('/')->assertOk()
        ->assertSee('maps.google.com/maps?q='.urlencode('Lot 1 & 2 "Sample" St').'&amp;output=embed', false)
        ->assertDontSee('q=Lot 1 & 2', false);
});

it('links Messenger to the ministry page by default', function () {
    $this->get('/')->assertOk()
        ->assertSee('href="https://m.me/COGAudioDasma"', false)
        ->assertDontSee('Messenger: coming soon');
});

it('hides the Messenger link when null and shows it when set', function () {
    config()->set('ministry.messenger_url', null);
    $this->get('/')->assertOk()->assertDontSee('>Messenger<', false);

    config()->set('ministry.messenger_url', 'https://m.me/example');
    $this->get('/')->assertOk()->assertSee('href="https://m.me/example"', false)->assertSee('>Messenger<', false);
});

it('shows the email and Facebook links in the contact section', function () {
    $this->get('/')->assertOk()
        ->assertSee('id="contact"', false)
        ->assertSee('mailto:'.config('ministry.email'), false)
        ->assertSee(config('ministry.facebook_url'), false);
});

it('shows Join Us and Contact links in the navbar', function () {
    $this->get('/')->assertOk()
        ->assertSee(route('join.create'), false)
        ->assertSee(route('home').'#contact', false);
});
