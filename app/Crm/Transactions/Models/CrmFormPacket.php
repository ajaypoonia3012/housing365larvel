<?php

namespace App\Crm\Transactions\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class CrmFormPacket extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function templates(): BelongsToMany
    {
        return $this->belongsToMany(CrmFormTemplate::class, 'crm_form_packet_items', 'packet_id', 'form_template_id')
            ->withPivot('sort_order')
            ->orderByPivot('sort_order')
            ->withTimestamps();
    }
}
