<?php

// The immersive 3D homepage (brain/Features/homepage-immersive.md): real data, config copy, and other pages untouched.

use App\Models\Announcement;
use App\Models\Branch;
use App\Models\TeamMember;
use App\Models\User;
use App\Support\HomeRedirect;
use App\Support\SitePreview;
use Carbon\CarbonImmutable;
use Database\Seeders\BranchSeeder;
use Database\Seeders\ServiceSeeder;

beforeEach(fn () => $this->withoutVite());

function immersiveXPath(string $html): DOMXPath
{
    $previous = libxml_use_internal_errors(true);
    $dom = new DOMDocument('1.0', 'UTF-8');
    $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    return new DOMXPath($dom);
}

it('renders the immersive homepage with one h1, meta tags and the 3D stage container', function () {
    $html = $this->get('/')->assertOk()->getContent();
    $xpath = immersiveXPath($html);

    expect($xpath->query('//h1')->length)->toBe(1)
        ->and($xpath->query('//*[@data-immersive]')->length)->toBe(1)
        ->and($xpath->query('//canvas[@id="imm-gl"][@aria-hidden="true"]')->length)->toBe(1)
        ->and($xpath->evaluate('string(//canvas[@id="imm-gl"]/@data-logo)'))->toBe(asset('images/cog-church-logo-256.png'))
        ->and($html)->toContain('<title>COG Audio Ministry | Church of God Audio Team in Cavite</title>')
        ->and($html)->toContain('<meta name="description"');
});

it('renders the vision and mission from config', function () {
    config(['ministry.vision' => 'Vision text from config.', 'ministry.mission' => 'Mission text from config.']);

    $this->get('/')->assertOk()
        ->assertSeeInOrder(['Our Vision', 'Vision text from config.', 'Our Mission', 'Mission text from config.']);
});

it('ships the owner vision and mission as the config defaults', function () {
    $config = require config_path('ministry.php');

    expect($config['vision'])->toStartWith('We envision an atmosphere of excellent worship')
        ->and($config['mission'])->toBe('To enhance the worship experience of the congregation by providing quality and excellent sound.');
});

it('shows the hero verse (Psalm 150:6) and the chapter verses', function () {
    $xpath = immersiveXPath($this->get('/')->assertOk()->getContent());
    $hero = '//section[@aria-labelledby="hero-title"]';

    expect(trim($xpath->query($hero.'//figure//blockquote')->item(0)->textContent))->toContain('Let everything that has breath praise the Lord.')
        ->and(trim($xpath->query($hero.'//figure//figcaption')->item(0)->textContent))->toBe('Psalm 150:6 (NIV)');

    $this->get('/')->assertSee('John 1:1')->assertSee('Romans 10:17')->assertSee('Psalm 66:8 (NIV)');
});

it('hides the hero verse when its text is empty', function () {
    config(['ministry.hero_verse.text' => '']);

    $this->get('/')->assertOk()->assertDontSee('Psalm 150:6 (NIV)');
});

it('gives every chapter a 3D shape and a rail name, in the story order', function () {
    $xpath = immersiveXPath($this->get('/')->assertOk()->getContent());

    $shapes = [];
    foreach ($xpath->query('//*[@data-chapter]') as $chapter) {
        expect($chapter->getAttribute('data-name'))->not->toBe('');
        $shapes[$chapter->getAttribute('id')] = (int) $chapter->getAttribute('data-shape');
    }

    // Notices (no public notices) and Team (nobody featured) are not rendered here.
    expect($shapes)->toBe([
        'top' => 0, 'cog' => 1, 'about' => 2, 'hearing' => 3, 'what-we-do' => 4, 'services' => 5,
        'churches' => 7, 'gallery' => 8, 'praise' => 10, 'join' => 11, 'contact' => 12,
    ]);
});

it('numbers the chapters without gaps when notices are shown', function () {
    Announcement::factory()->allBranches()->create(['is_public' => true, 'title' => 'Public notice']);

    $xpath = immersiveXPath($this->get('/')->assertOk()->getContent());

    expect((int) $xpath->evaluate('string(//*[@id="notices"]/@data-shape)'))->toBe(6)
        ->and($xpath->evaluate('count(//span[normalize-space()="05 · Notices"])'))->toBe(1.0)
        ->and($xpath->evaluate('count(//span[normalize-space()="06 · Our churches"])'))->toBe(1.0);
});

