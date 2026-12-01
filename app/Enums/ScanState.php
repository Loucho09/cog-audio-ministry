<?php

namespace App\Enums;

/** What a user can do after scanning an equipment QR code. */
enum ScanState: string
{
    case CanBorrow = 'can_borrow';
    case CanReturn = 'can_return';
    case BorrowedByOther = 'borrowed_by_other';
    case Unavailable = 'unavailable';
    case OtherBranch = 'other_branch';
}
