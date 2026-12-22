<?php

namespace App\Crm\Transactions\Models;

use App\Core\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmDocument extends Model
{
    use SoftDeletes;

    public const VISIBILITY_STAFF_ONLY = 'staff_only';
    public const VISIBILITY_OWNER_VISIBLE = 'owner_visible';
    public const VISIBILITY_TENANT_VISIBLE = 'tenant_visible';
    public const VISIBILITY_ALL_PARTIES = 'all_parties';

    protected $guarded = [];

    protected $casts = [
        'expires_at' => 'date',
    ];

    public static function visibilities(): array
    {
        return [
            self::VISIBILITY_STAFF_ONLY => 'Staff & Brokers Only',
            self::VISIBILITY_OWNER_VISIBLE => 'Owner Portal Visible',
            self::VISIBILITY_TENANT_VISIBLE => 'Tenant Portal Visible',
            self::VISIBILITY_ALL_PARTIES => 'All Transaction Parties',
        ];
    }

    public function documentable(): MorphTo
    {
        return $this->morphTo();
    }

    public function checklistItem(): BelongsTo
    {
        return $this->belongsTo(TransactionChecklistItem::class, 'checklist_item_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
