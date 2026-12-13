<?php

use App\Enums\DutyStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\EquipmentItem;
use App\Models\User;
use App\Services\EquipmentLoanService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

// Alerts, profile, settings, scan gear and "My upcoming duties", accounts Platinum S7 (brain/Features/accounts-platinum.md).

beforeEach(function () {
    $this->branch = Branch::factory()->create(['name' => 'Own Branch']);
    $this->member = User::factory()->member($this->branch)->create(['name' => 'Nena Reyes']);
    $this->travelTo(Carbon::parse('2026-12-07 09:00', config('app.timezone'))); // a Monday
});

function accountUser(string $role): User
{
    return match ($role) {
        'member' => test()->member,
        'branch-admin' => User::factory()->branchAdmin(test()->branch)->create(),
        'super-admin' => User::factory()->superAdmin()->create(),
    };
}

function accountAlert(User $user, string $message, bool $read = false): void
{
    $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => 'App\\Notifications\\DutyAssigned',
        'data' => ['type' => 'duty_assigned', 'message' => $message, 'url' => route('dashboard')],
        'read_at' => $read ? now() : null,
    ]);
}

function accountDuty(User $member, DutyStatus $status, int $inDays, string $name): DutyAssignment
{
    $start = now()->addDays($inDays)->setTime(19, 0);
    [$event, $role] = rosterEvent();
    $event->update(['branch_id' => $member->branch_id, 'name' => $name, 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(2)]);

    return DutyAssignment::factory()->create([
        'event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $member->id, 'status' => $status,
    ]);
}

/** Names of the stylesheets a page loads (dev server or build). */
function stylesheets(string $html): string
{
    preg_match_all('#<link[^>]+rel="stylesheet"[^>]+href="([^"]+)"#', $html, $links);

    return implode("\n", $links[1]);
}

// ---- Every page, every role ----

it('shows every account page in the one account look with the menu of the role', function (string $role, string $page, string $title) {
    $item = EquipmentItem::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Wireless Mic 2']);
    $url = $page === 'equipment.scan' ? route($page, $item) : route($page);

    $html = $this->actingAs(accountUser($role))->get($url)->assertOk()->getContent();

    expect($html)->toContain('<body class="cog-platinum')
        ->toContain('<div class="ov mh ac">')
        ->toContain('<h1 class="cog-head-title">'.$title.'</h1>')
        ->toContain('class="cog-page-kicker"')
        ->toContain('class="ov-card')
        ->not->toContain('data-card="app"')
        ->and(substr_count($html, '<h1'))->toBe(1)
        ->and(str_contains($html, 'data-member-nav'))->toBe($role === 'member')
        ->and(str_contains($html, 'data-admin-nav'))->toBe($role !== 'member')
        // No page has a big number any more; Alerts shows its count on the Unread tab.
        ->and(str_contains($html, 'data-head-number'))->toBeFalse();
})->with(['member', 'branch-admin', 'super-admin'])->with([
    ['notifications.index', 'Alerts'],
    ['profile.edit', 'Profile'],
    ['settings.edit', 'Settings'],
    ['equipment.scanner', 'Scan gear'],
    ['equipment.scan', 'Wireless Mic 2'],
]);

it('keeps every form of the account pages, each with its token', function () {
    $this->actingAs($this->member);
    $this->member->forceFill(['pending_recovery_email' => 'new@example.org'])->save();
    accountAlert($this->member, 'Hello');

    foreach ([
        'profile.edit' => ['profile.update', 'password.update', 'profile.notifications.update', 'profile.destroy', 'verification.send', 'settings.phone.update', 'settings.facebook.update', 'profile.photo.update'],
        'settings.edit' => ['settings.update', 'settings.recovery-email.update', 'security.setup.resend'],
        'notifications.index' => ['notifications.read-all'],
        'equipment.scanner' => ['equipment.scanner.code'],
    ] as $page => $actions) {
        $html = $this->get(route($page))->assertOk()->getContent();
        $main = str($html)->after('<main')->before('</main>')->toString();

        foreach ($actions as $action) {
            expect($main)->toContain('action="'.route($action).'"');
        }
        expect(substr_count($main, 'name="_token"'))->toBe(preg_match_all('/<form[^>]+method="post"/i', $main));
    }
});

// ---- Alerts ----

