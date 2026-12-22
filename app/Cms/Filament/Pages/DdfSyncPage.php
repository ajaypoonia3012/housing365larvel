<?php

namespace App\Cms\Filament\Pages;

use App\Core\Access\ChecksPagePermission;
use App\Website\Ddf\Models\DdfProperty;
use App\Website\Ddf\Models\DdfSyncRun;
use App\Website\Ddf\Models\DdfSyncState;
use App\Core\Models\Setting;
use App\Website\Ddf\Services\DdfConfigService;
use App\Website\Ddf\Services\DdfReconciliationService;
use App\Website\Ddf\Services\DdfReplicationService;
use BackedEnum;
use Exception;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class DdfSyncPage extends Page
{
    use ChecksPagePermission;

    protected static function requiredModulePermission(): string
    {
        return 'admin.ddf';
    }
    protected string $view = 'filament.pages.ddf-sync';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ArrowPath;
    protected static \UnitEnum|string|null $navigationGroup = 'Listings & DDF';

    protected static ?string $navigationLabel = 'Feed Synchronization';

    protected static ?string $title = 'DDF® Feed Synchronization & Reconciliation';

    protected static ?int $navigationSort = 4;

    public int $batch_size = 50;
    public bool $is_syncing = false;

    // Force override modal / form state
    public bool $show_force_modal = false;
    public string $force_reason = '';
    public int $anomaly_affected_count = 0;
    public string $anomaly_message = '';

    // Reconciliation preview data
    public ?array $reconcile_preview = null;

    public function mount(): void
    {
        // Initial state
    }

    public function getSyncStateProperty(): ?DdfSyncState
    {
        return DdfSyncState::first();
    }

    public function getRecentRunsProperty()
    {
        return DdfSyncRun::whereIn('operation_type', ['initial_import', 'incremental_sync', 'reconciliation'])
            ->latest('started_at')
            ->take(10)
            ->get();
    }

    /**
     * Trigger manual incremental sync with concurrency protection.
     */
    public function triggerSync(
        DdfReplicationService $replicationService,
        DdfConfigService $configService
    ): void {
        if (!$configService->isEnabled()) {
            Notification::make()
                ->title('Integration Disabled')
                ->body('DDF master integration is disabled in feature controls.')
                ->danger()
                ->send();
            return;
        }

        if (!$configService->isManualSyncAllowed()) {
            Notification::make()
                ->title('Manual Sync Disallowed')
                ->body('Manual synchronization is currently disallowed in DDF feature controls.')
                ->warning()
                ->send();
            return;
        }

        $syncState = DdfSyncState::first();
        if ($syncState && $syncState->status === 'running') {
            Notification::make()
                ->title('Sync Already in Progress')
                ->body('Another synchronization job is currently active. Overlapping runs are blocked.')
                ->warning()
                ->send();
            return;
        }

        $this->is_syncing = true;

        try {
            $run = $replicationService->runReplication(batchSize: $this->batch_size, isManual: true);

            $configService->logAdminAction('manual_sync_triggered', [
                'batch_size' => $this->batch_size,
                'sync_run_id' => $run->id,
                'processed' => $run->records_processed,
                'created' => $run->records_created,
                'updated' => $run->records_updated,
            ]);

            Notification::make()
                ->title('Sync Completed Successfully')
                ->body("Processed: {$run->records_processed} | Created: {$run->records_created} | Updated: {$run->records_updated}")
                ->success()
                ->send();
        } catch (Exception $e) {
            Notification::make()
                ->title('Sync Failed')
                ->body($e->getMessage())
                ->danger()
                ->send();
        } finally {
            $this->is_syncing = false;
        }
    }

    /**
     * Preview feed reconciliation against active master set.
     */
    public function previewReconciliation(
        DdfReconciliationService $reconciliationService,
        DdfConfigService $configService
    ): void {
        if (!$configService->isEnabled() || !$configService->isReconciliationEnabled()) {
            Notification::make()
                ->title('Reconciliation Disabled')
                ->body('Reconciliation is disabled in DDF feature controls.')
                ->warning()
                ->send();
            return;
        }

        try {
            $this->reconcile_preview = $reconciliationService->previewReconciliation();

            if ($this->reconcile_preview['is_anomaly']) {
                Notification::make()
                    ->title('Anomaly Warning Detected')
                    ->body($this->reconcile_preview['anomaly_message'] . ' Standard reconciliation will be aborted unless an explicit admin force override is supplied.')
                    ->warning()
                    ->send();
            } else {
                Notification::make()
                    ->title('Reconciliation Preview Ready')
                    ->body("Master keys: {$this->reconcile_preview['master_count']} | Affected listings to withdraw: {$this->reconcile_preview['affected_count']}")
                    ->info()
                    ->send();
            }
        } catch (Exception $e) {
            Notification::make()
                ->title('Preview Failed')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * Execute standard reconciliation (safeguarded against anomalies).
     */
    public function runReconciliation(
        DdfReconciliationService $reconciliationService,
        DdfConfigService $configService
    ): void {
        try {
            $run = $reconciliationService->reconcile(force: false);

            $configService->logAdminAction('reconciliation_executed', [
                'sync_run_id' => $run->id,
                'processed' => $run->records_processed,
                'withdrawn' => $run->records_removed,
            ]);

            Notification::make()
                ->title('Reconciliation Completed')
                ->body("Checked {$run->records_processed} active master records. Withdrawn: {$run->records_removed}")
                ->success()
                ->send();

            $this->reconcile_preview = null;
        } catch (Exception $e) {
            if (str_contains($e->getMessage(), 'suspiciously') || str_contains($e->getMessage(), 'empty master key set')) {
                // Open force override dialog with explicit affected count and reason requirement
                $this->anomaly_message = $e->getMessage();
                $this->anomaly_affected_count = DdfProperty::where('standard_status', 'Active')->count();
                $this->show_force_modal = true;

                Notification::make()
                    ->title('Reconciliation Blocked by Safety Guard')
                    ->body($e->getMessage())
                    ->warning()
                    ->send();
            } else {
                Notification::make()
                    ->title('Reconciliation Failed')
                    ->body($e->getMessage())
                    ->danger()
                    ->send();
            }
        }
    }

    /**
     * Execute force reconciliation with mandatory explicit reason and admin attribution.
     */
    public function executeForceReconciliation(
        DdfReconciliationService $reconciliationService,
        DdfConfigService $configService
    ): void {
        if (empty(trim($this->force_reason))) {
            Notification::make()
                ->title('Justification Reason Required')
                ->body('You must enter a detailed justification before forcing reconciliation.')
                ->danger()
                ->send();
            return;
        }

        try {
            $adminUser = auth()->user()?->email ?? 'Admin Operator';
            $run = $reconciliationService->reconcile(
                force: true,
                reason: $this->force_reason,
                adminUser: $adminUser
            );

            Notification::make()
                ->title('Force Reconciliation Completed')
                ->body("Audit recorded. Checked {$run->records_processed} records. Withdrawn: {$run->records_removed}")
                ->warning()
                ->send();

            $this->show_force_modal = false;
            $this->force_reason = '';
            $this->reconcile_preview = null;
        } catch (Exception $e) {
            Notification::make()
                ->title('Force Reconciliation Failed')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    /**
     * Toggle auto-sync pause/resume state.
     */
    public function toggleAutoSync(DdfConfigService $configService): void
    {
        $currentState = $configService->isAutoSyncEnabled();
        $newState = !$currentState;

        Setting::set('ddf_auto_sync_enabled', $newState ? '1' : '0', 'ddf_settings', 'boolean', 'DDF Background Scheduled Replication Enabled');

        $configService->logAdminAction('auto_sync_toggled', [
            'auto_sync_enabled' => $newState,
        ]);

        Notification::make()
            ->title($newState ? 'Automatic Synchronization Resumed' : 'Automatic Synchronization Paused')
            ->body($newState ? 'Scheduled background sync jobs are now active.' : 'Scheduled background sync jobs are paused.')
            ->success()
            ->send();
    }

    /**
     * Retry safe failed sync run by resetting feed watermark if needed.
     */
    public function retryFailedRun(DdfSyncState $syncState, DdfConfigService $configService): void
    {
        $state = DdfSyncState::first();
        if ($state) {
            $state->update(['status' => 'idle']);
        }

        $configService->logAdminAction('sync_state_reset', [
            'reason' => 'Admin manual unlock of idle/stalled sync state',
        ]);

        Notification::make()
            ->title('Sync State Reset')
            ->body('Synchronization lock cleared. You may now trigger a fresh sync run.')
            ->success()
            ->send();
    }
}
