<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Overview;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\RedirectNonAdminsFromPanel;
use App\Http\Middleware\SecurityHeaders;
use App\Models\Event;
use Filament\Actions\Action;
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
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('COG Audio Ministry')
            ->brandLogo(file_exists(public_path('images/logo.png')) ? asset('images/logo.png') : null)
            ->brandLogoHeight('3rem')
            // Brand skin (brain/Features/admin-panel-restyle.md): Tailwind Sky = the brand blues (600 primary, 700 button,
            // 500 signal, 400 dark primary), Slate = the brand inks. Self-hosted fonts come from tokens.css via the skin.
            // Status colours are brand-only (brain/Decisions/simple-ux-principles.md): no green or amber anywhere,
            // so Filament's "success" badges use the Done blue and "warning" badges the Waiting grey. Danger stays red.
            ->colors([
                'primary' => Color::Sky,
                'gray' => Color::Slate,
                'success' => Color::Sky,
                'warning' => Color::Slate,
            ])
            ->font('Schibsted Grotesk', provider: LocalFontProvider::class)
            ->monoFont('JetBrains Mono', provider: LocalFontProvider::class)
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn () => view('filament.head'))
            ->renderHook(PanelsRenderHook::STYLES_AFTER, fn () => app(Vite::class)('resources/css/filament/admin-home.css'), scopes: Overview::class)
            ->renderHook(PanelsRenderHook::SIDEBAR_NAV_START, fn () => view('filament.brand-where'))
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
            // "View site as visitor" (App\Support\SitePreview): in the top bar on every page. The /admin home (Overview) has its own
            // "View homepage as visitor" link in its sidebar and More menu (design lock 2026-12-04).
            ->renderHook(PanelsRenderHook::TOPBAR_END, fn () => view('filament.preview-site-link'))
            ->authMiddleware([
                EnsurePasswordChanged::class,
                // Signed-in members get their dashboard and a friendly note, not a raw 403.
                RedirectNonAdminsFromPanel::class,
                Authenticate::class,
            ]);
    }
}
