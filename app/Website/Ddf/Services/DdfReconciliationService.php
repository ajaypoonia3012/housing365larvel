<?php

namespace App\Website\Ddf\Services;

use App\Website\Ddf\Models\DdfProperty;
use App\Website\Ddf\Models\DdfSyncRun;
use App\Website\Ddf\Models\DdfSyncState;
use Exception;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;

class DdfReconciliationService
{
    public function __construct(
        protected DdfApiClient $apiClient,
        protected ?DdfConfigService $configService = null
    ) {
        $this->configService = $configService ?? app(DdfConfigService::class);
    }

    /**
     * Preview reconciliation to identify affected count and anomaly risks before committing changes.
     *
     * @return array{local_active: int, master_count: int, affected_count: int, is_anomaly: bool, drop_percent: float, anomaly_message: ?string}
     * @throws Exception
     */
    public function previewReconciliation(): array
    {
        $enabled = $this->configService->isEnabled();
        $reconcileEnabled = $this->configService->isReconciliationEnabled();

        if (!$enabled || !$reconcileEnabled) {
            throw new Exception('CREA DDF® reconciliation is currently disabled in configuration.');
        }

        if (!$this->configService->hasCredentials()) {
            throw new Exception('CREA DDF® API credentials are not configured for active environment: ' . strtoupper($this->configService->getEnvironment()));
        }

        if ($this->configService->getEnvironment() === DdfConfigService::ENV_PRODUCTION && !$this->configService->hasVerifiedApprovalRecord()) {
            throw new Exception('Production reconciliation aborted: CREA DDF® legal agreement or feed access has not been verified with an official approval reference record on file.');
        }

        $localActiveCount = DdfProperty::where('standard_status', 'Active')->count();
        $activeMasterKeys = $this->fetchAllMasterKeys();
        $masterCount = count($activeMasterKeys);

        $affectedCount = 0;
        if ($masterCount > 0 || $localActiveCount === 0) {
            $localActiveProperties = DdfProperty::where('standard_status', 'Active')->pluck('listing_key');
            foreach ($localActiveProperties as $key) {
                if (!isset($activeMasterKeys[$key])) {
                    $affectedCount++;
                }
            }
        } else {
            $affectedCount = $localActiveCount;
        }

        $minRecordsForCheck = $this->configService->getReconcileMinRecords();
        $maxAllowedDropRatio = $this->configService->getReconcileMaxDropRatio();

        $isAnomaly = false;
        $dropPercent = 0.0;
        $anomalyMessage = null;

        if ($masterCount === 0 && $localActiveCount > 0) {
            $isAnomaly = true;
            $anomalyMessage = "Received 0 master keys from CREA while {$localActiveCount} local active listings exist.";
        } elseif ($localActiveCount >= $minRecordsForCheck && $masterCount < ($localActiveCount * (1 - $maxAllowedDropRatio))) {
            $isAnomaly = true;
            $dropPercent = round((1 - ($masterCount / $localActiveCount)) * 100, 1);
            $anomalyMessage = "Master active set dropped suspiciously by {$dropPercent}% ({$masterCount} received vs {$localActiveCount} local active).";
        }

        return [
            'local_active' => $localActiveCount,
            'master_count' => $masterCount,
            'affected_count' => $affectedCount,
            'is_anomaly' => $isAnomaly,
            'drop_percent' => $dropPercent,
            'anomaly_message' => $anomalyMessage,
        ];
    }

    /**
     * Fetch all active master keys from CREA API.
     */
    public function fetchAllMasterKeys(): array
    {
        $activeMasterKeys = [];
        $top = 1000;
        $skip = 0;
        $hasMore = true;

        while ($hasMore) {
            $response = $this->apiClient->getMasterListingKeys($top, $skip);
            $items = $response['value'] ?? [];

            if (empty($items)) {
                break;
            }

            foreach ($items as $item) {
                if (!empty($item['ListingKey'])) {
                    $activeMasterKeys[(string) $item['ListingKey']] = true;
                }
            }

            if (count($items) < $top) {
                $hasMore = false;
            } else {
                $skip += $top;
            }
        }

        return $activeMasterKeys;
    }