it('counts all unread alerts beside the title, not only the ones on this page', function () {
    foreach (range(1, 23) as $i) {
        accountAlert($this->member, 'Alert '.$i);
    }
    accountAlert($this->member, 'Read one', read: true);
    accountAlert(User::factory()->member($this->branch)->create(), 'Not mine');

    $html = $this->actingAs($this->member)->get(route('notifications.index'))->assertOk()
        ->assertSee('<span data-unread-total>23</span>', false)
        ->assertSee('23 unread notifications')
        ->assertDontSee('Not mine')
        ->getContent();

    $main = str($html)->after('<main')->before('</main>')->toString();
    expect($main)->toContain('data-pager')->toContain('1 to 20 of 24')
        ->toContain('rel="next" class="ov-btn">Next</a>')
        ->toContain('<span class="ov-btn" aria-disabled="true">Back</span>')
        ->not->toContain('Showing');

    $this->get(route('notifications.index', ['page' => 2]))->assertOk()
        ->assertSee('21 to 24 of 24')
        ->assertSee('rel="prev" class="ov-btn">Back</a>', false)
        ->assertSee('<span class="ov-btn" aria-disabled="true">Next</span>', false);
});

it('shows no page links when everything fits on one page', function () {
    accountAlert($this->member, 'Only one');

    $this->actingAs($this->member)->get(route('notifications.index'))->assertOk()
        ->assertSee('1 unread notification')->assertDontSee('data-pager', false);
});

it('says unread in words on the page and goes back to 00 after marking all as read', function () {
    accountAlert($this->member, 'Fresh alert');
    $this->actingAs($this->member);

    $main = str($this->get(route('notifications.index'))->getContent())->after('<main')->before('</main>')->toString();
    expect($main)->toContain('class="ov-status ov-status-yes"')->toContain('<span data-unread-total>1</span>');

    $this->from(route('notifications.index'))->followingRedirects()->post(route('notifications.read-all'))->assertOk()
        ->assertDontSee('data-unread-total', false)
        ->assertDontSee('data-mark-all', false)
        ->assertSee('data-empty="unread"', false);
});

// ---- Profile and settings ----

it('says what was saved at the top of the profile', function (string $method, string $route, array $input, string $message) {
    if (array_key_exists('email', $input)) {
        $input['email'] = $this->member->email;
    }

    $this->actingAs($this->member)->from(route('profile.edit'))->followingRedirects()->{$method}(route($route), $input)->assertOk()
        ->assertSeeInOrder(['class="mh-flash"', $message, 'data-profile-header'], false);
})->with([
    'details' => ['patch', 'profile.update', ['name' => 'Nena Cruz', 'email' => null], 'Saved. Your details are up to date.'],
    'emails' => ['patch', 'profile.notifications.update', ['email_notifications' => '1'], 'Saved. Your email choice is up to date.'],
    'password' => ['put', 'password.update', ['current_password' => 'password', 'password' => 'Brand-New-Pass-77', 'password_confirmation' => 'Brand-New-Pass-77'], 'Saved. Use your new password'],
]);

it('shows a profile error at the top and beside its box', function () {
    $html = $this->actingAs($this->member)->from(route('profile.edit'))->followingRedirects()
        ->patch(route('profile.update'), ['name' => '', 'email' => $this->member->email])->assertOk()->getContent();

    expect($html)->toContain('mh-flash-error')->toContain('Not saved yet.')
        ->toContain('id="name-error" role="alert" class="mh-error"')
        ->toMatch('/<input(?=[^>]*id="name")(?=[^>]*aria-invalid="true")(?=[^>]*aria-describedby="name-error")/');
});

it('shows settings, contact and security errors beside their boxes', function (string $method, string $route, array $input, string $field) {
    $html = $this->actingAs($this->member)->from(route('settings.edit'))->followingRedirects()
        ->{$method}(route($route), $input)->assertOk()->getContent();

    expect($html)->toContain('id="'.$field.'-error" role="alert" class="mh-error"')
        ->toContain('aria-describedby="'.$field.'-hint '.$field.'-error"')
        ->toContain('aria-invalid="true"');
})->with([
    'phone' => ['patch', 'settings.phone.update', ['phone' => '123'], 'phone'],
    'recovery email' => ['post', 'settings.recovery-email.update', ['recovery_email' => 'not-an-email', 'current_password' => 'password'], 'recovery_email'],
    'wrong password' => ['post', 'settings.recovery-email.update', ['recovery_email' => 'me@example.org', 'current_password' => 'wrong'], 'security_current_password'],
]);

it('shows the settings save at the top and a bad choice as not saved', function () {
    $this->actingAs($this->member)->followingRedirects()->patch(route('settings.update'), ['theme' => 'dark'])->assertOk()
        ->assertSeeInOrder(['data-settings-status', 'Settings saved.', 'data-settings-form'], false);

    $this->from(route('settings.edit'))->followingRedirects()->patch(route('settings.update'), ['theme' => 'neon'])->assertOk()
        ->assertSee('Not saved yet.');
});

