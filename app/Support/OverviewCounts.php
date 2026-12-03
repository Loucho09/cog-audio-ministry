<?php

namespace App\Support;

/** The five numbers in the admin dashboard boxes. Plain data; built only by App\Services\AdminOverview. */
final readonly class OverviewCounts
{
    public function __construct(
        public int $applications,
        public int $emptySpots,
        public int $covers,
        public int $gearOut,
        public int $gearOverdue,
    ) {}
}
