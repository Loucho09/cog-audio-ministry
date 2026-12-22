<?php

use App\Models\Branch;
use Database\Seeders\BranchSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(fn () => $this->withoutVite());

it('shows our churches section with the logo and no satellite wording', function () {
    (new BranchSeeder)->run();

    $response = $this->get('/')
        ->assertOk()
        ->assertSee('Four churches. One team.')
        ->assertSee('alt="Church of God logo: We Exalt You Jesus"', false)
        ->assertSee('images/cog-church-logo-256.png', false);

    foreach (['COG Dasma', 'COG Trece', 'COG Silang', 'COG Jabez'] as $name) {
        $response->assertSee($name);
    }

    // Marilag is COG Dasma's subdivision, not a separate church.
    $response->assertDontSee('COG Marilag');

    expect(strtolower($response->getContent()))->not->toContain('satellite');
});

it('seeds Marilag Subdivision as the COG Dasma address', function () {
    (new BranchSeeder)->run();

    expect(Branch::where('slug', 'marilag')->exists())->toBeFalse()
        ->and(Branch::mainBranch()->address)->toBe('Marilag Subdivision, Aguinaldo Hwy, Dasmariñas, 4114 Cavite');
});

it('upgrades the old short COG Dasma address but keeps other admin edits when reseeding', function () {
    (new BranchSeeder)->run();
    Branch::where('slug', 'dasma')->update(['address' => 'Marilag Subdivision, Dasmariñas']);
    Branch::where('slug', 'trece')->update(['address' => 'Edited by admin', 'map_url' => 'https://maps.app.goo.gl/edited', 'latitude' => 1.5]);

    (new BranchSeeder)->run();

    $trece = Branch::where('slug', 'trece')->first();
    expect(Branch::mainBranch()->address)->toBe('Marilag Subdivision, Aguinaldo Hwy, Dasmariñas, 4114 Cavite')
        ->and($trece->address)->toBe('Edited by admin')
        ->and($trece->map_url)->toBe('https://maps.app.goo.gl/edited')
        ->and((float) $trece->latitude)->toBe(1.5);
});

it('lists the main branch first and reads names from the database', function () {
    Branch::factory()->create(['name' => 'Aaa Branch', 'slug' => 'aaa']);
    Branch::factory()->create(['name' => 'Zzz Main', 'slug' => 'zzz', 'is_main' => true]);

    $this->get('/')->assertOk()->assertSeeInOrder(['Main church', 'Zzz Main', 'Aaa Branch']);
});

it('does not overwrite an admin-edited facebook_url when reseeding', function () {
    (new BranchSeeder)->run();
    Branch::where('slug', 'trece')->update(['facebook_url' => 'https://www.facebook.com/edited']);

    (new BranchSeeder)->run();

    expect(Branch::where('slug', 'trece')->value('facebook_url'))->toBe('https://www.facebook.com/edited');
});

it('does not render a stored non-https facebook_url as a link', function () {
    (new BranchSeeder)->run();
    Branch::where('slug', 'trece')->update(['facebook_url' => 'javascript:alert(1)']);

    $this->get('/')->assertOk()->assertDontSee('javascript:alert(1)', false);
});

it('shows a chip per church with name, address, map link and coordinates from the database', function () {
    (new BranchSeeder)->run();

    $html = $this->get('/')->assertOk()->getContent();
    $doc = new DOMDocument;
    @$doc->loadHTML($html);
    $chips = (new DOMXPath($doc))->query('//*[@id="churches"]//button[@data-church]');

    expect($chips->length)->toBe(4);

    $byName = collect(iterator_to_array($chips))->keyBy(fn ($b) => $b->getAttribute('data-name'));

    Branch::all()->each(function (Branch $branch) use ($byName) {
        $chip = $byName[$branch->name];
        expect($chip->getAttribute('data-addr'))->toBe($branch->address)
            ->and($chip->getAttribute('data-url'))->toBe($branch->map_url)
            ->and((float) $chip->getAttribute('data-lat'))->toBe((float) $branch->latitude)
            ->and((float) $chip->getAttribute('data-lng'))->toBe((float) $branch->longitude)
            ->and($chip->getAttribute('aria-pressed'))->toBe($branch->is_main ? 'true' : 'false')
            ->and(trim($chip->textContent))->toBe($branch->name);
    });

    expect($byName['COG Trece']->getAttribute('data-crop'))->toBe('245,80,600')
        ->and($byName['COG Trece']->getAttribute('data-img'))->toEndWith('images/churches/trece.webp')
        ->and($byName['COG Dasmariñas']->getAttribute('data-img'))->toEndWith('images/cog-church-logo-256.png')
        ->and($byName['COG Dasmariñas']->hasAttribute('data-main'))->toBeTrue();
});

it('renders the main church preview with a Google map, address and a safe directions link', function () {
    (new BranchSeeder)->run();

    $this->get('/')->assertOk()
        ->assertSee('src="https://maps.google.com/maps?q=14.3295571,120.9408217&amp;z=16&amp;t=m&amp;output=embed"', false)
        ->assertSee('title="Google map of COG Dasmariñas"', false)
        ->assertSee('href="https://maps.app.goo.gl/jUnUeLnz5ohavA9U7" target="_blank" rel="noopener"', false)
        ->assertSee('Marilag Subdivision, Aguinaldo Hwy, Dasmariñas, 4114 Cavite')
        ->assertSee('&copy; <a href="https://www.openstreetmap.org/copyright"', false);
});

