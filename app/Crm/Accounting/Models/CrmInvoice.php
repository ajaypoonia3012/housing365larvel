<?php

namespace App\Crm\Accounting\Models;

use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Leasing\Models\Lease;
use App\Core\Models\Property;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use LogicException;

class CrmInvoice extends Model
{
    use SoftDeletes;
    public const DIRECTION_RECEIVABLE = 'receivable';
    public const DIRECTION_PAYABLE = 'payable';

    public const STATUS_DRAFT = 'draft';
    public const STATUS_OPEN = 'open';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_PAID = 'paid';
    public const STATUS_OVERDUE = 'overdue';
    public const STATUS_VOID = 'void';

    protected $guarded = [];

    protected $casts = [
        'issue_date' => 'date',
        'due_date' => 'date',
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::forceDeleting(function (): void {
            throw new LogicException('Financial invoices cannot be permanently deleted; mark them void instead.');
        });
    }

    public static function categories(): array
    {
        return [
            'rent' => 'Monthly Rent',
            'security_deposit' => 'Security / Last Month Deposit',
            'late_fee' => 'Late Fee',
            'utility' => 'Utilities',
            'maintenance' => 'Maintenance / Repair',
            'management_fee' => 'Management Fee',
            'other' => 'Other',
        ];
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_OPEN => 'Open',
            self::STATUS_PARTIAL => 'Partially Paid',
            self::STATUS_PAID => 'Paid',
            self::STATUS_OVERDUE => 'Overdue',
            self::STATUS_VOID => 'Void',
        ];
    }

    public function getBalanceDueAttribute(): float
    {
        return max(0.0, round((float) $this->total_amount - (float) $this->amount_paid, 2));
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(CrmUnit::class, 'unit_id');
    }

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'contact_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CrmPayment::class, 'invoice_id');
    }
}