it('keeps the working join form with its honeypot on the homepage', function () {
    $this->get('/')->assertOk()
        ->assertSee('id="join"', false)
        ->assertSee('id="join-form"', false)
        ->assertSee('x-data="joinForm(', false)
        ->assertSee('name="website"', false)
        ->assertSee('openForm(null, $el)', false)
        ->assertSee('data-role-chip="sound"', false)
        ->assertSee('href="'.route('join.create').'"', false);
});

it('links Log in to the real login route and the header to the homepage anchors', function () {
    $this->get('/')->assertOk()
        ->assertSee('href="'.route('login').'"', false)
        ->assertSee('href="'.route('home').'#about"', false)
        ->assertSee('href="'.route('home').'#what-we-do"', false)
        ->assertSee('href="'.route('home').'#contact"', false);
});

it('hides the team chapter until the featured person is published', function () {
    $member = TeamMember::factory()->create(['name' => 'Test Person', 'is_featured' => true, 'is_published' => false]);

    $this->get('/')->assertOk()->assertDontSee('id="team"', false)->assertDontSee('Test Person');

    $member->update(['is_published' => true]);
    $this->get('/')->assertOk()->assertSee('id="team"', false)->assertSee('Test Person');
});

it('shows the main church first with a to-be-added note when its address is missing', function () {
    Branch::factory()->create(['name' => 'Second Church', 'is_main' => false, 'address' => null]);
    Branch::factory()->create(['name' => 'Main Church', 'is_main' => true, 'address' => null]);

    $this->get('/')->assertOk()
        ->assertSeeInOrder(['data-name="Main Church"', 'data-name="Second Church"'], false)
        ->assertSeeInOrder(['id="churches-preview"', 'Main church', 'Main Church', 'Address to be added.'], false);
});

it('keeps the immersive layout off every other public page', function () {
    foreach ([route('login'), route('join.create')] as $url) {
        $this->get($url)->assertOk()
            ->assertDontSee('data-immersive', false)
            ->assertDontSee('id="imm-gl"', false);
    }
});

it('shows the Join the team running-light button with OPEN that opens the join form, /join without JS', function () {
    $xpath = immersiveXPath($this->get('/')->assertOk()->getContent());
    $button = '//section[@aria-labelledby="hero-title"]//a[@data-hero-join]';

    expect($xpath->query($button)->length)->toBe(1)
        ->and($xpath->evaluate("string($button/@href)"))->toBe(route('join.create'))
        ->and($xpath->evaluate("string($button/@class)"))->toBe('imm-jbtn')
        ->and($xpath->evaluate("string($button/@*[name()='@click.prevent'])"))->toContain("\$dispatch('join:open')")
        ->and(trim($xpath->evaluate("string($button//*[contains(@class, 'imm-jopen')])")))->toBe('OPEN')
        ->and($xpath->evaluate("string($button//*[contains(@class, 'imm-jlbl')]/span[1])"))->toBe('Join the team')
        ->and($xpath->evaluate("string($button//*[contains(@class, 'imm-jlbl')]/span[2]/@aria-hidden)"))->toBe('true')
        ->and($xpath->query($button.'//*[contains(@class, "imm-jring")][@aria-hidden="true"]')->length)->toBe(1);
});

it('has the homepage theme-switch hook, and other pages keep the normal toggle', function () {
    $this->get('/')->assertOk()->assertSee('data-imm-theme-switch', false)->assertSee('data-theme-toggle', false);

    foreach ([route('login'), route('join.create')] as $url) {
        $this->get($url)->assertOk()
            ->assertDontSee('data-imm-theme-switch', false)
            ->assertSee('data-theme-toggle', false);
    }
});

it('no longer shows the old design-preview tag', function () {
    $this->get('/')->assertOk()
        ->assertDontSee('3D design preview')
        ->assertDontSee('not live');
});

