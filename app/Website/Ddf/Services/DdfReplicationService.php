<?php

namespace App\Website\Ddf\Services;

use App\Website\Ddf\Models\DdfProperty;
use App\Website\Ddf\Models\DdfSyncRun;
use App\Website\Ddf\Models\DdfSyncState;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Log;

class DdfReplicationService
{
    public function __construct(
        protected DdfApiClient $apiClient,
        protected DdfPropertySyncService $syncService,
        protected ?DdfConfigService $configService = null
    ) {
        $this->configService = $configService ?? app(DdfConfigService::class);
    }

    /**
     * Run incremental replication against CREA DDF API.
     *
     * @param int $batchSize Limit per request
     * @param bool $isManual Whether this run was initiated manually by an administrator
     * @return DdfSyncRun
     * @throws Exception
     */
    public function runReplication(int $batchSize = 50, bool $isManual = false): DdfSyncRun
    {
        $enabled = $this->configService->isEnabled();
        $syncAllowed = $isManual
            ? $this->configService->isManualSyncAllowed()
            : $this->configService->isAutoSyncEnabled();

        if (!$enabled || !$syncAllowed) {
            $reason = !$enabled
                ? 'CREA DDF® master integration is disabled.'
                : ($isManual
                    ? 'Manual synchronization is disallowed in DDF feature controls.'
                    : 'Automated synchronization is currently disabled in DDF feature controls.');
            throw new Exception($reason);
        }

        if (!$this->configService->hasCredentials()) {
            throw new Exception('CREA DDF® API credentials are not configured for active environment: ' . strtoupper($this->configService->getEnvironment()));
        }

        if ($this->configService->getEnvironment() === DdfConfigService::ENV_PRODUCTION && !$this->configService->hasVerifiedApprovalRecord()) {
            throw new Exception('Production replication aborted: CREA DDF® legal agreement or feed access has not been verified with an official approval reference record on file.');
        }

        $feedName = (string) Config::get('ddf.feed_type', 'National Shared Pool');
        $syncState = DdfSyncState::firstOrCreate(
            ['feed_name' => $feedName],
            ['status' => 'idle']
        );

        // Prevent overlapping runs
        if ($syncState->status === 'running') {
            Log::warning('DDF replication already in progress. Skipping overlapping run.');
            throw new Exception('DDF replication is already running for feed: ' . $feedName);
        }

        $syncState->update(['status' => 'running']);

        $syncRun = DdfSyncRun::create([
            'operation_type' => 'incremental_sync',
            'status' => 'running',
            'started_at' => now(),
            'metadata' => [
                'feed_name' => $feedName,
                'watermark_before' => $syncState->last_replication_timestamp?->toIso8601String(),
            ],
        ]);

        try {
            $since = $syncState->last_replication_timestamp;
            $continuationToken = $syncState->continuation_token;

            $response = $this->apiClient->replicateProperties($since, $continuationToken, $batchSize);
            $records = $response['value'] ?? [];
            $nextLink = $response['@odata.nextLink'] ?? null;
            $skipToken = null;

            if ($nextLink && preg_match('/\$skipToken=([^&]+)/i', $nextLink, $matches)) {
                $skipToken = urldecode($matches[1]);
            }

            $stats = $this->syncService->syncBatch($records);

            // Determine newest modification timestamp in this batch
            $latestMod = $since;
            foreach ($records as $r) {
                if (!empty($r['ModificationTimestamp'])) {
                    $modTime = Carbon::parse($r['ModificationTimestamp']);
                    if (!$latestMod || $modTime->greaterThan($latestMod)) {
                        $latestMod = $modTime;
                    }
                }
            }

            // Update state safely
            $syncState->update([
                'status' => 'idle',
                'last_replication_timestamp' => $latestMod,
                'continuation_token' => $skipToken,
            ]);

            $syncRun->update([
                'status' => 'completed',
                'completed_at' => now(),
                'records_processed' => $stats['processed'],
                'records_created' => $stats['created'],
                'records_updated' => $stats['updated'],
                'metadata' => array_merge($syncRun->metadata ?? [], [
                    'watermark_after' => $latestMod?->toIso8601String(),
                    'has_more' => !empty($skipToken),
                ]),
            ]);

            return $syncRun;
        } catch (Exception $e) {
            $syncState->update(['status' => 'idle']);

            $syncRun->update([
                'status' => 'failed',
                'completed_at' => now(),
                'error_message' => $e->getMessage(),
            ]);

            Log::error('DDF replication run failed', [
                'error' => $e->getMessage(),
                'sync_run_id' => $syncRun->id,
            ]);

            throw $e;
        }
    }
}
