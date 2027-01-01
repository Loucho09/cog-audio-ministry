<?php

use App\Models\Branch;
use App\Models\TeamMember;
use App\Models\User;

/**
 * Load config/ministry.php with the given env values, the way it loads at boot.
 * Restores the previous $_ENV values afterwards.
 */
function loadMinistryConfigWithEnv(array $env): array
{
    $previous = [];

    foreach ($env as $key => $value) {
        $previous[$key] = [getenv($key), $_ENV[$key] ?? null, $_SERVER[$key] ?? null];
        putenv($key.'='.$value);
        $_ENV[$key] = $value;
        $_SERVER[$key] = $value;
    }

    try {
        return require config_path('ministry.php');
    } finally {
        foreach ($previous as $key => [$fromPutenv, $fromEnv, $fromServer]) {
            if ($fromPutenv === false) {
                putenv($key);
            } else {
                putenv($key.'='.$fromPutenv);
            }

            if ($fromEnv === null) {
                unset($_ENV[$key]);
            } else {
                $_ENV[$key] = $fromEnv;
            }

            if ($fromServer === null) {
                unset($_SERVER[$key]);
            } else {
                $_SERVER[$key] = $fromServer;
            }
        }
    }
}

beforeEach(fn () => $this->withoutVite());

it('renders the homepage with the ministry name and subheader', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('COG Audio Ministry')
        ->assertSee('Dasmariñas');
});

it('shows a Member Login link to /login for guests', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('href="'.route('login').'"', false)
        ->assertSee('Member Login');
});

it('shows the user menu instead of Member Login for signed-in users on public pages', function () {
    // `/` itself redirects signed-in users (see AuthDashboardRedirectTest); other public pages keep the header.
    $user = User::factory()->member(Branch::factory()->create())->create(['name' => 'Ana Cruz']);

    $this->actingAs($user)
        ->get(route('join.create'))
        ->assertOk()
        ->assertSee('Ana Cruz')
        ->assertSee('Dashboard')
        ->assertSee('Log out')
        ->assertDontSee('Member Login');
});

it('hides the Meet the Team link when nobody is featured and published', function () {
    $this->get('/')
        ->assertOk()
        ->assertDontSee('href="'.route('home').'#team"', false);
});

it('shows the Meet the Team link when someone is featured and published', function () {
    TeamMember::factory()->create(['is_featured' => true]);

    $this->get('/')
        ->assertOk()
        ->assertSee('href="'.route('home').'#team"', false);
});

it('links nav items to homepage anchors so they work from any page', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('href="'.route('home').'#about"', false)
        ->assertSee('href="'.route('home').'#gallery"', false)
        ->assertSee('href="'.route('home').'#contact"', false);
});

it('renders a skip link to the main landmark', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('href="#main"', false)
        ->assertSee('Skip to content')
        ->assertSee('id="main"', false);
});

it('wires the hamburger to the mobile menu with aria state on the shared public layout', function () {
    // The homepage has its own immersive header (no hamburger); the shared navbar serves every other public page.
    $this->get(route('join.create'))
        ->assertOk()
        ->assertSee('aria-controls="mobile-menu"', false)
        ->assertSee('id="mobile-menu"', false)
        ->assertSee(':aria-expanded="open.toString()"', false);
});

// Shared public navbar (phone menu, header hide): the immersive homepage has its own header, so these check /join.
it('renders the phone menu full screen with channel labels and member login inside', function () {
    $html = $this->get(route('join.create'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-menu-panel')
        ->toContain('h-[calc(100dvh-4rem)]')
        ->toContain('CH 01')
        ->toContain('x-ref="firstMenuLink"')
        ->toContain('$scrollLock.lock({ keep: $el })');

    // The login link sits inside the full-screen menu panel itself (phones), not only in the header.
    $start = strpos($html, 'id="mobile-menu"');
    $panel = substr($html, $start, strpos($html, '</header>', $start) - $start);
    expect($panel)->toContain('href="'.route('login').'"')
        ->toContain('Member Login');
});

it('shows Member Login in the header from tablet width and hides the header on scroll down below xl', function () {
    $html = $this->get(route('join.create'))->assertOk()->getContent();

    expect($html)
        ->toContain('hidden md:inline-flex')
        ->toContain(':data-hide="(hide && !open).toString()"')
        ->toContain('max-xl:data-[hide=true]:-translate-y-full')
        ->toContain('@scroll.window.passive="onScroll()"')
        ->toContain('canHide: true');
});

it('hides the Messenger link when messenger_url is null', function () {
    config(['ministry.messenger_url' => null]);

    $this->get('/')
        ->assertOk()
        ->assertDontSee('>Messenger<', false);
});

it('shows the Messenger link when messenger_url is an https URL', function () {
    config(['ministry.messenger_url' => 'https://example.com/messenger']);

    $this->get('/')
        ->assertOk()
        ->assertSee('href="https://example.com/messenger"', false)
        ->assertSee('>Messenger<', false);
});

it('drops a javascript: messenger URL when the config file loads', function () {
    $config = loadMinistryConfigWithEnv(['MINISTRY_MESSENGER_URL' => 'javascript:alert(1)']);

    expect($config['messenger_url'])->toBe('https://m.me/COGAudioDasma');
});

it('keeps an https messenger URL when the config file loads', function () {
    $config = loadMinistryConfigWithEnv(['MINISTRY_MESSENGER_URL' => 'https://example.com/messenger']);

    expect($config['messenger_url'])->toBe('https://example.com/messenger');
});

it('drops an invalid ministry email when the config file loads', function () {
    $config = loadMinistryConfigWithEnv(['MINISTRY_EMAIL' => 'not-an-email']);

    expect($config['email'])->toBeNull();
});

it('renders a mailto link for the ministry email', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('href="mailto:'.config('ministry.email').'"', false);
});

it('shows the text logo placeholder when no logo file exists', function () {
    $this->get('/')
        ->assertOk()
        ->assertDontSee('images/logo-40.webp', false);
})->skip(fn () => file_exists(public_path('images/logo-40.webp')), 'public/images/logo-40.webp exists, so the placeholder is not rendered.');

it('shows the logo image with empty alt when the logo file exists', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('src="'.asset('images/logo-40.webp').'"', false)
        ->assertSee(asset('images/logo-80.webp').' 2x', false)
        ->assertSee(asset('images/logo-120.webp').' 3x', false)
        ->assertSee('alt=""', false);
})->skip(fn () => ! file_exists(public_path('images/logo-40.webp')), 'public/images/logo-40.webp does not exist yet.');

it('renders the hero wordmark as text with no logo image or preload', function () {
    $this->get('/')->assertOk()
        ->assertDontSee('logo-full-alpha.webp', false)
        ->assertSee('font-logo', false)
        ->assertSee('font-script', false);
});

it('no longer has the retired join form URL config key', function () {
    expect(config('ministry'))->not->toHaveKey('join_form_url');
});
