<?php

namespace App\Jobs\Ddf;

use App\Services\Ddf\DdfPropertySyncService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ImportDdfProperties implements ShouldQueue
{
    use Queueable;

    public function __construct(
        protected array $records
    ) {}

    public function handle(DdfPropertySyncService $syncService): void
    {
        $syncService->syncBatch($this->records);
    }
}
