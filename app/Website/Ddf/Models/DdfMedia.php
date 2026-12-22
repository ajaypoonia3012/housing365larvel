<?php

namespace App\Website\Ddf\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DdfMedia extends Model
{
    protected $table = 'ddf_media';

    protected $guarded = [];

    protected $casts = [
        'order' => 'integer',
        'is_preferred' => 'boolean',
        'modification_timestamp' => 'datetime',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(DdfProperty::class, 'listing_key', 'listing_key');
    }
}
