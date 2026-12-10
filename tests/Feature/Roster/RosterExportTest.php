<?php

use App\Contracts\ScheduleRenderer;
use App\Enums\DutyStatus;
use App\Enums\EventKind;
use App\Exceptions\RosterRuleViolation;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\Service;
use App\Models\User;
use App\Services\RosterExport;
use App\Services\UnavailableScheduleRenderer;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Tests\Support\FakeScheduleRenderer;

// Roster export S3: RosterExport::sheet/csv/pdf and the preview/download routes.

function rxEvent(Branch $branch, string $start, array $attrs = []): Event
{
    $at = CarbonImmutable::parse($start, config('app.timezone'));

    return Event::factory()->create(array_merge(['branch_id' => $branch->id, 'name' => 'Sunday Service', 'starts_at' => $at, 'ends_at' => $at->addHours(2)], $attrs));
}

function rxSlot(Event $event, DutyRole $role, int $qty = 1): void
{
    $event->dutySlots()->create(['duty_role_id' => $role->id, 'quantity' => $qty]);
}

function rxDuty(Event $event, DutyRole $role, ?User $user, ?string $guest = null, DutyStatus $status = DutyStatus::Accepted): DutyAssignment
{
    return DutyAssignment::factory()->create([
        'event_id' => $event->id, 'branch_id' => $event->branch_id, 'duty_role_id' => $role->id,
        'user_id' => $user?->id, 'guest_name' => $guest, 'status' => $status,
    ]);
}

function rxExport(): RosterExport
{
    return app(RosterExport::class);
}

beforeEach(function () {
    $this->branch = Branch::factory()->create(['name' => 'Alpha']);
    $this->other = Branch::factory()->create(['name' => 'Beta']);
    $this->admin = User::factory()->branchAdmin($this->branch)->create();
    $this->mix = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Mix man', 'sort_order' => 1]);
    $this->wing = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Wing man', 'sort_order' => 2]);
    $this->ross = User::factory()->member($this->branch)->create(['name' => 'Ross Geller']);
    $this->fred = User::factory()->member($this->branch)->create(['name' => 'Fred Cruz']);

    // Sunday Dec 20, 2026: two weekly-service slots. Thursday Dec 24: one special event with a preacher.
    $service = Service::factory()->create(['branch_id' => $this->branch->id]);
    $this->main = rxEvent($this->branch, '2026-12-20 08:30', ['service_id' => $service->id]);
    $this->mid = rxEvent($this->branch, '2026-12-20 10:30', ['service_id' => $service->id]);
    $this->cantata = rxEvent($this->branch, '2026-12-24 18:00', ['name' => 'Christmas Cantata', 'kind' => EventKind::Special, 'preacher' => 'Ptr. Santos']);

    foreach ([$this->main, $this->mid, $this->cantata] as $e) {
        rxSlot($e, $this->wing, 2);
        rxSlot($e, $this->mix, 1);
    }

    rxDuty($this->main, $this->mix, $this->ross);
    rxDuty($this->main, $this->wing, $this->fred, status: DutyStatus::Assigned);
    rxDuty($this->main, $this->wing, null, 'kyle de leon');
    rxDuty($this->mid, $this->mix, $this->ross);
    rxDuty($this->mid, $this->wing, $this->fred, status: DutyStatus::Declined);
    rxDuty($this->cantata, $this->mix, $this->fred);

    $this->ids = [$this->cantata->id, $this->main->id, $this->mid->id];
});

test('sheet groups by date with slot headers, board role order, joined names and gaps', function () {
    $sheet = rxExport()->sheet($this->admin, $this->ids);

    expect($sheet->title)->toBe('SCHEDULE FOR THE MONTH OF DECEMBER 2026')
        ->and($sheet->fileBase)->toBe('cog-audio-schedule-2026-12')
        ->and($sheet->days)->toHaveCount(2);

    [$sunday, $thursday] = $sheet->days;

    expect($sunday->date)->toBe('2026-12-20')
        ->and($sunday->label)->toBe('December 20, 2026')
        ->and(array_map(fn ($c) => $c->header, $sunday->columns))->toBe(['MAIN SLOT', 'MID SLOT'])
        ->and(array_map(fn ($c) => $c->eventId, $sunday->columns))->toBe([$this->main->id, $this->mid->id])
        ->and($sunday->hasPreacher())->toBeFalse()
        ->and(array_map(fn ($r) => $r->role, $sunday->rows))->toBe(['MIX MAN', 'WING MAN'])
        ->and($sunday->rows[0]->cells)->toBe(['ROSS', 'ROSS'])
        ->and($sunday->rows[1]->cells)->toBe(['KYLE DE LEON / FRED', ''])
        ->and($sunday->rows[1]->gaps)->toBe([0, 2]);

    expect($thursday->label)->toBe('December 24, 2026 · CHRISTMAS CANTATA')
        ->and($thursday->columns[0]->header)->toBe('6:00 PM')
        ->and($thursday->columns[0]->preacher)->toBe('PTR. SANTOS')
        ->and($thursday->hasPreacher())->toBeTrue()
        ->and($thursday->rows[0]->cells)->toBe(['FRED']);

    // Open spots: main 0, mid wing 2, cantata wing 2.
    expect($sheet->emptySpots)->toBe(4)
        ->and($sheet->people)->toBe(3)
        ->and($sheet->toArray())->toHaveKeys(['title', 'fileBase', 'emptySpots', 'people', 'services', 'updated', 'days']);
});

