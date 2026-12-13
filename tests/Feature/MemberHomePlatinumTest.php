<?php

use App\Enums\DutyStatus;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\User;
use App\Services\AccountSettings;
use App\Support\DutyDay;
use Illuminate\Support\Carbon;

// Member home and member menu, accounts Platinum S6 (brain/Features/accounts-platinum.md).

beforeEach(function () {
    $this->branch = Branch::factory()->create(['name' => 'Own Branch']);
    $this->member = User::factory()->member($this->branch)->create(['name' => 'Nena Reyes']);
    $this->travelTo(Carbon::parse('2026-12-07 09:00', config('app.timezone'))); // a Monday
});

function platinumDuty(User $member, DutyStatus $status, int $inDays, string $name): DutyAssignment
{
    $start = now()->addDays($inDays)->setTime(19, 0);
    [$event, $role] = rosterEvent();
    $event->update(['branch_id' => $member->branch_id, 'name' => $name, 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(2)]);

    return DutyAssignment::factory()->create([
        'event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $member->id, 'status' => $status,
    ]);
}

/** One card of the home: from its marker to the end of its section. */
function platinumCard(string $html, string $marker): string
{
    expect(substr_count($html, $marker))->toBe(1);

    return str($html)->after($marker)->before('</section>')->toString();
}

// ---- Menu ----

it('shows the member menu with the right current item on every shared page', function (string $route, ?string $current) {
    $html = $this->actingAs($this->member)->get(route($route))->assertOk()->getContent();

    preg_match('#<nav[^>]*data-member-pills.*?</nav>#s', $html, $pills);
    preg_match('#<nav[^>]*data-member-bottom.*?</nav>#s', $html, $dock);

    // PC: Home, Duties, Scan gear, Alerts, Profile, More. Phone: Me (the Me page, Profile first) takes Profile's place.
    $menu = [
        'home' => route('dashboard'),
        'duties' => route('member.page', 'duties'),
        'scan' => route('equipment.scanner'),
        'alerts' => route('notifications.index'),
        'profile' => route('profile.edit'),
        'more' => route('member.page', 'me'),
    ];
    foreach (['pills' => $pills[0], 'dock' => $dock[0]] as $where => $nav) {
        preg_match_all('#<a href="([^"]+)" data-nav-item="(\w+)"#', $nav, $links);
        expect(array_combine($links[2], $links[1]))->toBe($where === 'pills' ? $menu : array_diff_key($menu, ['profile' => true]));

        preg_match_all('#data-nav-item="(\w+)"[^>]*aria-current="page"#', $nav, $active);
        expect($active[1])->toBe($current === null || ($where === 'dock' && $current === 'profile') ? [] : [$current]);
    }

    // Everything else lives in the account menu; the Platinum colors are on.
    expect(str($html)->after('id="user-menu"')->before('</ul>')->toString())
        ->toContain('href="'.route('settings.edit').'"')
        ->toContain('href="'.route('password.change').'"')
        ->toContain('action="'.route('logout').'"')
        ->toContain('data-admin-theme')
        ->and($html)->toContain('<body class="cog-platinum')
        ->toContain('<small title="Own Branch">Own Branch</small>')
        ->not->toContain('data-admin-nav')
        ->not->toContain(filament()->getPanel('admin')->getUrl());
})->with([
    ['dashboard', 'home'],
    ['equipment.scanner', 'scan'],
    ['notifications.index', 'alerts'],
    ['profile.edit', 'profile'],
    ['settings.edit', null],
]);

it('gives admins their own admin menu on the shared pages', function (string $role, string $route) {
    $admin = $role === 'super-admin' ? User::factory()->superAdmin()->create() : User::factory()->branchAdmin($this->branch)->create();

    $this->actingAs($admin)->get(route($route))->assertOk()
        ->assertSee('data-admin-nav', false)
        ->assertSee('href="'.filament()->getPanel('admin')->getUrl().'"', false)
        ->assertSee('href="'.route('roster.board').'"', false)
        ->assertDontSee('data-member-nav', false);
})->with(['branch-admin', 'super-admin'])->with(['notifications.index', 'profile.edit', 'settings.edit', 'equipment.scanner']);

