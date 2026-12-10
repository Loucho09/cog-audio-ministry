<?php

namespace App\Support\Roster;

/** One service column of a day block: MAIN SLOT / MID SLOT or its start time, plus the preacher (if any). */
final readonly class SheetColumn
{
    public function __construct(
        public int $eventId,
        public string $header,
        public ?string $preacher,
    ) {}

    /** @return array{eventId:int, header:string, preacher:?string} */
    public function toArray(): array
    {
        return ['eventId' => $this->eventId, 'header' => $this->header, 'preacher' => $this->preacher];
    }
}
