<?php

namespace App\Website\Ddf\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DdfAnalyticsEvent extends Model
{
    protected $table = 'ddf_analytics_events';

    protected $guarded = [];

    protected $casts = [
        'payload' => 'array',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(DdfProperty::class, 'listing_key', 'listing_key');
    }
}
