<?php

namespace App\Models\Ddf;

use Illuminate\Database\Eloquent\Model;

class DdfSyncState extends Model
{
    protected $table = 'ddf_sync_states';

    protected $guarded = [];

    protected $casts = [
        'last_replication_timestamp' => 'datetime',
        'last_reconciled_at' => 'datetime',
        'metadata' => 'array',
    ];
}