// ---- Header ----

it('shows 00 and the all-set title when nothing waits for an answer', function () {
    platinumDuty($this->member, DutyStatus::Accepted, 2, 'Salvation Night');

    $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertSee('data-head-number="0"', false)
        ->assertSee('<span aria-hidden="true">00</span>', false)
        ->assertSee('all set for today')
        ->assertSee('Monday, December 7')
        ->assertDontSee('data-todo-now', false);
});

it('counts only this member\'s unanswered duties that have not started', function () {
    platinumDuty($this->member, DutyStatus::Assigned, 6, 'Sunday Service');
    platinumDuty($this->member, DutyStatus::Assigned, 13, 'Second Service');
    platinumDuty($this->member, DutyStatus::Accepted, 3, 'Answered Night');
    platinumDuty($this->member, DutyStatus::Declined, 4, 'Declined Night');
    platinumDuty(User::factory()->member($this->branch)->create(), DutyStatus::Assigned, 5, 'Teammate Night');

    $running = platinumDuty($this->member, DutyStatus::Assigned, 0, 'Running Event');
    $running->event->update(['starts_at' => now()->subHour(), 'ends_at' => now()->addHour()]);

    $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertSee('data-head-number="2"', false)
        ->assertSee('<span aria-hidden="true">02</span>', false)
        ->assertSee('Can you serve this Sunday?')
        ->assertSee('Good morning, Nena. 2 duties need your answer.')
        ->assertDontSee('Teammate Night');
});

it('says the day of a duty in plain words', function (int $days, string $question) {
    expect(DutyDay::question(now()->addDays($days)->setTime(5, 30)))->toBe($question);
})->with([
    [0, 'Can you serve today?'],
    [1, 'Can you serve tomorrow?'],
    [6, 'Can you serve this Sunday?'],
    [7, 'Can you serve on Mon, Dec 14?'],
]);

it('keeps the title in Tagalog for a member who picked it', function () {
    platinumDuty($this->member, DutyStatus::Assigned, 6, 'Sunday Service');
    app(AccountSettings::class)->update($this->member, ['locale' => 'tl']);

    $this->actingAs($this->member->fresh())->get(route('dashboard'))->assertOk()
        ->assertSee('Kaya mo bang mag-serve ngayong Linggo?')
        ->assertSee('1 duty ang kailangan ng sagot mo.');
});

// ---- Next duty card ----

it('asks for the answer in the next duty card, with the reasons and the cover form', function () {
    $teammate = User::factory()->member($this->branch)->create(['name' => 'Carlo Cruz']);
    $duty = platinumDuty($this->member, DutyStatus::Assigned, 6, 'Sunday Service');

    $card = platinumCard($this->actingAs($this->member)->get(route('dashboard'))->assertOk()->getContent(), 'data-next-duty');

    expect($card)->toContain('data-duty-status="assigned"')->toContain('Needs your reply')
        ->toContain('Sun, Dec 13')->toContain('7:00 PM')->toContain('arrive 6:30 PM')
        ->toContain('id="reply-heading"')
        ->toContain('action="'.route('duties.accept', $duty).'"')
        ->toContain('action="'.route('duties.decline', $duty).'"')
        ->toContain('action="'.route('swaps.ask', $duty).'"')
        ->toContain('<option value="'.$teammate->id.'">Carlo Cruz</option>')
        ->toContain('Sick')->toContain('Just decline')->toContain('Back');
});

it('shows an answered next duty without answer buttons', function (DutyStatus $status, string $word) {
    $duty = platinumDuty($this->member, $status, 2, 'Salvation Night');

    $html = $this->actingAs($this->member)->get(route('dashboard'))->assertOk()->getContent();
    $card = platinumCard($html, 'data-next-duty');

    expect($card)->toContain('data-duty-status="'.$status->value.'"')->toContain($word)
        ->toContain('href="'.route('member.page', 'duties').'#duties-heading"')
        ->not->toContain(route('duties.accept', $duty))
        ->and($html)->not->toContain('id="reply-heading"');
})->with([
    'accepted' => [DutyStatus::Accepted, 'Accepted'],
    'looking for cover, none left' => [DutyStatus::SwapRequested, 'No one could cover in time.'],
]);