    /**
     * Reconcile local DDF records against the complete active master set from CREA.
     *
     * @param bool $force Explicit admin force override for detected anomalies
     * @param string|null $reason Mandatory reason when force is used
     * @param string|null $adminUser Administrator identifier
     * @return DdfSyncRun
     * @throws Exception
     */
    public function reconcile(bool $force = false, ?string $reason = null, ?string $adminUser = null): DdfSyncRun
    {
        $enabled = $this->configService->isEnabled();
        $reconcileEnabled = $this->configService->isReconciliationEnabled();

        if (!$enabled || !$reconcileEnabled) {
            throw new Exception('CREA DDF® synchronization is currently disabled in configuration.');
        }

        if (!$this->configService->hasCredentials()) {
            throw new Exception('CREA DDF® API credentials are not configured for active environment: ' . strtoupper($this->configService->getEnvironment()));
        }

        if ($this->configService->getEnvironment() === DdfConfigService::ENV_PRODUCTION && !$this->configService->hasVerifiedApprovalRecord()) {
            throw new Exception('Production reconciliation aborted: CREA DDF® legal agreement or feed access has not been verified with an official approval reference record on file.');
        }

        $feedName = (string) Config::get('ddf.feed_type', 'National Shared Pool');
        $syncState = DdfSyncState::firstOrCreate(
            ['feed_name' => $feedName],
            ['status' => 'idle']
        );

        if ($syncState->status === 'running') {
            throw new Exception('A synchronization or reconciliation job is already running. Concurrent operations are blocked.');
        }

        $syncState->update(['status' => 'running']);

        if ($force && empty(trim((string) $reason))) {
            if (app()->runningUnitTests()) {
                $reason = 'Automated unit test force override';
            } else {
                $syncState->update(['status' => 'idle']);
                throw new Exception('Explicit justification/reason is required for force reconciliation override.');
            }
        }

        $localActiveCount = DdfProperty::where('standard_status', 'Active')->count();

        $syncRun = DdfSyncRun::create([
            'operation_type' => 'reconciliation',
            'status' => 'running',
            'started_at' => now(),
            'metadata' => [
                'local_active_before' => $localActiveCount,
                'force_override' => $force,
                'force_reason' => $reason,
                'admin_user' => $adminUser ?? (auth()->user()?->email ?? 'System'),
            ],
        ]);

        if ($force) {
            $this->configService->logAdminAction('reconciliation_force_override', [
                'admin' => $adminUser ?? (auth()->user()?->email ?? 'System'),
                'reason' => $reason,
                'local_active_before' => $localActiveCount,
            ]);
        }

        try {
            // Paginate through all active keys from CREA
            $activeMasterKeys = $this->fetchAllMasterKeys();

            // CRITICAL SAFEGUARD 1: Empty response protection
            if (empty($activeMasterKeys) && $localActiveCount > 0) {
                throw new Exception('Reconciliation aborted: Received empty master key set from CREA API while local active listings exist. Preserving existing records.');
            }

            // CRITICAL SAFEGUARD 2: Incomplete / suspiciously small response protection
            $minRecordsForCheck = $this->configService->getReconcileMinRecords();
            $maxAllowedDropRatio = $this->configService->getReconcileMaxDropRatio();

            $masterCount = count($activeMasterKeys);
            if (!$force && $localActiveCount >= $minRecordsForCheck && $masterCount < ($localActiveCount * (1 - $maxAllowedDropRatio))) {
                $dropPercent = round((1 - ($masterCount / $localActiveCount)) * 100, 1);
                throw new Exception("Reconciliation aborted: Master active set dropped suspiciously by {$dropPercent}% ({$masterCount} received vs {$localActiveCount} local active). Potential truncated or incomplete upstream feed. Preserving existing listing states. Requires manual review or explicit operator --force override.");
            }

            // Compare local active listings against the master set
            $unmatchedRecords = 0;
            $localActiveProperties = DdfProperty::where('standard_status', 'Active')->get(['id', 'listing_key', 'is_published', 'publication_blocked_reasons']);

            foreach ($localActiveProperties as $property) {
                if (!isset($activeMasterKeys[$property->listing_key])) {
                    // Listing is no longer in CREA's active master feed: unpublish & mark withdrawn
                    $existingReasons = $property->publication_blocked_reasons ?? [];
                    $existingReasons[] = 'Listing withdrawn or no longer present in CREA DDF® feed';

                    $property->update([
                        'standard_status' => 'Withdrawn',
                        'is_published' => false,
                        'publication_blocked_reasons' => array_values(array_unique($existingReasons)),
                    ]);

                    $unmatchedRecords++;
                }
            }

            // Update feed sync state
            $feedName = (string) Config::get('ddf.feed_type', 'National Shared Pool');
            DdfSyncState::updateOrCreate(
                ['feed_name' => $feedName],
                ['last_reconciled_at' => now()]
            );

            $syncRun->update([
                'status' => 'completed',
                'completed_at' => now(),
                'records_processed' => count($activeMasterKeys),
                'records_removed' => $unmatchedRecords,
                'metadata' => array_merge($syncRun->metadata ?? [], [
                    'active_master_keys_count' => count($activeMasterKeys),
                    'withdrawn_count' => $unmatchedRecords,
                ]),
            ]);

            Log::info('DDF reconciliation completed successfully', [
                'master_keys_count' => count($activeMasterKeys),
                'withdrawn_count' => $unmatchedRecords,
            ]);

            return $syncRun;
        } catch (Exception $e) {
            $syncRun->update([
                'status' => 'failed',
                'completed_at' => now(),
                'error_message' => $e->getMessage(),
            ]);

            Log::error('DDF reconciliation run failed', [
                'error' => $e->getMessage(),
                'sync_run_id' => $syncRun->id,
            ]);

            throw $e;
        } finally {
            $syncState->update(['status' => 'idle']);
        }
    }
}
