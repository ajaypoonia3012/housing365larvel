<?php

namespace App\Crm\Esign\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrmEsignField extends Model
{
    public const TYPE_SIGNATURE = 'signature';
    public const TYPE_INITIALS = 'initials';
    public const TYPE_DATE = 'date';
    public const TYPE_TEXT = 'text';
    public const TYPE_CHECKBOX = 'checkbox';
    public const TYPE_LOGO = 'logo';

    protected $guarded = [];

    protected $casts = [
        'x_percent' => 'float',
        'y_percent' => 'float',
        'width_percent' => 'float',
        'height_percent' => 'float',
        'is_required' => 'boolean',
        'is_prefilled' => 'boolean',
        'font_size' => 'integer',
        'filled_at' => 'datetime',
    ];

    public static function fieldTypes(): array
    {
        return [
            self::TYPE_SIGNATURE => 'Signature',
            self::TYPE_INITIALS => 'Initials',
            self::TYPE_DATE => 'Date Signed',
            self::TYPE_TEXT => 'Text / Edit',
            self::TYPE_CHECKBOX => 'Checkbox',
            self::TYPE_LOGO => 'Brand Logo',
        ];
    }

    public function envelope(): BelongsTo
    {
        return $this->belongsTo(CrmEsignEnvelope::class, 'envelope_id');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(CrmEsignRecipient::class, 'recipient_id');
    }
}
