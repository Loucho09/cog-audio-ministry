<?php

namespace App\Support;

use App\Models\Branch;

/** A branch's service slots (config ministry.branch_slots): Jabez whole day, Trece and Silang AM/PM, Dasma main/mid. */
final class BranchSlots
{
    /** @return list<string>|null the branch's own slots in order, or null when none are set for it */
    public static function named(Branch|string|null $branch): ?array
    {
        $slug = $branch instanceof Branch ? $branch->slug : $branch;
        $slots = $slug ? config('ministry.branch_slots.'.$slug) : null;

        return is_array($slots) && $slots !== [] ? array_values(array_map('strval', $slots)) : null;
    }

    /** @return list<string> quick picks for "Slot": the branch's own, else the general list */
    public static function presets(Branch|string|null $branch): array
    {
        return self::named($branch) ?? array_values((array) __('roster.sheet.slot_presets'));
    }
}
