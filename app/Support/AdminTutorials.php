<?php

namespace App\Support;

use App\Filament\Pages\AppVersions;
use App\Filament\Pages\FacebookLinks;
use App\Filament\Pages\Overview;
use App\Filament\Pages\Reports;
use App\Filament\Pages\TrainingProgress;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\Branches\BranchResource;
use App\Filament\Resources\DutyRoles\DutyRoleResource;
use App\Filament\Resources\DutySwaps\DutySwapResource;
use App\Filament\Resources\Equipment\EquipmentItemResource;
use App\Filament\Resources\GalleryImages\GalleryImageResource;
use App\Filament\Resources\JoinApplications\JoinApplicationResource;
use App\Filament\Resources\MemberStories\MemberStoryResource;
use App\Filament\Resources\PracticeSongs\PracticeSongResource;
use App\Filament\Resources\ProblemReports\ProblemReportResource;
use App\Filament\Resources\Services\ServiceResource;
use App\Filament\Resources\Skills\SkillResource;
use App\Filament\Resources\Supplies\SupplyResource;
use App\Filament\Resources\TeamMembers\TeamMemberResource;
use App\Filament\Resources\ThankYouNotes\ThankYouNoteResource;
use App\Filament\Resources\TrainingLessons\TrainingLessonResource;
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
        'thank-you-notes' => ['page' => ThankYouNoteResource::class, 'steps' => [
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
        'training-lessons' => ['page' => TrainingLessonResource::class, 'steps' => [
            'intro' => null, 'list' => self::LIST, 'actions' => self::ROW, 'end' => null,
        ]],
        'training-progress' => ['page' => TrainingProgress::class, 'steps' => [
            'intro' => null, 'search' => self::SEARCH, 'filters' => self::FILTERS, 'list' => self::LIST, 'actions' => self::ROW, 'end' => null,
        ]],
        'practice-songs' => ['page' => PracticeSongResource::class, 'steps' => [
            'intro' => null, 'header' => self::HEADER, 'search' => self::SEARCH, 'list' => self::LIST, 'actions' => self::ROW, 'end' => null,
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

    /**
     * Busy pages also have chapters: short, task-based guides that open on their own (Guides & Tutorials → Week board → How to add spots),
     * each with its own saved progress. The page's main tutorial above is its first chapter, "basics", and keeps its saved key (the
     * tutorial key), so nothing saved before chapters existed is lost. Other chapters save as "<tutorial>.<chapter>".
     *
     * A step is a part of the page (or null), or ['target' => part, 'open' => what to show first]. "open" only shows a form so the guide
     * can point at its fields: "sheet:<id>" opens that sheet, "click:<part>" presses a button that only opens a sheet. A guide never
     * saves, sends or deletes anything: its dim layer keeps every click away from the page, and the sheet closes when the step moves on.
     * A chapter may live on another page of the same resource ('page' => 'create').
     *
     * @var array<string, array<string, array{page?: string, steps: array<string, string|array{target?: ?string, open?: string}|null>}>>
     */
    private const CHAPTERS = [
        'week-board' => [
            'month' => ['steps' => [
                'intro' => null, 'button' => '[data-month-open], [data-create-month]',
                'from' => ['target' => '#month-from', 'open' => 'sheet:create-month'],
                'to' => ['target' => '#month-to', 'open' => 'sheet:create-month'],
                'tell' => ['target' => 'label[for="month-tell"]', 'open' => 'sheet:create-month'],
                'save' => ['target' => '[data-month-submit]', 'open' => 'sheet:create-month'],
                'check' => '[data-board-readout]', 'end' => null,
            ]],
            'event' => ['steps' => [
                'intro' => null, 'button' => '[data-add-event-open], [data-add-event-tile]',
                'kind' => ['target' => '#add-event [data-q="kind"]', 'open' => 'sheet:add-event'],
                'service' => ['target' => '#add-event [data-q="service"], #add-event [data-q="name"]', 'open' => 'sheet:add-event'],
                'slot' => ['target' => '#add-event [data-q="slot"]', 'open' => 'sheet:add-event'],
                'when' => ['target' => '#add-event [data-q="when"]', 'open' => 'sheet:add-event'],
                'who' => ['target' => '#add-event [data-q="who"]', 'open' => 'sheet:add-event'],
                'save' => ['target' => '[data-add-event-submit]', 'open' => 'sheet:add-event'],
                'check' => '[data-board-columns], [data-board-empty]', 'end' => null,
            ]],
            'regulars' => ['steps' => [
                'intro' => null, 'list' => '[data-empty-services]', 'need' => '[data-spots-need]', 'button' => '.rx-spot-btn',
                'change' => null, 'check' => '[data-empty-services]', 'end' => null,
            ]],
            'spots' => ['steps' => [
                'intro' => null, 'button' => '.rx-spot-btn',
                'who' => ['target' => '[data-spots-q="who"]', 'open' => 'click:.rx-spot-btn'],
                'others' => ['target' => '[data-spots-q="others"]', 'open' => 'click:.rx-spot-btn'],
                'save' => ['target' => '[data-spots-submit]', 'open' => 'click:.rx-spot-btn'],
                'check' => '[data-empty-services]', 'end' => null,
            ]],
            'manage' => ['steps' => [
                'intro' => null, 'cards' => '[data-board-columns]', 'seat' => '[data-seats]', 'edit' => '[data-edit-event]',
                'covers' => '#covers', 'copy' => '[data-board-action="copy"]', 'end' => null,
            ]],
            'review' => ['steps' => [
                'intro' => null, 'readout' => '[data-board-readout]', 'steps' => '[data-board-steps]', 'legend' => '[data-board-legend]',
                'send' => '[data-board-action="send"]', 'download' => '[data-select-week]', 'checklist' => null, 'end' => null,
            ]],
        ],
        'members' => [
            'add' => ['page' => 'create', 'steps' => [
                'intro' => null, 'profile' => '[data-member-section="profile"]', 'access' => '[data-member-section="access"]',
                'password' => '[data-member-section="password"]', 'save' => '[id="content.form-actions"]', 'check' => null, 'end' => null,
            ]],
            'sign-in' => ['steps' => [
                'intro' => null, 'tabs' => self::TABS, 'search' => self::SEARCH, 'row' => self::ROW, 'check' => null, 'end' => null,
            ]],
            'edit' => ['steps' => [
                'intro' => null, 'list' => self::LIST, 'form' => null, 'duties' => null, 'delete' => null, 'end' => null,
            ]],
            'import' => ['steps' => [
                'intro' => null, 'header' => self::HEADER, 'file' => null, 'check' => null, 'end' => null,
            ]],
        ],
        'reports' => [
            'period' => ['steps' => [
                'intro' => null, 'filters' => '[data-report-filters]', 'totals' => '[data-report-boxes]', 'end' => null,
            ]],
            'follow-up' => ['steps' => [
                'intro' => null, 'quiet' => '[data-report-card="quiet"]', 'members' => '[data-report-card="members"]',
                'recruiting' => '[data-report-card="recruiting"]', 'download' => self::HEADER, 'end' => null,
            ]],
        ],
        'app-versions' => [
            'release' => ['steps' => [
                'intro' => null, 'tabs' => '[data-app-versions] .fi-tabs',
                'latest' => '[data-app-versions] .fi-fo-field:has([id$="latest_version"])',
                'name' => '[data-app-versions] .fi-fo-field:has([id$="latest_version_name"])',
                'link' => '[data-app-versions] .fi-fo-field:has([id$="download_url"])',
                'message' => '[data-app-versions] .fi-fo-field:has([id$="message"])',
                'save' => '[data-app-versions] button[type="submit"]', 'check' => null, 'end' => null,
            ]],
            'force' => ['steps' => [
                'intro' => null, 'minimum' => '[data-app-versions] .fi-fo-field:has([id$="minimum_version"])',
                'force' => '[data-app-versions] .fi-fo-field:has([id$="force_update"])', 'end' => null,
            ]],
        ],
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

    /** @return list<array{key: string, title: string, body: string, target: ?string, open: ?string}> the steps of a tutorial or one of its chapters */
    public static function steps(string $key, ?string $chapter = null): array
    {
        $words = self::isBasics($chapter) ? "admin_learn.tutorials.{$key}.steps" : "admin_learn.tutorials.{$key}.chapters.{$chapter}.steps";
        $steps = [];
        foreach (self::stepParts($key, $chapter) as $step => $part) {
            $steps[] = [
                'key' => $step,
                'title' => __("{$words}.{$step}.title"),
                'body' => __("{$words}.{$step}.body"),
                'target' => is_array($part) ? ($part['target'] ?? null) : $part,
                'open' => is_array($part) ? ($part['open'] ?? null) : null,
            ];
        }

        return $steps;
    }

    public static function stepCount(string $key, ?string $chapter = null): int
    {
        return count(self::stepParts($key, $chapter));
    }

    /** @return array<string, string|array<string, ?string>|null> */
    private static function stepParts(string $key, ?string $chapter): array
    {
        return self::isBasics($chapter) ? (self::TUTORIALS[$key]['steps'] ?? []) : (self::CHAPTERS[$key][$chapter]['steps'] ?? []);
    }

    private static function isBasics(?string $chapter): bool
    {
        return $chapter === null || $chapter === 'basics';
    }

    /** @return list<string> a busy page's chapters ("basics" first), or [] for a page with one short tutorial */
    public static function chapters(string $key): array
    {
        return isset(self::CHAPTERS[$key]) ? ['basics', ...array_keys(self::CHAPTERS[$key])] : [];
    }

    public static function hasChapter(string $key, ?string $chapter): bool
    {
        return self::exists($key) && (self::isBasics($chapter) || isset(self::CHAPTERS[$key][$chapter]));
    }

    public static function chapterName(string $key, string $chapter): string
    {
        return __("admin_learn.tutorials.{$key}.chapters.{$chapter}.name");
    }

    /** What progress is saved under: the tutorial key for a short tutorial and for "basics", else "<tutorial>.<chapter>". */
    public static function unit(string $key, ?string $chapter = null): string
    {
        return self::isBasics($chapter) ? $key : "{$key}.{$chapter}";
    }

    /** @return array{0: string, 1: ?string} the tutorial and chapter of a saved key (chapter null for a short tutorial) */
    public static function split(string $unit): array
    {
        [$key, $chapter] = array_pad(explode('.', $unit, 2), 2, null);

        return [$key, $chapter ?? (isset(self::CHAPTERS[$key]) ? 'basics' : null)];
    }

    public static function unitExists(string $unit): bool
    {
        [$key, $chapter] = self::split($unit);

        return self::hasChapter($key, $chapter) && self::unit($key, $chapter) === $unit;
    }

    /** May this admin use this tutorial or chapter? A chapter on the "create" page also needs that page. */
    public static function unitAvailable(User $user, string $unit): bool
    {
        [$key, $chapter] = self::split($unit);
        if (! self::unitExists($unit) || ! self::available($user, $key)) {
            return false;
        }
        $page = self::TUTORIALS[$key]['page'];

        return self::chapterPage($key, $chapter) !== 'create' || (is_subclass_of($page, Resource::class) && $page::canCreate());
    }

    /** @return list<string> the saved keys of a tutorial this admin may use: its chapters, or the tutorial itself */
    public static function unitsOf(User $user, string $key): array
    {
        $units = self::chapters($key) === [] ? [$key] : array_map(fn (string $chapter) => self::unit($key, $chapter), self::chapters($key));

        return array_values(array_filter($units, fn (string $unit) => self::unitAvailable($user, $unit)));
    }

    private static function chapterPage(string $key, ?string $chapter): ?string
    {
        return self::isBasics($chapter) ? null : (self::CHAPTERS[$key][$chapter]['page'] ?? null);
    }

    /** The page a tutorial or chapter runs on, started there: ?learn=<tutorial>&chapter=<chapter> plus $query (from, chain). */
    public static function unitUrl(string $unit, array $query = []): string
    {
        [$key, $chapter] = self::split($unit);
        $query = ['learn' => $key] + (self::isBasics($chapter) ? [] : ['chapter' => $chapter]) + $query;
        if (self::chapterPage($key, $chapter) === 'create') {
            $base = self::TUTORIALS[$key]['page']::getUrl('create');

            return $base.(str_contains($base, '?') ? '&' : '?').http_build_query($query);
        }

        return self::url($key, $query);
    }

    /** Is the request on the page where this chapter's steps are? */
    public static function onUnitPage(Request $request, string $key, ?string $chapter): bool
    {
        if (self::chapterPage($key, $chapter) === 'create') {
            return $request->routeIs(self::TUTORIALS[$key]['page']::getRouteBaseName(Filament::getPanel('admin')).'.create');
        }

        return self::onTutorialPage($request, $key);
    }

    /** @return list<string> every saved key this admin may use, in the order of the full walkthrough */
    public static function allUnits(User $user): array
    {
        return array_merge([], ...array_map(fn (string $key) => self::unitsOf($user, $key), self::availableFor($user)));
    }

    /** Progress of one saved key, as the lists show it. @return array{percent: int, status: string, step: int, total: int, completed_at: ?CarbonInterface, last_seen_at: ?CarbonInterface} */
    private static function state(?AdminTutorialProgress $row, int $count): array
    {
        return [
            'percent' => $row?->percent() ?? 0,
            'status' => $row?->completed_at ? 'completed' : ($row && $row->furthest > 0 ? 'in_progress' : 'not_started'),
            'step' => $row?->step ?? 0,
            'total' => $row?->total ?: $count,
            'completed_at' => $row?->completed_at,
            'last_seen_at' => $row?->last_seen_at,
        ];
    }

    /** @return Collection<string, AdminTutorialProgress> this admin's own rows, by tutorial key */
    public static function progressOf(User $user): Collection
    {
        return $user->tutorialProgress()->get()->keyBy('tutorial');
    }

    /**
     * Everything the learning center and the help panel show, for the tutorials this admin may use. A busy page's numbers come from its
     * chapters: its percent is their average, it is completed when every chapter is, and "resume" is the chapter to pick up.
     *
     * @return list<array{key: string, name: string, about: string, url: string, percent: int, status: string, step: int, total: int, completed_at: ?CarbonInterface, last_seen_at: ?CarbonInterface, resume: string, resume_name: string, chapters: list<array<string, mixed>>}>
     */
    public static function summary(User $user): array
    {
        $progress = self::progressOf($user);

        return array_map(fn (string $key) => self::summaryOf($user, $key, $progress), self::availableFor($user));
    }

    /** One tutorial's line of summary() (the help panel needs only its own page's). @return array<string, mixed> */
    public static function summaryOf(User $user, string $key, ?Collection $progress = null): array
    {
        $progress ??= self::progressOf($user);
        $chapters = [];
        foreach (self::unitsOf($user, $key) as $unit) {
            [, $chapter] = self::split($unit);
            $chapters[] = ['key' => $chapter, 'unit' => $unit, 'name' => $chapter ? self::chapterName($key, $chapter) : self::name($key),
                'steps' => self::stepCount($key, $chapter)] + self::state($progress->get($unit), self::stepCount($key, $chapter));
        }
        $list = collect($chapters);
        $going = $list->where('status', 'in_progress')->sortByDesc(fn ($c) => $c['last_seen_at']?->getTimestamp() ?? 0)->first();
        $resume = $going ?? $list->firstWhere('status', '!=', 'completed') ?? $list->first();
        $done = $list->every(fn ($c) => $c['status'] === 'completed');

        return [
            'key' => $key,
            'name' => self::name($key),
            'about' => __("admin_learn.tutorials.{$key}.about"),
            'url' => self::url($key),
            'percent' => (int) round($list->avg('percent') ?? 0),
            'status' => $done ? 'completed' : ($list->contains(fn ($c) => $c['status'] !== 'not_started') ? 'in_progress' : 'not_started'),
            'step' => $resume['step'],
            'total' => $resume['total'],
            'completed_at' => $done ? $list->max('completed_at') : null,
            'last_seen_at' => $list->max('last_seen_at'),
            'resume' => $resume['unit'],
            'resume_name' => self::chapters($key) === [] ? self::name($key) : self::name($key).' · '.$resume['name'],
            'chapters' => self::chapters($key) === [] ? [] : $chapters,
        ];
    }

    /** Overall progress: the average of every available tutorial's percent. */
    public static function overall(array $summary): int
    {
        return $summary === [] ? 0 : (int) round(array_sum(array_column($summary, 'percent')) / count($summary));
    }

    /**
     * The next guide in the full walkthrough after $unit (a tutorial, or a chapter of a busy page): in "next" mode the next one not
     * finished yet (finished ones are not repeated), in "every" mode simply the next one (Restart all). Returns a saved key (see unit()).
     */
    public static function nextInWalkthrough(User $user, string $unit, string $mode): ?string
    {
        $units = self::allUnits($user);
        $at = array_search($unit, $units, true);
        $after = $at === false ? $units : array_slice($units, $at + 1);
        if ($mode === 'every') {
            return $after[0] ?? null;
        }
        $done = self::progressOf($user)->filter(fn (AdminTutorialProgress $row) => $row->completed_at !== null)->keys()->all();

        return collect($after)->first(fn (string $next) => ! in_array($next, $done, true));
    }

    /** Where "Resume walkthrough" goes: the first tutorial or chapter not finished yet, or null when all are done. */
    public static function firstUnfinished(User $user): ?string
    {
        return self::nextInWalkthrough($user, '', 'next');
    }

    /** Save a step the admin reached. Finishing only counts when they reached the last step after seeing the one before it. */
    public static function record(User $user, string $unit, int $step, int $total, bool $done, bool $restart): AdminTutorialProgress
    {
        [$key, $chapter] = self::split($unit);
        $total = max(1, min($total, self::stepCount($key, $chapter)));
        $step = max(0, min($step, $total - 1));

        /** @var AdminTutorialProgress $row */
        $row = $user->tutorialProgress()->firstOrNew(['tutorial' => $unit]);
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
