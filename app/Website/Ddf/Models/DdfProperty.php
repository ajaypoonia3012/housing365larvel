<?php

namespace App\Website\Ddf\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DdfProperty extends Model
{
    protected $table = 'ddf_properties';

    protected $guarded = [];

    protected $casts = [
        'listing_contract_date' => 'datetime',
        'modification_timestamp' => 'datetime',
        'last_synced_at' => 'datetime',
        'price' => 'decimal:2',
        'bedrooms_total' => 'integer',
        'bathrooms_total_integer' => 'float',
        'living_area' => 'float',
        'latitude' => 'float',
        'longitude' => 'float',
        'is_published' => 'boolean',
        'publication_blocked_reasons' => 'array',
        'raw_data' => 'array',
    ];

    public function media(): HasMany
    {
        return $this->hasMany(DdfMedia::class, 'listing_key', 'listing_key')->orderBy('order');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(DdfMember::class, 'list_agent_key', 'member_key');
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(DdfOffice::class, 'list_office_key', 'office_key');
    }

    public function leads(): HasMany
    {
        return $this->hasMany(DdfLead::class, 'listing_key', 'listing_key');
    }

    public function analyticsEvents(): HasMany
    {
        return $this->hasMany(DdfAnalyticsEvent::class, 'listing_key', 'listing_key');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)
            ->where('standard_status', 'Active');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('standard_status', 'Active');
    }

    public function getFormattedAddressAttribute(): string
    {
        $parts = array_filter([
            trim(($this->street_number ? $this->street_number . ' ' : '') . ($this->street_name ?? '')),
            $this->city,
            $this->province_or_state,
            $this->postal_code,
        ]);

        return !empty($parts) ? implode(', ', $parts) : ($this->city ?? 'Location on Request');
    }

    public function getPrimaryPhotoUrlAttribute(): ?string
    {
        $preferred = $this->media()->where('is_preferred', true)->first();
        if ($preferred && !empty($preferred->media_url)) {
            return $preferred->media_url;
        }

        $first = $this->media()->first();
        return $first?->media_url;
    }
}
