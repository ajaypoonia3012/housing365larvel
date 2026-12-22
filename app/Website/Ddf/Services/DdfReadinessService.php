<?php

namespace App\Website\Ddf\Services;

use App\Website\Ddf\Models\DdfProperty;
use App\Website\Ddf\Models\DdfSyncRun;
use App\Website\Ddf\Models\DdfSyncState;
use App\Core\Models\Setting;
use Illuminate\Support\Facades\Config;

class DdfReadinessService
{
    public function __construct(
        protected ?DdfConfigService $configService = null
    ) {
        $this->configService = $configService ?? app(DdfConfigService::class);
    }

    /**
     * Get a comprehensive readiness evaluation of the DDF integration.
     *
     * @return array<string, array{status: string, label: string, detail: string, passed: bool}>
     */
    public function getReadinessReport(): array
    {
        $enabled = $this->configService->isEnabled();
        $hasCredentials = $this->configService->hasCredentials();
        $environment = $this->configService->getEnvironment();

        // Verification of agreement and feed authorization with verified approval record
        $agreementConfirmed = $this->configService->isAgreementConfirmed();
        $feedAccessConfirmed = $this->configService->isFeedAccessConfirmed();
        $hasApprovalRecord = $this->configService->hasVerifiedApprovalRecord();
        $approvalReference = $this->configService->getApprovalReference();
        $lastAuthTest = Setting::get('ddf_last_auth_test_status', 'not_tested'); // passed, failed, not_tested
        $lastAuthTime = Setting::get('ddf_last_auth_test_time');

        // Attribution configuration check
        $attributionConfig = Config::get('ddf.attribution', []);
        $attributionComplete = !empty($attributionConfig['powered_by_text'])
            && !empty($attributionConfig['powered_by_url'])
            && !empty($attributionConfig['data_source_text'])
            && !empty($attributionConfig['trademark_disclaimer']);

        $autoSyncEnabled = $this->configService->isAutoSyncEnabled();
        $manualSyncAllowed = $this->configService->isManualSyncAllowed();
        $leadsEnabled = $this->configService->isLeadsEnabled();
        $analyticsEnabled = $this->configService->isAnalyticsEnabled();
        $publicationEnabled = $this->configService->isPublicationEnabled();
        $reconciliationEnabled = $this->configService->isReconciliationEnabled();

        $isProduction = ($environment === DdfConfigService::ENV_PRODUCTION);

        // Operational readiness check: Master switch + Credentials + Verified Approval (in prod) + Auth Handshake
        $operationalBlockedReasons = [];
        if (!$enabled) {
            $operationalBlockedReasons[] = 'Master DDF® switch is toggled OFF';
        }
        if (!$hasCredentials) {
            $operationalBlockedReasons[] = "CREA API credentials are not configured for [{$environment}] environment";
        }
        if (!$agreementConfirmed) {
            $operationalBlockedReasons[] = 'CREA DDF® legal feed agreement has not been officially confirmed on file';
        }
        if (!$feedAccessConfirmed) {
            $operationalBlockedReasons[] = 'CREA DDF® feed access has not been confirmed for this website category';
        }
        if ($isProduction && !$hasApprovalRecord) {
            $operationalBlockedReasons[] = 'Production operations require an official CREA approval reference record on file';
        }
        if ($lastAuthTest !== 'passed') {
            $operationalBlockedReasons[] = 'Live authentication handshake test has not passed';
        }

        $isOperational = empty($operationalBlockedReasons);

        // Publication readiness: Requires ALL operational prerequisites + Attribution + Publication Flag
        $publicationBlockedReasons = $operationalBlockedReasons;
        if (!$attributionComplete) {
            $publicationBlockedReasons[] = 'Attribution and trademark disclaimers are incomplete';
        }
        if (!$publicationEnabled) {
            $publicationBlockedReasons[] = 'Listing publication flag is disabled';
        }

        $publicationReady = empty($publicationBlockedReasons);

        return [
            'master_switch' => [
                'label' => 'Master Integration Switch',
                'status' => $enabled ? 'Toggled ON' : 'Toggled OFF',
                'detail' => $enabled
                    ? 'Master switch is toggled ON. Execution remains strictly contingent on server-side readiness gates.'
                    : 'Master switch is OFF. Module is safely dormant in pre-approval isolation; public site and background jobs remain unaffected.',
                'passed' => $enabled,
            ],
            'operational_readiness' => [
                'label' => 'Actual Operational Readiness',
                'status' => $isOperational ? 'OPERATIONAL' : ($enabled ? 'BLOCKED BY READINESS GATES' : 'DORMANT (Pre-Approval Mode)'),
                'detail' => $isOperational
                    ? 'All operational credentials, legal approvals, and authentication gates have passed.'
                    : ($enabled
                        ? 'Master switch is ON, but integration cannot execute until server-side gates pass: ' . implode('; ', $operationalBlockedReasons)
                        : 'Integration is dormant. All outbound API requests and feed operations are strictly blocked.'),
                'passed' => $isOperational,
                'blocked_reasons' => $operationalBlockedReasons,
            ],
            'credentials' => [
                'label' => 'CREA Credentials',
                'status' => $hasCredentials ? 'Configured' : 'Not Configured',
                'detail' => $hasCredentials ? "Client ID & encrypted secret configured for [{$environment}] environment" : 'No credentials supplied. Normal for pre-approval state.',
                'passed' => $hasCredentials,
            ],
            'auth_test' => [
                'label' => 'Authentication Test',
                'status' => ucfirst(str_replace('_', ' ', $lastAuthTest)),
                'detail' => match ($lastAuthTest) {
                    'passed' => 'OAuth 2.0 handshake succeeded',
                    'failed' => 'OAuth 2.0 handshake failed with CREA Identity server',
                    default => 'Not tested (Requires credentials and explicit admin action)',
                },
                'passed' => $lastAuthTest === 'passed',
            ],
            'agreement' => [
                'label' => 'CREA Legal Agreement',
                'status' => $hasApprovalRecord ? 'Verified on File' : ($agreementConfirmed ? ($isProduction ? 'Incomplete (Pending Approval Record)' : 'Confirmed (Sandbox)') : 'Not Confirmed'),
                'detail' => $hasApprovalRecord
                    ? "Executed DDF® Agreement verified on file (Ref: {$approvalReference})"
                    : ($agreementConfirmed
                        ? ($isProduction
                            ? 'Agreement confirmation indicated, but official CREA approval reference record is missing. Production operations remain strictly blocked.'
                            : 'Test sandbox agreement confirmed.')
                        : 'No executed agreement confirmed. Live operations strictly blocked.'),
                'passed' => $isProduction ? $hasApprovalRecord : $agreementConfirmed,
            ],
            'feed_access' => [
                'label' => 'Feed Access Authorization',
                'status' => $hasApprovalRecord ? 'Verified Provisioned' : ($feedAccessConfirmed ? ($isProduction ? 'Incomplete (Pending Approval Record)' : 'Confirmed (Sandbox)') : 'Not Confirmed'),
                'detail' => $hasApprovalRecord
                    ? 'Authorized for ' . Config::get('ddf.feed_type', 'National Shared Pool')
                    : ($feedAccessConfirmed
                        ? ($isProduction
                            ? 'Feed access indicated, but official CREA approval reference record is missing.'
                            : 'Test sandbox feed access confirmed.')
                        : 'Pending CREA eligibility approval and feed provisioning'),
                'passed' => $isProduction ? $hasApprovalRecord : $feedAccessConfirmed,
            ],
            'attribution' => [
                'label' => 'Attribution Configuration',
                'status' => $attributionComplete ? 'Complete' : 'Incomplete',
                'detail' => 'Powered by REALTOR.ca badge, link, source notice & CREA trademark disclaimers',
                'passed' => $attributionComplete,
            ],
            'auto_sync' => [
                'label' => 'Automatic Synchronization',
                'status' => $autoSyncEnabled ? 'Enabled' : 'Disabled',
                'detail' => $autoSyncEnabled ? 'Background scheduled replication is active' : 'Scheduled background sync is paused/disabled',
                'passed' => $autoSyncEnabled,
            ],
            'manual_sync' => [
                'label' => 'Manual Synchronization',
                'status' => $manualSyncAllowed ? 'Allowed' : 'Disallowed',
                'detail' => $manualSyncAllowed ? 'Admins can trigger on-demand sync from panel' : 'Manual sync button locked in pre-approval mode',
                'passed' => $manualSyncAllowed,
            ],
            'reconciliation' => [
                'label' => 'Feed Reconciliation',
                'status' => $reconciliationEnabled ? 'Enabled' : 'Disabled',
                'detail' => $reconciliationEnabled ? 'Master list comparison and withdrawn cleanup active' : 'Feed reconciliation disabled',
                'passed' => $reconciliationEnabled,
            ],
            'lead_config' => [
                'label' => 'Lead Handling',
                'status' => $leadsEnabled ? 'Enabled' : 'Disabled',
                'detail' => $leadsEnabled ? 'Direct agent lead routing enabled' : 'Disabled in pre-approval state (leads captured safely without external send)',
                'passed' => $leadsEnabled,
            ],
            'analytics_config' => [
                'label' => 'CREA Analytics',
                'status' => $analyticsEnabled ? 'Enabled' : 'Disabled',
                'detail' => $analyticsEnabled ? 'CREA event submission active' : 'Disabled in pre-approval state (events captured locally with disabled status)',
                'passed' => $analyticsEnabled,
            ],
            'publication_readiness' => [
                'label' => 'Listing Publication Readiness',
                'status' => $publicationReady ? 'PASSED (Ready to Publish)' : 'BLOCKED',
                'detail' => $publicationReady ? 'All legal, technical and compliance gates satisfied' : implode('; ', $publicationBlockedReasons),
                'passed' => $publicationReady,
                'blocked_reasons' => $publicationBlockedReasons,
            ],
        ];
    }

