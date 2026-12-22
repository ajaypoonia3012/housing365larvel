<?php

namespace App\Crm\Transactions\Models;

use App\Core\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TransactionChecklistItem extends Model
{
    public const STATUS_PENDING = 'pending';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_NEEDS_REVISION = 'needs_revision';
    public const STATUS_WAIVED = 'waived';

    protected $guarded = [];

    protected $casts = [
        'is_required' => 'boolean',
        'due_date' => 'date',
        'reviewed_at' => 'datetime',
    ];

    public static function statuses(): array
    {
        return [
            self::STATUS_PENDING => 'Pending Upload',
            self::STATUS_SUBMITTED => 'Submitted for Review',
            self::STATUS_APPROVED => 'Broker Approved',
            self::STATUS_NEEDS_REVISION => 'Needs Revision',
            self::STATUS_WAIVED => 'Waived',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(CrmTransaction::class, 'transaction_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CrmDocument::class, 'checklist_item_id');
    }
}
