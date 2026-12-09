<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\DutySwap;
use App\Models\Event;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Everything the admin week board prints. Plain data, built only by App\Services\WeekBoard.
 */
final readonly class WeekView
{
    /**
     * @param  Collection<int, array{event: Event, seats: Collection<int, Seat>}>  $cards  one per event, by start time
     * @param  int  $needsSomeone  empty seats plus seats a member said no to
     * @param  int  $unsent  members with a "Please reply" duty this week who were not told yet
     * @param  Collection<int, DutySwap>  $covers  cover requests waiting for the admin's OK
     * @param  int  $totalSeats  every seat of every event this week (filled = totalSeats - needsSomeone)
     */
    public function __construct(
        public Branch $branch,
        public CarbonImmutable $monday,
        public Collection $cards,
        public int $needsSomeone,
        public int $unsent,
        public Collection $covers,
        public int $totalSeats = 0,
    ) {}

    /** Seats that have someone on them (said yes or waiting for a reply). */
    public function filledSeats(): int
    {
        return $this->totalSeats - $this->needsSomeone;
    }
}
