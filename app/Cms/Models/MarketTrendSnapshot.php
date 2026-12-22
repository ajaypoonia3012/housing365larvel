<?php

namespace App\Cms\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class MarketTrendSnapshot extends Model
{
    protected $table = 'market_trend_snapshots';

    protected $guarded = [];

    protected static function booted(): void
    {
        static::saving(function (self $snapshot): void {
            $slug = trim((string) ($snapshot->community_slug ?? ''));
            if ($slug === '') {
                $snapshot->community_slug = Str::slug((string) ($snapshot->community_name ?? '')) ?: 'all';
            }
        });
    }

    protected $casts = [
        'median_rent' => 'integer',
        'median_price' => 'integer',
        'avg_dom' => 'float',
        'new_listings' => 'integer',
        'active_listings' => 'integer',
        'leased_listings' => 'integer',
        'gross_yield_pct' => 'float',
        'blend_live_data' => 'boolean',
        'is_published' => 'boolean',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }
}
