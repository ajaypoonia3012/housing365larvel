<?php

namespace App\Crm\Leasing\Models;

use App\Crm\Accounting\Models\CrmInvoice;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Contacts\Models\RentalApplication;
use App\Crm\Mailbox\Models\CrmMailThread;
use App\Crm\Models\CrmActivity;
use App\Crm\Transactions\Models\CrmDocument;
use App\Core\Models\Property;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lease extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_PENDING_SIGNATURE = 'pending_signature';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_RENEWED = 'renewed';
    public const STATUS_NOTICE_TO_VACATE = 'notice_to_vacate';
    public const STATUS_TERMINATED = 'terminated';
    public const STATUS_EXPIRED = 'expired';

    protected $guarded = [];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'move_in_date' => 'date',
        'move_out_date' => 'date',
        'monthly_rent' => 'decimal:2',
        'prorated_rent' => 'decimal:2',
        'security_deposit' => 'decimal:2',
        'pet_deposit' => 'decimal:2',
        'move_in_fee' => 'decimal:2',
        'late_fee_amount' => 'decimal:2',
        'auto_renew' => 'boolean',
        'pets_details' => 'array',
        'vehicles' => 'array',
    ];

    public static function statuses(): array
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_PENDING_SIGNATURE => 'Pending Signature',
            self::STATUS_ACTIVE => 'Active',
            self::STATUS_RENEWED => 'Renewed',
            self::STATUS_NOTICE_TO_VACATE => 'Notice to Vacate',
            self::STATUS_TERMINATED => 'Terminated',
            self::STATUS_EXPIRED => 'Expired',
        ];
    }

    public static function leaseTypes(): array
    {
        return [
            'fixed' => 'Fixed Term',
            'month_to_month' => 'Month-to-Month',
            'commercial' => 'Commercial',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(CrmUnit::class, 'unit_id');
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(RentalApplication::class, 'application_id');
    }

    public function tenants(): BelongsToMany
    {
        return $this->belongsToMany(CrmContact::class, 'lease_tenants', 'lease_id', 'contact_id')
            ->withPivot(['role', 'responsibility_percent'])
            ->withTimestamps();
    }

    public function leaseTenants(): HasMany
    {
        return $this->hasMany(LeaseTenant::class, 'lease_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(CrmInvoice::class, 'lease_id');
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class, 'lease_id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(CrmDocument::class, 'documentable');
    }

    public function activities(): MorphMany
    {
        return $this->morphMany(CrmActivity::class, 'subject')->latest('occurred_at');
    }

    public function mailThreads(): HasMany
    {
        return $this->hasMany(CrmMailThread::class, 'lease_id')->latest('last_message_at');
    }
}
