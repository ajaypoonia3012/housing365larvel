<?php

namespace App\Crm\Mailbox\Models;

use App\Crm\Contacts\Models\CrmContact;
use App\Core\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrmMailMessage extends Model
{
    public const DIRECTION_INBOUND = 'inbound';
    public const DIRECTION_OUTBOUND = 'outbound';

    protected $guarded = [];

    protected $casts = [
        'to_emails' => 'array',
        'cc_emails' => 'array',
        'attachments' => 'array',
        'is_draft' => 'boolean',
        'is_read' => 'boolean',
        'sent_at' => 'datetime',
        'received_at' => 'datetime',
    ];

    public function thread(): BelongsTo
    {
        return $this->belongsTo(CrmMailThread::class, 'thread_id');
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(CrmMailAccount::class, 'mail_account_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'contact_id');
    }
}
