<?php

namespace App\Services;

use App\Models\EquipmentItem;
use App\Models\User;

/** Finds an equipment item from the short code printed on its label (EQ-0012). */
class EquipmentLookup
{
    /**
     * Accepts "EQ-0012", "eq-12" or "12". Returns null when the code is not
     * valid or no item is visible to this user (own branch; super-admin: all).
     */
    public function byShortCode(User $user, string $code): ?EquipmentItem
    {
        if (! preg_match('/^(?:EQ-?)?(\d{1,9})$/i', trim($code), $m)) {
            return null;
        }

        return EquipmentItem::query()->visibleTo($user)->whereKey((int) $m[1])->first();
    }
}
