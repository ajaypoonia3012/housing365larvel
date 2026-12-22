<?php

namespace App\Website\Ddf\Console\Commands;

use App\Website\Ddf\Services\DdfReconciliationService;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;

class ReconcileDdfListingsCommand extends Command
{
    protected $signature = 'ddf:reconcile 
        {--force : Force unpublishing even if master set drops past anomaly safety threshold}
        {--reason= : Mandatory reason required when using --force}';

    protected $description = 'Reconcile local DDF listings against CREA active master feed to unpublish withdrawn listings';

    public function handle(DdfReconciliationService $reconciliationService, ?\App\Website\Ddf\Services\DdfConfigService $configService = null): int
    {
        $configService = $configService ?? app(\App\Website\Ddf\Services\DdfConfigService::class);

        if (!$configService->isEnabled() || !$configService->isReconciliationEnabled()) {
            $this->error('DDF reconciliation is disabled in configuration or feature controls.');
            return 1;
        }

        $force = (bool) $this->option('force');
        $reason = (string) $this->option('reason');

        if ($force) {
            if (empty(trim($reason))) {
                $this->error('A valid --reason="explanation" is required when invoking --force reconciliation.');
                return 1;
            }
            $this->warn("WARNING: --force flag supplied with reason: '{$reason}'. Anomaly safeguards bypassed.");
        }

        $this->info('Starting DDF master feed reconciliation...');

        try {
            $run = $reconciliationService->reconcile(force: $force, reason: $reason, adminUser: 'Artisan CLI');

            $this->info("Reconciliation completed successfully (Run ID: {$run->id}):");
            $this->line(" - Master records checked: {$run->records_processed}");
            $this->line(" - Withdrawn / unposted:    {$run->records_removed}");

            return 0;
        } catch (Exception $e) {
            $this->error('Reconciliation failed: ' . $e->getMessage());
            return 1;
        }
    }
}
