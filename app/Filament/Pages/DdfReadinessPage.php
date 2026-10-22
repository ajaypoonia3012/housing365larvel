<?php

namespace App\Filament\Pages;

use App\Models\Ddf\DdfSyncRun;
use App\Services\Ddf\DdfAuthenticationService;
use App\Services\Ddf\DdfReadinessService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class DdfReadinessPage extends Page
{
    protected string $view = 'filament.pages.ddf-readiness';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ShieldCheck;

    protected static \UnitEnum|string|null $navigationGroup = 'DDF Management';

    protected static ?string $navigationLabel = 'Overview & Readiness';

    protected static ?string $title = 'DDF® Overview & Readiness Dashboard';

    protected static ?int $navigationSort = 1;

    public array $report = [];
    public array $inventory = [];

    public function mount(DdfReadinessService $readinessService): void
    {
        $this->refreshData($readinessService);
    }

    public function refreshData(DdfReadinessService $readinessService): void
    {
        $this->report = $readinessService->getReadinessReport();
        $this->inventory = $readinessService->getInventorySummary();
    }

    public function getRecentSyncRunsProperty()
    {
        return DdfSyncRun::whereIn('operation_type', ['initial_import', 'incremental_sync', 'reconciliation'])
            ->latest('started_at')
            ->take(5)
            ->get();
    }

    public function getRecentAuditRunsProperty()
    {
        return DdfSyncRun::where('operation_type', 'admin_audit')
            ->latest('started_at')
            ->take(5)
            ->get();
    }

    public function getRecentRunsProperty()
    {
        return DdfSyncRun::latest('started_at')->take(10)->get();
    }

    public function testAuth(
        DdfAuthenticationService $authService,
        DdfReadinessService $readinessService
    ): void {
        $result = $authService->testAuthentication();
        $this->refreshData($readinessService);

        if ($result['success']) {
            Notification::make()
                ->title('Authentication Successful')
                ->body('OAuth 2.0 handshake succeeded with CREA Identity server.')
                ->success()
                ->send();
        } else {
            Notification::make()
                ->title('Authentication Test Failed')
                ->body($result['message'])
                ->danger()
                ->send();
        }
    }
}
