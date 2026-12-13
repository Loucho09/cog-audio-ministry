<?php

use App\Enums\DutyStatus;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\User;
use App\Notifications\AnnouncementPosted;
use App\Support\MemberHome;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->branch = Branch::factory()->create();
    $this->member = User::factory()->member($this->branch)->create(['name' => 'Nena Reyes']);
});

function weekDuty(User $member, DutyStatus $status, int $inDays = 2, string $name = 'Salvation Night'): DutyAssignment
{
    $start = now()->addDays($inDays)->setTime(19, 0);
    [$event, $role] = rosterEvent();
    $event->update(['branch_id' => $member->branch_id, 'name' => $name, 'starts_at' => $start, 'ends_at' => $start->copy()->addHours(2)]);

    return DutyAssignment::factory()->create([
        'event_id' => $event->id, 'duty_role_id' => $role->id, 'user_id' => $member->id, 'status' => $status,
    ]);
}

it('redirects guests to login', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});

it('still gives admins their own dashboard', function () {
    $admin = User::factory()->branchAdmin($this->branch)->create();

    $this->actingAs($admin)->get(route('dashboard'))->assertOk()->assertViewIs('dashboard-admin');
});

it('shows the pinned card with the member name, the pin and the phone menu', function () {
    Announcement::factory()->pinned()->create(['branch_id' => $this->branch->id, 'title' => 'Rehearsal moved', 'body' => 'We start at 6 PM.']);

    $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertViewIs('dashboard')
        ->assertSee('Nena Reyes')
        ->assertSee('From your admin')
        ->assertSee('PINNED · <span', false)
        ->assertSee('Rehearsal moved')
        ->assertSee('aria-label="Bottom navigation"', false)
        ->assertSee('aria-current="page"', false);
});

it('hides the pinned card when nothing is pinned and never shows another branch pin', function () {
    $this->actingAs($this->member)->get(route('dashboard'))->assertOk()->assertDontSee('From your admin')->assertDontSee('PINNED');

    Announcement::factory()->pinned()->create(['branch_id' => Branch::factory()->create()->id, 'title' => 'Other branch secret']);

    $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertDontSee('From your admin')->assertDontSee('PINNED')
        ->assertDontSee('Other branch secret');
});

it('shows the all-set empty state when there is nothing to do', function () {
    $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertSee("You're all set for today. Thank you!")
        ->assertDontSee('things to do today');
});

it('counts action items and shows each with real buttons', function () {
    // Freeze on a Monday: on Fri/Sat now()+3 days falls into next week and drops out of "this week".
    $this->travelTo(now(config('app.timezone'))->next('Monday')->setTime(9, 0));

    $first = weekDuty($this->member, DutyStatus::Assigned, 2, 'Sunday Service');
    $second = weekDuty($this->member, DutyStatus::Assigned, 3, 'Empowered Night');
    $nextDate = now()->addDays(3)->setTime(19, 0)->timezone(config('app.timezone'))->format('M j');

    $home = app(MemberHome::class)->for($this->member);

    expect($home->actionCount)->toBe(2)
        ->and($home->current['title'])->toBe('Sunday Service')
        ->and($home->nextTitle)->toBe('Empowered Night')
        ->and($home->nextDate)->toBe($nextDate);

    $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertSee('2 duties need your answer.')
        ->assertSee("Yes, I'll serve")
        ->assertSee("I can't")
        ->assertSee('action="'.route('duties.accept', $first).'" data-submit-guard', false)
        ->assertSee('group-aria-busy:hidden', false)
        ->assertSee('data-loading-label', false)
        ->assertSee('action="'.route('duties.accept', $second).'" data-submit-guard', false)
        ->assertSee('1 to do')
        ->assertSeeInOrder(['data-next-duty', 'Sunday Service', 'data-todo-now', $nextDate, 'Empowered Night'], false);
});

it('prints exactly one h1 on the member home', function () {
    $html = $this->actingAs($this->member)->get(route('dashboard'))->assertOk()->getContent();

    expect(substr_count($html, '<h1'))->toBe(1);
});

it('gives the pill bar and the bottom bar distinct labels and marks Home as the current page', function () {
    $html = $this->actingAs($this->member)->get(route('dashboard'))->assertOk()->getContent();

    preg_match('/<nav aria-label="Main".*?<\/nav>/s', $html, $pills);
    preg_match('/<nav aria-label="Bottom navigation".*?<\/nav>/s', $html, $bottom);

    expect(substr_count($html, 'aria-label="Main"'))->toBe(1)
        ->and(substr_count($html, 'aria-label="Bottom navigation"'))->toBe(1)
        ->and($pills[0] ?? '')->toMatch('/data-nav-item="home"[^>]*aria-current="page"/')
        ->and(substr_count($pills[0] ?? '', 'aria-current="page"'))->toBe(1)
        ->and($bottom[0] ?? '')->toMatch('/data-nav-item="home"[^>]*aria-current="page"/')
        ->and(substr_count($bottom[0] ?? '', 'aria-current="page"'))->toBe(1);
});

