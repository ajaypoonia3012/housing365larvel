<?php

namespace App\Website\Ddf\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DdfLead extends Model
{
    protected $table = 'ddf_leads';

    protected $guarded = [];

    protected $casts = [
        'consent_given' => 'boolean',
        'response_metadata' => 'array',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(DdfProperty::class, 'listing_key', 'listing_key');
    }
}
