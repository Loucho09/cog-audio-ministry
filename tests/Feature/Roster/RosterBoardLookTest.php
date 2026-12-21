<?php

use App\Contracts\ScheduleRenderer;
use App\Enums\AvailabilityPart;
use App\Enums\DutyStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\MemberUnavailability;
use App\Models\Service;
use App\Models\User;
use App\Services\UnavailableScheduleRenderer;
use App\Services\WeekBoard;
use Carbon\CarbonImmutable;

// Roster export S4-S6: the restyled week board (Clean Platinum content), the picker sheet, selection for download and the
// Preview + download sheet hooks. Behaviour in the browser lives in resources/js/roster-board.js; these check the server side.

/** Alpine config is printed as JSON.parse('…') with escaped quotes and slashes: make it plain JSON text. */
function rblJs(string $html): string
{
    return preg_replace('#'.preg_quote(chr(92), '#').'+/#', '/', str_replace(chr(92).'u0022', '"', html_entity_decode($html, ENT_QUOTES)));
}

function rblEvent(Branch $branch, CarbonImmutable $start, DutyRole $role, int $qty = 1, array $attrs = []): Event
{
    $event = Event::factory()->create(array_merge(['branch_id' => $branch->id, 'name' => 'Revival Night', 'starts_at' => $start, 'ends_at' => $start->addHours(2)], $attrs));
    $event->dutySlots()->create(['duty_role_id' => $role->id, 'quantity' => $qty]);

    return $event;
}

beforeEach(function () {
    $this->branch = Branch::factory()->create(['name' => 'Alpha']);
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
    $this->role = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Mix man']);
    $this->monday = WeekBoard::mondayOf(now()->addWeeks(2)->toDateString());
    $this->url = fn (array $extra = []) => route('roster.board', ['week' => $this->monday->toDateString()] + $extra);
});

it('loads the roster look only on the board and keeps the admin shell', function () {
    rblEvent($this->branch, $this->monday->addDays(1)->setTime(19, 0), $this->role);

    $html = $this->actingAs($this->admin)->get(($this->url)())->assertOk()->getContent();

    // Vite prints the source path in dev (public/hot) and a hashed build file otherwise.
    expect($html)->toMatch('/resources\/css\/roster\.css|build\/assets\/roster-[\w-]+\.css/')->toContain('class="roster-ui"')
        ->toContain('data-admin-shell')->toContain('data-admin-bottom')
        ->and(file_get_contents(base_path('vite.config.js')))->toContain("'resources/css/roster.css'");

    expect($this->actingAs($this->admin)->get(route('dashboard'))->assertOk()->getContent())
        ->not->toMatch('/resources\/css\/roster\.css|build\/assets\/roster-[\w-]+\.css/');
});

it('shows the header, range with confirmed count, and a card with date tile, ring, preacher tag and the download toggle', function () {
    $event = rblEvent($this->branch, $this->monday->addDays(1)->setTime(19, 0), $this->role, 2, ['preacher' => 'Ptr. Santos']);
    DutyAssignment::factory()->create(['event_id' => $event->id, 'branch_id' => $this->branch->id, 'duty_role_id' => $this->role->id,
        'user_id' => User::factory()->member($this->branch)->create(['name' => 'Kyle Kendall'])->id, 'status' => DutyStatus::Accepted]);

    $html = $this->actingAs($this->admin)->get(($this->url)())->assertOk()
        ->assertSee('Roster · Alpha')
        ->assertSeeText('Week of '.$this->monday->format('M j'))
        ->assertSeeText($this->monday->format('M j').' – '.$this->monday->addDays(6)->format('M j, Y').' · 1 service · 1 of 2 confirmed')
        ->getContent();

    $card = str($html)->after('data-board-event="'.$event->id.'"')->before('</li>'."\n".'                                    ')->toString();
    expect($html)->toMatch('#data-board-event="'.$event->id.'".*?<span class="rx-dtile" aria-hidden="true"><small>Tue</small>#s')
        ->toMatch('#data-fill-ring>.*?1<small>/2</small>#s')
        ->toContain('aria-label="1 of 2 filled"')
        ->toMatch('#<span data-preacher class="rx-tag">.*?Ptr\. Santos</span>#s')
        ->toMatch('#<span class="rx-av" aria-hidden="true">KK</span>\s*<span class="rx-who"><b>Kyle Kendall</b><small>Mix man</small>#')
        ->toContain('data-select-event="'.$event->id.'"')
        ->toContain('$store.rosterSel.toggle('.$event->id.', ')
        ->toContain('Select for download');
});

it('passes this branch and week to the selection store and draws the selection bar and Select week', function () {
    $a = rblEvent($this->branch, $this->monday->addDays(1)->setTime(19, 0), $this->role);
    $b = rblEvent($this->branch, $this->monday->addDays(5)->setTime(17, 30), $this->role);

    $html = $this->actingAs($this->admin)->get(($this->url)())->assertOk()->getContent();

    $tz = config('app.timezone');
    preg_match('#x-data="rosterBoard\((.*?)\)" #s', $html, $config);
    $decoded = rblJs($config[1] ?? '');
    expect($decoded)->toContain('"branch":'.$this->branch->id)
        ->toContain('{"id":'.$a->id.',"date":"'.$a->starts_at->timezone($tz)->toDateString().'"}')
        ->toContain('{"id":'.$b->id.',"date":"'.$b->starts_at->timezone($tz)->toDateString().'"}');

    expect($html)->toContain('data-select-week')->toContain('Select week')
        ->toContain('data-selection-bar')->toContain('data-selection-clear')->toContain('data-selection-preview')
        ->toContain('aria-controls="export"');
});

