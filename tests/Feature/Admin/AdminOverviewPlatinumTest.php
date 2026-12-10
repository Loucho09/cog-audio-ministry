<?php

use App\Enums\DutyStatus;
use App\Models\Announcement;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\EquipmentItem;
use App\Models\EquipmentLoan;
use App\Models\Event;
use App\Models\JoinApplication;
use App\Models\User;
use App\Support\AdminLinks;
use Illuminate\Support\Str;

/*
 * The Overview parts of accounts Platinum S4 (docs/design/accounts-platinum/FINAL.md): number boxes, This week faders, Pinned for members.
 * /admin and the admin /dashboard print the same partials, so both are checked.
 */

beforeEach(function () {
    $this->travelTo(now()->startOfWeek()->addHours(8));
    $this->alpha = Branch::factory()->create(['name' => 'Alpha Branch']);
    $this->bravo = Branch::factory()->create(['name' => 'Bravo Branch']);
    $this->admin = User::factory()->branchAdmin($this->alpha)->create();
});

/** A service this week with $total spots and one duty per given status. */
function weekService(Branch $branch, string $name, int $total, array $statuses, int $hours = 24): Event
{
    $event = Event::factory()->create(['branch_id' => $branch->id, 'name' => $name, 'starts_at' => now()->addHours($hours), 'ends_at' => now()->addHours($hours + 2)]);
    $role = DutyRole::factory()->create(['branch_id' => $branch->id]);
    if ($total > 0) {
        $event->dutySlots()->create(['duty_role_id' => $role->id, 'quantity' => $total]);
    }
    foreach ($statuses as $status) {
        DutyAssignment::factory()->create(['event_id' => $event->id, 'branch_id' => $branch->id, 'duty_role_id' => $role->id,
            'user_id' => User::factory()->member($branch)->create()->id, 'status' => $status]);
    }

    return $event;
}

/** The This week row of one service. */
function faderRow(string $html, string $name): string
{
    return collect(explode('<li data-service-row', Str::betweenFirst($html, 'data-services', '</section>')))->skip(1)
        ->first(fn (string $row) => str_contains($row, $name), '');
}

it('shows four number boxes with the numbers and links of the own branch, and no channel labels', function (string $url) {
    JoinApplication::factory()->pending()->count(2)->create(['branch_id' => $this->alpha->id]);
    JoinApplication::factory()->pending()->count(5)->create(['branch_id' => $this->bravo->id]);
    weekService($this->alpha, 'Alpha Night', 3, []);
    weekService($this->bravo, 'Bravo Night', 4, []);
    foreach ([[$this->alpha, now()->subDay()], [$this->bravo, now()->addDay()], [$this->bravo, now()->subDay()]] as [$branch, $due]) {
        EquipmentLoan::factory()->create(['branch_id' => $branch->id, 'due_at' => $due,
            'equipment_item_id' => EquipmentItem::factory()->create(['branch_id' => $branch->id])->id, 'user_id' => User::factory()->member($branch)->create()->id]);
    }

    $html = $this->actingAs($this->admin)->get($url)->assertOk()->assertDontSee('CH 0')->assertDontSee('Bravo')->getContent();
    $links = AdminLinks::for($this->alpha);

    preg_match_all('#<a href="([^"]*)" data-box="(\w+)".*?<span class="sr-only">(\d+)</span><span aria-hidden="true" data-count-up="(\d+)">.*?ov-box-label">([^<]+)<.*?ov-box-hint"[^>]*>([^<]+)<#s', $html, $boxes, PREG_SET_ORDER);

    expect(array_map(fn (array $box) => array_slice($box, 1), $boxes))->toBe([
        [e($links['applications']), 'applications', '2', '2', 'Applications', 'To review'],
        [e($links['board']), 'spots', '3', '3', 'Empty spots', 'This week'],
        [e($links['swaps']), 'covers', '0', '0', 'Covers', 'Need your OK'],
        [e($links['gear']), 'gear', '1', '1', 'Gear out', '1 overdue'],
    ])->and($html)->toContain('data-gear-overdue="1"')->toContain('data-empty-spots="3"');
})->with(['/admin', '/dashboard']);

it('says None overdue when no gear is late', function () {
    $this->actingAs($this->admin)->get('/admin')->assertOk()->assertSee('None overdue')->assertSee('data-gear-overdue="0"', false);
});

