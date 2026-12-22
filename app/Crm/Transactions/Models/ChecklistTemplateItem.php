<?php

namespace App\Crm\Transactions\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecklistTemplateItem extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_required' => 'boolean',
    ];

    public static function categories(): array
    {
        return [
            'identity' => 'ID & KYC Verification',
            'agency' => 'Agency & Representation',
            'contract' => 'Agreements & Contracts',
            'disclosure' => 'Disclosures & Addenda',
            'financial' => 'Deposits & Financial',
            'inspection' => 'Inspections & Condition',
        ];
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(ChecklistTemplate::class, 'template_id');
    }
}
