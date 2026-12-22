<?php

namespace App\Crm\Leasing\Models;

use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Mailbox\Models\CrmMailThread;
use App\Crm\Models\CrmActivity;
use App\Crm\Transactions\Models\CrmDocument;
use App\Core\Models\Property;
use App\Core\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class WorkOrder extends Model
{
    use SoftDeletes;
    public const STATUS_NEW = 'new';
    public const STATUS_TRIAGED = 'triaged';
    public const STATUS_ASSIGNED = 'assigned';
    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_AWAITING_OWNER_APPROVAL = 'awaiting_owner_approval';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $guarded = [];

    protected $casts = [
        'permission_to_enter' => 'boolean',
        'estimated_cost' => 'decimal:2',
        'actual_cost' => 'decimal:2',
        'scheduled_for' => 'datetime',
        'completed_at' => 'datetime',
    ];

    public static function statuses(): array
    {
        return [
            self::STATUS_NEW => 'New',
            self::STATUS_TRIAGED => 'Triaged',
            self::STATUS_ASSIGNED => 'Assigned to Vendor',
            self::STATUS_SCHEDULED => 'Scheduled',
            self::STATUS_IN_PROGRESS => 'In Progress',
            self::STATUS_AWAITING_OWNER_APPROVAL => 'Awaiting Owner Approval',
            self::STATUS_COMPLETED => 'Completed',
            self::STATUS_CANCELLED => 'Cancelled',
        ];
    }

    public static function categories(): array
    {
        return [
            'plumbing' => 'Plumbing',
            'electrical' => 'Electrical',
            'hvac' => 'HVAC / Heating & Cooling',
            'appliance' => 'Appliance',
            'structural' => 'Structural / Exterior',
            'general' => 'General Repair',
            'turnover' => 'Unit Turnover',
        ];
    }

    public static function priorities(): array
    {
        return [
            'low' => 'Low',
            'normal' => 'Normal',
            'high' => 'High',
            'emergency' => 'Emergency',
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

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'requested_by_contact_id');
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'vendor_contact_id');
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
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
        return $this->hasMany(CrmMailThread::class, 'work_order_id')->latest('last_message_at');
    }
}
