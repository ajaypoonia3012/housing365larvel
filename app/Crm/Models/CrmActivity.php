<?php

namespace App\Crm\Models;

use App\Crm\Contacts\Models\CrmContact;
use App\Core\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class CrmActivity extends Model
{
    protected $guarded = [];

    protected $casts = [
        'occurred_at' => 'datetime',
        'metadata' => 'array',
    ];

    public static function activityTypes(): array
    {
        return [
            'note' => 'Internal Note',
            'call' => 'Phone Call',
            'email' => 'Email',
            'sms' => 'SMS / Text',
            'showing' => 'Property Showing',
            'system' => 'System Event',
        ];
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'contact_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
