<?php

namespace App\Crm\Filament;

use App\Crm\Filament\Widgets\CrmKpiStatsWidget;
use App\Crm\Filament\Widgets\RecentOperationsWidget;
use App\Core\Access\EnsureActiveStaffAccess;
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

class CrmPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('crm')
            ->path('crm')
            ->when(filled(config('domains.crm')), fn (Panel $panel): Panel => $panel->domain(config('domains.crm')))
            ->login()
            ->passwordReset()
            ->revealablePasswords()
            ->brandName('Housing 365 CRM')
            ->brandLogo(fn () => view('components.brand-logo', ['variant' => 'light', 'badge' => 'CRM']))
            ->brandLogoHeight('auto')
            ->favicon(asset('favicon-32x32.png'))
            ->colors([
                'primary' => Color::Cyan,
            ])
            ->navigationGroups([
                'Pipeline & Comms',
                'Property Operations',
                'Accounting',
                'Transactions & Vault',
                'Administration',
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => Blade::render('@include("filament.custom-theme")')
            )
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn (): string => Blade::render('<div style="display: inline-flex; align-items: center; gap: 0.5rem; margin-right: 0.75rem;">' . (auth()->user()?->hasAnyAdminModulePermission() ? '<a href="' . url('/admin') . '" style="font-size: 0.75rem; font-weight: 700; color: #03234B; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.35rem 0.75rem; background: #F1F5F9; border-radius: 0.5rem; border: 1px solid #CBD5E1;"><i class="fa-solid fa-sliders" style="font-size: 11px; color: #00AEEF;"></i><span>CMS Admin</span></a>' : '') . '<a href="' . url('/') . '" target="_blank" style="font-size: 0.75rem; font-weight: 700; color: #00AEEF; text-decoration: none; display: inline-flex; align-items: center; gap: 0.35rem; padding: 0.35rem 0.75rem; background: rgba(0, 174, 239, 0.1); border-radius: 0.5rem; border: 1px solid rgba(0, 174, 239, 0.2);"><i class="fa-solid fa-arrow-up-right-from-square" style="font-size: 11px;"></i><span>Website</span></a></div>')
            )
            ->discoverResources(in: app_path('Crm/Filament/Resources'), for: 'App\\Crm\\Filament\\Resources')
            ->discoverResources(in: app_path('Crm/Leasing/Filament/Resources'), for: 'App\\Crm\\Leasing\\Filament\\Resources')
            ->discoverResources(in: app_path('Crm/Accounting/Filament/Resources'), for: 'App\\Crm\\Accounting\\Filament\\Resources')
            ->discoverResources(in: app_path('Crm/Transactions/Filament/Resources'), for: 'App\\Crm\\Transactions\\Filament\\Resources')
            ->discoverResources(in: app_path('Crm/Esign/Filament/Resources'), for: 'App\\Crm\\Esign\\Filament\\Resources')
            ->discoverResources(in: app_path('Crm/Mailbox/Filament/Resources'), for: 'App\\Crm\\Mailbox\\Filament\\Resources')
            ->discoverResources(in: app_path('Crm/Contacts/Filament/Resources'), for: 'App\\Crm\\Contacts\\Filament\\Resources')
            ->discoverPages(in: app_path('Crm/Filament/Pages'), for: 'App\\Crm\\Filament\\Pages')
            ->discoverPages(in: app_path('Crm/Mailbox/Filament/Pages'), for: 'App\\Crm\\Mailbox\\Filament\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Crm/Filament/Widgets'), for: 'App\\Crm\\Filament\\Widgets')
            ->widgets([
                CrmKpiStatsWidget::class,
                RecentOperationsWidget::class,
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
                EnsureActiveStaffAccess::class . ':crm',
                Authenticate::class,
            ]);
    }
}
