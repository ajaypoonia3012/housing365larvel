<?php

namespace App\Cms\Filament;

use App\Core\Access\EnsureActiveStaffAccess;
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
            ->when(filled(config('domains.cms')), fn (Panel $panel): Panel => $panel->domain(config('domains.cms')))
            ->login()
            ->passwordReset()
            ->revealablePasswords()
            ->brandName('Housing 365')
            ->brandLogo(fn () => view('components.brand-logo', ['variant' => 'light', 'badge' => 'CMS']))
            ->brandLogoHeight('auto')
            ->favicon(asset('favicon-32x32.png'))
            ->colors([
                'primary' => Color::Cyan,
            ])
            ->navigationGroups([
                'Listings & DDF',
                'Leads & Hiring',
                'Site Content',
                'System',
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => Blade::render('@include("filament.custom-theme")')
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn (): string => Blade::render('<div style="display: inline-flex; align-items: center; gap: 0.5rem; margin-right: 0.75rem;">' . (auth()->user()?->hasAnyCrmModulePermission() ? '<a href="' . url('/crm') . '" style="font-size: 0.75rem; font-weight: 700; color: #03234B; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.35rem 0.75rem; background: #F1F5F9; border-radius: 0.5rem; border: 1px solid #CBD5E1;"><i class="fa-solid fa-building-shield" style="font-size: 11px; color: #00AEEF;"></i><span>CRM</span></a>' : '') . '<a href="' . url('/') . '" target="_blank" style="font-size: 0.75rem; font-weight: 700; color: #00AEEF; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.35rem 0.75rem; background: rgba(0, 174, 239, 0.1); border-radius: 0.5rem; border: 1px solid rgba(0, 174, 239, 0.2);"><i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 11px;"></i><span>View Website</span></a></div>')
            )
            ->discoverResources(in: app_path('Cms/Filament/Resources'), for: 'App\\Cms\\Filament\\Resources')
            ->discoverPages(in: app_path('Cms/Filament/Pages'), for: 'App\\Cms\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Cms/Filament/Widgets'), for: 'App\\Cms\\Filament\\Widgets')
            ->widgets([
                \App\Cms\Filament\Widgets\StatsOverviewWidget::class,
                \App\Cms\Filament\Widgets\AnalyticsStatusWidget::class,
                \App\Cms\Filament\Widgets\RecentInquiriesWidget::class,
                \App\Cms\Filament\Widgets\InquiriesChartWidget::class,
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
                EnsureActiveStaffAccess::class . ':admin',
                Authenticate::class,
            ]);
    }
}
