<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Overview;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\RedirectNonAdminsFromPanel;
use App\Http\Middleware\SecurityHeaders;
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
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    /** Every admin table turns into stacked cards on phones (title, sub line, tag, button; styled in admin-skin.css section 10). */
    public function boot(): void
    {
        Table::configureUsing(fn (Table $table) => $table->stackedOnMobile());

        // Filament always shows a count chip on the "Filters" button, even "0". Mark the button when no filter is on so the
        // skin can hide the chip (admin-skin.css section 13).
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
            ->login()
            ->brandName('COG Audio Ministry')
            // Closure: asset() must run per request, after HTTPS / trusted proxies are known (an eager call froze http://).
            ->brandLogo(fn (): ?string => file_exists(public_path('images/logo.png')) ? asset('images/logo.png') : null)
            ->brandLogoHeight('3rem')
            // Admin restyle v2 (brain/Reports/admin-restyle-v2.md): no top bar, like the design lock. The sidebar holds the brand, the menu,
            // "View homepage as visitor" and the user menu (Filament moves it there); below PC size the rail / bottom bar take over.
            ->topbar(false)
            ->sidebarWidth('13.75rem')
            // Brand skin (brain/Features/admin-panel-restyle.md): Tailwind Sky = the brand blues (600 primary, 700 button,
            // 500 signal, 400 dark primary), Slate = the brand inks. Self-hosted fonts come from tokens.css via the skin.
            // Status colours (admin restyle v2, same as the admin home tags): blue = good / done, orange = needs action, grey = neutral,
            // dark red = problem. Never green or amber. The soft pill look is in admin-skin.css (section 9), using the brand tokens.
            ->colors([
                'primary' => Color::Sky,
                'gray' => Color::Slate,
                'success' => Color::Sky,
                'info' => Color::Sky,
                'warning' => Color::Orange,
                'danger' => Color::Red,
            ])
            ->font('Schibsted Grotesk', provider: LocalFontProvider::class)
            ->monoFont('JetBrains Mono', provider: LocalFontProvider::class)
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn () => view('filament.head'))
            // The scoped Tailwind build: the /admin home partials and the tablet rail / phone bottom bar (filament/mobile-nav) on every page.
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn () => app(Vite::class)('resources/css/filament/admin-home.css'))
            ->renderHook(PanelsRenderHook::SIDEBAR_LOGO_AFTER, fn () => view('filament.brand-where'))
            ->renderHook(PanelsRenderHook::SIDEBAR_FOOTER, fn () => view('filament.sidebar-footer'))
            ->renderHook(PanelsRenderHook::LAYOUT_START, fn () => view('filament.mobile-nav'))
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
            ])
            ->authMiddleware([
                EnsurePasswordChanged::class,
                // Signed-in members get their dashboard and a friendly note, not a raw 403.
                RedirectNonAdminsFromPanel::class,
                Authenticate::class,
            ]);
    }
}