it('puts each fader at filled out of total, also when empty, full or with no spots', function (int $total, array $statuses, string $count, string $fill, bool $cap) {
    weekService($this->alpha, 'Empowered Night', $total, $statuses);

    $row = faderRow($this->actingAs($this->admin)->get('/admin')->assertOk()->getContent(), 'Empowered Night');
    [$filled, $of] = explode('/', $count);

    expect($row)->toContain('data-fill="'.$count.'"')
        ->toContain('style="--fill: '.$fill.'%"')
        ->toContain('role="img" aria-label="'.$filled.' of '.$of.' filled"')
        ->toContain('class="ov-fader-count">'.$count.'</span>')
        ->not->toContain('data-cover-pending')
        ->and(str_contains($row, 'ov-fader-cap'))->toBe($cap);
})->with([
    'empty' => [4, [], '0/4', '0', true],
    'part' => [4, [DutyStatus::Accepted, DutyStatus::Assigned, DutyStatus::Accepted], '3/4', '75', true],
    'full' => [4, [DutyStatus::Accepted, DutyStatus::Accepted, DutyStatus::Accepted, DutyStatus::Assigned], '4/4', '100', true],
    'no spots set up' => [0, [], '0/0', '0', false],
]);

it('says a pending cover in words next to an icon, and still shows the count', function () {
    weekService($this->alpha, 'Empowered Night', 4, [DutyStatus::Accepted, DutyStatus::SwapRequested]);
    weekService($this->alpha, 'Salvation Night', 4, [DutyStatus::SwapRequested, DutyStatus::SwapRequested], 48);

    $html = $this->actingAs($this->admin)->get('/admin')->assertOk()->getContent();

    expect(faderRow($html, 'Empowered Night'))->toContain('data-fill="2/4"')->toMatch('#data-cover-pending class="[^"]*"><svg.*?</svg>1 needs a cover</span>#s')
        ->and(faderRow($html, 'Salvation Night'))->toContain('data-fill="2/4"')->toContain('2 need a cover</span>')
        ->and($html)->not->toContain('warn-bar');
});

it('never shows another branch service, pin or activity to a branch admin', function () {
    weekService($this->alpha, 'Alpha Night', 2, [DutyStatus::Accepted]);
    weekService($this->bravo, 'Bravo Night', 2, [DutyStatus::Declined]);
    Announcement::factory()->pinned()->create(['branch_id' => $this->bravo->id, 'title' => 'Bravo notice', 'body' => 'Bravo text']);

    foreach (['/admin', '/dashboard'] as $url) {
        $html = $this->actingAs($this->admin)->get($url)->assertOk()->assertDontSee('Bravo')->assertSee('Alpha Night')->getContent();
        expect(substr_count($html, 'data-service-row'))->toBe(1)->and($html)->toContain('data-pin-one');
    }

    $this->actingAs($this->admin)->get('/admin?branch='.$this->bravo->id)->assertForbidden();
    $this->actingAs(User::factory()->superAdmin()->create())->get('/admin?branch='.$this->bravo->id)
        ->assertOk()->assertSee('Bravo Night')->assertSee('Bravo notice')->assertDontSee('Alpha Night');
});

it('lets a branch admin edit and unpin the own branch pin', function () {
    $pin = Announcement::factory()->pinned()->create(['branch_id' => $this->alpha->id, 'title' => 'Alpha notice', 'body' => 'Please come early.']);

    $this->actingAs($this->admin)->get('/admin')->assertOk()
        ->assertSeeInOrder(['Pinned for members', 'Alpha notice', 'Please come early.', 'For all members and admins of Alpha Branch', 'Seen by 0 of 0', 'data-pin-actions', 'Edit', route('announcements.unpin', $pin), 'Unpin'], false)
        ->assertDontSee('data-pin-one', false);
});

it('shows the all-branches pin to a branch admin without Edit and Unpin, and to the super admin with them', function () {
    $pin = Announcement::factory()->pinned()->create(['branch_id' => null, 'title' => 'Everyone notice']);

    $this->actingAs($this->admin)->get('/admin')->assertOk()
        ->assertSee('data-pinned="'.$pin->id.'"', false)->assertSee('Everyone notice')->assertSee('For all branches')
        ->assertDontSee('data-pin-actions', false)->assertDontSee(route('announcements.unpin', $pin), false)->assertDontSee('data-pin-one', false);

    $this->actingAs(User::factory()->superAdmin()->create())->get('/admin')->assertOk()
        ->assertSee('data-pin-actions', false)->assertSee(route('announcements.unpin', $pin), false);
});

it('gives the admin and the member /dashboard the Platinum colors, and leaves the week board alone', function () {
    $body = fn (string $url, User $user) => Str::betweenFirst($this->actingAs($user)->get($url)->assertOk()->getContent(), '<body', '>');

    expect($body('/dashboard', $this->admin))->toContain('cog-platinum')
        ->and($body(route('roster.board'), $this->admin))->not->toContain('cog-platinum')
        ->and($body('/dashboard', User::factory()->member($this->alpha)->create()))->toContain('cog-platinum');
});

it('loads one Overview stylesheet in the panel and in the app', function () {
    expect(file_get_contents(resource_path('css/account.css')))->toContain("@import './admin-overview.css';")
        ->and(file_get_contents(resource_path('css/filament/admin-skin.css')))->toContain("@import '../admin-overview.css';");
});
