<?php

namespace App\Crm\Leasing\Models;

use App\Crm\Mailbox\Models\CrmMailThread;
use App\Crm\Models\CrmActivity;
use App\Core\Models\Property;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class CrmUnit extends Model
{
    use SoftDeletes;

    public const STATUS_VACANT = 'vacant';
    public const STATUS_OCCUPIED = 'occupied';
    public const STATUS_NOTICE_GIVEN = 'notice_given';
    public const STATUS_MAINTENANCE = 'maintenance';
    public const STATUS_OFF_MARKET = 'off_market';

    protected $guarded = [];

    protected $casts = [
        'amenities' => 'array',
        'utility_providers' => 'array',
        'bathrooms' => 'float',
        'market_rent' => 'decimal:2',
    ];

    public static function statuses(): array
    {
        return [
            self::STATUS_VACANT => 'Vacant',
            self::STATUS_OCCUPIED => 'Occupied',
            self::STATUS_NOTICE_GIVEN => 'Notice Given',
            self::STATUS_MAINTENANCE => 'Maintenance',
            self::STATUS_OFF_MARKET => 'Off Market',
        ];
    }

    public function getDisplayLabelAttribute(): string
    {
        $propertyTitle = $this->property?->title ?? "Property #{$this->property_id}";

        return "{$propertyTitle} — Unit {$this->unit_number}";
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class);
    }

    public function leases(): HasMany
    {
        return $this->hasMany(Lease::class, 'unit_id');
    }

    public function workOrders(): HasMany
    {
        return $this->hasMany(WorkOrder::class, 'unit_id');
    }

    public function activities(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(CrmActivity::class, 'subject')->latest('occurred_at');
    }

    public function mailThreads(): HasMany
    {
        return $this->hasMany(CrmMailThread::class, 'unit_id')->latest('last_message_at');
    }

    /**
     * Merge unit-level utility providers with Property->details defaults.
     *
     * @return array<string, mixed>
     */
    public function resolvedUtilityProviders(): array
    {
        $propDetails = $this->property?->details ?? [];
        $unitUtils = $this->utility_providers ?? [];

        $defaults = [
            'responsibility' => $propDetails['utilities_responsibility'] ?? 'Tenant Pays All',
            'electricity_provider' => $propDetails['electricity_provider'] ?? '',
            'electricity_meter' => '',
            'electricity_included' => (bool) ($propDetails['electricity_included'] ?? false),
            'gas_provider' => $propDetails['gas_provider'] ?? '',
            'gas_meter' => '',
            'gas_included' => (bool) ($propDetails['heat_included'] ?? false),
            'water_provider' => $propDetails['water_provider'] ?? '',
            'water_meter' => '',
            'water_included' => (bool) ($propDetails['water_included'] ?? false),
            'internet_provider' => '',
            'internet_included' => (bool) ($propDetails['internet_included'] ?? false),
            'trash_provider' => '',
            'trash_included' => false,
            'utility_notes' => $propDetails['utility_notes'] ?? '',
        ];

        return array_merge($defaults, array_filter($unitUtils, fn ($v) => $v !== null));
    }
}