it('says the member is still on duty while a cover request is live', function () {
    $duty = platinumDuty($this->member, DutyStatus::Accepted, 2, 'Salvation Night');
    swapSvc()->askForCover($duty, $this->member);

    $card = platinumCard($this->actingAs($this->member)->get(route('dashboard'))->assertOk()->getContent(), 'data-next-duty');
    $this->get(route('member.page', 'duties'))->assertOk()->assertSee('Cancel request');

    expect($card)->toContain('Looking for cover')->toContain('still on duty until the admin approves');
});

it('never offers a declined duty as the next duty', function () {
    platinumDuty($this->member, DutyStatus::Declined, 1, 'Declined Night');

    $card = platinumCard($this->actingAs($this->member)->get(route('dashboard'))->assertOk()->getContent(), 'data-next-duty');

    expect($card)->toContain('No duty coming up.')->not->toContain('Declined Night');
});

it('puts the duties to answer before a next duty that is already answered', function () {
    platinumDuty($this->member, DutyStatus::Accepted, 1, 'Answered Night');
    $waiting = platinumDuty($this->member, DutyStatus::Assigned, 6, 'Waiting Service');

    $html = $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertSeeInOrder(['data-todo-now', 'data-next-duty'], false)->getContent();

    expect(platinumCard($html, 'data-todo-now'))->toContain('id="reply-heading"')->toContain('data-duty-card="'.$waiting->id.'"')
        ->and(substr_count($html, 'id="reply-heading"'))->toBe(1);
});

it('lists each duty to answer once: the next one in its card, the others in the to-do list', function () {
    $duties = collect([2, 4, 6, 9, 12])->map(fn (int $days) => platinumDuty($this->member, DutyStatus::Assigned, $days, 'Service '.$days));

    $html = $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertSeeInOrder(['data-next-duty', 'data-todo-now'], false)
        ->assertSee('4 to do')->assertSee('Show all 4')->getContent();

    foreach ($duties as $duty) {
        expect(substr_count($html, 'action="'.route('duties.accept', $duty).'"'))->toBe(1);
    }
    expect(substr_count($html, 'id="reply-heading"'))->toBe(1);
});

it('accepts and declines from the home and updates the number', function () {
    $first = platinumDuty($this->member, DutyStatus::Assigned, 2, 'First Service');
    $second = platinumDuty($this->member, DutyStatus::Assigned, 6, 'Second Service');

    $this->actingAs($this->member)->followingRedirects()->post(route('duties.accept', $first))->assertOk()
        ->assertSee('data-head-number="1"', false)->assertSee('Thanks! You accepted this duty.');
    $this->followingRedirects()->post(route('duties.decline', $second), ['reason' => 'sick'])->assertOk()
        ->assertSee('data-head-number="0"', false)->assertSee('Thanks for telling us.');
    $this->get(route('member.page', 'duties'))->assertOk()->assertSee('Declined (1)');
});

// ---- Cover, gear, no duties ----

it('shows the cover request of a teammate beside the next duty, and the member\'s own offer as waiting', function () {
    [$swap, $duty] = openSwap();
    $helper = User::factory()->member($duty->event->branch)->create();

    $html = $this->actingAs($helper)->get(route('dashboard'))->assertOk()
        ->assertSee('You have 1 thing to do today')
        ->assertSeeInOrder(['data-next-duty', 'id="covers"'], false)->getContent();

    expect(platinumCard($html, 'id="covers"'))->toContain('data-cover-open')->toContain('action="'.route('swaps.claim', $swap).'"')
        ->toContain(e($duty->user->name));

    $this->post(route('swaps.claim', $swap));
    $card = platinumCard($this->get(route('dashboard'))->getContent(), 'id="covers"');

    expect($card)->toContain('data-cover-claimed')->toContain('Waiting for your admin.')->not->toContain(route('swaps.claim', $swap));
});

