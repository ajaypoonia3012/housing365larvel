<?php

namespace App\Website\Ddf\Console\Commands;

use App\Website\Ddf\Models\DdfSyncRun;
use App\Website\Ddf\Services\DdfApiClient;
use App\Website\Ddf\Services\DdfPropertySyncService;
use App\Website\Ddf\Services\DdfReadinessService;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;

class ImportDdfListingsCommand extends Command
{
    protected $signature = 'ddf:import 
        {--limit=50 : Maximum number of listings to import in this batch}
        {--top=50 : Page size per request}
        {--skip=0 : Skip offset}
        {--dry-run : Inspect API payload without saving records}';

    protected $description = 'Perform bounded initial import of authorized CREA DDF® listings';

    public function handle(
        DdfApiClient $apiClient,
        DdfPropertySyncService $syncService,
        DdfReadinessService $readinessService
    ): int {
        $configService = app(\App\Website\Ddf\Services\DdfConfigService::class);

        if (!$configService->isEnabled()) {
            $this->error('DDF integration is disabled in configuration or feature controls. Aborting import.');
            $this->line('Ensure CREA approval has been obtained and DDF is enabled before running live imports.');
            return 1;
        }

        if (!$configService->hasCredentials()) {
            $this->error('CREA credentials missing from database or configuration for active environment. Aborting import.');
            return 1;
        }

        $limit = (int) $this->option('limit');
        $top = min($limit, (int) $this->option('top'));
        $skip = (int) $this->option('skip');
        $dryRun = (bool) $this->option('dry-run');

        $this->info("Initiating DDF import (Limit: {$limit}, Top: {$top}, Skip: {$skip}, Dry Run: " . ($dryRun ? 'YES' : 'NO') . ")");

        $syncRun = DdfSyncRun::create([
            'operation_type' => 'initial_import',
            'status' => 'running',
            'started_at' => now(),
            'metadata' => [
                'limit' => $limit,
                'skip' => $skip,
                'dry_run' => $dryRun,
            ],
        ]);

        try {
            $response = $apiClient->getProperties([
                '$top' => $top,
                '$skip' => $skip,
            ]);

            $records = $response['value'] ?? [];
            $count = count($records);
            $this->info("Received {$count} records from CREA DDF endpoint.");

            if ($dryRun) {
                $this->warn('DRY-RUN: Inspecting first record keys:');
                if (!empty($records[0])) {
                    $first = $records[0];
                    $this->line(' - ListingKey: ' . ($first['ListingKey'] ?? 'N/A'));
                    $this->line(' - ListingId:  ' . ($first['ListingId'] ?? 'N/A'));
                    $this->line(' - City:       ' . ($first['City'] ?? 'N/A'));
                    $this->line(' - Price:      ' . ($first['ListPrice'] ?? 'N/A'));
                    $this->line(' - Status:     ' . ($first['StandardStatus'] ?? 'N/A'));
                }
                $syncRun->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                    'records_processed' => $count,
                ]);
                return 0;
            }

            $results = $syncService->syncBatch($records);

            $syncRun->update([
                'status' => 'completed',
                'completed_at' => now(),
                'records_processed' => $results['processed'],
                'records_created' => $results['created'],
                'records_updated' => $results['updated'],
            ]);

            $this->info("Import completed successfully: {$results['created']} created, {$results['updated']} updated, {$results['failed']} failed.");
            return 0;
        } catch (Exception $e) {
            $syncRun->update([
                'status' => 'failed',
                'completed_at' => now(),
                'error_message' => $e->getMessage(),
            ]);

            $this->error('DDF import failed: ' . $e->getMessage());
            return 1;
        }
    }
}