// ---- Scan gear ----

it('keeps every state and control of the camera', function () {
    $html = $this->actingAs($this->member)->get(route('equipment.scanner'))->assertOk()->getContent();

    foreach (['x-ref="video"', 'x-ref="startBtn"', 'x-ref="stopBtn"', 'toggleTorch()', 'flipCamera()', 'x-text="hint || status"', 'data-viewfinder', 'href="#code"', 'No signal'] as $part) {
        expect($html)->toContain($part);
    }
});

it('says a code was not found beside the box', function () {
    $this->actingAs($this->member)->from(route('equipment.scanner'))->followingRedirects()
        ->post(route('equipment.scanner.code'), ['code' => 'EQ-99999'])->assertOk()
        ->assertSee('id="code-error" role="alert" class="mh-error"', false)
        ->assertSee(__('terms.gear.not_found_branch'))
        ->assertSee('value="EQ-99999"', false);
});

it('borrows and brings back an item with a message each time', function () {
    $item = EquipmentItem::factory()->create(['branch_id' => $this->branch->id]);

    $this->actingAs($this->member)->followingRedirects()->post(route('equipment.borrow', $item))->assertOk()
        ->assertSee('class="mh-flash"', false)->assertSee('Borrowed. Please return it')
        ->assertSeeInOrder(['value="ok"', 'value="missing_parts"', 'value="damaged"'], false);

    $this->followingRedirects()->post(route('equipment.return', $item), ['condition' => 'ok'])->assertOk()
        ->assertSee('Returned. Thank you!')->assertSee('Borrow this gear');
});

it('shows a problem as an alert when someone else was faster', function () {
    $item = EquipmentItem::factory()->create(['branch_id' => $this->branch->id]);
    app(EquipmentLoanService::class)->borrow(User::factory()->member($this->branch)->create(), $item);

    $this->actingAs($this->member)->followingRedirects()->post(route('equipment.borrow', $item))->assertOk()
        ->assertSee('role="alert" class="mh-flash mh-flash-error"', false);
});

// ---- My upcoming duties ----

it('lists every coming duty with one button: answer, or ask for cover', function () {
    $next = accountDuty($this->member, DutyStatus::Assigned, 2, 'First Service');
    $later = accountDuty($this->member, DutyStatus::Assigned, 6, 'Second Service');
    $accepted = accountDuty($this->member, DutyStatus::Accepted, 9, 'Third Service');

    $html = $this->actingAs($this->member)->get(route('member.page', 'duties'))->assertOk()->getContent();
    $card = str($html)->after('id="duties-heading"')->before('</section>')->toString();
    $row = fn (DutyAssignment $duty) => str($card)->after('data-duty-row="'.$duty->id.'"')->before('</li>')->toString();

    expect($card)->toContain('3 coming up')
        ->and($row($next))->toContain('First Service')->toContain('Wed, Dec 9')->toContain('7:00 PM')->toContain('Reply needed')->toContain('action="'.route('duties.accept', $next).'"')->toContain('Can&#039;t make it')
        ->and($row($later))->toContain('action="'.route('duties.accept', $later).'"')
        ->and($row($accepted))->toContain('Accepted')->toContain('action="'.route('swaps.ask', $accepted).'"')->not->toContain('href="#');

    // Duties that need a reply are answered on the card (Accept / Can't make it, as on Home); answered ones keep one cover button.
    expect(substr_count($html, 'id="duties-heading"'))->toBe(1)
        ->and(substr_count($row($accepted), 'mh-ask'))->toBe(1);
    foreach ([$next, $later] as $duty) {
        expect(substr_count($row($duty), 'action="'.route('duties.accept', $duty).'"'))->toBe(1);
    }
});

it('marks Duties as the current item on My schedule, its own page', function () {
    $html = $this->actingAs($this->member)->get(route('member.page', 'duties'))->assertOk()->getContent();
    expect($html)->toMatch('/data-nav-item="duties"[^>]*aria-current="page"/')
        ->not->toMatch('/data-nav-item="home"[^>]*aria-current="page"/');
    $this->get(route('profile.edit'))->assertDontSee('x-bind:aria-current', false);
});

it('shows errors of the cover form to people who cannot mark days off', function () {
    $roleless = User::factory()->create(['branch_id' => $this->branch->id]); // no role, so no "Days I can't serve" card
    $duty = accountDuty($roleless, DutyStatus::Accepted, 3, 'Salvation Night');

    $this->actingAs($roleless)->from(route('dashboard'))->followingRedirects()->post(route('swaps.ask', $duty), ['who' => 'nobody'])->assertOk()
        ->assertDontSee('id="availability"', false)
        ->assertSeeInOrder(['mh-flash-error', 'The selected who is invalid.', 'data-next-duty'], false);
});

