<?php

namespace App\Crm\Esign\Models;

use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Transactions\Models\CrmDocument;
use App\Crm\Transactions\Models\CrmFormTemplate;
use App\Crm\Transactions\Models\TransactionChecklistItem;
use App\Core\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmEsignEnvelope extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SENT = 'sent';
    public const STATUS_VIEWED = 'viewed';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_DECLINED = 'declined';
    public const STATUS_VOIDED = 'voided';

    protected $guarded = [];

    protected $casts = [
        'sent_at' => 'datetime',
        'viewed_at' => 'datetime',
        'completed_at' => 'datetime',
        'declined_at' => 'datetime',
        'expires_at' => 'datetime',
        'metadata' => 'array',
    ];

    public function isExpired(): bool
    {
        return $this->expires_at !== null
            && $this->expires_at->isPast()
            && $this->status !== self::STATUS_COMPLETED;
    }

    public static function statuses(): array
    {
        return [
            self::STATUS_DRAFT => 'Draft',
            self::STATUS_SENT => 'Sent',
            self::STATUS_VIEWED => 'Viewed',
            self::STATUS_COMPLETED => 'Completed / Signed',
            self::STATUS_DECLINED => 'Declined',
            self::STATUS_VOIDED => 'Voided',
        ];
    }

    public function signable(): MorphTo
    {
        return $this->morphTo();
    }

    public function checklistItem(): BelongsTo
    {
        return $this->belongsTo(TransactionChecklistItem::class, 'checklist_item_id');
    }

    public function formTemplate(): BelongsTo
    {
        return $this->belongsTo(CrmFormTemplate::class, 'form_template_id');
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(CrmEsignRecipient::class, 'envelope_id')->orderBy('signing_order');
    }

    public function fields(): HasMany
    {
        return $this->hasMany(CrmEsignField::class, 'envelope_id')->orderBy('page_number');
    }

    public function sourceDocument(): BelongsTo
    {
        return $this->belongsTo(CrmDocument::class, 'source_document_id');
    }

    public function certificateDocument(): BelongsTo
    {
        return $this->belongsTo(CrmDocument::class, 'certificate_document_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'recipient_contact_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
