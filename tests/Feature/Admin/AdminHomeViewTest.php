<?php

use App\Filament\Pages\Reports;
use App\Filament\Resources\Equipment\EquipmentItemResource;
use App\Filament\Resources\JoinApplications\JoinApplicationResource;
use App\Filament\Resources\TrainingRecords\TrainingRecordResource;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\Event;
use App\Models\JoinApplication;
use App\Models\User;
use App\Notifications\AnnouncementPosted;
use App\Support\AdminLinks;
use App\Support\HomeRedirect;
use Illuminate\Support\Str;

/*
 * The rebuilt admin home at /dashboard (PC layout). Numbers come from AdminOverview, rows from AdminTodo,
 * pins from AnnouncementPins; these tests only check what the page prints per role.
 */

beforeEach(function () {
    $this->alpha = Branch::factory()->create(['name' => 'Alpha Branch']);
    $this->bravo = Branch::factory()->create(['name' => 'Bravo Branch']);
    $this->adminA = User::factory()->branchAdmin($this->alpha)->create(['name' => 'Alma Admin']);
});

function pinFor(?Branch $branch, string $title): Announcement
{
    return Announcement::factory()->create([
        'branch_id' => $branch?->id, 'title' => $title, 'body' => 'Please read this carefully.',
        'publish_at' => now()->subHour(), 'is_pinned' => true, 'pinned_at' => now()->subMinutes(10),
    ]);
}

it('shows a branch admin their own counts, services, activity and pin, and never another branch', function () {
    $this->travelTo(now()->startOfWeek()->addHours(8));

    JoinApplication::factory()->pending()->count(2)->create(['branch_id' => $this->alpha->id]);
    JoinApplication::factory()->pending()->count(5)->create(['branch_id' => $this->bravo->id, 'full_name' => 'Bravo Applicant']);

    foreach ([[$this->alpha, 'Alpha Sunday'], [$this->bravo, 'Bravo Secret Event']] as [$branch, $name]) {
        [$event] = rosterEvent(like: Event::factory()->create(['branch_id' => $branch->id]));
        $event->update(['name' => $name, 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHours(2)]);
        DutyAssignment::factory()->create(['event_id' => $event->id, 'user_id' => User::factory()->member($branch)->create(['name' => $branch->name.' Person'])->id]);
    }

    pinFor($this->alpha, 'Alpha pinned notice');
    pinFor($this->bravo, 'Bravo pinned notice');

    $this->actingAs($this->adminA)->get('/dashboard')
        ->assertOk()
        ->assertViewIs('dashboard-admin')
        ->assertViewHas('counts', fn ($c) => $c->applications === 2)
        ->assertSee('Alpha Sunday')
        ->assertSee('Alpha pinned notice')
        ->assertSee('For all members and admins of Alpha Branch')
        ->assertSee('Applications')
        ->assertDontSee('CH 0')
        ->assertSee('things need you today')
        ->assertDontSee('Bravo')
        ->assertDontSee('data-branch-switcher', false);
});

it('refuses a branch admin who asks for another branch', function () {
    $this->actingAs($this->adminA)->get('/dashboard?branch='.$this->bravo->id)->assertForbidden();
    $this->actingAs($this->adminA)->get('/dashboard?branch='.$this->alpha->id)->assertOk();
});

it('lets the super-admin switch between all branches and one branch', function () {
    JoinApplication::factory()->pending()->count(2)->create(['branch_id' => $this->alpha->id]);
    JoinApplication::factory()->pending()->count(3)->create(['branch_id' => $this->bravo->id]);
    $super = User::factory()->superAdmin()->create();

    $this->actingAs($super)->get('/dashboard')
        ->assertOk()
        ->assertSee('data-branch-switcher', false)
        ->assertSee('All branches')
        ->assertSee('Alpha Branch')
        ->assertSee('Bravo Branch')
        ->assertViewHas('counts', fn ($c) => $c->applications === 5);

    $this->actingAs($super)->get('/dashboard?branch='.$this->bravo->id)
        ->assertOk()
        ->assertViewHas('counts', fn ($c) => $c->applications === 3)
        ->assertViewHas('branch', fn ($b) => $b->is($this->bravo))
        ->assertSee('aria-current="true"', false);

    $this->actingAs($super)->get('/dashboard?branch=999999')->assertNotFound();
});

