<?php

namespace App\Support;

use App\Filament\Pages\AppVersions;
use App\Filament\Pages\FacebookLinks;
use App\Filament\Pages\Overview;
use App\Filament\Pages\Reports;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\Branches\BranchResource;
use App\Filament\Resources\DutyRoles\DutyRoleResource;
use App\Filament\Resources\DutySwaps\DutySwapResource;
use App\Filament\Resources\Equipment\EquipmentItemResource;
use App\Filament\Resources\GalleryImages\GalleryImageResource;
use App\Filament\Resources\JoinApplications\JoinApplicationResource;
use App\Filament\Resources\MemberStories\MemberStoryResource;
use App\Filament\Resources\ProblemReports\ProblemReportResource;
use App\Filament\Resources\Services\ServiceResource;
use App\Filament\Resources\Skills\SkillResource;
use App\Filament\Resources\Supplies\SupplyResource;
use App\Filament\Resources\TeamMembers\TeamMemberResource;
use App\Filament\Resources\TrainingRecords\TrainingRecordResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\AdminTutorialProgress;
use App\Models\Event;
use App\Models\User;
use Carbon\CarbonInterface;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * The admin learning center: one tutorial for every admin page, in the order of the full admin walkthrough.
 *
 * Each tutorial lives on its page (a Filament resource's list, a Filament page, or the week board) and points at real parts of it. A step
 * whose part is not on the screen (an empty list, a phone layout, a button this admin may not use) is left out by resources/js/admin-learn.js.
 * The words are in lang/en/admin_learn.php under tutorials.<key>. Adding a page: add it here and its words there
 * (AdminLearnCatalogTest checks that every menu page has a tutorial and every step has words).
 *
 * An admin only ever sees tutorials for pages they may open (each page's own canAccess()), and only their own progress.
 */
final class AdminTutorials
{
    /** Common parts of a Filament list page. */
    private const TABS = '.fi-tabs';

    private const HEADER = '.fi-header-actions-ctn';

    private const SEARCH = '.fi-ta-search-field';

    private const FILTERS = '.fi-ta-filters-trigger-action-ctn';

    private const LIST = '.fi-ta-content-ctn';

    private const ROW = '.fi-ta-row .fi-ta-actions';

    /**
     * key => where it lives (a Filament class, or a route name) and its steps (step key => the part of the page, or null for a card in the
     * middle). The order is the order of the full walkthrough.
     *
     * @var array<string, array{page: string, steps: array<string, ?string>}>
     */
    private const TUTORIALS = [
        'overview' => ['page' => Overview::class, 'steps' => [
            'intro' => null, 'todo' => '[data-todo-list], [data-todo-empty]', 'boxes' => '[data-boxes]', 'services' => '[data-services], [data-services-empty]',
            'replies' => '[data-replies]', 'pinned' => '[data-pinned]', 'activity' => '[data-activity]', 'add' => '[data-nav-item="add"]',
            'help' => '[data-admin-help]', 'end' => null,
        ]],
        'week-board' => ['page' => 'roster.board', 'steps' => [
            'intro' => null, 'week' => '[data-board-header]', 'add' => '[data-add-event-open]', 'month' => '[data-month-open], [data-create-month]',
            'board' => '[data-board-columns]', 'edit' => '[data-edit-event]', 'copy' => '[data-board-action="copy"]',
            'send' => '[data-board-action="send"]', 'download' => '[data-select-week]', 'end' => null,
        ]],
        'join-applications' => ['page' => JoinApplicationResource::class, 'steps' => [
            'intro' => null, 'tabs' => self::TABS, 'header' => self::HEADER, 'search' => self::SEARCH, 'filters' => self::FILTERS,
            'list' => self::LIST, 'actions' => self::ROW, 'end' => null,
        ]],
        'members' => ['page' => UserResource::class, 'steps' => [
            'intro' => null, 'tabs' => self::TABS, 'header' => self::HEADER, 'search' => self::SEARCH, 'filters' => self::FILTERS,
            'list' => self::LIST, 'actions' => self::ROW, 'end' => null,
        ]],
        'facebook-links' => ['page' => FacebookLinks::class, 'steps' => [
            'intro' => null, 'search' => self::SEARCH, 'list' => self::LIST, 'end' => null,
        ]],
        'announcements' => ['page' => AnnouncementResource::class, 'steps' => [
            'intro' => null, 'header' => self::HEADER, 'search' => self::SEARCH, 'filters' => self::FILTERS, 'list' => self::LIST,
            'actions' => self::ROW, 'end' => null,
        ]],
        'reports' => ['page' => Reports::class, 'steps' => [
            'intro' => null, 'filters' => '[data-report-filters]', 'totals' => '[data-report-boxes]', 'members' => '[data-report-card="members"]',
            'types' => '[data-report-card="types"]', 'quiet' => '[data-report-card="quiet"]', 'recruiting' => '[data-report-card="recruiting"]',
            'download' => self::HEADER, 'end' => null,
        ]],
        'duty-roles' => ['page' => DutyRoleResource::class, 'steps' => [
            'intro' => null, 'header' => self::HEADER, 'search' => self::SEARCH, 'list' => self::LIST, 'actions' => self::ROW, 'end' => null,
        ]],
        'covers-swaps' => ['page' => DutySwapResource::class, 'steps' => [
            'intro' => null, 'filters' => self::FILTERS, 'list' => self::LIST, 'actions' => self::ROW, 'end' => null,
        ]],
        'gear' => ['page' => EquipmentItemResource::class, 'steps' => [
            'intro' => null, 'header' => self::HEADER, 'search' => self::SEARCH, 'filters' => self::FILTERS, 'list' => self::LIST,
            'actions' => self::ROW, 'end' => null,
        ]],
        'training' => ['page' => TrainingRecordResource::class, 'steps' => [
            'intro' => null, 'header' => self::HEADER, 'search' => self::SEARCH, 'filters' => self::FILTERS, 'list' => self::LIST,
            'actions' => self::ROW, 'end' => null,
        ]],
        'skills' => ['page' => SkillResource::class, 'steps' => [
            'intro' => null, 'header' => self::HEADER, 'list' => self::LIST, 'actions' => self::ROW, 'end' => null,
        ]],
        'supplies' => ['page' => SupplyResource::class, 'steps' => [
            'intro' => null, 'header' => self::HEADER, 'filters' => self::FILTERS, 'list' => self::LIST, 'actions' => self::ROW, 'end' => null,
        ]],
        'branches' => ['page' => BranchResource::class, 'steps' => [
            'intro' => null, 'header' => self::HEADER, 'list' => self::LIST, 'actions' => self::ROW, 'end' => null,
        ]],
        'services' => ['page' => ServiceResource::class, 'steps' => [
            'intro' => null, 'tabs' => self::TABS, 'header' => self::HEADER, 'filters' => self::FILTERS, 'list' => self::LIST,
            'actions' => self::ROW, 'end' => null,
        ]],
        'gallery' => ['page' => GalleryImageResource::class, 'steps' => [
            'intro' => null, 'tabs' => self::TABS, 'header' => self::HEADER, 'list' => self::LIST, 'actions' => self::ROW, 'end' => null,
        ]],
        'team' => ['page' => TeamMemberResource::class, 'steps' => [
            'intro' => null, 'tabs' => self::TABS, 'header' => self::HEADER, 'list' => self::LIST, 'actions' => self::ROW, 'end' => null,
        ]],
        'member-stories' => ['page' => MemberStoryResource::class, 'steps' => [
            'intro' => null, 'header' => self::HEADER, 'list' => self::LIST, 'actions' => self::ROW, 'end' => null,
        ]],
        'problem-reports' => ['page' => ProblemReportResource::class, 'steps' => [
            'intro' => null, 'tabs' => self::TABS, 'search' => self::SEARCH, 'list' => self::LIST, 'actions' => self::ROW, 'end' => null,
        ]],
        'app-versions' => ['page' => AppVersions::class, 'steps' => [
            'intro' => null, 'form' => '[data-app-versions]', 'end' => null,
        ]],
    ];

    /** @return list<string> every tutorial key, in walkthrough order */
    public static function keys(): array
    {
        return array_keys(self::TUTORIALS);
    }

    public static function exists(string $key): bool
    {
        return isset(self::TUTORIALS[$key]);
    }

    /** The Filament class or route name each tutorial lives on (for the catalog test). @return array<string, string> */
    public static function pages(): array
    {
        return array_map(fn (array $tutorial) => $tutorial['page'], self::TUTORIALS);
    }

    /** May this admin open the page the tutorial is about? Uses the page's own rules, so no permission logic lives here. */
    public static function available(User $user, string $key): bool
    {
        if (! self::exists($key) || ! $user->hasAdminAccess()) {
            return false;
        }
        $page = self::TUTORIALS[$key]['page'];
        if (! class_exists($page)) {
            return $user->can('viewAny', Event::class);
        }

        return $page::canAccess() && (! is_subclass_of($page, Resource::class) || $page::shouldRegisterNavigation());
    }

    /** @return list<string> the keys this admin may use, in walkthrough order */
    public static function availableFor(User $user): array
    {
        return array_values(array_filter(self::keys(), fn (string $key) => self::available($user, $key)));
    }

    /** The page the tutorial runs on, with optional query (learn=…). */
    public static function url(string $key, array $query = []): string
    {
        $page = self::TUTORIALS[$key]['page'];
        $base = match (true) {
            ! class_exists($page) => route($page),
            is_subclass_of($page, Resource::class) => $page::getUrl('index'),
            default => $page::getUrl(),
        };

        return $query === [] ? $base : $base.(str_contains($base, '?') ? '&' : '?').http_build_query($query);
    }

    /** Which tutorial covers the page this request is on (any page of a resource counts: list, create, edit, view). */
    public static function forRequest(Request $request): ?string
    {
        foreach (self::TUTORIALS as $key => $tutorial) {
            $page = $tutorial['page'];
            $names = match (true) {
                ! class_exists($page) => [$page],
                is_subclass_of($page, Resource::class) => [$page::getRouteBaseName(Filament::getPanel('admin')).'.*'],
                default => [$page::getRouteName(Filament::getPanel('admin'))],
            };
            if ($request->routeIs(...$names)) {
                return $key;
            }
        }

        return null;
    }

    /** Is the request on the page where the tutorial's steps are (a resource's list, not its edit form)? */
    public static function onTutorialPage(Request $request, string $key): bool
    {
        $page = self::TUTORIALS[$key]['page'];

        return match (true) {
            ! class_exists($page) => $request->routeIs($page),
            is_subclass_of($page, Resource::class) => $request->routeIs($page::getRouteBaseName(Filament::getPanel('admin')).'.index'),
            default => $request->routeIs($page::getRouteName(Filament::getPanel('admin'))),
        };
    }

    public static function name(string $key): string
    {
        return __("admin_learn.tutorials.{$key}.name");
    }

    /** @return list<array{key: string, title: string, body: string, target: ?string}> */
    public static function steps(string $key): array
    {
        $steps = [];
        foreach (self::TUTORIALS[$key]['steps'] ?? [] as $step => $target) {
            $steps[] = [
                'key' => $step,
                'title' => __("admin_learn.tutorials.{$key}.steps.{$step}.title"),
                'body' => __("admin_learn.tutorials.{$key}.steps.{$step}.body"),
                'target' => $target,
            ];
        }

        return $steps;
    }

    public static function stepCount(string $key): int
    {
        return count(self::TUTORIALS[$key]['steps'] ?? []);
    }

    /** @return Collection<string, AdminTutorialProgress> this admin's own rows, by tutorial key */
    public static function progressOf(User $user): Collection
    {
        return $user->tutorialProgress()->get()->keyBy('tutorial');
    }

    /**
     * Everything the learning center and the help panel show, for the tutorials this admin may use.
     *
     * @return list<array{key: string, name: string, about: string, url: string, percent: int, status: string, step: int, total: int, completed_at: ?CarbonInterface, last_seen_at: ?CarbonInterface}>
     */
    public static function summary(User $user): array
    {
        $progress = self::progressOf($user);

        return array_map(function (string $key) use ($progress) {
            $row = $progress->get($key);
            $percent = $row?->percent() ?? 0;

            return [
                'key' => $key,
                'name' => self::name($key),
                'about' => __("admin_learn.tutorials.{$key}.about"),
                'url' => self::url($key),
                'percent' => $percent,
                'status' => $row?->completed_at ? 'completed' : ($row && $row->furthest > 0 ? 'in_progress' : 'not_started'),
                'step' => $row?->step ?? 0,
                'total' => $row?->total ?: self::stepCount($key),
                'completed_at' => $row?->completed_at,
                'last_seen_at' => $row?->last_seen_at,
            ];
        }, self::availableFor($user));
    }

    /** Overall progress: the average of every available tutorial's percent. */
    public static function overall(array $summary): int
    {
        return $summary === [] ? 0 : (int) round(array_sum(array_column($summary, 'percent')) / count($summary));
    }

    /**
     * The next tutorial in the full walkthrough after $key: in "next" mode the next one not finished yet (finished ones are not repeated),
     * in "every" mode simply the next one (Restart all).
     */
    public static function nextInWalkthrough(User $user, string $key, string $mode): ?string
    {
        $keys = self::availableFor($user);
        $at = array_search($key, $keys, true);
        $after = $at === false ? $keys : array_slice($keys, $at + 1);
        if ($mode === 'every') {
            return $after[0] ?? null;
        }
        $done = self::progressOf($user)->filter(fn (AdminTutorialProgress $row) => $row->completed_at !== null)->keys()->all();

        return collect($after)->first(fn (string $next) => ! in_array($next, $done, true));
    }

    /** Where "Resume walkthrough" goes: the first tutorial not finished yet, or null when all are done. */
    public static function firstUnfinished(User $user): ?string
    {
        return self::nextInWalkthrough($user, '', 'next');
    }

    /** Save a step the admin reached. Finishing only counts when they reached the last step after seeing the one before it. */
    public static function record(User $user, string $key, int $step, int $total, bool $done, bool $restart): AdminTutorialProgress
    {
        $total = max(1, min($total, self::stepCount($key)));
        $step = max(0, min($step, $total - 1));

        /** @var AdminTutorialProgress $row */
        $row = $user->tutorialProgress()->firstOrNew(['tutorial' => $key]);
        $before = $restart && $row->completed_at === null ? 0 : (int) $row->furthest;
        $row->total = $total;
        $row->step = $step;
        $row->furthest = min($total, max($before, $step + 1));
        $row->last_seen_at = now();

        if ($done && $step === $total - 1 && ($before >= $total - 1 || $total === 1)) {
            $row->completed_at ??= now();
            $row->times_completed++;
            $row->step = 0;
        }
        $row->save();

        return $row;
    }
}
