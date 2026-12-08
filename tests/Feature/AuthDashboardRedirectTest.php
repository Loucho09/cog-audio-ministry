<?php

use App\Http\Middleware\RedirectNonAdminsFromPanel;
use App\Models\Branch;
use App\Models\JoinApplication;
use App\Models\User;
use App\Support\SitePreview;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;

/*
 * Logged-in users go to their dashboard (never `/`), and admins get a "View site as visitor" preview.
 * Spec: docs/login-redirect-prompt.md. Logic: App\Support\HomeRedirect and App\Support\SitePreview.
 */

beforeEach(function () {
    $this->branch = Branch::factory()->create(['is_main' => true]);
    $this->member = User::factory()->member($this->branch)->create();
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
    // Admins land on the /admin home since 2026-12-03 (brain/Features/admin-panel-restyle.md).
    $this->adminHome = route('filament.admin.pages.overview');
    $this->panelHome = route('filament.admin.pages.overview');
});

function previewJoinPayload(Branch $branch): array
{
    return [
        'full_name' => 'Preview Person',
        'roles' => ['sound'],
        'special_events' => '1',
        'experience' => 'some',
        'available_services' => [],
        'message' => 'Testing the preview.',
        'contact_number' => '09171234567',
        'email' => 'preview-person@example.com',
        'facebook_url' => 'https://facebook.com/preview',
        'branch_id' => $branch->id,
        'consent' => '1',
        'website' => '',
    ];
}

// ---- The homepage and login ----

it('shows the homepage to guests with no-store caching', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee('Member Login')
        ->assertDontSee('data-preview-banner', false)
        ->assertHeader('Cache-Control', 'no-store, private');
});