it('shows one pinned card: the branch pin first, otherwise the all-branches pin ', function () {
    pinFor($this->alpha, 'Alpha pinned notice');
    pinFor($this->bravo, 'Bravo pinned notice');
    pinFor(null, 'Everyone notice');
    $super = User::factory()->superAdmin()->create();
    $charlie = Branch::factory()->create(['name' => 'Charlie Branch']);

    expect(substr_count($this->actingAs($super)->get('/dashboard')->getContent(), 'data-pinned='))->toBe(1);

    $this->actingAs($super)->get('/dashboard?branch='.$this->alpha->id)
        ->assertSee('Alpha pinned notice')->assertDontSee('Everyone notice')->assertDontSee('Bravo pinned notice');

    $this->actingAs($super)->get('/dashboard?branch='.$charlie->id)
        ->assertSee('Everyone notice')->assertSee('For all branches');
});

it('always shows Seen by X of Y, never Not sent (pin-publishes-announcement decision)', function () {
    $pin = pinFor($this->alpha, 'Seen notice');
    $this->actingAs($this->adminA)->get('/dashboard')->assertSee('Seen by 0 of 0')->assertDontSee('Not sent to members yet');

    $member = User::factory()->member($this->alpha)->create();
    foreach ([$member, User::factory()->member($this->alpha)->create()] as $i => $user) {
        $user->notify(new AnnouncementPosted($pin));
    }
    $member->notifications()->update(['read_at' => now()]);

    $this->actingAs($this->adminA)->get('/dashboard')->assertSee('Seen by 1 of 2');
});

it('keeps the pinned card, with a way to pin one, when nothing is pinned', function () {
    $this->actingAs($this->adminA)->get('/dashboard')
        ->assertDontSee('data-pinned', false)
        ->assertDontSee('data-pin-actions', false)
        ->assertSee('Pinned for members')
        ->assertSee('Nothing is pinned right now.')
        ->assertSeeInOrder(['href="'.e(AdminLinks::for($this->alpha)['announcements']).'"', 'data-pin-one', 'Pin an announcement'], false);
});

it('shows the gear box with overdue and a Remind row', function () {
    $loan = EquipmentLoan::factory()->create([
        'branch_id' => $this->alpha->id,
        'equipment_item_id' => EquipmentItem::factory()->create(['branch_id' => $this->alpha->id, 'name' => 'Wireless Mic'])->id,
        'user_id' => User::factory()->member($this->alpha)->create()->id,
        'due_at' => now()->subDays(2),
    ]);

    $this->actingAs($this->adminA)->get('/dashboard')
        ->assertSee('1 overdue')
        ->assertSee('Wireless Mic not returned')
        ->assertSee(route('equipment.loans.remind', $loan), false);
});

it('lets an admin unpin from the home, own branch only', function () {
    $pin = pinFor($this->alpha, 'Alpha pinned notice');
    $other = pinFor($this->bravo, 'Bravo pinned notice');

    $this->actingAs($this->adminA)->post(route('announcements.unpin', $other))->assertForbidden();
    expect($other->fresh()->is_pinned)->toBeTrue();

    $this->actingAs($this->adminA)->from('/dashboard')->post(route('announcements.unpin', $pin))
        ->assertRedirect('/dashboard')
        ->assertSessionHas('status');
    expect($pin->fresh()->is_pinned)->toBeFalse();
});