    /**
     * Check whether the DDF module is actually operational (not blocked by gates).
     */
    public function isOperational(): bool
    {
        $report = $this->getReadinessReport();
        return (bool) ($report['operational_readiness']['passed'] ?? false);
    }

    /**
     * Check whether DDF listings are legally and technically authorized to be displayed publicly.
     */
    public function isPublicationAllowed(): bool
    {
        $report = $this->getReadinessReport();
        return (bool) ($report['publication_readiness']['passed'] ?? false);
    }

    /**
     * Get summary counts and operational status for administration dashboard.
     */
    public function getInventorySummary(): array
    {
        $total = DdfProperty::count();
        $published = DdfProperty::published()->count();
        $active = DdfProperty::active()->count();
        $withdrawn = DdfProperty::where('standard_status', 'Withdrawn')->count();

        // Actual feed synchronization runs (excluding admin audit events)
        $actualSyncTypes = ['initial_import', 'incremental_sync', 'reconciliation'];
        $lastActualSync = DdfSyncRun::whereIn('operation_type', $actualSyncTypes)
            ->latest('started_at')
            ->first();

        $lastSuccessfulSync = DdfSyncRun::where('status', 'completed')
            ->whereIn('operation_type', $actualSyncTypes)
            ->latest('completed_at')
            ->first();

        $lastAdminAudit = DdfSyncRun::where('operation_type', 'admin_audit')
            ->latest('started_at')
            ->first();

        $latestError = DdfSyncRun::where('status', 'failed')
            ->latest('started_at')
            ->first();

        $syncState = DdfSyncState::first();

        $leadsTotal = \App\Website\Ddf\Models\DdfLead::count();
        $leadsSent = \App\Website\Ddf\Models\DdfLead::where('status', 'sent')->count();
        $leadsDisabled = \App\Website\Ddf\Models\DdfLead::where('status', 'disabled')->count();

        $analyticsTotal = \App\Website\Ddf\Models\DdfAnalyticsEvent::count();
        $analyticsSent = \App\Website\Ddf\Models\DdfAnalyticsEvent::where('status', 'sent')->count();
        $analyticsDisabled = \App\Website\Ddf\Models\DdfAnalyticsEvent::where('status', 'disabled')->count();

        $warnings = [];
        if (!$this->configService->hasCredentials()) {
            $warnings[] = 'Credentials are not configured for active environment: ' . strtoupper($this->configService->getEnvironment());
        }
        if ($this->configService->getEnvironment() === DdfConfigService::ENV_PRODUCTION && !$this->configService->hasVerifiedApprovalRecord()) {
            $warnings[] = 'Environment is set to Production, but verified CREA Legal Agreement & Approval Record is not on file.';
        }
        if ($this->configService->isPublicationEnabled() && !$this->isPublicationAllowed()) {
            $warnings[] = 'Publication flag is toggled ON, but master readiness prerequisites are incomplete. Public output remains safely blocked.';
        }

        return [
            'total_listings' => $total,
            'published_listings' => $published,
            'active_listings' => $active,
            'withdrawn_listings' => $withdrawn,
            'unpublished_listings' => $total - $published,
            'last_sync_run' => $lastActualSync, // Sourced strictly from actual sync runs
            'last_actual_sync' => $lastActualSync,
            'last_successful_sync' => $lastSuccessfulSync,
            'last_admin_audit' => $lastAdminAudit,
            'latest_error' => $latestError,
            'sync_state' => $syncState,
            'leads_total' => $leadsTotal,
            'leads_sent' => $leadsSent,
            'leads_disabled' => $leadsDisabled,
            'analytics_total' => $analyticsTotal,
            'analytics_sent' => $analyticsSent,
            'analytics_disabled' => $analyticsDisabled,
            'environment' => $this->configService->getEnvironment(),
            'reconcile_min_records' => $this->configService->getReconcileMinRecords(),
            'reconcile_max_drop_ratio' => $this->configService->getReconcileMaxDropRatio(),
            'auto_sync_enabled' => $this->configService->isAutoSyncEnabled(),
            'manual_sync_allowed' => $this->configService->isManualSyncAllowed(),
            'reconciliation_enabled' => $this->configService->isReconciliationEnabled(),
            'warnings' => $warnings,
        ];
    }
}