test('a Sunday with two events that are not weekly services shows start times', function () {
    $a = rxEvent($this->branch, '2026-12-27 08:30');
    $b = rxEvent($this->branch, '2026-12-27 10:30');

    $day = rxExport()->sheet($this->admin, [$a->id, $b->id])->days[0];

    expect(array_map(fn ($c) => $c->header, $day->columns))->toBe(['8:30 AM', '10:30 AM'])
        ->and($day->rows)->toBe([]);
});

test('title and file name show a range when months differ', function () {
    $jan = rxEvent($this->branch, '2027-01-03 08:30');

    $sheet = rxExport()->sheet($this->admin, [$this->main->id, $jan->id]);

    expect($sheet->title)->toBe('SCHEDULE FOR DECEMBER 2026 – JANUARY 2027')
        ->and($sheet->fileBase)->toBe('cog-audio-schedule-2026-12-to-2027-01')
        ->and(array_column(array_map(fn ($d) => $d->toArray(), $sheet->days), 'date'))->toBe(['2026-12-20', '2027-01-03']);
});

test('empty, malformed or more than 60 ids are refused', function (array $ids) {
    expect(fn () => rxExport()->sheet($this->admin, $ids))->toThrow(RosterRuleViolation::class);
})->with([
    'empty' => [[]],
    'not a number' => [['abc']],
    'too many' => [range(1, 61)],
]);

test('branch-admin cannot export another branch event, never a partial sheet', function () {
    $foreign = rxEvent($this->other, '2026-12-20 08:30');

    expect(fn () => rxExport()->sheet($this->admin, [$this->main->id, $foreign->id]))->toThrow(ModelNotFoundException::class);

    $this->actingAs($this->admin)
        ->get(route('roster.export.download', ['ids' => [$this->main->id, $foreign->id], 'format' => 'csv']))
        ->assertNotFound();
});

test('a foreign-branch id looks exactly like an unknown id (no existence leak)', function () {
    $foreign = rxEvent($this->other, '2026-12-20 08:30');

    $this->actingAs($this->admin)
        ->getJson(route('roster.export.preview', ['ids' => [$foreign->id]]))
        ->assertNotFound()
        ->assertExactJson(['message' => __('roster.export.gone'), 'missing' => [$foreign->id]]);

    $this->actingAs($this->admin)
        ->getJson(route('roster.export.preview', ['ids' => [$this->main->id, $foreign->id]]))
        ->assertNotFound()
        ->assertJsonMissingPath('sheet')
        ->assertJsonPath('missing', [$foreign->id]);
});

test('an unknown id is a 404', function () {
    expect(fn () => rxExport()->sheet($this->admin, [$this->main->id, 999999]))->toThrow(ModelNotFoundException::class);

    $this->actingAs($this->admin)
        ->getJson(route('roster.export.preview', ['ids' => [$this->main->id, 999999]]))
        ->assertNotFound();
});

test('super-admin can export events from any branch', function () {
    $foreign = rxEvent($this->other, '2026-12-21 18:00');

    $this->actingAs(User::factory()->superAdmin()->create())
        ->getJson(route('roster.export.preview', ['ids' => [$this->main->id, $foreign->id]]))
        ->assertOk()
        ->assertJsonPath('sheet.services', 2);
});

test('members and guests cannot export', function () {
    $this->actingAs($this->ross)
        ->get(route('roster.export.download', ['ids' => [$this->main->id], 'format' => 'csv']))
        ->assertForbidden();

    auth()->logout();

    $this->get(route('roster.export.download', ['ids' => [$this->main->id], 'format' => 'csv']))
        ->assertRedirect(route('login'));
});