it('lets a member neither unpin nor open the admin home or panel', function () {
    $pin = pinFor($this->alpha, 'Alpha pinned notice');
    $member = User::factory()->member($this->alpha)->create();

    $this->actingAs($member)->post(route('announcements.unpin', $pin))->assertForbidden();
    expect($pin->fresh()->is_pinned)->toBeTrue();

    $this->actingAs($member)->get('/dashboard')->assertOk()->assertViewIs('dashboard')->assertDontSee('data-admin-nav', false);
    $this->actingAs($member)->get('/dashboard?branch='.$this->bravo->id)->assertOk()->assertViewIs('dashboard')
        ->assertViewMissing('counts')->assertDontSee('data-admin-nav', false)->assertDontSee('Bravo Branch');
    $this->actingAs($member)->get('/admin')->assertRedirect(route('dashboard'));
});

it('sends guests to login for the home and for unpin', function () {
    $pin = pinFor($this->alpha, 'Alpha pinned notice');

    $this->get('/dashboard')->assertRedirect(route('login'));
    $this->post(route('announcements.unpin', $pin))->assertRedirect(route('login'));
});

it('lands admins on the /admin home after login (changed 2026-12-03, admin-panel-restyle)', function () {
    $this->post('/login', ['email' => $this->adminA->email, 'password' => 'password'])->assertRedirect(url('/admin'));
    expect(HomeRedirect::url($this->adminA))->toBe(url('/admin'));
});

it('prints the sidebar links and the header buttons for an admin', function () {
    $this->actingAs($this->adminA)->get('/dashboard')
        ->assertSee('data-admin-pills', false)
        ->assertSee('Week board')->assertSee('Join applications')->assertSee('Reports')
        ->assertSee('View homepage as visitor')
        ->assertSee('Add event')->assertSee('New announcement')
        ->assertSee('/admin/events/create', false)
        ->assertSee('/admin/announcements/create', false)
        ->assertSee('/admin/reports', false);
});

it('shows only the first 8 to-do rows with a Show all toggle', function () {
    JoinApplication::factory()->pending()->count(5)->create(['branch_id' => $this->alpha->id]);
    EquipmentLoan::factory()->count(5)->create([
        'branch_id' => $this->alpha->id,
        'equipment_item_id' => fn () => EquipmentItem::factory()->create(['branch_id' => $this->alpha->id])->id,
        'user_id' => User::factory()->member($this->alpha)->create()->id,
        'due_at' => now()->subDay(),
    ]);

    $this->actingAs($this->adminA)->get('/dashboard')
        ->assertSee('Show all 10');
});

it('prints one bottom navigation with an aria label, the raised Add button, and Scan gear one tap behind it', function () {
    $this->actingAs($this->adminA)->get('/dashboard')
        ->assertOk()
        ->assertSee('data-admin-bottom', false)
        ->assertSee('aria-label="Bottom navigation"', false)
        ->assertSeeInOrder(['data-admin-bottom', 'data-nav-item="add"', 'aria-controls="admin-add"'], false)
        ->assertSeeInOrder(['id="admin-add"', 'role="dialog"', 'href="'.route('equipment.scanner').'" data-add-item="scan"'], false)
        ->assertSee('/admin/announcements/create', false);
});

it('puts Join applications, Gear, Training, Reports and the homepage link in the More sheet', function () {
    $html = $this->actingAs($this->adminA)->get('/dashboard')->assertOk()->getContent();

    foreach (['admin-more'] as $id) {
        $sheet = Str::between($html, 'id="'.$id.'" x-show', 'id="admin-add"');

        expect($sheet)->toContain('role="dialog"')
            ->toContain('aria-labelledby="'.$id.'-title"')
            ->toContain('href="'.JoinApplicationResource::getUrl('index').'"')
            ->toContain('href="'.EquipmentItemResource::getUrl('index').'"')
            ->toContain('href="'.TrainingRecordResource::getUrl('index').'"')
            ->toContain('href="'.Reports::getUrl().'"')
            ->toContain('Join applications')
            ->toContain('Gear')
            ->toContain('Training')
            ->toContain('Reports');
    }

    // One trigger in the PC pill bar, one in the bottom bar.
    expect(substr_count($html, 'aria-controls="admin-more"'))->toBe(2);
});

