<?php

namespace App\Support;

/** What "Copy last week" did: how many seats it filled and why others were left for the admin. */
final readonly class CopyWeekResult
{
    public function __construct(
        public int $copied,
        public int $skippedAway = 0,
        public int $skippedOther = 0,
        public int $noMatch = 0, // this week's services that had no matching service last week
    ) {}

    public function summary(): string
    {
        if ($this->copied === 0 && $this->skippedAway === 0 && $this->skippedOther === 0 && $this->noMatch === 0) {
            return __('terms.board.copied_none');
        }

        $parts = [__('terms.board.summary_copied', ['count' => $this->copied])];

        if ($this->skippedAway > 0) {
            $parts[] = __('terms.board.summary_away', ['count' => $this->skippedAway]);
        }

        if ($this->skippedOther > 0) {
            $parts[] = __('terms.board.summary_other', ['count' => $this->skippedOther]);
        }

        if ($this->noMatch > 0) {
            $parts[] = trans_choice('terms.board.summary_no_match', $this->noMatch, ['count' => $this->noMatch]);
        }

        return implode(' · ', $parts);
    }
}
