<?php

use App\Enums\DutyStatus;
use App\Models\Branch;
use App\Models\User;
use App\Services\DutyReport;
use App\Support\ReportFilter;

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
