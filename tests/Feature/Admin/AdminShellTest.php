<?php

use App\Enums\DutyStatus;
use App\Filament\Pages\Overview;
use App\Filament\Pages\Reports;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\Equipment\EquipmentItemResource;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\Events\Pages\ListEvents;
use App\Filament\Resources\Users\UserResource;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\JoinApplication;
use App\Models\User;
use App\Services\WeekBoard;
use Filament\Facades\Filament;
use Livewire\Livewire;

/*
 * One admin shell on every admin Blade page (/dashboard for admins, /roster): PC pill bar, phone and tablet bottom bar, no icon rail,
 * no member navbar; the same menu names as the Filament sidebar. Plus the empty week board (no badge, a create button).
 */

beforeEach(function () {
    $this->branch = Branch::factory()->create(['name' => 'Shell Branch']);
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
});

it('puts the week board inside the admin shell with Week board active and no member navbar', function () {
    $html = $this->actingAs($this->admin)->get(route('roster.board'))->assertOk()->getContent();

    expect($html)->toContain('data-admin-shell')
        ->toContain('data-admin-pills')->toContain('data-admin-bottom')
        ->not->toContain('data-admin-rail')
        ->not->toContain('data-member-navbar');

    preg_match('#<nav[^>]*data-admin-pills.*?</nav>#s', $html, $sidebar);
    expect($sidebar[0])->toMatch('#aria-current="page"[^>]*>\s*<span data-nav-label>Week board</span>#');
});

it('puts /dashboard for admins inside the admin shell, Overview active, linking to /admin', function () {
    $html = $this->actingAs($this->admin)->get('/dashboard')->assertOk()->getContent();

    preg_match('#<nav[^>]*data-admin-pills.*?</nav>#s', $html, $sidebar);
    expect($html)->toContain('data-admin-shell')->not->toContain('data-member-navbar')
        ->and($sidebar[0])->toMatch('#href="'.preg_quote(Overview::getUrl(), '#').'" data-nav-item="overview"\s+aria-current="page"#');
});

it('keeps the normal member layout for members', function () {
    $this->actingAs(User::factory()->member($this->branch)->create())->get('/dashboard')->assertOk()
        ->assertSee('data-member-navbar', false)
        ->assertDontSee('data-admin-shell', false);
});

it('uses the same menu names in the admin shell', function () {
    $html = $this->actingAs($this->admin)->get(route('roster.board'))->getContent();

    foreach (['Overview', 'Week board', 'Members', 'Join applications', 'Announcements', 'Gear', 'Training', 'Reports'] as $name) {
        expect($html)->toContain('<span data-nav-label>'.$name.'</span>');
    }
});

it('names Members and Gear in the Filament sidebar and keeps Announcements and Reports out of Roster', function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs($this->admin);

    expect(UserResource::getNavigationLabel())->toBe('Members')
        ->and(EquipmentItemResource::getNavigationLabel())->toBe('Gear')
        ->and(AnnouncementResource::getNavigationGroup())->toBeNull()
        ->and(Reports::getNavigationGroup())->toBeNull();

    $this->get('/admin/users')->assertOk()->assertSee('Week board')->assertSee('Members')->assertSee('Gear');
});

it('shows no badge and a Create this month\'s services button on an empty week', function () {
    $html = $this->actingAs($this->admin)->get(route('roster.board'))->assertOk()->getContent();

    expect($html)->not->toContain('Every spot has someone')
        ->toContain('Create this month&#039;s services')
        ->toContain(e(EventResource::getUrl('index', ['action' => 'generate'])));
});

it('marks Fill spots done (all filled) when the week has services and all are filled', function () {
    $monday = WeekBoard::mondayOf();
    $event = Event::factory()->create(['branch_id' => $this->branch->id, 'starts_at' => $monday->addDays(2)->setTime(19, 0), 'ends_at' => $monday->addDays(2)->setTime(21, 0)]);
    $role = DutyRole::factory()->create(['branch_id' => $this->branch->id]);
    $event->dutySlots()->create(['duty_role_id' => $role->id, 'quantity' => 1]);
    DutyAssignment::factory()->create(['event_id' => $event->id, 'branch_id' => $this->branch->id, 'duty_role_id' => $role->id,
        'user_id' => User::factory()->member($this->branch)->create()->id, 'status' => DutyStatus::Accepted]);

    $this->actingAs($this->admin)->get(route('roster.board'))->assertOk()
        ->assertSee('data-step="2" data-step-state="done"', false)
        ->assertSee('1 of 1 filled')->assertSee('All filled')
        ->assertDontSee('Create this month&#039;s services', false);
});

it('opens the Generate events form for this month from the button link', function () {
    Filament::setCurrentPanel('admin');
    $this->actingAs($this->admin);

    Livewire::withQueryParams(['action' => 'generate'])->test(ListEvents::class)
        ->call('mountDefaultActions')
        ->assertActionDataSet([
            'from' => max(today()->toDateString(), today()->startOfMonth()->toDateString()),
            'to' => today()->endOfMonth()->toDateString(),
        ]);
});

it('shows the super-admin the same Overview badge on /admin, /dashboard and /roster', function () {
    $other = Branch::factory()->create();
    JoinApplication::factory()->pending()->count(2)->create(['branch_id' => $this->branch->id]);
    JoinApplication::factory()->pending()->count(3)->create(['branch_id' => $other->id]);
    $super = User::factory()->superAdmin()->create();

    $badge = function (string $url) use ($super): ?string {
        $html = $this->actingAs($super)->get($url)->assertOk()->getContent();
        preg_match('#<nav[^>]*data-admin-pills.*?</nav>#s', $html, $sidebar);
        preg_match('#data-nav-item="overview".*?data-nav-badge[^>]*>(\d+)</span>#s', $sidebar[0], $m);

        return $m[1] ?? null;
    };

    expect($badge('/admin'))->toBe('5')
        ->and($badge('/dashboard'))->toBe('5')
        ->and($badge(route('roster.board')))->toBe('5')
        ->and($badge(route('roster.board', ['branch' => $other->id])))->toBe('3');
});
