<?php

namespace App\Crm\Leasing\Models;

use App\Crm\Contacts\Models\CrmContact;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeaseTenant extends Model
{
    protected $guarded = [];

    protected $casts = [
        'responsibility_percent' => 'decimal:2',
    ];

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'contact_id');
    }
}
