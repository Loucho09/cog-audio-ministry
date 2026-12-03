<?php

namespace App\Providers\Filament;

use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\RedirectNonAdminsFromPanel;
use App\Http\Middleware\SecurityHeaders;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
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
            ->brandLogoHeight('2.5rem')
            ->colors([
                'primary' => Color::hex('#0284C7'),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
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
            // "View site as visitor" (App\Support\SitePreview): in the top bar on every page, and on the dashboard.
            ->renderHook(PanelsRenderHook::TOPBAR_END, fn () => view('filament.preview-site-link'))
            ->renderHook(PanelsRenderHook::CONTENT_START, fn () => view('filament.preview-site-card'), scopes: Dashboard::class)
            ->authMiddleware([
                EnsurePasswordChanged::class,
                // Signed-in members get their dashboard and a friendly note, not a raw 403.
                RedirectNonAdminsFromPanel::class,
                Authenticate::class,
            ]);
    }
}
