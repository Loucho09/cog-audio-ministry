<?php

namespace App\Support;

/** How many members were sent an announcement and how many opened it. total 0 means it was not sent yet. */
final readonly class SeenCount
{
    public function __construct(public int $seen, public int $total) {}
}
