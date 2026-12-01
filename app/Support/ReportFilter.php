<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use InvalidArgumentException;

/** Period and optional branch for a duty report. Days are inclusive. */
final class ReportFilter
{
    public const MAX_DAYS = 366;

    public const PRESETS = ['this_month', 'last_month', 'last_3_months'];

    public readonly CarbonImmutable $from;

    public readonly CarbonImmutable $to;

    public function __construct(CarbonImmutable $from, CarbonImmutable $to, public readonly ?int $branchId = null)
    {
        $this->from = $from->startOfDay();
        $this->to = $to->endOfDay();

        if ($this->to->lt($this->from)) {
            throw new InvalidArgumentException('The end date must not be before the start date.');
        }

        if ($this->from->diffInDays($this->to->startOfDay()) > self::MAX_DAYS) {
            throw new InvalidArgumentException('The report period can be at most '.self::MAX_DAYS.' days.');
        }
    }

    public static function fromPreset(string $preset, ?int $branchId = null): self
    {
        $now = CarbonImmutable::now();

        return match ($preset) {
            'this_month' => new self($now->startOfMonth(), $now->endOfMonth(), $branchId),
            'last_month' => new self($now->subMonthNoOverflow()->startOfMonth(), $now->subMonthNoOverflow()->endOfMonth(), $branchId),
            'last_3_months' => new self($now->subMonthsNoOverflow(3)->startOfDay(), $now, $branchId),
            default => throw new InvalidArgumentException("Unknown report period: {$preset}"),
        };
    }
}