test('the route refuses empty and more than 60 ids', function () {
    $this->actingAs($this->admin)
        ->getJson(route('roster.export.preview', ['ids' => []]))
        ->assertUnprocessable();

    $this->actingAs($this->admin)
        ->getJson(route('roster.export.preview', ['ids' => range(1, 61)]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('ids');
});

test('csv download has the sheet layout, a BOM, the file name and the injection guard', function () {
    $this->main->update(['preacher' => '=HYPERLINK("x")']);

    $response = $this->actingAs($this->admin)
        ->get(route('roster.export.download', ['ids' => $this->ids, 'format' => 'csv']))
        ->assertOk()
        ->assertDownload('cog-audio-schedule-2026-12.csv');

    $body = $response->streamedContent();
    $lines = preg_split('/\r?\n/', substr($body, 3));

    expect(substr($body, 0, 3))->toBe("\xEF\xBB\xBF")
        ->and($lines[0])->toBe('"SCHEDULE FOR THE MONTH OF DECEMBER 2026"')
        ->and($lines[1])->toBe('')
        ->and($lines[2])->toBe('"December 20, 2026"')
        ->and($lines[3])->toBe(',"MAIN SLOT","MID SLOT"')
        ->and($lines[4])->toBe('PREACHER,"\'=HYPERLINK(""X"")",')
        ->and($lines[5])->toBe('"MIX MAN",ROSS,ROSS')
        ->and($lines[6])->toBe('"WING MAN","KYLE DE LEON / FRED",')
        ->and($body)->toContain('"December 24, 2026 · CHRISTMAS CANTATA"');
});

test('pdf download uses the renderer with the chosen look', function () {
    $fake = new FakeScheduleRenderer;
    app()->instance(ScheduleRenderer::class, $fake);

    $response = $this->actingAs($this->admin)
        ->get(route('roster.export.download', ['ids' => $this->ids, 'format' => 'pdf', 'look' => 'ministry']))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertDownload('cog-audio-schedule-2026-12.pdf');

    expect($response->getContent())->toStartWith('%PDF')
        ->and($fake->calls)->toHaveCount(1)
        ->and($fake->calls[0]['look'])->toBe('ministry');
});

test('pdf without the package says it is not set up yet', function () {
    app()->instance(ScheduleRenderer::class, new UnavailableScheduleRenderer);

    $this->actingAs($this->admin)
        ->from(route('roster.board'))
        ->get(route('roster.export.download', ['ids' => $this->ids, 'format' => 'pdf']))
        ->assertRedirect(route('roster.board'))
        ->assertSessionHas('error', 'PDF download is not set up yet.');
});

test('the module refuses an unknown look', function () {
    app()->instance(ScheduleRenderer::class, new FakeScheduleRenderer);
    $sheet = rxExport()->sheet($this->admin, $this->ids);

    expect(fn () => rxExport()->pdf($sheet, 'neon'))->toThrow(RosterRuleViolation::class);
});

test('look and format are whitelisted on the routes', function () {
    $this->actingAs($this->admin)
        ->getJson(route('roster.export.preview', ['ids' => $this->ids, 'look' => 'neon']))
        ->assertJsonValidationErrors('look');

    $this->actingAs($this->admin)
        ->getJson(route('roster.export.download', ['ids' => $this->ids, 'format' => 'xlsx']))
        ->assertJsonValidationErrors('format');
});

test('preview returns the sheet JSON and the table html', function () {
    $this->actingAs($this->admin)
        ->getJson(route('roster.export.preview', ['ids' => $this->ids, 'look' => 'ministry']))
        ->assertOk()
        ->assertJsonPath('sheet.title', 'SCHEDULE FOR THE MONTH OF DECEMBER 2026')
        ->assertJsonPath('sheet.days.0.columns.0.header', 'MAIN SLOT')
        ->assertJsonPath('sheet.days.1.rows.0.cells.0', 'FRED')
        ->assertJsonPath('sheet.emptySpots', 4)
        ->assertJsonPath('sheet.people', 3)
        ->assertJson(fn ($json) => $json->where('html', fn ($html) => str_contains($html, 'roster-sheet')
            && str_contains($html, '#0F172A') && str_contains($html, 'PTR. SANTOS'))->etc());
});

test('the PDF page renders the shared table', function () {
    $sheet = rxExport()->sheet($this->admin, $this->ids);

    $html = view('roster.export.sheet', ['sheet' => $sheet, 'look' => 'classic'])->render();

    expect($html)->toContain('#FFF200')->toContain('SCHEDULE FOR THE MONTH OF DECEMBER 2026')
        ->toContain('COG Audio Ministry · Dasmariñas')->toContain('page-break-inside:avoid');
});

test('titles before a member name are skipped on the sheet', function () {
    $runner = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Runner', 'sort_order' => 3]);
    rxSlot($this->cantata, $runner, 2);
    rxDuty($this->cantata, $runner, User::factory()->member($this->branch)->create(['name' => 'Bro. Jun Santos']));
    rxDuty($this->cantata, $runner, User::factory()->member($this->branch)->create(['name' => 'Sis Ana Reyes']));

    $sheet = rxExport()->sheet($this->admin, [$this->cantata->id])->toArray();

    expect(json_encode($sheet, JSON_UNESCAPED_SLASHES))->toContain('JUN / ANA')->not->toContain('BRO.');
});

test('a name that is only a title, or a first name that looks like a title, is kept', function () {
    $runner = DutyRole::factory()->create(['branch_id' => $this->branch->id, 'name' => 'Runner', 'sort_order' => 3]);
    rxSlot($this->cantata, $runner, 2);
    rxDuty($this->cantata, $runner, User::factory()->member($this->branch)->create(['name' => 'Rev']));
    rxDuty($this->cantata, $runner, User::factory()->member($this->branch)->create(['name' => 'Bro. Dr Mark Lim']));

    $sheet = rxExport()->sheet($this->admin, [$this->cantata->id])->toArray();

    expect(json_encode($sheet, JSON_UNESCAPED_SLASHES))->toContain('REV / MARK');
});
