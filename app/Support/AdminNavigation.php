<?php

namespace App\Support;

use App\Filament\Pages\Overview;
use App\Filament\Resources\Announcements\AnnouncementResource;
use App\Filament\Resources\Branches\BranchResource;
use App\Filament\Resources\Equipment\EquipmentItemResource;
use App\Filament\Resources\Events\EventResource;
use App\Filament\Resources\GalleryImages\GalleryImageResource;
use App\Filament\Resources\TeamMembers\TeamMemberResource;
use App\Filament\Resources\TrainingRecords\TrainingRecordResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\Branch;
use App\Models\User;
use App\Services\AdminHome;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Navigation\NavigationManager;
use Filament\Resources\Resource;
use Filament\Support\Enums\IconSize;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/**
 * The one admin menu (admin nav fix, 2026-12-07). Every admin page (all Filament pages, /roster, /dashboard for admins,
 * /admin/equipment/labels) renders it with x-admin-nav, so the items never change between pages.
 *
 * Items, labels, order, icons and who may see them come from the Filament panel's own navigation (each resource's /
 * page's navigationLabel, navigationSort, navigationIcon, navigationGroup, shouldRegisterNavigation() and canAccess()),
 * so no permission logic lives here. Badges: each resource's getNavigationBadge(); Overview = the admin To do count
 * (AdminHome). Items without a group are the "main" items (the PC pill bar); the rest sit in groups. More lists every page
 * except the two tabs.
 *
 * "add" is the list behind the phone / tablet + button: what this user may create (each resource's own canCreate() and create
 * page), then Scan gear, which everyone with this menu may open.
 */
final class AdminNavigation
{
    /**
     * What the + button can offer, in order: lang key under terms.admin_home.add_items => Filament resource.
     *
     * @var array<string, class-string<\Filament\Resources\Resource>>
     */
    private const ADD = [
        'event' => EventResource::class,
        'announcement' => AnnouncementResource::class,
        'member' => UserResource::class,
        'gear' => EquipmentItemResource::class,
        'training' => TrainingRecordResource::class,
        'gallery-photo' => GalleryImageResource::class,
        'team-member' => TeamMemberResource::class,
        'branch' => BranchResource::class,
    ];

    public function __construct(private AdminHome $home) {}

    /**
     * @param  ?Branch  $branch  branch the page is scoped to (already authorized by the caller); null = the user's default
     *                           (own branch for a branch-admin, all branches for the super-admin)
     * @param  ?string  $current  item key to mark active when the route is not a Filament page (overview | week-board | equipment-item ...)
     * @param  ?int  $todoCount  the Overview badge when the page already counted it
     * @return array{main: list<array{key: string, label: string, url: string, icon: string, badge: ?string, active: bool}>, groups: array<string, list<array{key: string, label: string, url: string, icon: string, badge: ?string, active: bool}>>, add: list<array{key: string, label: string, url: string, icon: string}>, where: string}
     */
    public function for(User $user, ?Branch $branch = null, ?string $current = null, ?int $todoCount = null): array
    {
        $isSuper = $user->hasRole('super-admin');
        $branch ??= $isSuper ? null : $user->branch;
        $current = $current === 'board' ? 'week-board' : $current;
        $todoCount ??= $this->home->todoCount($user, $branch);

        $main = [];
        $groups = [];

        foreach ($this->filamentNavigation() as $group) {
            $items = collect($group->getItems())
                ->filter(fn (NavigationItem $item): bool => $item->isVisible())
                ->map(fn (NavigationItem $item): array => $this->item($item, $current, $todoCount))
                ->values()
                ->all();

            if ($items === []) {
                continue;
            }

            $label = (string) $group->getLabel();
            if ($label === '') {
                $main = array_merge($main, $items);
            } else {
                $groups[$label] = $items;
            }
        }

        return [
            'main' => $main,
            'groups' => $groups,
            'add' => $this->addItems(),
            'where' => $branch?->name ?? ($isSuper ? __('terms.inbox.all_branches') : ''),
        ];
    }

    /**
     * Filament's navigation, built fresh for this render: the panel caches it per request (and per app instance in tests),
     * which would keep an old active item or badge.
     *
     * Relies on Filament internals (checked on filament/filament 5.12): the panel's NavigationManager is a container
     * singleton. If an upgrade renames or rebinds it, AdminNavigationUnifiedTest (items per role) must catch it.
     *
     * @return array<NavigationGroup>
     */
    private function filamentNavigation(): array
    {
        app()->forgetInstance(NavigationManager::class);

        return Filament::getPanel('admin')->getNavigation();
    }

    /** @return list<array{key: string, label: string, url: string, icon: string}> */
    private function addItems(): array
    {
        $items = collect(self::ADD)
            ->filter(fn (string $resource): bool => $resource::hasPage('create') && $resource::canAccess() && $resource::canCreate())
            ->map(fn (string $resource, string $key): array => [
                'key' => $key,
                'label' => __('terms.admin_home.add_items.'.$key),
                // An event is added on the week board's sheet (the old Events create page sends people there anyway).
                'url' => $resource === EventResource::class ? EventResource::addUrl() : $resource::getUrl('create', panel: 'admin'),
                'icon' => $this->icon($resource::getNavigationIcon()),
            ])
            ->values()
            ->all();

        return [...$items, [
            'key' => 'scan',
            'label' => __('terms.things.scan_gear'),
            'url' => route('equipment.scanner'),
            'icon' => $this->icon(Heroicon::OutlinedQrCode),
        ]];
    }

    /** @return array{key: string, label: string, url: string, icon: string, badge: ?string, active: bool} */
    private function item(NavigationItem $item, ?string $current, int $todoCount): array
    {
        $rawKey = $item->getKey();
        $key = class_exists($rawKey)
            ? Str::of(class_basename($rawKey))->beforeLast('Resource')->kebab()->toString()
            : Str::slug($rawKey);

        $badge = $key === Str::kebab(class_basename(Overview::class))
            ? ($todoCount > 0 ? (string) $todoCount : null)
            : $item->getBadge();

        return [
            'key' => $key,
            'label' => (string) $item->getLabel(),
            'url' => (string) $item->getUrl(),
            'icon' => $this->icon($item->getIcon()),
            'badge' => filled($badge) ? (string) $badge : null,
            'active' => $current !== null ? $key === $current : $item->isActive(),
        ];
    }

    /** Blade Icons name (heroicon-o-*) for svg(): works on Filament and plain Blade pages alike. */
    private function icon(mixed $icon): string
    {
        return match (true) {
            $icon instanceof Heroicon => $icon->getIconForSize(IconSize::Medium),
            $icon instanceof BackedEnum => (string) $icon->value,
            is_string($icon) && $icon !== '' => $icon,
            default => Heroicon::OutlinedSquares2x2->getIconForSize(IconSize::Medium),
        };
    }
}
