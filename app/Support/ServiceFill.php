<?php

namespace App\Support;

use App\Models\Event;

/** One service of this week with how full its roster is. Plain data; built only by App\Services\AdminOverview. */
final readonly class ServiceFill
{
    public function __construct(
        public Event $event,
        public int $filled,
        public int $empty,
        public int $cover,
        public int $total,
        public string $url,
    ) {}
}
