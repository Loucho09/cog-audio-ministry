<?php

namespace App\Support;

use App\Models\TeamMember;
use Illuminate\Support\Collection;

/** Who is in the homepage Team section. One query per request, shared by the page, menu and footer. */
final class HomepageTeam
{
    /** @return Collection<int, TeamMember> featured and published, full-time first */
    public function members(): Collection
    {
        // Kept on the current request (like LiveNotices::page), so the next request always reads fresh data.
        $attributes = request()->attributes;

        if (! $attributes->has(self::class)) {
            $attributes->set(self::class, TeamMember::query()->published()->featured()->get());
        }

        return $attributes->get(self::class);
    }

    /** The section and its links show only when there is someone to show. */
    public function isVisible(): bool
    {
        return $this->members()->isNotEmpty();
    }
}