it('counts this week\'s duties on My schedule, shows Looking for cover, and ignores duties beyond 7 days', function () {
    weekDuty($this->member, DutyStatus::SwapRequested, 1, 'Salvation Night');
    weekDuty($this->member, DutyStatus::Accepted, 2, 'Empowered Night');
    weekDuty($this->member, DutyStatus::Accepted, 12, 'Far Away Night');

    expect(app(MemberHome::class)->for($this->member)->week->pluck('title')->all())->toBe(['Salvation Night', 'Empowered Night']);

    $this->actingAs($this->member)->get(route('member.page', 'duties'))->assertOk()
        ->assertSee('Looking for cover')
        ->assertSee('Salvation Night')
        ->assertSee('2 this week')
        ->assertDontSee('id="week-heading"', false);
});

it('hides the gear section when nothing is borrowed and shows it with Bring back when something is', function () {
    $this->actingAs($this->member)->get(route('dashboard'))->assertOk()->assertDontSee('Gear with you');

    $item = EquipmentItem::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Wireless Mic 2']);
    EquipmentLoan::factory()->create(['equipment_item_id' => $item->id, 'user_id' => $this->member->id, 'branch_id' => $this->branch->id, 'returned_at' => null]);

    $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertSee('Gear with you')
        ->assertSee('Wireless Mic 2')
        ->assertSee(route('equipment.scan', $item), false)
        ->assertSee('Bring back Wireless Mic 2')
        ->assertSee('>Bring back</a>', false);
});

it('shows Got it only for an announcement with an unread notification', function () {
    $read = Announcement::factory()->create(['branch_id' => $this->branch->id, 'title' => 'Plain post']);
    $unread = Announcement::factory()->create(['branch_id' => $this->branch->id, 'title' => 'Unread post']);
    $this->member->notifications()->delete(); // posting may already have notified the member

    $this->actingAs($this->member)->get(route('member.page', 'announcements'))->assertOk()
        ->assertSee('Plain post')->assertSee('Unread post')
        ->assertDontSee('Got it');

    $notice = $this->member->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => AnnouncementPosted::class,
        'data' => ['announcement_id' => $unread->id],
        'read_at' => null,
    ]);

    $this->actingAs($this->member)->get(route('member.page', 'announcements'))->assertOk()
        ->assertSee('Got it')
        ->assertSee('action="'.route('notifications.read', $notice->id).'"', false);

    $unreadOnly = app(MemberHome::class)->for($this->member)->announcements->firstWhere('id', $read->id);
    expect($unreadOnly['readUrl'])->toBeNull();
});

it('shows Got it on the pinned card only with an unread notification for it', function () {
    $pin = Announcement::factory()->pinned()->create(['branch_id' => $this->branch->id, 'title' => 'Pinned thing']);
    $this->member->notifications()->delete();

    $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertSee('Pinned thing')->assertDontSee('Got it');

    $notice = $this->member->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => AnnouncementPosted::class,
        'data' => ['announcement_id' => $pin->id],
        'read_at' => null,
    ]);

    $this->actingAs($this->member)->get(route('dashboard'))->assertOk()
        ->assertSee('Got it')
        ->assertSee('action="'.route('notifications.read', $notice->id).'"', false);
});

it('keeps covers, availability and training reachable', function () {
    $this->actingAs($this->member)->get(route('member.page', 'days-off'))->assertOk()->assertSee('id="availability"', false);
    $this->get(route('member.page', 'training'))->assertOk()->assertSee('id="training"', false);

    // The cover card is on Home only while a teammate needs cover.
    $this->get(route('dashboard'))->assertOk()->assertDontSee('id="covers"', false);
});

it('keeps schedule, days off, training, profile and Scan gear reachable without the old page sidebar', function () {
    $html = $this->actingAs($this->member)->get(route('member.page', 'me'))->assertOk()
        ->assertSee('My schedule')
        ->assertSee("Days I can't serve")
        ->assertSee('My training')
        ->assertSee('Scan gear')
        ->assertSee('href="'.route('equipment.scanner').'"', false)
        ->assertSee('href="'.route('profile.edit').'"', false)
        ->assertSee('href="'.route('member.page', 'days-off').'"', false)
        ->assertSee('href="'.route('member.page', 'training').'"', false)
        ->getContent();

    expect($html)->not->toContain('aria-label="Side navigation"');
});
