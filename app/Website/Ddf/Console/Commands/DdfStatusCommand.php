<?php

namespace App\Website\Ddf\Console\Commands;

use App\Website\Ddf\Services\DdfReadinessService;
use Illuminate\Console\Command;

class DdfStatusCommand extends Command
{
    protected $signature = 'ddf:status';

    protected $description = 'Display CREA REALTOR.ca DDF® integration readiness and compliance checklist';

    public function handle(DdfReadinessService $readinessService): int
    {
        $this->info('================================================================');
        $this->info('   Housing365.ca — CREA DDF® Integration Readiness Status');
        $this->info('================================================================');

        $report = $readinessService->getReadinessReport();

        $rows = [];
        foreach ($report as $key => $item) {
            $statusIndicator = $item['passed'] ? '✓ PASS' : '✗ BLOCKED/OFF';
            $rows[] = [
                $item['label'],
                $statusIndicator,
                $item['status'],
                $item['detail'],
            ];
        }

        $this->table(['Check Item', 'Result', 'Status', 'Detail'], $rows);

        $this->newLine();
        $this->info('Inventory Summary:');
        $inventory = $readinessService->getInventorySummary();
        $this->line(" - Total DDF Listings:       {$inventory['total_listings']}");
        $this->line(" - Published Listings:       {$inventory['published_listings']}");
        $this->line(" - Active (Non-Published):   {$inventory['unpublished_listings']}");
        if ($inventory['last_sync_run']) {
            $this->line(" - Last Sync Run:            {$inventory['last_sync_run']->started_at} ({$inventory['last_sync_run']->status})");
        } else {
            $this->line(" - Last Sync Run:            Never executed");
        }

        $this->newLine();
        $canPublish = $readinessService->isPublicationAllowed();
        if ($canPublish) {
            $this->info('PUBLICATION STATUS: ELIGIBLE TO PUBLISH (All legal & technical gates passed)');
        } else {
            $this->warn('PUBLICATION STATUS: DORMANT / BLOCKED (Safe pre-approval mode active)');
        }

        return 0;
    }
}
