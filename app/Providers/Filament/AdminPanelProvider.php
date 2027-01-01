<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Overview;
use App\Filament\Resources\Announcements\Pages\CreateAnnouncement;
use App\Filament\Resources\Announcements\Pages\EditAnnouncement;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\RedirectNonAdminsFromPanel;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\TrackSignedInDevice;
use App\Models\Event;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Vite;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    /** Every admin table turns into stacked cards on phones (title, sub line, tag, button; styled in admin-lists.css). */
    public function boot(): void
    {
        Table::configureUsing(fn (Table $table) => $table->stackedOnMobile());

        // Filament always shows a count chip on the "Filters" button, even "0". Mark the button when no filter is on so the
        // skin can hide the chip (admin-lists.css).
        Action::configureUsing(fn (Action $action) => $action->extraAttributes(
            fn (): array => $action->getName() === 'openFilters' && $action->getTable()?->getActiveFiltersCount() === 0
                ? ['class' => 'cog-filters-off']
                : [],
            merge: true,
        ));

        // Create / edit pages (admin restyle v2 S7): the form's Save is the one filled button, so Delete is an outline red button.
        DeleteAction::configureUsing(fn (DeleteAction $action) => $action->outlined());
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('COG Audio Ministry')
            // Closure: asset() must run per request, after HTTPS / trusted proxies are known (an eager call froze http://).
            ->brandLogo(fn (): ?string => file_exists(public_path('images/logo.png')) ? asset('images/logo.png') : null)
            ->brandLogoHeight('3rem')
            // Admin nav fix (2026-12-07, V14 mix): Filament's own top bar and sidebar are off. Every panel page renders the one admin
            // navigation (x-admin-nav, BODY_START hook below), the same component as /roster and /dashboard. Its items still come from
            // this panel's navigation (App\Support\AdminNavigation reads Filament::getNavigation()), so groups and permissions stay here.
            // That shared nav is the pill top bar + bottom bar, so ->sidebarCollapsibleOnDesktop() is not used (it would
            // bring back Filament's own sidebar as a second menu). V14 radius / shadow / scrim tokens: admin-skin.css section 1.
            ->topbar(false)
            ->navigation(false)
            // Brand skin (brain/Features/admin-panel-restyle.md): Tailwind Sky = the brand blues (600 primary, 700 button,
            // 500 signal, 400 dark primary), Slate = the brand inks. Self-hosted fonts come from tokens.css via the skin.
            // Status colours (accounts Platinum): blue = good / done, dark ink = needs action, grey = neutral, dark red = problem.
            // Never green, amber or orange: "warning" is Slate, and admin-skin.css section 9 makes it bold ink with a thick edge.
            ->colors([
                'primary' => Color::Sky,
                'gray' => Color::Slate,
                'success' => Color::Sky,
                'info' => Color::Sky,
                'warning' => Color::Slate,
                'danger' => Color::Red,
            ])
            ->font('Schibsted Grotesk', provider: LocalFontProvider::class)
            ->monoFont('JetBrains Mono', provider: LocalFontProvider::class)
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn () => view('filament.head'))
            // The scoped Tailwind build: the /admin home partials and the admin navigation (components/admin-nav) on every page.
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn () => app(Vite::class)('resources/css/filament/admin-home.css'))
            // The announcement form's preview draws the post with the members' own styles (every rule starts with .mh).
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn () => app(Vite::class)('resources/css/member-home.css'), scopes: [CreateAnnouncement::class, EditAnnouncement::class])
            // The one admin navigation (top row, bottom bar, More and Add pop-ups) on every panel page except the login page.
            ->renderHook(PanelsRenderHook::BODY_START, fn () => auth()->check() ? Blade::render('<x-admin-nav />') : '')
            // The opening intro when the Android/iPhone app opens on the admin panel (components/immersive/intro).
            ->renderHook(PanelsRenderHook::BODY_START, fn () => Blade::render('<x-immersive.intro app-only />'))
            ->renderHook(PanelsRenderHook::PAGE_HEADER_HEADING_BEFORE, fn () => view('filament.page-kicker'))
            ->renderHook(PanelsRenderHook::BODY_END, fn () => view('filament.live-notices'))
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            // The /admin home is App\Filament\Pages\Overview (found by discoverPages): the design-locked overview, no widgets.
            // The admin menu (owner-approved 2026-12-04; the admin shell partials use the same names). Top, no group:
            // Overview, Week board, Join applications, Members, Announcements, Reports (navigationSort 1-6 on each page/resource).
            // Then the groups below, in this order; each resource sets its own navigationGroup + navigationSort.
            // Week board is the Blade page /roster, so it is a plain link item here (the only custom item).
            ->navigationGroups([
                NavigationGroup::make('Roster'),
                NavigationGroup::make('Gear & Training'),
                NavigationGroup::make('Setup')->collapsed(),
                NavigationGroup::make('Help'),
            ])
            ->navigationItems([
                NavigationItem::make('week-board')
                    ->label(fn () => __('terms.admin_home.week_board'))
                    ->url(fn () => route('roster.board'))
                    ->icon(Heroicon::OutlinedCalendarDays)
                    ->sort(2)
                    ->visible(fn () => (bool) auth()->user()?->can('viewAny', Event::class)),
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            ->middleware([
                SecurityHeaders::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                TrackSignedInDevice::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            // Account settings (language, theme, emails) live on the member-side /settings page.
            ->userMenuItems([
                'settings' => Action::make('settings')
                    ->label(fn () => __('settings.link'))
                    ->url(fn () => route('settings.edit'))
                    ->icon(Heroicon::OutlinedAdjustmentsHorizontal),
                'report-problem' => Action::make('report-problem')
                    ->label('Report a problem')
                    ->url(fn () => route('problem-report.create'))
                    ->icon(Heroicon::OutlinedExclamationCircle),
            ])
            ->authMiddleware([
                EnsurePasswordChanged::class,
                // Signed-in members get their dashboard and a friendly note, not a raw 403.
                RedirectNonAdminsFromPanel::class,
                Authenticate::class,
            ]);
    }
}
