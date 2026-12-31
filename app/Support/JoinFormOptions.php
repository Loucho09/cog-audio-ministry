<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\Service;
use Carbon\CarbonImmutable;

/**
 * Choices for the join form (homepage sheet and /join page): branches ("church") and the active services
 * an applicant can offer to serve at. Both pages read the same lists so they stay in sync.
 *
 * Every church's active services are listed; the form filters them by the chosen church.
 */
class JoinFormOptions
{
    private const WEEKDAYS = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

    /**
     * Labels come from config('ministry.join_branch_labels') by branch slug (Marilag is COG Dasma's subdivision, not a
     * branch, so the main branch reads "Dasma · Marilag"); other branches use their name.
     *
     * @param  iterable<int, Branch>|null  $branches  Already-loaded branches (the homepage has them); null queries.
     * @return array<int, array{id: int, label: string}>
     */
    public static function branches(?iterable $branches = null): array
    {
        $branches ??= Branch::query()->orderByDesc('is_main')->orderBy('name')->get(['id', 'name', 'slug', 'is_main']);

        return collect($branches)->map(fn (Branch $branch) => [
            'id' => $branch->id,
            'label' => config('ministry.join_branch_labels.'.$branch->slug) ?? $branch->name,
        ])->values()->all();
    }

    /**
     * Active services of every church, labelled by day and time, e.g. "Sunday · 7:30 AM · Sunday Service".
     * The form shows only the chosen church's services (by branch_id).
     *
     * @return array<int, array{id: int, branch_id: int, label: string}>
     */
    public static function services(): array
    {
        return Service::query()->active()->ordered()->has('branch')->get()
            ->sortBy(fn (Service $s) => sprintf('%d-%s', $s->day_of_week, $s->start_time))
            ->map(fn (Service $s) => [
                'id' => $s->id,
                'branch_id' => $s->branch_id,
                'label' => self::WEEKDAYS[$s->day_of_week].' · '.CarbonImmutable::parse($s->start_time)->format('g:i A').' · '.$s->name,
            ])->values()->all();
    }
}
