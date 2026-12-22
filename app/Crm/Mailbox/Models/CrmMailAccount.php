<?php

namespace App\Crm\Mailbox\Models;

use App\Core\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CrmMailAccount extends Model
{
    public const PRESET_CUSTOM = 'custom';
    public const PRESET_GMAIL = 'gmail';
    public const PRESET_GOOGLE_WORKSPACE = 'google_workspace';
    public const PRESET_OUTLOOK = 'outlook';

    protected $guarded = [];

    protected $hidden = [
        'smtp_password',
        'imap_password',
    ];

    protected $casts = [
        'smtp_password' => 'encrypted',
        'imap_password' => 'encrypted',
        'is_default' => 'boolean',
        'is_active' => 'boolean',
        'sync_enabled' => 'boolean',
        'last_synced_at' => 'datetime',
    ];

    public static function presets(): array
    {
        return [
            self::PRESET_CUSTOM => 'Custom Domain SMTP / IMAP',
            self::PRESET_GMAIL => 'Gmail (App Password)',
            self::PRESET_GOOGLE_WORKSPACE => 'Google Workspace (App Password)',
            self::PRESET_OUTLOOK => 'Outlook / Microsoft 365',
        ];
    }

    public function ownerUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function threads(): HasMany
    {
        return $this->hasMany(CrmMailThread::class, 'mail_account_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CrmMailMessage::class, 'mail_account_id');
    }

    public function hasSmtpCredentials(): bool
    {
        return filled($this->smtp_host) && filled($this->smtp_username) && filled($this->smtp_password);
    }

    public function hasImapCredentials(): bool
    {
        return filled($this->imap_host) && filled($this->imap_username) && filled($this->imap_password);
    }
}