it('has no icon rail: tablets use the bottom bar, with the same names as everywhere else, and More', function () {
    $this->actingAs($this->adminA)->get('/dashboard')
        ->assertOk()
        ->assertDontSee('data-admin-rail', false)
        ->assertSee('data-admin-bottom', false)
        ->assertSee('aria-current="page"', false)
        ->assertSee('Announcements')
        ->assertDontSee('>News<', false)
        ->assertSee('More');
});

it('prints each service row: day + name, one fader, the count', function () {
    $this->travelTo(now()->startOfWeek()->addHours(8));
    [$event] = rosterEvent(like: Event::factory()->create(['branch_id' => $this->alpha->id]));
    $event->update(['name' => 'Empowered Night', 'starts_at' => now()->addDay(), 'ends_at' => now()->addDay()->addHours(2)]);

    $html = $this->actingAs($this->adminA)->get('/dashboard')->assertOk()->getContent();

    expect($html)->toContain('data-service-row')
        ->and(Str::between($html, 'data-services', '</section>'))->toContain(now()->addDay()->format('D').' Empowered Night')
        ->toContain(now()->addDay()->format('D').' Empowered</span>')
        ->toContain('>Week board</a>');
});

it('never paints overdue gear red', function () {
    EquipmentLoan::factory()->create([
        'branch_id' => $this->alpha->id,
        'equipment_item_id' => EquipmentItem::factory()->create(['branch_id' => $this->alpha->id])->id,
        'user_id' => User::factory()->member($this->alpha)->create()->id,
        'due_at' => now()->subDays(2),
    ]);

    $html = $this->actingAs($this->adminA)->get('/dashboard')->assertOk()->getContent();

    expect($html)->toMatch('#<span class="([^"]*)"\s+data-gear-overdue="1"\s*>1 overdue</span>#');
    preg_match('#<span class="([^"]*)"\s+data-gear-overdue="1"#', $html, $m);
    expect($m[1])->not->toContain('live')->not->toContain('accent')->not->toContain('warn');
});

it('traps focus inside the More and Add pop-ups while they are open', function () {
    $html = $this->actingAs($this->adminA)->get('/dashboard')->assertOk()->getContent();

    foreach (['admin-more', 'admin-add'] as $id) {
        expect($html)->toMatch('#id="'.$id.'"[^>]*data-focus-trap x-on:keydown\.tab="trap\(\$event\)"#');
    }
    expect($html)->toContain('x-ref="more"')->toContain('x-ref="add"')->toContain('trap(e)');
});

it('shows the empty states when there is nothing to show', function () {
    $html = $this->actingAs($this->adminA)->get('/dashboard')->assertOk()
        ->assertSee("You're all set today")
        ->assertSee('Nothing needs you right now.')
        ->assertSee('No services this week.')
        ->assertSee('Nothing has happened yet.')
        ->assertDontSee('data-pinned', false)
        ->getContent();

    expect($html)->toContain('data-todo-empty')->toContain('data-services-empty')->toContain('data-activity-empty')
        // The services card still points to the week board.
        ->and(Str::between($html, 'data-services', '</section>'))->toContain('href="'.route('roster.board', ['branch' => $this->alpha->id]).'"');
});

it('gives activity links a 44px tap height', function () {
    $branch = Branch::factory()->create();
    $admin = User::factory()->branchAdmin($branch)->create();
    JoinApplication::factory()->create(['branch_id' => $branch->id]);

    $html = $this->actingAs($admin)->get('/admin')->assertOk()->getContent();

    expect($html)->toContain('data-activity');
    preg_match('/data-activity.*?<\/section>/s', $html, $m);
    expect($m[0] ?? '')->toMatch('/<a [^>]*class="[^"]*ov-log-link/')
        ->and((string) str(file_get_contents(resource_path('css/admin-overview.css')))->after('.ov .ov-log-link {')->before('}'))->toContain('min-height: 2.75rem');
});
