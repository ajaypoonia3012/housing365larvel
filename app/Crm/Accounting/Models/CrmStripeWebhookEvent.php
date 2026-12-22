<?php

namespace App\Crm\Accounting\Models;

use Illuminate\Database\Eloquent\Model;

class CrmStripeWebhookEvent extends Model
{
    protected $guarded = [];

    protected $casts = [
        'processed_at' => 'datetime',
    ];
}
