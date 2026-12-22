<?php

namespace App\Crm\Transactions\Models;

use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Mailbox\Models\CrmMailThread;
use App\Crm\Models\CrmActivity;
use App\Core\Models\Property;
use App\Core\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmTransaction extends Model
{
    use SoftDeletes;

    public const TYPE_LEASE_LISTING = 'lease_listing';
    public const TYPE_LEASE_REPRESENTATION = 'lease_representation';
    public const TYPE_PURCHASE = 'purchase';
    public const TYPE_SALE = 'sale';
    public const TYPE_MANAGEMENT_ONBOARDING = 'management_onboarding';

    public const COMPLIANCE_INCOMPLETE = 'incomplete';
    public const COMPLIANCE_PENDING_REVIEW = 'pending_review';
    public const COMPLIANCE_REVISION_REQUIRED = 'revision_required';
    public const COMPLIANCE_APPROVED = 'approved';

    protected $guarded = [];

    protected $casts = [
        'deal_value' => 'decimal:2',
        'gross_commission' => 'decimal:2',
        'agent_split_percent' => 'decimal:2',
        'closing_date' => 'date',
        'possession_date' => 'date',
        'key_dates' => 'array',
    ];

    public static function transactionTypes(): array
    {
        return [
            self::TYPE_LEASE_LISTING => 'Lease Listing',
            self::TYPE_LEASE_REPRESENTATION => 'Tenant Representation',
            self::TYPE_PURCHASE => 'Purchase Transaction',
            self::TYPE_SALE => 'Sale Listing',
            self::TYPE_MANAGEMENT_ONBOARDING => 'Management Onboarding',
        ];
    }

    public static function stages(): array
    {
        return [
            'intake' => 'Intake',
            'active' => 'Active / Marketing',
            'under_contract' => 'Under Contract',
            'compliance_review' => 'Broker Compliance Review',
            'approved_to_close' => 'Approved to Close',
            'closed' => 'Closed',
            'cancelled' => 'Cancelled',
        ];
    }

    public static function complianceStatuses(): array
    {
        return [
            self::COMPLIANCE_INCOMPLETE => 'Incomplete',
            self::COMPLIANCE_PENDING_REVIEW => 'Pending Broker Review',
            self::COMPLIANCE_REVISION_REQUIRED => 'Revision Required',
            self::COMPLIANCE_APPROVED => 'Broker Approved',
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

    public function lease(): BelongsTo
    {
        return $this->belongsTo(Lease::class);
    }

    public function primaryContact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'primary_contact_id');
    }

    public function leadAgent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lead_agent_id');
    }

    public function managingBroker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'managing_broker_id');
    }

    public function parties(): HasMany
    {
        return $this->hasMany(TransactionParty::class, 'transaction_id');
    }

    public function checklistItems(): HasMany
    {
        return $this->hasMany(TransactionChecklistItem::class, 'transaction_id')->orderBy('sort_order');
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
        return $this->hasMany(CrmMailThread::class, 'transaction_id')->latest('last_message_at');
    }
}
