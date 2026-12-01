<?php

namespace App\Enums;

/** Why a member cannot borrow a piece of gear right now (words live in lang/en/terms.php, terms.unavailable.*). */
enum UnavailableReason: string
{
    case BorrowedByOther = 'borrowed_by_other';
    case BeingFixed = 'being_fixed';
    case NotInUse = 'not_in_use';
    case OtherBranch = 'other_branch';

    /** Tone for <x-status-pill>. Brand-only: no green or amber. */
    public function tone(): string
    {
        return match ($this) {
            self::BorrowedByOther => 'waiting',
            self::BeingFixed, self::NotInUse, self::OtherBranch => 'needs-you',
        };
    }
}
