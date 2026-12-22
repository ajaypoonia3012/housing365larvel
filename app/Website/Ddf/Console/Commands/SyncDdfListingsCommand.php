<?php

namespace App\Website\Ddf\Console\Commands;

use App\Website\Ddf\Services\DdfReplicationService;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;

class SyncDdfListingsCommand extends Command
{
    protected $signature = 'ddf:sync {--batch-size=50 : Limit per API request}';

    protected $description = 'Perform incremental replication of modified CREA DDF® listings';

    public function handle(DdfReplicationService $replicationService, ?\App\Website\Ddf\Services\DdfConfigService $configService = null): int
    {
        $configService = $configService ?? app(\App\Website\Ddf\Services\DdfConfigService::class);

        if (!$configService->isEnabled() || !$configService->isAutoSyncEnabled()) {
            $this->error('DDF sync is disabled in configuration or feature controls.');
            return 1;
        }

        $batchSize = (int) $this->option('batch-size');
        $this->info("Starting incremental DDF sync with batch size {$batchSize}...");

        try {
            $run = $replicationService->runReplication($batchSize);

            $this->info("Incremental sync completed successfully (Run ID: {$run->id}):");
            $this->line(" - Processed: {$run->records_processed}");
            $this->line(" - Created:   {$run->records_created}");
            $this->line(" - Updated:   {$run->records_updated}");

            return 0;
        } catch (Exception $e) {
            $this->error('Incremental sync failed: ' . $e->getMessage());
            return 1;
        }
    }
}
