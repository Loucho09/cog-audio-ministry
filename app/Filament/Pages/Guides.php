<?php

namespace App\Filament\Pages;

use App\Support\AdminTutorials;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Guides & Tutorials: the admin learning center. Every admin page's own tutorial with its progress, the full walkthrough (start,
 * resume, restart all), search, and finished / not finished lists. A busy page lists its chapters, each opened on its own. Content and saving: App\Support\AdminTutorials.
 */
class Guides extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Help';

    protected static ?string $navigationLabel = 'Guides & Tutorials';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Guides & Tutorials';

    protected static ?string $slug = 'guides';

    protected string $view = 'filament.pages.guides';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasAdminAccess();
    }

    /** @return array<string, mixed> */
    protected function getViewData(): array
    {
        $user = auth()->user();
        $summary = AdminTutorials::summary($user);
        $current = collect($summary)->where('status', 'in_progress')->sortByDesc(fn ($item) => $item['last_seen_at']?->getTimestamp() ?? 0)->first();
        $next = AdminTutorials::firstUnfinished($user);
        $started = collect($summary)->contains(fn ($item) => $item['status'] !== 'not_started');

        return [
            'summary' => $summary,
            'overall' => AdminTutorials::overall($summary),
            'finished' => collect($summary)->where('status', 'completed')->count(),
            'current' => $current,
            'walkthroughUrl' => $next === null ? null : AdminTutorials::unitUrl($next, array_filter([
                'from' => $started ? null : 'start',
                'chain' => 'next',
            ])),
            'walkthroughStarted' => $started,
            'stepCount' => fn (string $key) => AdminTutorials::stepCount($key),
            'unitUrl' => fn (string $unit, array $query = []) => AdminTutorials::unitUrl($unit, $query),
        ];
    }
}