it('disables Select week on an empty week and lists the regular services the generate button would add', function () {
    Service::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Revival Night', 'day_of_week' => 2, 'start_time' => '19:00', 'is_active' => true])
        ->dutySlots()->create(['duty_role_id' => $this->role->id, 'quantity' => 3]);

    $html = $this->actingAs($this->admin)->get(($this->url)())->assertOk()
        ->assertSee('No services this week yet')
        ->assertSee('Create this month&#039;s services', false)
        ->assertSee('Add one event')
        ->getContent();

    expect($html)->toMatch('#data-select-week[^>]*\sdisabled#')
        ->toMatch('#data-empty-services.*?<small>Tue</small><b>'.$this->monday->addDays(1)->format('j').'</b>.*?<b>Revival Night</b><small>7:00 PM · 3 spots</small>#s');
});

it('opens the picker with spots counter, filters with counts, people cards and the away person struck', function () {
    $event = rblEvent($this->branch, $this->monday->addDays(1)->setTime(19, 0), $this->role, 2);
    $other = rblEvent($this->branch, $this->monday->addDays(1)->setTime(8, 30), $this->role, 1, ['name' => 'Morning']);
    $kyle = User::factory()->member($this->branch)->create(['name' => 'Kyle']);
    $ross = User::factory()->member($this->branch)->create(['name' => 'Ross']);
    $away = User::factory()->member($this->branch)->create(['name' => 'Abe']);
    DutyAssignment::factory()->create(['event_id' => $other->id, 'branch_id' => $this->branch->id, 'duty_role_id' => $this->role->id, 'user_id' => $ross->id, 'status' => DutyStatus::Accepted]);
    MemberUnavailability::create(['user_id' => $away->id, 'branch_id' => $this->branch->id, 'date' => $event->starts_at->toDateString(), 'part' => AvailabilityPart::WholeDay]);

    $html = $this->actingAs($this->admin)->get(($this->url)(['pick' => $event->id.'-'.$this->role->id]))->assertOk()->getContent();

    $sheet = str($html)->after('data-picker')->toString();
    expect($sheet)->toContain('Who does Mix man?')
        ->toContain('of 2 spots picked')->toContain('rosterPicker(')
        ->toContain('Serving another service that day is OK.')
        ->toMatch('#data-filter-option="all"[^>]*>\s*Everyone<span>3</span>#')
        ->toMatch('#data-filter-option="free"[^>]*>\s*Free that day<span>1</span>#')
        ->toMatch('#data-filter-option="serving"[^>]*>\s*Serving that day<span>1</span>#')
        ->toContain('name="user_ids[]" value="'.$kyle->id.'"')
        ->toContain('aria-label="Kyle, Free this week"')
        ->toContain('aria-label="Ross, Also serving 8:30 AM · Mix man"')
        ->toMatch('#value="'.$away->id.'" aria-label="Abe, Away that day"\s+disabled#')
        ->toContain('data-state-badge="away"')
        ->toContain('action="'.route('roster.guest').'"')
        ->toContain('data-add-selected');

    // Least busy first, away last.
    expect(strpos($sheet, 'aria-label="Kyle,'))->toBeLessThan(strpos($sheet, 'aria-label="Ross,'))
        ->and(strpos($sheet, 'aria-label="Ross,'))->toBeLessThan(strpos($sheet, 'aria-label="Abe,'));
});

it('wires the preview sheet to the export routes', function () {
    rblEvent($this->branch, $this->monday->addDays(1)->setTime(19, 0), $this->role);

    $html = $this->actingAs($this->admin)->get(($this->url)())->assertOk()->getContent();

    $sheet = rblJs(str($html)->after('data-export')->toString());
    expect($sheet)->toContain('rosterExport(')
        ->toContain('"previewUrl":"'.route('roster.export.preview').'"')
        ->toContain('"downloadUrl":"'.route('roster.export.download').'"')
        ->toContain('Yellow sheet')->toContain('Ministry blue')
        ->toContain('value="pdf"')->toContain('value="png"')->toContain('value="csv"')
        ->toContain('data-export-download');
});

it('tells the board which picked services were deleted, so it can drop them', function () {
    $event = rblEvent($this->branch, $this->monday->addDays(1)->setTime(19, 0), $this->role);

    $this->actingAs($this->admin)
        ->getJson(route('roster.export.preview', ['ids' => [$event->id, 999999]]))
        ->assertNotFound()
        ->assertJson(['missing' => [999999]]);
});

it('answers a PDF download that cannot be made with a JSON message for the sheet', function () {
    app()->instance(ScheduleRenderer::class, new UnavailableScheduleRenderer);
    $event = rblEvent($this->branch, $this->monday->addDays(1)->setTime(19, 0), $this->role);

    $this->actingAs($this->admin)
        ->getJson(route('roster.export.download', ['ids' => [$event->id], 'format' => 'pdf']))
        ->assertStatus(422)
        ->assertJson(['message' => 'PDF download is not set up yet.']);
});

it('keeps members off the board and the export', function () {
    $event = rblEvent($this->branch, $this->monday->addDays(1)->setTime(19, 0), $this->role);
    $member = User::factory()->member($this->branch)->create();

    $this->actingAs($member)->get(($this->url)())->assertForbidden();
    $this->actingAs($member)->getJson(route('roster.export.preview', ['ids' => [$event->id]]))->assertForbidden();
});

test('week arrows point to the previous and next week', function () {
    $branch = Branch::factory()->create();
    $admin = User::factory()->branchAdmin($branch)->create();

    $this->actingAs($admin)->get(route('roster.board', ['week' => '2026-12-14']))
        ->assertOk()
        ->assertSee('week=2026-12-07', false)
        ->assertSee('week=2026-12-21', false);
});
