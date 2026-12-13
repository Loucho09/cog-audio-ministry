<?php

use App\Http\Controllers\DashboardController;
use App\Models\Branch;
use App\Models\User;
use App\Services\AccountSettings;

beforeEach(function () {
    $this->branch = Branch::factory()->create(['name' => 'Own Branch']);
    $this->member = User::factory()->member($this->branch)->create();
});

it('opens every member page for a member, with its own title', function (string $page, string $title, string $marker) {
    $this->actingAs($this->member)->get(route('member.page', $page))->assertOk()
        ->assertSee('<h1 class="cog-head-title">'.e($title).'</h1>', false)
        ->assertSee($marker, false);
})->with([
    ['duties', 'My schedule', 'id="duties-heading"'],
    ['days-off', "Days I can't serve", 'id="availability"'],
    ['training', 'My training', 'id="training"'],
    ['announcements', 'Announcements', 'id="announcements-heading"'],
    ['invite', 'Invite a friend', 'id="invite-heading"'],
    ['branch', 'My branch', 'id="branch-heading"'],
    ['me', 'Me', 'id="more-heading"'],
]);

it('keeps Home to what needs the member now', function () {
    $html = $this->actingAs($this->member)->get(route('dashboard'))->assertOk()->getContent();

    expect($html)->toContain('data-next-duty');
    foreach (['id="duties-heading"', 'id="availability"', 'id="training"', 'id="announcements-heading"', 'id="invite-heading"', 'id="branch-heading"', 'id="more-heading"', 'id="services-heading"', 'id="week-heading"', 'data-stat="duties"', 'id="covers"'] as $moved) {
        expect($html)->not->toContain($moved);
    }
});

it('links every member page from the Me page', function () {
    $html = $this->actingAs($this->member)->get(route('member.page', 'me'))->assertOk()->getContent();

    foreach (array_diff(DashboardController::PAGES, ['me']) as $page) {
        expect($html)->toContain('href="'.route('member.page', $page).'"');
    }
    expect($html)->toContain('href="'.route('profile.edit').'"')->toContain('href="'.route('settings.edit').'"');
});

it('marks More on PC and Me on the phone as current on the member pages', function () {
    $html = $this->actingAs($this->member)->get(route('member.page', 'training'))->assertOk()->getContent();

    preg_match('#<nav[^>]*data-member-pills.*?</nav>#s', $html, $pills);
    preg_match('#<nav[^>]*data-member-bottom.*?</nav>#s', $html, $dock);
    expect($pills[0])->toMatch('/data-nav-item="more"[^>]*class="an-link an-focus is-active"/')
        ->and($dock[0])->toMatch('/data-nav-item="more"[^>]*class="an-tab an-focus is-active"/')->toContain('<span>Me</span>')
        ->not->toContain('data-nav-item="profile"');
});

it('sends guests to log in and admins to their own home', function () {
    $this->get(route('member.page', 'duties'))->assertRedirect(route('login'));

    $this->actingAs(User::factory()->branchAdmin($this->branch)->create())
        ->get(route('member.page', 'duties'))->assertRedirect(route('dashboard'));
});

it('does not know other pages', function () {
    $this->actingAs($this->member)->get('/my/secrets')->assertNotFound();
});

it('goes back to Days I can\'t serve after marking a day there, and to Home otherwise', function () {
    $this->actingAs($this->member)->from(route('member.page', 'days-off'))
        ->post(route('availability.store'), ['date' => now()->addDays(5)->toDateString(), 'part' => 'whole_day'])
        ->assertRedirect(route('member.page', 'days-off'));

    $this->from(route('profile.edit'))
        ->post(route('availability.store'), ['date' => now()->addDays(6)->toDateString(), 'part' => 'whole_day'])
        ->assertRedirect(route('dashboard'));
});

it('shows the member pages in Tagalog', function () {
    app(AccountSettings::class)->update($this->member, ['locale' => 'tl']);

    $this->actingAs($this->member)->get(route('member.page', 'duties'))->assertOk()
        ->assertSee('Ang schedule ko')->assertDontSee('Every duty coming up');
});

it('sends people who cannot mark days off to the Me page instead', function () {
    $roleless = User::factory()->create(['branch_id' => $this->branch->id]);

    $this->actingAs($roleless)->get(route('member.page', 'days-off'))->assertRedirect(route('member.page', 'me'));
    $this->get(route('member.page', 'me'))->assertOk()->assertDontSee('href="'.route('member.page', 'days-off').'"', false);
});
