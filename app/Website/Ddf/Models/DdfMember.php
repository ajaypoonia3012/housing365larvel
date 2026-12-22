<?php

namespace App\Website\Ddf\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DdfMember extends Model
{
    protected $table = 'ddf_members';

    protected $guarded = [];

    protected $casts = [
        'raw_data' => 'array',
    ];

    public function office(): BelongsTo
    {
        return $this->belongsTo(DdfOffice::class, 'office_key', 'office_key');
    }

    public function properties(): HasMany
    {
        return $this->hasMany(DdfProperty::class, 'list_agent_key', 'member_key');
    }
}
