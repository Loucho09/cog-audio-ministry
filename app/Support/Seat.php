<?php

namespace App\Support;

use App\Models\DutyAssignment;
use App\Models\DutyRole;
use App\Models\Event;

/**
 * One seat (one person's place) of one duty role on one event. Plain data, built only by
 * DutyRosterService::seatsBetween(); the week board, the admin inbox and the dashboard just read it.
 *
 * state: yes (accepted), waiting (not replied, or looking for cover), declined (a member said no and the
 * seat is still short), empty (nobody ever had it).
 */
final readonly class Seat
{
    public const YES = 'yes';

    public const WAITING = 'waiting';

    public const DECLINED = 'declined';

    public const EMPTY = 'empty';

    public function __construct(
        public Event $event,
        public DutyRole $role,
        public int $index,
        public string $state,
        public ?DutyAssignment $assignment = null,
    ) {}

    /** The admin still has to find someone for this seat. */
    public function needsSomeone(): bool
    {
        return in_array($this->state, [self::DECLINED, self::EMPTY], true);
    }

    /** Name to show on the chip: member or guest, or the person who said no. Null for an empty seat. */
    public function name(): ?string
    {
        return $this->assignment?->isGuest() ? $this->assignment->guest_name : $this->assignment?->user?->name;
    }
}
