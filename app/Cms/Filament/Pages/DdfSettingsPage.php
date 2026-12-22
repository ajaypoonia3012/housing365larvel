<?php

namespace App\Cms\Filament\Pages;

use App\Core\Access\ChecksPagePermission;
use App\Core\Models\Setting;
use App\Website\Ddf\Services\DdfConfigService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

class DdfSettingsPage extends Page
{
    use ChecksPagePermission;

    protected static function requiredModulePermission(): string
    {
        return 'admin.ddf';
    }
    protected string $view = 'filament.pages.ddf-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::AdjustmentsHorizontal;
    protected static \UnitEnum|string|null $navigationGroup = 'Listings & DDF';

    protected static ?string $navigationLabel = 'General Settings & Controls';

    protected static ?string $title = 'DDF Feature Controls & General Settings';

    protected static ?int $navigationSort = 3;

    // Feature toggles (default false / off)
    public bool $ddf_enabled = false;
    public bool $ddf_publication_enabled = false;
    public bool $ddf_leads_enabled = false;
    public bool $ddf_analytics_enabled = false;
    public bool $ddf_auto_sync_enabled = false;
    public bool $ddf_manual_sync_allowed = false;
    public bool $ddf_reconciliation_enabled = false;

    // Environment & Legal Governance
    public string $ddf_environment = 'test';
    public bool $ddf_agreement_confirmed = false;
    public bool $ddf_feed_access_confirmed = false;
    public ?string $ddf_approval_reference = null;
    public ?string $ddf_approved_by = null;
    public ?string $ddf_approved_at = null;

    // Safeguards & Schedules
    public int $ddf_reconcile_min_records = 10;
    public float $ddf_reconcile_max_drop_ratio = 0.50;
    public int $ddf_sync_interval_hours = 4;

    public function mount(DdfConfigService $configService): void
    {
        $this->ddf_enabled = $configService->isEnabled();
        $this->ddf_publication_enabled = $configService->isPublicationEnabled();
        $this->ddf_leads_enabled = $configService->isLeadsEnabled();
        $this->ddf_analytics_enabled = $configService->isAnalyticsEnabled();
        $this->ddf_auto_sync_enabled = $configService->isAutoSyncEnabled();
        $this->ddf_manual_sync_allowed = $configService->isManualSyncAllowed();
        $this->ddf_reconciliation_enabled = $configService->isReconciliationEnabled();

        $this->ddf_environment = $configService->getEnvironment();
        $this->ddf_agreement_confirmed = $configService->isAgreementConfirmed();
        $this->ddf_feed_access_confirmed = $configService->isFeedAccessConfirmed();
        $this->ddf_approval_reference = $configService->getApprovalReference();
        $this->ddf_approved_by = $configService->getApprovedBy();
        $this->ddf_approved_at = $configService->getApprovedAt();

        $this->ddf_reconcile_min_records = $configService->getReconcileMinRecords();
        $this->ddf_reconcile_max_drop_ratio = $configService->getReconcileMaxDropRatio();
        $this->ddf_sync_interval_hours = $configService->getSyncIntervalHours();
    }

