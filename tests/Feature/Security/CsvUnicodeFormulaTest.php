<?php

use App\Enums\DutyStatus;
use App\Models\Branch;
use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;
use App\Models\User;
use App\Services\DutyReport;
use App\Support\ReportFilter;
use Carbon\CarbonImmutable;

// Security hardening batch 2: a formula hidden behind a leading Unicode space is still escaped in the CSV.
it('escapes a formula cell behind a leading Unicode space', function (string $space) {
    $branch = Branch::factory()->create();
    $evil = User::factory()->member($branch)->create(['name' => $space.'=HYPERLINK("x")']);
    reportDuty($branch, DutyStatus::Accepted, $evil);
    $admin = User::factory()->branchAdmin($branch)->create();

    $response = app(DutyReport::class)->csv($admin, ReportFilter::fromPreset('this_month'), 'members');
    ob_start();
    $response->sendContent();
    $body = ob_get_clean();

    expect($body)->toContain("'".$space.'=HYPERLINK');
})->with([
    'no-break space' => "\u{00A0}",
    'em space' => "\u{2003}",
    'zero width space' => "\u{200B}",
    'byte order mark' => "\u{FEFF}",
    'ideographic space' => "\u{3000}",
]);

// Security audit run-7: a backslash before a quote must not let a cell end early and expose an unguarded formula.
function csvCellsAsSpreadsheetsReadThem(string $body): array
{
    $cells = [];
    foreach (preg_split('/\r?\n/', ltrim($body, "\xEF\xBB\xBF")) as $line) {
        foreach (str_getcsv($line, ',', '"', '') as $cell) { // RFC-4180: no backslash escape, like Excel and LibreOffice
            $cells[] = (string) $cell;
        }
    }

    return $cells;
}

const BACKSLASH_QUOTE_PAYLOAD = 'A\\",=1+1,X';

it('keeps a backslash-quote name inside one cell in the duty report csv', function () {
    $branch = Branch::factory()->create();
    $evil = User::factory()->member($branch)->create(['name' => BACKSLASH_QUOTE_PAYLOAD]);
    reportDuty($branch, DutyStatus::Accepted, $evil);
    $admin = User::factory()->branchAdmin($branch)->create();

    $response = app(DutyReport::class)->csv($admin, ReportFilter::fromPreset('this_month'), 'members');
    ob_start();
    $response->sendContent();
    $cells = csvCellsAsSpreadsheetsReadThem(ob_get_clean());

    expect($cells)->toContain(BACKSLASH_QUOTE_PAYLOAD)
        ->and(array_filter($cells, fn ($c) => preg_match('/^\s*[=+\-@]/', $c)))->toBe([]);
});

it('keeps a backslash-quote name inside one cell in the roster export csv', function () {
    $branch = Branch::factory()->create();
    $admin = User::factory()->branchAdmin($branch)->create();
    $evil = User::factory()->member($branch)->create(['name' => BACKSLASH_QUOTE_PAYLOAD]);
    $role = DutyRole::factory()->create(['branch_id' => $branch->id, 'name' => 'Mix man']);
    $at = CarbonImmutable::now(config('app.timezone'))->addDays(3)->setTime(9, 0);
    $event = Event::factory()->create(['branch_id' => $branch->id, 'starts_at' => $at, 'ends_at' => $at->addHours(2)]);
    $event->dutySlots()->create(['duty_role_id' => $role->id, 'quantity' => 1]);
    DutyAssignment::factory()->create([
        'event_id' => $event->id, 'branch_id' => $branch->id, 'duty_role_id' => $role->id,
        'user_id' => $evil->id, 'status' => DutyStatus::Accepted,
    ]);

    $body = $this->actingAs($admin)
        ->get(route('roster.export.download', ['ids' => [$event->id], 'format' => 'csv']))
        ->assertOk()
        ->streamedContent();
    $cells = csvCellsAsSpreadsheetsReadThem($body);

    expect($cells)->toContain(BACKSLASH_QUOTE_PAYLOAD)
        ->and(array_filter($cells, fn ($c) => preg_match('/^\s*[=+\-@]/', $c)))->toBe([]);
});
