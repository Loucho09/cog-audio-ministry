<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\Service;
use Carbon\CarbonImmutable;

/**
 * Choices for the join form (homepage sheet and /join page): branches ("church") and the active services
 * an applicant can offer to serve at. Both pages read the same lists so they stay in sync.
 *
 * Only the main branch's services are listed (the homepage never shows other branches' services).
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
     * Active services of the main branch, labelled by day and time, e.g. "Sunday · 7:30 AM · Sunday Service".
     * The homepage passes its weekly schedule lines (ServiceSchedule::build) so no extra query runs.
     *
     * @param  iterable<int, array<string, mixed>>|null  $weekly
     * @return array<int, array{id: int, branch_id: int, label: string}>
     */
    public static function services(?iterable $weekly = null, ?int $branchId = null): array
    {
        if ($weekly !== null) {
            // No main branch yet: there are no services to offer (never a branch id of 0).
            if ($branchId === null) {
                return [];
            }

            return collect($weekly)->flatMap(function (array $line) use ($branchId) {
                return collect($line['times'] ?? [])->map(fn (string $time, int $i) => isset($line['service_ids'][$i]) ? [
                    'id' => $line['service_ids'][$i],
                    'branch_id' => $branchId,
                    'label' => $line['day'].' · '.$time.' · '.$line['name'],
                    'sort' => array_search($line['day'], self::WEEKDAYS, true) * 10000 + (int) CarbonImmutable::parse($time)->format('Hi'),
                ] : null);
            })->filter()->sortBy('sort')->map(fn (array $s) => collect($s)->except('sort')->all())->values()->all();
        }

        return Service::query()->active()->ordered()->whereHas('branch', fn ($q) => $q->where('is_main', true))->get()
            ->sortBy(fn (Service $s) => sprintf('%d-%s', $s->day_of_week, $s->start_time))
            ->map(fn (Service $s) => [
                'id' => $s->id,
                'branch_id' => $s->branch_id,
                'label' => self::WEEKDAYS[$s->day_of_week].' · '.CarbonImmutable::parse($s->start_time)->format('g:i A').' · '.$s->name,
            ])->values()->all();
    }
}