it('sends a member to the dashboard after login and off the homepage', function () {
    $this->post('/login', ['email' => $this->member->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard'));

    $this->get('/')
        ->assertRedirect(route('dashboard'))
        ->assertStatus(302)
        ->assertHeader('Cache-Control', 'no-store, private');
});

it('sends an admin to /admin (the admin home) after login and off the homepage', function () {
    $this->post('/login', ['email' => $this->admin->email, 'password' => 'password'])
        ->assertRedirect($this->adminHome);

    $this->get('/')->assertStatus(302)->assertRedirect($this->adminHome);
});

it('sends the super-admin to the admin home', function () {
    $this->actingAs(User::factory()->superAdmin()->create())->get('/')->assertRedirect($this->adminHome);
});

it('sends an admin who is also a member to the admin home', function () {
    $this->admin->assignRole('member');

    $this->actingAs($this->admin)->get('/')->assertRedirect($this->adminHome);
});

it('sends a user with no role to the member dashboard and logs a warning', function () {
    Log::spy();
    $nobody = User::factory()->create(['branch_id' => $this->branch->id]);

    $this->actingAs($nobody)->get('/')->assertRedirect(route('dashboard'));

    Log::shouldHaveReceived('warning')->withArgs(fn ($message, $context) => $context === ['user_id' => $nobody->id])->once();
});

it('sends a branch admin without a branch (no panel access) to the member dashboard', function () {
    $orphan = User::factory()->create(['branch_id' => null]);
    $orphan->assignRole('branch-admin');

    $this->actingAs($orphan)->get('/')->assertRedirect(route('dashboard'));
});

it('returns users to the page that sent them to login', function () {
    $this->get(route('profile.edit'))->assertRedirect(route('login'));

    $this->post('/login', ['email' => $this->member->email, 'password' => 'password'])
        ->assertRedirect(route('profile.edit'));
});

it('ignores the homepage as the intended url', function () {
    $this->withSession(['url.intended' => url('/')])
        ->post('/login', ['email' => $this->member->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard'));

    auth()->logout();

    $this->withSession(['url.intended' => url('/?ref=x')])
        ->post('/login', ['email' => $this->admin->email, 'password' => 'password'])
        ->assertRedirect($this->adminHome);
});

it('ignores an admin-panel intended url for members but keeps it for admins', function () {
    $this->withSession(['url.intended' => url('/admin/events')])
        ->post('/login', ['email' => $this->member->email, 'password' => 'password'])
        ->assertRedirect(route('dashboard'))
        ->assertSessionMissing('status');

    auth()->logout();

    $this->withSession(['url.intended' => url('/admin/events')])
        ->post('/login', ['email' => $this->admin->email, 'password' => 'password'])
        ->assertRedirect(url('/admin/events'));
});

it('sends signed-in users who open the login page to their home', function () {
    $this->actingAs($this->member)->get('/login')->assertRedirect(route('dashboard'));
    $this->actingAs($this->admin)->get('/login')->assertRedirect($this->adminHome);
});

it('logs out to the homepage as a guest', function () {
    $this->actingAs($this->member)->post('/logout')->assertRedirect('/');

    $this->assertGuest();
    $this->get('/')->assertOk()->assertSee('Member Login');
});

it('redirects a member away from /admin with a friendly message instead of a 403', function () {
    $this->actingAs($this->member)
        ->get('/admin')
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('status', RedirectNonAdminsFromPanel::MESSAGE);

    $this->actingAs($this->member)
        ->followingRedirects()
        ->get('/admin')
        ->assertOk()
        ->assertSee(RedirectNonAdminsFromPanel::MESSAGE);
});

it('still sends guests on /admin to the login page', function () {
    $this->get('/admin')->assertRedirect();
    $this->assertGuest();
});

it('points the signed-in header logo at the user home, never the homepage', function () {
    $this->actingAs($this->member)
        ->get(route('join.create'))
        ->assertOk()
        ->assertSee('data-brand-link', false)
        ->assertSee('href="'.route('dashboard').'"', false)
        ->assertDontSee('Member Login');

    $this->actingAs($this->member)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('>Homepage<', false);
});

// ---- Admin "View site as visitor" ----

it('lets an admin preview the homepage as a guest', function () {
    $this->actingAs($this->admin)
        ->post(route('site-preview.start'))
        ->assertRedirect(route('home'))
        ->assertSessionHas(SitePreview::SESSION_KEY);

    $this->get('/')
        ->assertOk()
        ->assertHeader('X-Robots-Tag', 'noindex')
        ->assertHeader('Cache-Control', 'no-store, private')
        ->assertSee('data-preview-banner', false)
        ->assertSee('Viewing as a visitor')
        ->assertSee('Back to admin')
        ->assertSee('Exit preview')
        ->assertSee('Member Login')
        ->assertDontSee('Log out')
        ->assertDontSee('data-user-menu-button', false);
});

it('keeps the preview banner on other public pages', function () {
    $this->actingAs($this->admin)->post(route('site-preview.start'));

    $this->get(route('join.create'))
        ->assertOk()
        ->assertSee('data-preview-banner', false)
        ->assertSee('Member Login')
        ->assertHeader('X-Robots-Tag', 'noindex');
});

it('keeps the header in place during the admin preview (the banner sits above it)', function () {
    $this->actingAs($this->admin)->post(route('site-preview.start'));

    $this->get(route('join.create'))
        ->assertOk()
        ->assertSee('data-preview-banner', false)
        ->assertSee('canHide: false', false)
        ->assertDontSee('canHide: true', false);
});

it('ends the preview after 30 minutes', function () {
    $this->actingAs($this->admin)->post(route('site-preview.start'));

    $this->travel(29)->minutes();
    $this->get('/')->assertOk()->assertSee('data-preview-banner', false);

    $this->travel(2)->minutes();
    $this->get('/')->assertRedirect($this->adminHome)->assertSessionMissing(SitePreview::SESSION_KEY);
    $this->get(route('join.create'))->assertOk()->assertDontSee('data-preview-banner', false)->assertHeaderMissing('X-Robots-Tag');
});

it('keeps the flag on Back to admin and clears it on Exit preview', function () {
    $this->actingAs($this->admin)->post(route('site-preview.start'));
    $this->get($this->adminHome)->assertOk()->assertSee(route('site-preview.start'), false);
    $this->get('/')->assertOk();

    $this->post(route('site-preview.exit'))
        ->assertRedirect($this->adminHome)
        ->assertSessionMissing(SitePreview::SESSION_KEY);

    $this->get('/')->assertRedirect($this->adminHome);
});

it('does not let members or guests start a preview', function () {
    $this->post(route('site-preview.start'))->assertRedirect(route('login'));
    $this->post(route('site-preview.exit'))->assertRedirect(route('login'));

    $this->actingAs($this->member)->post(route('site-preview.start'))->assertForbidden();
    $this->actingAs($this->member)->post(route('site-preview.exit'))->assertForbidden();
    expect(session()->has(SitePreview::SESSION_KEY))->toBeFalse();
});

it('never lets a member bypass the homepage redirect, even with a planted flag', function () {
    $this->actingAs($this->member)
        ->withSession([SitePreview::SESSION_KEY => now()->addMinutes(10)->getTimestamp()])
        ->get('/')
        ->assertRedirect(route('dashboard'));
});

it('saves and sends nothing when the apply form is posted in preview (JSON)', function () {
    RateLimiter::clear(md5('join-form'.'join:127.0.0.1'));
    Notification::fake();
    $this->actingAs($this->admin)->post(route('site-preview.start'));
    $before = JoinApplication::count();

    $this->postJson(route('join.store'), previewJoinPayload($this->branch))
        ->assertOk()
        ->assertJson(['ok' => true, 'preview' => true, 'message' => SitePreview::NOTHING_SENT, 'first_name' => 'Preview']);

    expect(JoinApplication::count())->toBe($before);
    Notification::assertNothingSent();
});

it('saves nothing when the apply form is posted in preview (no JavaScript)', function () {
    RateLimiter::clear(md5('join-form'.'join:127.0.0.1'));
    Notification::fake();
    $this->actingAs($this->admin)->post(route('site-preview.start'));
    $before = JoinApplication::count();

    $this->post(route('join.store'), previewJoinPayload($this->branch))
        ->assertRedirect(route('join.thanks'))
        ->assertSessionHas('preview_notice', SitePreview::NOTHING_SENT);

    expect(JoinApplication::count())->toBe($before);
    Notification::assertNothingSent();

    $this->get(route('join.thanks'))->assertSee(SitePreview::NOTHING_SENT);
});

it('still validates the apply form in preview', function () {
    RateLimiter::clear(md5('join-form'.'join:127.0.0.1'));
    $this->actingAs($this->admin)->post(route('site-preview.start'));

    $this->postJson(route('join.store'), ['email' => 'nope'])->assertUnprocessable();
});

it('shows View homepage as visitor in the admin panel', function () {
    $this->actingAs($this->admin)
        ->get($this->panelHome)
        ->assertOk()
        ->assertSee('View homepage as visitor')
        ->assertSee('data-preview-site-link', false);
});

it('ignores the homepage as the intended url after email verification', function () {
    $user = User::factory()->unverified()->member($this->branch)->create();
    $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), ['id' => $user->id, 'hash' => sha1($user->email)]);

    $this->actingAs($user)
        ->withSession(['url.intended' => url('/')])
        ->get($url)
        ->assertRedirect(route('dashboard').'?verified=1');
});

it('keeps /dashboard reachable for admins (same overview) even though they land on /admin', function () {
    $this->actingAs($this->admin)->get('/admin')->assertOk();
    $this->actingAs($this->admin)->get('/dashboard')->assertOk()->assertViewIs('dashboard-admin');
});
