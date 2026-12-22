<?php

namespace App\Website\Ddf\Models;

use Illuminate\Database\Eloquent\Model;

class DdfSyncRun extends Model
{
    protected $table = 'ddf_sync_runs';

    protected $guarded = [];

    protected $casts = [
        'started_at' => 'datetime',
        'completed_at' => 'datetime',
        'records_processed' => 'integer',
        'records_created' => 'integer',
        'records_updated' => 'integer',
        'records_removed' => 'integer',
        'metadata' => 'array',
    ];
}
