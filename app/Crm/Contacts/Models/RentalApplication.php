<?php

namespace App\Crm\Contacts\Models;

use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Mailbox\Models\CrmMailThread;
use App\Crm\Models\CrmActivity;
use App\Crm\Transactions\Models\CrmDocument;
use App\Core\Models\Inquiry;
use App\Core\Models\Property;
use App\Core\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class RentalApplication extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_SCREENING = 'screening';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_CONDITIONALLY_APPROVED = 'conditionally_approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_WITHDRAWN = 'withdrawn';

    protected $guarded = [];

    protected $casts = [
        'desired_move_in_date' => 'date',
        'monthly_income' => 'decimal:2',
        'application_fee_amount' => 'decimal:2',
        'has_pets' => 'boolean',
        'consent_screening' => 'boolean',
        'income_verified' => 'boolean',
        'co_applicants' => 'array',
        'pets_details' => 'array',
        'vehicles' => 'array',
        'raw_snapshot' => 'array',
        'reviewed_at' => 'datetime',
        'applicant_signed_at' => 'datetime',
        'screened_at' => 'datetime',
    ];

    public static function screeningStatuses(): array
    {
        return [
            'not_started' => 'Not Started',
            'in_progress' => 'Screening in Progress',
            'passed' => 'Passed / Recommended',
            'conditional' => 'Conditional Approval',
            'failed' => 'Failed / Adverse Action',
        ];
    }

    public function screener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'screened_by');
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_SUBMITTED => 'Submitted',
            self::STATUS_SCREENING => 'Screening',
            self::STATUS_APPROVED => 'Approved',
            self::STATUS_CONDITIONALLY_APPROVED => 'Conditionally Approved',
            self::STATUS_REJECTED => 'Rejected',
            self::STATUS_WITHDRAWN => 'Withdrawn',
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

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'applicant_contact_id');
    }

    public function inquiry(): BelongsTo
    {
        return $this->belongsTo(Inquiry::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function lease(): HasOne
    {
        return $this->hasOne(Lease::class, 'application_id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(CrmDocument::class, 'documentable');
    }

    public function activities(): MorphMany
    {
        return $this->morphMany(CrmActivity::class, 'subject')->latest('occurred_at');
    }

    public function mailThreads(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CrmMailThread::class, 'application_id')->latest('last_message_at');
    }
}
