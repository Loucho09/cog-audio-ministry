<?php

namespace App\Support;

use App\Enums\EventKind;
use Carbon\CarbonImmutable;

/**
 * What an admin typed in "Add event". RosterEvents::create() checks every field.
 * For a regular service, null startTime / minutes / slots / name are taken from the service.
 */
final readonly class NewEvent
{
    /** @param  array<int, int>|null  $slots  [dutyRoleId => how many people] */
    public function __construct(
        public EventKind $kind,
        public CarbonImmutable $date,
        public ?int $serviceId = null,
        public ?string $name = null,
        public ?string $hostMinistry = null,
        public ?string $startTime = null,
        public ?int $minutes = null,
        public ?array $slots = null,
        public ?string $notes = null,
        public ?string $preacher = null,
        public ?string $slotLabel = null,
    ) {}
}