it('renders the roomy sections with real data: next service, four churches, vision and mission', function () {
    config(['app.timezone' => 'Asia/Manila']);
    $this->travelTo(CarbonImmutable::parse('2026-11-28 10:00', 'Asia/Manila'));
    $this->seed([BranchSeeder::class, ServiceSeeder::class]);

    $html = $this->get('/')->assertOk()->getContent();
    $xpath = immersiveXPath($html);

    expect($xpath->query('//*[@id="about"]//*[contains(@class, "imm-cols")]')->length)->toBe(1)
        ->and($xpath->query('//*[@id="hearing"]//*[contains(@class, "imm-cols") and contains(@class, "imm-end")]')->length)->toBe(1)
        ->and($xpath->query('//*[@id="praise"]//*[contains(@class, "imm-cols") and contains(@class, "imm-end")]')->length)->toBe(1)
        ->and($xpath->query('//*[@id="join"]//*[contains(@class, "imm-cols")]')->length)->toBe(1)
        ->and(trim($xpath->evaluate('string(//*[@data-next-card]//*[@data-nc-time])')))->toBe('5:30 PM')
        ->and(trim($xpath->evaluate('string(//*[@data-next-card]//*[@data-nc-name])')))->toBe('Empowered Night')
        ->and($xpath->query('//*[@id="churches"]//button[@data-church]')->length)->toBe(4)
        ->and($html)->toContain('Four churches. One team.')
        ->and($html)->toContain(e(config('ministry.vision')))
        ->and($html)->toContain(e(config('ministry.mission')));
});

it('shows phones a solid Login pill in the header, keeping the desktop Log in + Join pair', function () {
    $xpath = immersiveXPath($this->get('/')->assertOk()->getContent());
    $mobile = '//header[@data-imm-bar]//a[@data-imm-mobile-account]';

    expect($xpath->query($mobile)->length)->toBe(1)
        ->and($xpath->evaluate("string($mobile/@href)"))->toBe(route('login'))
        ->and(trim($xpath->evaluate("string($mobile)")))->toBe('Log in')
        // Pest cannot see CSS visibility; the breakpoint classes are as far as this goes (767/768px checked by hand).
        ->and(explode(' ', $xpath->evaluate("string($mobile/@class)")))->toContain('imm-md-down')
        ->and(explode(' ', $xpath->evaluate('string(//header[@data-imm-bar]//a[@href="#join"]/@class)')))->toContain('imm-md-up')
        ->and(explode(' ', $xpath->evaluate('string(//header[@data-imm-bar]//a[not(@data-imm-mobile-account)][@href="'.route('login').'"]/@class)')))->toContain('imm-md-up');
});

it('shows a signed-in admin in site preview a Dashboard pill to their home instead of Login', function () {
    $branch = Branch::factory()->create(['is_main' => true]);
    $admin = User::factory()->branchAdmin($branch)->create();

    $html = $this->actingAs($admin)
        ->withSession([SitePreview::SESSION_KEY => now()->addMinutes(10)->getTimestamp()])
        ->get('/')->assertOk()->getContent();
    $xpath = immersiveXPath($html);
    $mobile = '//header[@data-imm-bar]//a[@data-imm-mobile-account]';

    expect($xpath->query($mobile)->length)->toBe(1)
        ->and($xpath->evaluate("string($mobile/@href)"))->toBe(HomeRedirect::url($admin))
        ->and(trim($xpath->evaluate("string($mobile)")))->toBe('Dashboard');
});

it('sets the statement chapters on open ground', function () {
    $xpath = immersiveXPath($this->get('/')->assertOk()->getContent());
    $section = fn (string $id) => $xpath->query("//section[@id='{$id}']")->item(0);

    foreach (['hearing', 'praise'] as $id) {
        expect($section($id)->getAttribute('data-variant'))->toBe('open')
            ->and($xpath->query("//section[@id='{$id}']//*[contains(@class, 'imm-panel')]")->length)->toBe(0);
    }

    foreach (['services', 'churches', 'join'] as $id) {
        expect($section($id)->getAttribute('data-variant'))->toBe('panel');
    }
});

it('never ships the gallery hidden: the reveal state is added by JavaScript only', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->toContain('imm-gal')
        ->not->toContain('imm-await')
        ->not->toContain('clip-path');
});
