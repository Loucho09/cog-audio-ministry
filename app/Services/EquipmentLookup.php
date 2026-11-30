<?php

namespace App\Services;

use App\Models\EquipmentItem;
use App\Models\User;

/** Finds an equipment item from the short code printed on its label (EQ-0012). */
class EquipmentLookup
{
    /** Label short code: optional "EQ" / "EQ-" prefix, then the item id. Shared with ScanCodeRequest. */
    public const CODE_PATTERN = '/^(?:EQ-?)?(\d{1,9})$/i';

    /**
     * Accepts "EQ-0012", "eq-12" or "12". Returns null when the code is not
     * valid or no item is visible to this user (own branch; super-admin: all).
     */
    public function byShortCode(User $user, string $code): ?EquipmentItem
    {
        if (! preg_match(self::CODE_PATTERN, trim($code), $m)) {
            return null;
        }

        return EquipmentItem::query()->visibleTo($user)->whereKey((int) $m[1])->first();
    }
}
