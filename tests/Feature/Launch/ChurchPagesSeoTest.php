<?php

use App\Models\Branch;
use App\Models\Service;
use App\Models\User;
use Database\Seeders\BranchSeeder;

beforeEach(function () {
    $this->seed(BranchSeeder::class);
});

function jsonLd(string $html): array
{
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

    return array_map(fn ($json) => json_decode($json, true, flags: JSON_THROW_ON_ERROR), $m[1]);
}

it('gives every church in the branches table its own page, with search title, description and canonical', function () {
    foreach (Branch::all() as $church) {
        $this->get('/churches/'.$church->slug)->assertOk()
            ->assertSee('<h1', false)
            ->assertSee($church->name.' Audio Ministry')
            ->assertSee('<link rel="canonical" href="'.route('churches.show', $church).'"', false)
            ->assertSee('<meta name="description"', false);
    }

    $this->get('/churches/dasma')->assertSee('<title>COG Dasmariñas Audio Ministry in Cavite | COG Audio Ministry</title>', false);
    $this->get('/churches/trece')->assertSee('<title>COG Trece Audio Ministry in Trece Martires City | COG Audio Ministry</title>', false)
        ->assertSee('Also known as COG Trece Martires');
    $this->get('/churches/dasma')->assertSee('COG Dasma');
});

it('has no page for a town without a church in the branches table', function () {
    foreach (['imus', 'bacoor', 'tagaytay', 'tanza', 'general-trias'] as $slug) {
        $this->get('/churches/'.$slug)->assertNotFound();
    }
});

it('marks up a church page as a Church with its address, map and breadcrumbs', function () {
    $church = Branch::where('slug', 'silang')->sole();
    $data = jsonLd($this->get('/churches/silang')->getContent());

    expect($data[0]['@type'])->toBe('Church')
        ->and($data[0]['name'])->toBe('COG Silang')
        ->and($data[0]['address']['streetAddress'])->toBe($church->address)
        ->and($data[0]['address']['addressLocality'])->toBe('Silang')
        ->and($data[0]['geo']['latitude'])->toBe((float) $church->latitude)
        ->and($data[1]['@type'])->toBe('BreadcrumbList')
        ->and(collect($data[1]['itemListElement'])->pluck('name')->all())->toBe(['Home', 'Our churches', 'COG Silang']);
});

it('lists the weekly services on a church page and links the other churches', function () {
    $church = Branch::where('slug', 'trece')->sole();
    Service::factory()->create(['branch_id' => $church->id, 'name' => 'Sunday Worship', 'day_of_week' => 0, 'start_time' => '09:00', 'is_active' => true]);

    $this->get('/churches/trece')->assertOk()
        ->assertSee('Sunday Worship')->assertSee('Sundays, 9:00 AM')
        ->assertSee('href="'.route('churches.show', 'silang').'"', false)
        ->assertDontSee('>COG Trece</a>', false);
});

it('lists all churches on one page', function () {
    $response = $this->get('/churches')->assertOk()->assertSee('<h1', false);

    foreach (Branch::all() as $church) {
        $response->assertSee(route('churches.show', $church), false);
    }
});

it('gives the homepage a search title, Organization and WebSite data, and links to every church page', function () {
    $html = $this->get('/')->assertOk()
        ->assertSee('<title>COG Audio Ministry | Church of God Audio Team in Cavite</title>', false)
        ->assertSee('COG Dasmariñas, COG Jabez, COG Silang and COG Trece in Cavite', false)
        ->getContent();

    foreach (Branch::all() as $church) {
        expect($html)->toContain('href="'.route('churches.show', $church).'"');
    }

    $graph = collect(jsonLd($html)[0]['@graph'])->keyBy('@type');
    expect($graph['WebSite']['url'])->toBe(route('home'))
        ->and($graph['WebSite']['alternateName'])->toContain('COG Audio', 'CogAudio', 'COG Audio Dasmariñas')
        ->and($graph['Organization']['alternateName'])->toContain('CogAudio', 'COG Audio Dasmariñas')
        ->and($graph['Organization']['name'])->toBe(config('ministry.name'))
        ->and(collect($graph['Organization']['subOrganization'])->pluck('name')->sort()->values()->all())
        ->toBe(['COG Dasmariñas', 'COG Jabez', 'COG Silang', 'COG Trece']);
});

it('keeps a closing script tag in a branch name from breaking out of the structured data', function () {
    Branch::where('slug', 'jabez')->update(['name' => 'COG Jabez</script><script>alert(1)</script>']);

    expect($this->get('/churches/jabez')->getContent())->not->toContain('</script><script>alert(1)');
});

it('adds the church pages to the sitemap with their last change', function () {
    $xml = $this->get('/sitemap.xml')->assertOk()->getContent();

    expect($xml)->toContain('<loc>'.route('churches.index').'</loc>');
    foreach (Branch::all() as $church) {
        expect($xml)->toContain('<loc>'.route('churches.show', $church).'</loc><lastmod>');
    }
});

it('shows the Google Search Console code on every public page, even with no Laravel Cloud variable', function () {
    $tag = '<meta name="google-site-verification" content="e0dlvInOpnUuuPiBKJJUkYD8qqZ31Hqb_1PYVvRj0zk">';
    foreach (['/', '/churches', '/churches/dasma', '/join', '/serve'] as $page) {
        $this->get($page)->assertSee($tag, false);
    }
});

it('lets the Laravel Cloud variable replace the code, and leaves the tag out when the code is blank', function () {
    config(['ministry.google_site_verification' => '']);
    $this->get('/')->assertDontSee('google-site-verification', false);

    config(['ministry.google_site_verification' => 'abc123']);
    $this->get('/')->assertSee('<meta name="google-site-verification" content="abc123">', false);
    $this->get('/churches')->assertSee('<meta name="google-site-verification" content="abc123">', false);
});

it('keeps member-only pages out of robots in production', function () {
    app()->detectEnvironment(fn () => 'production');

    expect($this->get('/robots.txt')->getContent())
        ->toContain('Disallow: /my-reports')
        ->toContain('Disallow: /settings')
        ->not->toContain('Disallow: /churches');
});

it('lets a signed-in member open a church page', function () {
    $member = User::factory()->member(Branch::first())->create();

    $this->actingAs($member)->get('/churches/dasma')->assertOk();
});
