<?php

namespace App\Cms\Filament\Pages;

use App\Core\Access\ChecksPagePermission;
use App\Website\Ddf\Models\DdfSyncRun;
use App\Website\Ddf\Models\DdfSyncState;
use App\Website\Ddf\Services\DdfConfigService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class DdfAuditLogPage extends Page
{
    use ChecksPagePermission;

    protected static function requiredModulePermission(): string
    {
        return 'admin.ddf';
    }
    protected string $view = 'filament.pages.ddf-audit-log';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::ClipboardDocumentList;
    protected static \UnitEnum|string|null $navigationGroup = 'Listings & DDF';

    protected static ?string $navigationLabel = 'Sync History & Audit Log';

    protected static ?string $title = 'DDF Synchronization History, Errors & Audit Log';

    protected static ?int $navigationSort = 8;

    public string $filter_type = 'all'; // all, audit, sync, error
    public ?int $selected_run_id = null;
    public ?DdfSyncRun $selected_run = null;

    public function selectRun(int $id): void
    {
        $this->selected_run_id = $id;
        $this->selected_run = DdfSyncRun::find($id);
    }

    public function clearSelectedRun(): void
    {
        $this->selected_run_id = null;
        $this->selected_run = null;
    }

    public function getRunsProperty()
    {
        $query = DdfSyncRun::latest('started_at');

        if ($this->filter_type === 'audit') {
            $query->where('operation_type', 'admin_audit');
        } elseif ($this->filter_type === 'sync') {
            $query->whereIn('operation_type', ['initial_import', 'incremental_sync', 'reconciliation']);
        } elseif ($this->filter_type === 'error') {
            $query->where('status', 'failed');
        }

        return $query->paginate(20);
    }

    // Stalled-lock recovery modal state
    public bool $show_unlock_modal = false;
    public string $unlock_reason = '';
    public ?int $stalled_job_id = null;
    public ?string $stalled_job_started = null;

    /**
     * Request lock recovery: validates that no active job is currently running.
     */
    public function openUnlockModal(): void
    {
        $runningRun = DdfSyncRun::where('status', 'running')->latest('started_at')->first();

        // Active job protection: if a run started within the last 15 minutes, forbid clearing
        if ($runningRun && $runningRun->started_at && $runningRun->started_at->greaterThan(now()->subMinutes(15))) {
            $minutesAgo = $runningRun->started_at->diffInMinutes(now());
            Notification::make()
                ->title('Active Synchronization in Progress')
                ->body("Cannot clear lock: Operation #{$runningRun->id} ({$runningRun->operation_type}) started {$minutesAgo} minute(s) ago and is actively processing. Terminating or overriding active jobs is forbidden to prevent concurrent synchronization and data corruption.")
                ->danger()
                ->send();
            return;
        }

        $this->stalled_job_id = $runningRun?->id;
        $this->stalled_job_started = $runningRun?->started_at?->diffForHumans();
        $this->unlock_reason = '';
        $this->show_unlock_modal = true;
    }

    public function closeUnlockModal(): void
    {
        $this->show_unlock_modal = false;
        $this->unlock_reason = '';
    }

    /**
     * Execute lock recovery with explicit confirmation and mandatory reason.
     */
    public function confirmUnlockSyncState(DdfConfigService $configService): void
    {
        if (empty(trim($this->unlock_reason))) {
            Notification::make()
                ->title('Justification Reason Required')
                ->body('You must enter an explicit reason explaining why the synchronization lock is being cleared.')
                ->danger()
                ->send();
            return;
        }

        // Re-confirm no active job started within the last 15 minutes
        $runningRun = DdfSyncRun::where('status', 'running')->latest('started_at')->first();
        if ($runningRun && $runningRun->started_at && $runningRun->started_at->greaterThan(now()->subMinutes(15))) {
            Notification::make()
                ->title('Active Job Running')
                ->body('An active operation started within the last 15 minutes. Lock cannot be cleared.')
                ->danger()
                ->send();
            $this->show_unlock_modal = false;
            return;
        }

        // If a stalled run existed (>15 min ago), mark it failed
        if ($runningRun) {
            $adminEmail = auth()->user()?->email ?? 'Admin Operator';
            $runningRun->update([
                'status' => 'failed',
                'completed_at' => now(),
                'error_message' => "Stalled job manually reset by administrator ({$adminEmail}): {$this->unlock_reason}",
            ]);
        }

        $state = DdfSyncState::first();
        if ($state) {
            $state->update(['status' => 'idle']);
        }

        $configService->logAdminAction('sync_lock_cleared', [
            'reason' => trim($this->unlock_reason),
            'stalled_run_id' => $runningRun?->id,
            'stalled_started_at' => $runningRun?->started_at?->toIso8601String(),
            'admin_name' => auth()->user()?->name ?? 'Admin Operator',
            'admin_email' => auth()->user()?->email ?? 'admin@housing365.ca',
            'ip_address' => request()->ip() ?? '127.0.0.1',
        ]);

        $this->show_unlock_modal = false;
        $this->unlock_reason = '';

        Notification::make()
            ->title('Sync Lock Cleared')
            ->body('Synchronization lock state has been returned to idle and recorded in the audit log.')
            ->success()
            ->send();
    }

    /**
     * Backward-compatible helper method.
     */
    public function unlockSyncState(DdfConfigService $configService, ?string $reason = null): void
    {
        if ($reason !== null && trim($reason) !== '') {
            $this->unlock_reason = trim($reason);
            $this->confirmUnlockSyncState($configService);
            return;
        }

        $this->openUnlockModal();
    }
}