it('escapes branch values in the churches section', function () {
    Branch::factory()->create([
        'name' => '<script>alert(1)</script> Church',
        'slug' => 'xss',
        'is_main' => true,
        'address' => '"><img src=x onerror=alert(2)>',
        'latitude' => 14.1,
        'longitude' => 120.9,
    ]);

    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('<script>alert(1)</script>')
        ->and($html)->not->toContain('<img src=x onerror=alert(2)>')
        ->and($html)->toContain('data-name="&lt;script&gt;alert(1)&lt;/script&gt; Church"')
        ->and($html)->toContain('data-addr="&quot;&gt;&lt;img src=x onerror=alert(2)&gt;"');
});

it('lists a church without coordinates as a chip but not on the map', function () {
    Branch::factory()->create(['name' => 'Pinned Main', 'slug' => 'pinned', 'is_main' => true, 'latitude' => 14.3, 'longitude' => 120.9]);
    Branch::factory()->create(['name' => 'No Pin Church', 'slug' => 'nopin', 'address' => 'Somewhere in Cavite']);

    $doc = new DOMDocument;
    @$doc->loadHTML($this->get('/')->assertOk()->getContent());
    $xpath = new DOMXPath($doc);
    $chip = $xpath->query('//button[@data-church][@data-name="No Pin Church"]')->item(0);

    expect($chip)->not->toBeNull()
        ->and($chip->getAttribute('data-addr'))->toBe('Somewhere in Cavite')
        ->and($chip->hasAttribute('data-lat'))->toBeFalse()
        ->and($chip->hasAttribute('data-lng'))->toBeFalse()
        ->and($xpath->query('//canvas[@data-churches-map]')->length)->toBe(1);
});

it('hides the map but keeps the chips when no church has coordinates', function () {
    Branch::factory()->create(['name' => 'Only Church', 'slug' => 'only', 'is_main' => true, 'address' => null]);

    $this->get('/')->assertOk()
        ->assertDontSee('data-churches-map', false)
        ->assertSee('data-name="Only Church"', false)
        ->assertDontSee('data-url=', false)
        ->assertSee('Map location to be added.')
        ->assertSee('Address to be added.');
});

it('does not render a non-https map link or an unsafe logo path', function () {
    Branch::factory()->create([
        'name' => 'Odd Church', 'slug' => 'odd', 'is_main' => true,
        'map_url' => 'javascript:alert(1)', 'logo_path' => 'javascript:alert(2)',
    ]);

    $this->get('/')->assertOk()
        ->assertDontSee('javascript:alert(1)', false)
        ->assertDontSee('javascript:alert(2)', false)
        ->assertSee('images/cog-church-logo-256.png', false)
        ->assertDontSee('Get directions');
});

it('does not show a map link to a non-map host or an https logo url', function () {
    Branch::factory()->create([
        'name' => 'Host Church', 'slug' => 'host', 'is_main' => true,
        'latitude' => 14.3, 'longitude' => 120.9,
        'map_url' => 'https://evil.example.com/maps', 'logo_path' => 'https://evil.example.com/logo.png',
    ]);

    $this->get('/')->assertOk()
        ->assertDontSee('evil.example.com', false)
        ->assertSee('data-url="https://www.google.com/maps/search/?api=1&amp;query=14.3000000,120.9000000"', false)
        ->assertSee('images/cog-church-logo-256.png', false);
});

it('announces the chosen church in a small live region, not on the map preview', function () {
    (new BranchSeeder)->run();

    $this->get('/')->assertOk()
        ->assertSee('data-churches-status aria-live="polite"', false)
        ->assertSee('id="churches-preview" data-churches-preview>', false)
        ->assertSee('Use the buttons below to choose a church.');
});

it('features the main church and links each church panel', function () {
    (new BranchSeeder)->run();

    $doc = new DOMDocument;
    @$doc->loadHTML('<?xml encoding="utf-8">'.$this->get('/churches')->assertOk()->getContent());
    $xpath = new DOMXPath($doc);
    $panels = $xpath->query('//main//a[@data-church-card] | //*[contains(@class,"imm-page")]//a[@data-church-card]');
    $main = Branch::mainBranch();

    expect($panels->length)->toBe(4)
        ->and($panels->item(0)->getAttribute('data-church-card'))->toBe($main->slug)
        ->and($panels->item(0)->hasAttribute('data-main-church'))->toBeTrue()
        ->and($xpath->query('//*[@data-main-church]')->length)->toBe(1)
        ->and($xpath->query('//*[contains(text(),"See COG")]')->length)->toBe(0);

    foreach (Branch::all() as $church) {
        $links = $xpath->query('//a[@href="'.route('churches.show', $church).'"][contains(., "'.$church->name.'")]');
        expect($links->length)->toBe(1);
    }
});

it('leaves empty church details out of a church page without placeholder text', function () {
    Branch::factory()->create(['name' => 'Bare Church', 'slug' => 'bare', 'address' => null, 'map_url' => null, 'facebook_url' => null]);

    $this->get('/churches/bare')->assertOk()
        ->assertDontSee('id="church-where"', false)
        ->assertDontSee('id="church-services"', false)
        ->assertDontSee('to be added')
        ->assertDontSee('listed soon');
});

it('names the church in its directions and Facebook buttons', function () {
    (new BranchSeeder)->run();

    $this->get('/churches/trece')->assertOk()
        ->assertSee('aria-labelledby="church-directions church-name"', false)
        ->assertSee('aria-labelledby="church-facebook church-name"', false)
        ->assertSee('<span id="church-name">COG Trece</span>', false);
});
