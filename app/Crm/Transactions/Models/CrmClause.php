<?php

namespace App\Crm\Transactions\Models;

use App\Core\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrmClause extends Model
{
    protected $guarded = [];

    protected $casts = [
        'is_broker_clause' => 'boolean',
        'is_active' => 'boolean',
    ];

    public static function categories(): array
    {
        return [
            'leasing' => 'Leasing Terms',
            'pets' => 'Pet Policy',
            'utilities' => 'Utilities & HOA',
            'maintenance' => 'Maintenance & Repairs',
            'management' => 'Property Management',
            'sales' => 'Purchase & Sale',
            'disclosure' => 'Disclosures & Notices',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
