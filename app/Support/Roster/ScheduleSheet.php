<?php

namespace App\Support\Roster;

/** The monthly schedule sheet (built by RosterExport::sheet). Read-only; toArray() feeds the Picture (PNG) canvas. */
final readonly class ScheduleSheet
{
    /** @param  list<SheetDay>  $days  in date order */
    public function __construct(
        public string $title,
        public string $fileBase,
        public int $emptySpots,
        public int $people,
        public array $days,
        public string $updated,
    ) {}

    public function services(): int
    {
        return array_sum(array_map(fn (SheetDay $d) => count($d->columns), $this->days));
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'fileBase' => $this->fileBase,
            'emptySpots' => $this->emptySpots,
            'people' => $this->people,
            'services' => $this->services(),
            'updated' => $this->updated,
            'days' => array_map(fn (SheetDay $d) => $d->toArray(), $this->days),
        ];
    }
}
