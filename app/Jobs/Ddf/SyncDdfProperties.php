<?php

namespace App\Jobs\Ddf;

use App\Services\Ddf\DdfReplicationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

class SyncDdfProperties implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected int $batchSize = 50
    ) {}

    public function handle(DdfReplicationService $replicationService): void
    {
        try {
            $replicationService->runReplication($this->batchSize);
        } catch (\Exception $e) {
            Log::error('DDF sync queue job failed: ' . $e->getMessage());
            throw $e;
        }
    }
}
