<?php

namespace App\Support;

/** One line of a duty report table. `people` is only used by the duty type table. */
final class ReportRow
{
    public function __construct(
        public readonly string $label,
        public readonly int $total,
        public readonly int $accepted,
        public readonly int $declined,
        public readonly int $noReply,
        public readonly int $covered,
        public readonly int $people = 0,
    ) {}

    /** Share of duties that got any reply, 0-100. */
    public function replyRate(): int
    {
        return $this->total === 0 ? 0 : (int) round(($this->total - $this->noReply) / $this->total * 100);
    }
}
