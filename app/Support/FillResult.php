<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * What App\Services\RegularVolunteers did: spots filled, people told, and who was skipped and why.
 * Reasons: away | full | declined | no_spot | not_member | problem (words in lang roster.regulars.skipped).
 */
final readonly class FillResult
{
    /** Spots filled. */
    public int $filled;

    /**
     * @param  list<int>  $assignmentIds  the duties it made
     * @param  int  $told  people who were messaged
     * @param  list<array{user_id: int, name: string, role: string, starts_at: CarbonInterface, reason: string}>  $skipped
     */
    public function __construct(public array $assignmentIds = [], public int $told = 0, public array $skipped = [])
    {
        $this->filled = count($assignmentIds);
    }

    /**
     * The result in plain words, one sentence per line. Nothing filled and nobody skipped = no lines.
     * Plain text: escape it before printing as HTML (names are typed by people).
     *
     * @return list<string>
     */
    public function lines(): array
    {
        if ($this->filled === 0 && $this->skipped === []) {
            return [];
        }

        $lines = [trans_choice('roster.regulars.filled', $this->filled, ['count' => $this->filled])];

        if ($this->filled > 0) {
            $lines[] = $this->told > 0
                ? trans_choice('roster.regulars.told', $this->told, ['count' => $this->told])
                : __('roster.regulars.not_told');
        }

        // One line per person, duty and reason, with the dates.
        $groups = collect($this->skipped)->groupBy(fn (array $skip) => $skip['user_id'].'|'.$skip['role'].'|'.$skip['reason']);

        return [...$lines, ...$groups->map(fn (Collection $group) => __('roster.regulars.skipped.'.$group[0]['reason'], [
            'name' => $group[0]['name'],
            'role' => $group[0]['role'],
            'dates' => $group->map(fn (array $skip) => $skip['starts_at']->copy()->timezone(config('app.timezone'))->format('M j'))->unique()->join(', '),
        ]))->values()->all()];
    }
}
