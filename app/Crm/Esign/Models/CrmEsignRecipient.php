<?php

namespace App\Crm\Esign\Models;

use App\Crm\Contacts\Models\CrmContact;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CrmEsignRecipient extends Model
{
    protected $guarded = [];

    protected $casts = [
        'sent_at' => 'datetime',
        'viewed_at' => 'datetime',
        'signed_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    public function isExpired(): bool
    {
        return $this->expires_at !== null
            && $this->expires_at->isPast()
            && $this->status !== 'completed';
    }

    public function envelope(): BelongsTo
    {
        return $this->belongsTo(CrmEsignEnvelope::class, 'envelope_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'contact_id');
    }

    public function fields(): HasMany
    {
        return $this->hasMany(CrmEsignField::class, 'recipient_id');
    }
}
