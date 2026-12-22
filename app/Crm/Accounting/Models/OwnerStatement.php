<?php

namespace App\Crm\Accounting\Models;

use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Transactions\Models\CrmDocument;
use App\Core\Models\Property;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use LogicException;

class OwnerStatement extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_PAID = 'paid';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::forceDeleting(function (): void {
            throw new LogicException('Owner statements cannot be permanently deleted.');
        });
    }

    protected $casts = [
        'period_start' => 'date',
        'period_end' => 'date',
        'gross_income' => 'decimal:2',
        'total_expenses' => 'decimal:2',
        'management_fee' => 'decimal:2',
        'net_payout' => 'decimal:2',
        'published_at' => 'datetime',
        'paid_at' => 'datetime',
    ];

    public static function statuses(): array
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_PUBLISHED => 'Published to Owner Portal',
            self::STATUS_PAID => 'Disbursed / Paid',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'owner_contact_id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(CrmDocument::class, 'documentable');
    }
}
