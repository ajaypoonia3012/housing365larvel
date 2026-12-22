<?php

namespace App\Crm\Contacts\Models;

use App\Crm\Accounting\Models\CrmInvoice;
use App\Crm\Accounting\Models\CrmPayment;
use App\Crm\Accounting\Models\OwnerStatement;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Mailbox\Models\CrmMailThread;
use App\Crm\Models\CrmActivity;
use App\Crm\Transactions\Models\CrmDocument;
use App\Core\Models\Inquiry;
use App\Core\Models\Property;
use App\Core\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmContact extends Model
{
    use SoftDeletes;

    public const TYPE_OWNER = 'owner';
    public const TYPE_TENANT = 'tenant';
    public const TYPE_BUYER = 'buyer';
    public const TYPE_SELLER = 'seller';
    public const TYPE_VENDOR = 'vendor';
    public const TYPE_AGENT = 'agent';
    public const TYPE_OTHER = 'other';

    protected $guarded = [];

    protected $casts = [
        'tags' => 'array',
    ];

    public static function contactTypes(): array
    {
        return [
            self::TYPE_OWNER => 'Property Owner / Landlord',
            self::TYPE_TENANT => 'Tenant / Renter',
            self::TYPE_BUYER => 'Buyer',
            self::TYPE_SELLER => 'Seller',
            self::TYPE_VENDOR => 'Vendor / Contractor',
            self::TYPE_AGENT => 'Co-op / External Agent',
            self::TYPE_OTHER => 'Other Contact',
        ];
    }

    public function getFullNameAttribute(): string
    {
        $name = trim("{$this->first_name} {$this->last_name}");

        return $name !== '' ? $name : ($this->company_name ?? $this->email ?? "Contact #{$this->id}");
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function sourceInquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class, 'source_inquiry_id');
    }

    public function ownedProperties(): BelongsToMany
    {
        return $this->belongsToMany(Property::class, 'property_owners', 'contact_id', 'property_id')
            ->withPivot(['ownership_percentage', 'management_fee_percent', 'is_primary', 'payout_method'])
            ->withTimestamps();
    }

    public function leases(): BelongsToMany
    {
        return $this->belongsToMany(Lease::class, 'lease_tenants', 'contact_id', 'lease_id')
            ->withPivot(['role', 'responsibility_percent'])
            ->withTimestamps();
    }

    public function applications(): HasMany
    {
        return $this->hasMany(RentalApplication::class, 'applicant_contact_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(CrmInvoice::class, 'contact_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(CrmPayment::class, 'contact_id');
    }

    public function ownerStatements(): HasMany
    {
        return $this->hasMany(OwnerStatement::class, 'owner_contact_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(CrmActivity::class, 'contact_id')->latest('occurred_at');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(CrmDocument::class, 'documentable');
    }

    public function tasks(): MorphMany
    {
        return $this->morphMany(CrmTask::class, 'taskable');
    }

    public function mailThreads(): HasMany
    {
        return $this->hasMany(CrmMailThread::class, 'contact_id')->latest('last_message_at');
    }
}
