<?php

namespace Tests\Support;

use App\Contracts\ScheduleRenderer;
use App\Support\Roster\ScheduleSheet;

/** Test double: returns fake PDF bytes and remembers what it was asked to draw. */
final class FakeScheduleRenderer implements ScheduleRenderer
{
    /** @var list<array{sheet: ScheduleSheet, look: string}> */
    public array $calls = [];

    public function render(ScheduleSheet $sheet, string $look): string
    {
        $this->calls[] = ['sheet' => $sheet, 'look' => $look];

        return "%PDF-1.4 fake {$sheet->fileBase} {$look}";
    }
}