it('shows an error once: duty forms above the cards, a bad date beside its box', function () {
    $duty = accountDuty($this->member, DutyStatus::Accepted, 3, 'Salvation Night');
    $this->actingAs($this->member);

    $html = $this->from(route('dashboard'))->followingRedirects()->post(route('swaps.ask', $duty), ['who' => 'nobody'])->assertOk()->getContent();
    expect(substr_count($html, 'The selected who is invalid.'))->toBe(1);

    $html = $this->from(route('member.page', 'days-off'))->followingRedirects()->post(route('availability.store'), ['date' => 'nope', 'part' => 'whole_day'])->assertOk()->getContent();
    expect($html)->toContain('id="availability-date-error"')->not->toContain('mh-flash-error');
});

// ---- Escaping ----

it('escapes names, messages and gear on every account page', function () {
    $bad = '<script>alert(1)</script>';
    $this->branch->update(['name' => 'Branch '.$bad]);
    $this->member->update(['name' => 'Nena '.$bad]);
    $item = EquipmentItem::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Mic '.$bad, 'category' => 'Cat '.$bad, 'location' => 'Shelf '.$bad]);
    accountAlert($this->member, 'Alert '.$bad);
    accountDuty($this->member, DutyStatus::Accepted, 3, 'Duty '.$bad);
    $this->actingAs($this->member->fresh());

    foreach ([route('notifications.index'), route('profile.edit'), route('settings.edit'), route('equipment.scanner'), route('equipment.scan', $item), route('dashboard')] as $url) {
        $this->get($url)->assertOk()->assertDontSee($bad, false);
    }
});

// ---- What the pages download ----

it('loads the account styles only on signed-in account pages, before app.css', function () {
    foreach (['/', '/login', '/join', '/forgot-password'] as $public) {
        expect(stylesheets($this->get($public)->assertOk()->getContent()))->toMatch('#app[.-]#')
            ->not->toMatch('#/account|member-home|account-pages|admin-#');
    }
    expect(stylesheets($this->get('/no-such-page')->assertNotFound()->getContent()))->not->toMatch('#/account|member-home|account-pages|admin-#');

    foreach (['dashboard', 'notifications.index', 'profile.edit', 'settings.edit', 'equipment.scanner'] as $page) {
        $styles = stylesheets($this->actingAs($this->member)->get(route($page))->assertOk()->getContent());
        expect($styles)->toMatch('#/account[.-].*\n.*/app[.-].*\n(.*\n)*.*member-home#');
    }
    expect(stylesheets($this->actingAs(accountUser('branch-admin'))->get(route('roster.board'))->assertOk()->getContent()))
        ->toMatch('#/account[.-].*\n.*/app[.-].*\n.*roster#')->not->toContain('member-home');
});

it('keeps the account styles out of app.css and on tokens', function () {
    $app = file_get_contents(resource_path('css/app.css'));
    $account = file_get_contents(resource_path('css/account.css'));
    $pages = file_get_contents(resource_path('css/account-pages.css'));

    foreach (['admin-platinum', 'admin-menu', 'admin-head', 'admin-overview'] as $file) {
        expect($app)->not->toContain("@import './{$file}.css'")->and($account)->toContain("@import './{$file}.css';");
    }
    expect(file_get_contents(base_path('vite.config.js')))->toContain("'resources/css/account.css'")->toContain("'resources/css/account-pages.css'")
        ->and(preg_match('/#[0-9a-fA-F]{3,8}\b/', $pages.$account))->toBe(0)
        ->and($pages)->not->toContain('gradient(');
});

it('never claims all is read while unread alerts are on another page', function () {
    $this->travel(-2)->days();
    foreach (range(1, 3) as $i) {
        accountAlert($this->member, 'Old unread '.$i);
    }
    $this->travelBack();
    $this->travelTo(Carbon::parse('2026-12-07 09:00', config('app.timezone')));
    foreach (range(1, 20) as $i) {
        accountAlert($this->member, 'New read '.$i, read: true);
    }

    $this->actingAs($this->member)->get(route('notifications.index'))->assertOk()
        ->assertSee('<span data-unread-total>3</span>', false)
        ->assertSee('No unread notifications on this page.')
        ->assertSee('More unread ones are on the other pages.')
        ->assertDontSee(__('terms.notices_page.caught_up'));
    $this->get(route('notifications.index', ['page' => 2]))->assertOk()->assertSee('<span data-unread-total>3</span>', false);
});