    public function save(DdfConfigService $configService): void
    {
        $this->validate([
            'ddf_environment' => 'required|in:test,production',
            'ddf_reconcile_min_records' => 'required|integer|min:1|max:10000',
            'ddf_reconcile_max_drop_ratio' => 'required|numeric|min:0.05|max:0.95',
            'ddf_sync_interval_hours' => 'required|integer|min:1|max:48',
            'ddf_approval_reference' => 'nullable|string|max:100',
            'ddf_approved_by' => 'nullable|string|max:100',
            'ddf_approved_at' => 'nullable|string|max:50',
        ]);

        $hasApprovalRecord = $this->ddf_agreement_confirmed
            && $this->ddf_feed_access_confirmed
            && !empty(trim((string) $this->ddf_approval_reference));

        // Safety verification: Changing environment must NEVER automatically enable features.
        // In Production, live operations require verified credentials and an official CREA approval reference record.
        if ($this->ddf_environment === DdfConfigService::ENV_PRODUCTION) {
            $hasProdCredentials = $configService->hasCredentials(DdfConfigService::ENV_PRODUCTION);

            if (($this->ddf_enabled || $this->ddf_publication_enabled || $this->ddf_auto_sync_enabled || $this->ddf_manual_sync_allowed) && (!$hasApprovalRecord || !$hasProdCredentials)) {
                $blockReasons = [];
                if (!$hasProdCredentials) {
                    $blockReasons[] = 'Missing production credentials';
                }
                if (!$hasApprovalRecord) {
                    $blockReasons[] = 'Missing official CREA approval reference record';
                }

                Notification::make()
                    ->title('Production Activation Blocked')
                    ->body('Production operations cannot be enabled: ' . implode('; ', $blockReasons) . '. Features remain disabled for safety.')
                    ->danger()
                    ->send();

                $this->ddf_publication_enabled = false;
                $this->ddf_auto_sync_enabled = false;
                $this->ddf_manual_sync_allowed = false;
            }
        }

        Setting::set('ddf_enabled', $this->ddf_enabled ? '1' : '0', 'ddf_settings', 'boolean', 'Master DDF Integration Enabled');
        Setting::set('ddf_publication_enabled', $this->ddf_publication_enabled ? '1' : '0', 'ddf_settings', 'boolean', 'DDF Listing Publication Enabled');
        Setting::set('ddf_leads_enabled', $this->ddf_leads_enabled ? '1' : '0', 'ddf_settings', 'boolean', 'DDF Lead Transmission Enabled');
        Setting::set('ddf_analytics_enabled', $this->ddf_analytics_enabled ? '1' : '0', 'ddf_settings', 'boolean', 'DDF CREA Analytics Submission Enabled');
        Setting::set('ddf_auto_sync_enabled', $this->ddf_auto_sync_enabled ? '1' : '0', 'ddf_settings', 'boolean', 'DDF Background Scheduled Replication Enabled');
        Setting::set('ddf_manual_sync_allowed', $this->ddf_manual_sync_allowed ? '1' : '0', 'ddf_settings', 'boolean', 'DDF Admin Manual Sync Allowed');
        Setting::set('ddf_reconciliation_enabled', $this->ddf_reconciliation_enabled ? '1' : '0', 'ddf_settings', 'boolean', 'DDF Feed Reconciliation Enabled');

        Setting::set('ddf_environment', $this->ddf_environment, 'ddf_settings', 'text', 'Active DDF Environment');
        Setting::set('ddf_agreement_confirmed', $this->ddf_agreement_confirmed ? '1' : '0', 'ddf_settings', 'boolean', 'CREA Agreement Confirmed');
        Setting::set('ddf_feed_access_confirmed', $this->ddf_feed_access_confirmed ? '1' : '0', 'ddf_settings', 'boolean', 'CREA Feed Access Confirmed');

        $configService->saveApprovalRecord(
            $this->ddf_approval_reference,
            $this->ddf_approved_by,
            $this->ddf_approved_at
        );

        Setting::set('ddf_reconcile_min_records', (string) $this->ddf_reconcile_min_records, 'ddf_settings', 'integer', 'Reconciliation Anomaly Min Records');
        Setting::set('ddf_reconcile_max_drop_ratio', (string) $this->ddf_reconcile_max_drop_ratio, 'ddf_settings', 'float', 'Reconciliation Max Drop Ratio');
        Setting::set('ddf_sync_interval_hours', (string) $this->ddf_sync_interval_hours, 'ddf_settings', 'integer', 'Sync Interval in Hours');

        // Audit the change
        $configService->logAdminAction('settings_updated', [
            'environment' => $this->ddf_environment,
            'enabled' => $this->ddf_enabled,
            'publication' => $this->ddf_publication_enabled,
            'leads' => $this->ddf_leads_enabled,
            'analytics' => $this->ddf_analytics_enabled,
            'auto_sync' => $this->ddf_auto_sync_enabled,
            'manual_sync' => $this->ddf_manual_sync_allowed,
            'reconciliation' => $this->ddf_reconciliation_enabled,
            'has_verified_approval_record' => $hasApprovalRecord,
        ]);

        Notification::make()
            ->title('Settings Saved Successfully')
            ->body('DDF feature flags and governance controls have been updated.')
            ->success()
            ->send();
    }
}
