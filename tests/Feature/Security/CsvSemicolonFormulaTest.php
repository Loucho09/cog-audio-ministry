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

// Security audit run-8: some spreadsheet setups also split cells on ";". A formula after one must not become its own cell.

/** Cells that start like a formula when every ";" and line break starts a new cell, even inside quotes (the strictest reading). */
function formulaCellsForSemicolonReaders(string $body): array
{
    $cells = preg_split('/[;\t\r\n]/', ltrim($body, "\xEF\xBB\xBF"));

    return array_values(array_filter($cells, fn ($cell) => preg_match('/^[\s\p{Z}\x{200B}"]*[=+\-@]/u', $cell)));
}

dataset('names with a formula after a separator', [
    'semicolon' => 'A;=1+1;X',
    'semicolon after a comma' => 'A,B;=1+1;X',
    'plus' => 'A;+1+1',
    'minus' => 'A;-1+1',
    'at sign' => 'A;@SUM(1)',
    'quote after the semicolon' => 'A;"=1+1";X',
    'two semicolons' => 'A;;=1+1',
    'no-break space after the semicolon' => "A;\u{00A0}=1+1",
    'zero width space after the semicolon' => "A;\u{200B}=1+1",
    'line break' => "A\n=1+1",
]);

it('keeps the formula guarded in the duty report csv', function (string $name) {
    $branch = Branch::factory()->create();
    $evil = User::factory()->member($branch)->create(['name' => $name]);
    reportDuty($branch, DutyStatus::Accepted, $evil);
    $admin = User::factory()->branchAdmin($branch)->create();

    ob_start();
    app(DutyReport::class)->csv($admin, ReportFilter::fromPreset('this_month'), 'members')->sendContent();
    $body = ob_get_clean();

    expect($body)->toMatch("/'[=+\-@]/")
        ->and(formulaCellsForSemicolonReaders($body))->toBe([]);
})->with('names with a formula after a separator');

it('keeps the formula guarded in the roster export csv', function (string $name) {
    $branch = Branch::factory()->create();
    $admin = User::factory()->branchAdmin($branch)->create();
    $evil = User::factory()->member($branch)->create(['name' => $name]);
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

    expect($body)->toContain('MIX MAN')
        ->and(formulaCellsForSemicolonReaders($body))->toBe([]);
})->with('names with a formula after a separator');

it('leaves ordinary names as they are', function (string $name) {
    $branch = Branch::factory()->create();
    $member = User::factory()->member($branch)->create(['name' => $name]);
    reportDuty($branch, DutyStatus::Accepted, $member);
    $admin = User::factory()->branchAdmin($branch)->create();

    ob_start();
    app(DutyReport::class)->csv($admin, ReportFilter::fromPreset('this_month'), 'members')->sendContent();

    expect(ob_get_clean())->toContain($name);
})->with(['Ana Muñoz-Reyes', 'Cruz; Ben', 'Dela Cruz, Jr.', 'Lito (FOH) + Mon']);
