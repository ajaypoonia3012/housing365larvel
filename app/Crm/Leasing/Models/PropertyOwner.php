<?php

namespace App\Crm\Leasing\Models;

use App\Crm\Contacts\Models\CrmContact;
use App\Core\Models\Property;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PropertyOwner extends Model
{
    protected $guarded = [];

    protected $casts = [
        'ownership_percentage' => 'decimal:2',
        'management_fee_percent' => 'decimal:2',
        'is_primary' => 'boolean',
    ];

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'contact_id');
    }
}
