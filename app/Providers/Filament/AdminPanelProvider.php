<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;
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
            ->brandName('Housing 365')
            ->brandLogo(new \Illuminate\Support\HtmlString('<div style="display: inline-flex; align-items: center; gap: 0.65rem; font-family: \'Plus Jakarta Sans\', sans-serif; font-weight: 800; font-size: 1.2rem; color: #03234B; letter-spacing: -0.025em;"><span style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; border-radius: 8px; background: linear-gradient(135deg, #00AEEF 0%, #0088CC 100%); color: #FFFFFF; font-size: 14px; box-shadow: 0 2px 8px rgba(0, 174, 239, 0.35); flex-shrink: 0;"><i class=\"fa-solid fa-house\"></i></span><span>Housing<span style=\"color: #00AEEF;\">365</span></span></div>'))
            ->brandLogoHeight('2rem')
            ->colors([
                'primary' => Color::Cyan,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => Blade::render('@include("filament.custom-theme")')
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn (): string => Blade::render('<a href="' . url('/') . '" target="_blank" style="margin-right: 1rem; font-size: 0.75rem; font-weight: 700; color: #00AEEF; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.35rem 0.75rem; background: rgba(0, 174, 239, 0.1); border-radius: 0.5rem; border: 1px solid rgba(0, 174, 239, 0.2);"><i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 11px;"></i><span>View Website</span></a>')
            )
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                \App\Filament\Widgets\StatsOverviewWidget::class,
                \App\Filament\Widgets\AnalyticsStatusWidget::class,
                \App\Filament\Widgets\RecentInquiriesWidget::class,
                \App\Filament\Widgets\InquiriesChartWidget::class,
                AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }
}
