<?php

namespace App\Portal\Filament;

use App\Portal\Filament\Pages\Auth\PortalRegister;
use App\Portal\Filament\Widgets\PortalOverviewWidget;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class PortalPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('portal')
            ->path('portal')
            ->when(filled(config('domains.portal')), fn (Panel $panel): Panel => $panel->domain(config('domains.portal')))
            ->login()
            ->registration(PortalRegister::class)
            ->passwordReset()
            ->revealablePasswords()
            ->brandName('Housing 365 Portal')
            ->brandLogo(fn () => view('components.brand-logo', ['variant' => 'light', 'badge' => 'PORTAL']))
            ->brandLogoHeight('auto')
            ->favicon(asset('favicon-32x32.png'))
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
            ->discoverResources(in: app_path('Portal/Filament/Resources'), for: 'App\\Portal\\Filament\\Resources')
            ->discoverPages(in: app_path('Portal/Filament/Pages'), for: 'App\\Portal\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Portal/Filament/Widgets'), for: 'App\\Portal\\Filament\\Widgets')
            ->widgets([
                PortalOverviewWidget::class,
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
