<?php

namespace App\Crm\Leasing\Models;

use App\Crm\Contacts\Models\CrmContact;
use App\Core\Models\Property;
use App\Core\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

class CrmManagersLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    protected $casts = [
        'logged_at' => 'datetime',
        'created_at' => 'datetime',
    ];

    public static function categories(): array
    {
        return [
            'fair_housing' => 'Fair Housing & Screening Log',
            'notice_served' => 'Legal Notice Served',
            'inspection' => 'Move-In / Property Inspection',
            'resident_conduct' => 'Resident Conduct / Lease Violation',
            'maintenance' => 'Maintenance & Entry Log',
            'general' => 'General Compliance Note',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (CrmManagersLog $log): void {
            $log->logged_at ??= now();
            $log->author_id ??= auth()->id();
            $log->entry_hash = hash('sha256', implode('|', [
                (string) $log->property_id,
                (string) $log->unit_id,
                (string) $log->lease_id,
                (string) $log->contact_id,
                (string) $log->author_id,
                (string) $log->category,
                (string) $log->subject,
                (string) $log->entry_body,
                $log->logged_at->utc()->toIso8601String(),
            ]));
        });

        static::updating(function (): void {
            throw new LogicException("Manager's Log entries are immutable once saved. Append a follow-up addendum instead.");
        });

        static::deleting(function (): void {
            throw new LogicException("Manager's Log entries cannot be deleted for compliance integrity.");
        });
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

    public function contact(): BelongsTo
    {
        return $this->belongsTo(CrmContact::class, 'contact_id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function parentLog(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_log_id');
    }

    public function addenda(): HasMany
    {
        return $this->hasMany(self::class, 'parent_log_id')->orderBy('logged_at');
    }
}
