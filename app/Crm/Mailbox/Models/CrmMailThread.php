<?php

namespace App\Crm\Mailbox\Models;

use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Contacts\Models\RentalApplication;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Leasing\Models\WorkOrder;
use App\Crm\Transactions\Models\CrmTransaction;
use App\Core\Models\Property;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CrmMailThread extends Model
{
    public const FOLDER_INBOX = 'inbox';
    public const FOLDER_SENT = 'sent';
    public const FOLDER_DRAFTS = 'drafts';
    public const FOLDER_ARCHIVED = 'archived';
    public const FOLDER_TRASH = 'trash';

    public const CHANNEL_EMAIL = 'email';
    public const CHANNEL_PORTAL = 'portal_message';
    public const CHANNEL_SYSTEM = 'system';
    public const CHANNEL_INTERNAL_NOTE = 'internal_note';

    protected $guarded = [];

    protected $casts = [
        'is_read' => 'boolean',
        'is_starred' => 'boolean',
        'last_message_at' => 'datetime',
    ];

    public static function folders(): array
    {
        return [
            self::FOLDER_INBOX => 'Inbox',
            self::FOLDER_SENT => 'Sent',
            self::FOLDER_DRAFTS => 'Drafts',
            self::FOLDER_ARCHIVED => 'Archived',
            self::FOLDER_TRASH => 'Trash',
        ];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(CrmMailAccount::class, 'mail_account_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'contact_id');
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
        return $this->belongsTo(Lease::class, 'lease_id');
    }

    public function workOrder(): BelongsTo
    {
        return $this->belongsTo(WorkOrder::class, 'work_order_id');
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(RentalApplication::class, 'application_id');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(CrmTransaction::class, 'transaction_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CrmMailMessage::class, 'thread_id')->orderBy('created_at');
    }
}
