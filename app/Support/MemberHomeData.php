<?php

namespace App\Support;

use App\Models\EquipmentLoan;
use Illuminate\Support\Collection;

/**
 * Everything the phone member home prints, already mapped for display. Plain data, no behaviour.
 * Built only by App\Support\MemberHome.
 *
 * Shapes:
 *  - pinned / announcements: list of array{id:int, title:string, date:string, excerpt:string, body:string, truncated:bool, scope:?string, readUrl:?string}
 *  - current: ?array{kind:string, title:string, meta:?string, hint:?string, primary:array{label:string, url:string, method:string}, secondary:?array{label:string, url:string}}
 *  - week: list of array{id:int, day:string, number:string, title:string, when:string, role:string, pill:string, tone:string}
 *    (tone is one of: cover, confirmed, waiting, covered)
 */
final readonly class MemberHomeData
{
    /**
     * @param  Collection<int, array<string, mixed>>  $pinned
     * @param  array<string, mixed>|null  $current
     * @param  string  $title  the page's h1 ("Can you serve this Sunday?")
     * @param  int  $replyCount  duties that still need this member's answer (the big number)
     * @param  Collection<int, TodoItem>  $overdueGear  borrowed items that were due back
     * @param  Collection<int, TodoItem>  $updates  swap results the member has not read yet
     * @param  Collection<int, array<string, mixed>>  $week
     * @param  Collection<int, EquipmentLoan>  $borrowed
     * @param  Collection<int, array<string, mixed>>  $announcements
     */
    public function __construct(
        public Collection $pinned,
        public int $actionCount,
        public ?array $current,
        public ?string $nextTitle,
        public Collection $updates,
        public Collection $week,
        public Collection $borrowed,
        public Collection $announcements,
        public string $title,
        public int $replyCount,
        public Collection $overdueGear,
        // Short date of the NEXT item, e.g. "Dec 19" (null when the next item is not a dated duty).
        public ?string $nextDate = null,
    ) {}
}