it('lists borrowed gear that was due back as something to do', function () {
    $item = EquipmentItem::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Wireless Mic 2']);
    EquipmentLoan::factory()->create(['equipment_item_id' => $item->id, 'user_id' => $this->member->id, 'branch_id' => $this->branch->id, 'due_at' => now()->subDay(), 'returned_at' => null]);

    $html = $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertSee('data-head-number="0"', false)->assertSee('You have 1 thing to do today')->getContent();

    expect(platinumCard($html, 'data-todo-now'))->toContain('Wireless Mic 2')->toContain('Overdue')
        ->toContain('href="'.route('equipment.scan', $item).'"');
});

it('gives a member without duties a full page of plain empty states', function () {
    $html = $this->actingAs($this->member)->get(route('dashboard'))->assertOk()->getContent();

    // Home keeps only the next duty; a cover card shows only when a teammate needs cover. The rest is on its own page.
    expect(substr_count($html, 'No duty coming up.'))->toBe(1)
        ->and($html)->not->toContain('No one needs a cover right now.')->not->toContain('id="covers"');
    foreach (['duties' => ['No duties yet.', 'No duties in the next 7 days.'], 'announcements' => ['No other announcements right now.'], 'training' => ['No training recorded yet.']] as $page => $texts) {
        $pageHtml = $this->get(route('member.page', $page))->assertOk()->getContent();
        foreach ($texts as $text) {
            expect(substr_count($pageHtml, $text))->toBe(1);
        }
    }
    expect($html)->not->toContain('data-todo-now')->not->toContain('data-gear ')->not->toContain('data-updates')->not->toContain('data-pinned');
});

// ---- Privacy and escaping ----

it('never shows another member\'s or another branch\'s data', function () {
    $peer = User::factory()->member($this->branch)->create(['name' => 'Peer Person']);
    $otherBranch = Branch::factory()->create(['name' => 'Far Branch']);
    $stranger = User::factory()->member($otherBranch)->create();

    platinumDuty($peer, DutyStatus::Accepted, 2, 'Peer Duty');
    $foreign = platinumDuty($stranger, DutyStatus::Accepted, 3, 'Foreign Duty');
    swapSvc()->askForCover($foreign, $stranger);
    Announcement::factory()->pinned()->create(['branch_id' => $otherBranch->id, 'title' => 'Foreign Pin']);
    Announcement::factory()->create(['branch_id' => $otherBranch->id, 'title' => 'Foreign Post']);
    $item = EquipmentItem::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Peer Mic']);
    EquipmentLoan::factory()->create(['equipment_item_id' => $item->id, 'user_id' => $peer->id, 'branch_id' => $this->branch->id, 'returned_at' => null]);

    $html = $this->actingAs($this->member)->get(route('dashboard'))->assertOk()->getContent();

    foreach (['Peer Duty', 'Foreign Duty', 'Foreign Pin', 'Foreign Post', 'Peer Mic'] as $secret) {
        expect($html)->not->toContain($secret);
    }
});

it('escapes names and titles everywhere on the home and in the menu', function () {
    $bad = '<script>alert(1)</script>';
    $this->branch->update(['name' => 'Branch '.$bad]);
    $this->member->update(['name' => $bad.' Reyes']);
    platinumDuty($this->member, DutyStatus::Assigned, 2, 'Duty '.$bad);
    platinumDuty($this->member, DutyStatus::Assigned, 4, 'Other '.$bad);
    Announcement::factory()->pinned()->create(['branch_id' => $this->branch->id, 'title' => 'Pin '.$bad, 'body' => str_repeat('Long text ', 30).$bad]);
    Announcement::factory()->create(['branch_id' => $this->branch->id, 'title' => 'Post '.$bad]);

    $this->actingAs($this->member->fresh())->get(route('dashboard'))->assertOk()
        ->assertDontSee($bad, false)
        ->assertSee('Duty &lt;script&gt;', false)
        ->assertSee('Pin &lt;script&gt;', false);
});

it('loads the home styles only on the member home and without hex colors', function () {
    $css = file_get_contents(resource_path('css/member-home.css'));

    expect(preg_match('/#[0-9a-fA-F]{3,8}\b/', $css))->toBe(0)
        ->and($css)->not->toContain('gradient(')
        ->and(file_get_contents(resource_path('css/app.css')))->not->toContain('member-home.css')
        ->and(file_get_contents(resource_path('views/dashboard.blade.php')))->toContain("@vite('resources/css/member-home.css')");
});
