<?php

namespace App\Website\Services;

use App\Cms\Models\MarketTrendSnapshot;
use App\Core\Models\Property;
use App\Crm\Leasing\Models\Lease;
use App\Website\Ddf\Models\DdfProperty;
use App\Website\Ddf\Services\DdfConfigService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class OntarioMarketTrendsService
{
    /**
     * Canonical Ontario / GTA municipalities and communities.
     *
     * @return array<string, array{
     *     name: string,
     *     region: string,
     *     base_rent: int,
     *     base_price: int,
     *     base_dom: float,
     *     base_active: int,
     *     base_leased: int,
     *     communities: array<string, array{name: string, multiplier: float, dom_delta: float, weight: float}>
     * }>
     */
    public function municipalities(): array
    {
        return [
            'toronto' => [
                'name' => 'Toronto',
                'region' => 'City of Toronto',
                'base_rent' => 2780,
                'base_price' => 765000,
                'base_dom' => 17.5,
                'base_active' => 3180,
                'base_leased' => 2410,
                'communities' => [
                    'all' => ['name' => 'All Toronto Communities', 'multiplier' => 1.00, 'dom_delta' => 0.0, 'weight' => 1.00],
                    'downtown-waterfront' => ['name' => 'Downtown & Waterfront', 'multiplier' => 1.08, 'dom_delta' => -1.5, 'weight' => 0.24],
                    'king-west-liberty' => ['name' => 'King West & Liberty Village', 'multiplier' => 1.06, 'dom_delta' => -2.0, 'weight' => 0.19],
                    'yonge-eglinton' => ['name' => 'Midtown (Yonge & Eglinton)', 'multiplier' => 0.99, 'dom_delta' => -0.5, 'weight' => 0.18],
                    'annex-yorkville' => ['name' => 'The Annex & Yorkville', 'multiplier' => 1.15, 'dom_delta' => 1.0, 'weight' => 0.13],
                    'leslieville-riverdale' => ['name' => 'Leslieville & Riverdale', 'multiplier' => 1.02, 'dom_delta' => -1.2, 'weight' => 0.14],
                ],
            ],
            'north-york' => [
                'name' => 'North York',
                'region' => 'Toronto North',
                'base_rent' => 2620,
                'base_price' => 720000,
                'base_dom' => 16.5,
                'base_active' => 1240,
                'base_leased' => 980,
                'communities' => [
                    'all' => ['name' => 'All North York Communities', 'multiplier' => 1.00, 'dom_delta' => 0.0, 'weight' => 1.00],
                    'willowdale-sheppard' => ['name' => 'Willowdale & Yonge-Sheppard', 'multiplier' => 1.03, 'dom_delta' => -1.2, 'weight' => 0.36],
                    'don-mills-consumers' => ['name' => 'Don Mills & Consumers Corridor', 'multiplier' => 0.97, 'dom_delta' => -0.8, 'weight' => 0.28],
                    'bayview-village' => ['name' => 'Bayview Village', 'multiplier' => 1.05, 'dom_delta' => 0.6, 'weight' => 0.20],
                ],
            ],
            'mississauga' => [
                'name' => 'Mississauga',
                'region' => 'Peel Region (GTA West)',
                'base_rent' => 2590,
                'base_price' => 710000,
                'base_dom' => 18.0,
                'base_active' => 1160,
                'base_leased' => 890,
                'communities' => [
                    'all' => ['name' => 'All Mississauga Communities', 'multiplier' => 1.00, 'dom_delta' => 0.0, 'weight' => 1.00],
                    'city-centre-square-one' => ['name' => 'City Centre & Square One', 'multiplier' => 1.02, 'dom_delta' => -1.5, 'weight' => 0.40],
                    'port-credit' => ['name' => 'Port Credit & Lakeview', 'multiplier' => 1.11, 'dom_delta' => -1.0, 'weight' => 0.24],
                    'erin-mills' => ['name' => 'Erin Mills & Churchill Meadows', 'multiplier' => 0.98, 'dom_delta' => 0.8, 'weight' => 0.22],
                ],
            ],
            'markham' => [
                'name' => 'Markham',
                'region' => 'York Region',
                'base_rent' => 2690,
                'base_price' => 845000,
                'base_dom' => 17.0,
                'base_active' => 640,
                'base_leased' => 510,
                'communities' => [
                    'all' => ['name' => 'All Markham Communities', 'multiplier' => 1.00, 'dom_delta' => 0.0, 'weight' => 1.00],
                    'downtown-markham' => ['name' => 'Downtown Markham & Unionville', 'multiplier' => 1.06, 'dom_delta' => -1.4, 'weight' => 0.45],
                    'cornell' => ['name' => 'Cornell & Greensborough', 'multiplier' => 0.96, 'dom_delta' => 0.5, 'weight' => 0.30],
                ],
            ],
            'vaughan' => [
                'name' => 'Vaughan',
                'region' => 'York Region',
                'base_rent' => 2650,
                'base_price' => 825000,
                'base_dom' => 18.5,
                'base_active' => 720,
                'base_leased' => 560,
                'communities' => [
                    'all' => ['name' => 'All Vaughan Communities', 'multiplier' => 1.00, 'dom_delta' => 0.0, 'weight' => 1.00],
                    'vmc-metropolitan' => ['name' => 'Vaughan Metropolitan Centre', 'multiplier' => 0.98, 'dom_delta' => -1.0, 'weight' => 0.48],
                    'woodbridge' => ['name' => 'Woodbridge & Vellore Village', 'multiplier' => 1.04, 'dom_delta' => 0.7, 'weight' => 0.34],
                ],
            ],
            'oakville' => [
                'name' => 'Oakville',
                'region' => 'Halton Region',
                'base_rent' => 2890,
                'base_price' => 940000,
                'base_dom' => 16.0,
                'base_active' => 480,
                'base_leased' => 395,
                'communities' => [
                    'all' => ['name' => 'All Oakville Communities', 'multiplier' => 1.00, 'dom_delta' => 0.0, 'weight' => 1.00],
                    'downtown-kerr' => ['name' => 'Downtown Oakville & Kerr Village', 'multiplier' => 1.08, 'dom_delta' => -1.0, 'weight' => 0.38],
                    'uptown-glen-abbey' => ['name' => 'Uptown Core & Glen Abbey', 'multiplier' => 0.97, 'dom_delta' => 0.4, 'weight' => 0.42],
                ],
            ],
            'brampton' => [
                'name' => 'Brampton',
                'region' => 'Peel Region (GTA West)',
                'base_rent' => 2420,
                'base_price' => 685000,
                'base_dom' => 19.0,
                'base_active' => 690,
                'base_leased' => 520,
                'communities' => [
                    'all' => ['name' => 'All Brampton Communities', 'multiplier' => 1.00, 'dom_delta' => 0.0, 'weight' => 1.00],
                    'mount-pleasant' => ['name' => 'Mount Pleasant & Bram West', 'multiplier' => 1.04, 'dom_delta' => -0.8, 'weight' => 0.45],
                    'downtown-queen' => ['name' => 'Downtown Brampton & Queen Corridor', 'multiplier' => 0.95, 'dom_delta' => 0.6, 'weight' => 0.35],
                ],
            ],
            'richmond-hill' => [
                'name' => 'Richmond Hill',
                'region' => 'York Region',
                'base_rent' => 2680,
                'base_price' => 835000,
                'base_dom' => 17.5,
                'base_active' => 450,
                'base_leased' => 360,
                'communities' => [
                    'all' => ['name' => 'All Richmond Hill Communities', 'multiplier' => 1.00, 'dom_delta' => 0.0, 'weight' => 1.00],
                    'yonge-highway7' => ['name' => 'Yonge & Highway 7 / Langstaff', 'multiplier' => 1.01, 'dom_delta' => -1.1, 'weight' => 0.50],
                    'oak-ridges' => ['name' => 'Oak Ridges & Bayview Hill', 'multiplier' => 1.06, 'dom_delta' => 0.9, 'weight' => 0.32],
                ],
            ],
            'ottawa' => [
                'name' => 'Ottawa',
                'region' => 'Eastern Ontario',
                'base_rent' => 2240,
                'base_price' => 580000,
                'base_dom' => 15.5,
                'base_active' => 820,
                'base_leased' => 675,
                'communities' => [
                    'all' => ['name' => 'All Ottawa Communities', 'multiplier' => 1.00, 'dom_delta' => 0.0, 'weight' => 1.00],
                    'centretown-byward' => ['name' => 'Centretown & ByWard Market', 'multiplier' => 1.05, 'dom_delta' => -1.5, 'weight' => 0.38],
                    'kanata-barrhaven' => ['name' => 'Kanata & Barrhaven', 'multiplier' => 0.97, 'dom_delta' => 0.4, 'weight' => 0.36],
                ],
            ],
        ];
    }

    /**
     * @return array<string, array{label: string, rent_multiplier: float, price_multiplier: float, dom_delta: float, volume_weight: float}>
     */
    public function propertyTypes(): array
    {
        return [
            'All' => ['label' => 'All Property Types', 'rent_multiplier' => 1.00, 'price_multiplier' => 1.00, 'dom_delta' => 0.0, 'volume_weight' => 1.00],
            'Condo' => ['label' => 'Condo Apartments', 'rent_multiplier' => 0.93, 'price_multiplier' => 0.82, 'dom_delta' => -1.2, 'volume_weight' => 0.52],
            'Detached' => ['label' => 'Detached Homes', 'rent_multiplier' => 1.32, 'price_multiplier' => 1.62, 'dom_delta' => 2.5, 'volume_weight' => 0.20],
            'Townhouse' => ['label' => 'Townhouses', 'rent_multiplier' => 1.12, 'price_multiplier' => 1.16, 'dom_delta' => 0.6, 'volume_weight' => 0.18],
            'Multi-Unit' => ['label' => 'Multi-Unit / Multiplex', 'rent_multiplier' => 1.24, 'price_multiplier' => 1.38, 'dom_delta' => 1.4, 'volume_weight' => 0.10],
        ];
    }

    /**
     * @return array<string, int>
     */
    public function timeRanges(): array
    {
        return [
            '1y' => 12,
            '3y' => 36,
            '5y' => 60,
        ];
    }

    /**
     * Build complete Ontario/GTA Market Trends payload for SSR or JSON API.
     *
     * @return array<string, mixed>
     */
    public function getTrendsReport(
        ?string $municipality = 'toronto',
        ?string $community = 'all',
        ?string $propertyType = 'All',
        ?string $range = '1y'
    ): array {
        $municipalities = $this->municipalities();
        $propertyTypes = $this->propertyTypes();
        $ranges = $this->timeRanges();

        $muniSlug = array_key_exists((string) $municipality, $municipalities) ? (string) $municipality : 'toronto';
        $muniMeta = $municipalities[$muniSlug];

        $communities = $muniMeta['communities'];
        $commSlug = array_key_exists((string) $community, $communities) ? (string) $community : 'all';
        $commMeta = $communities[$commSlug];

        $propType = array_key_exists((string) $propertyType, $propertyTypes) ? (string) $propertyType : 'All';
        $rangeKey = array_key_exists(strtolower((string) $range), $ranges) ? strtolower((string) $range) : '1y';
        $monthsCount = $ranges[$rangeKey];

        // Fetch stored/Admin-managed snapshots first
        $series = $this->loadSeries($muniSlug, $commSlug, $propType, $monthsCount);

        // Live Housing365 DB metrics for blending & local inventory cards
        $liveStats = $this->collectLiveOntarioStats($muniMeta['name'], $propType);

        if (! empty($series)) {
            $lastIdx = count($series) - 1;
            $latest = $series[$lastIdx];
            if (($latest['blend_live_data'] ?? true) && $liveStats['count'] > 0 && $liveStats['median_rent'] > 0) {
                // Blend live Housing365 listings into latest period gently (25% weight when small sample, up to 50%)
                $weight = min(0.50, max(0.15, $liveStats['count'] * 0.08));
                $blendedRent = (int) round(($latest['median_rent'] * (1 - $weight)) + ($liveStats['median_rent'] * $weight));
                $series[$lastIdx]['median_rent'] = $blendedRent;
                $series[$lastIdx]['active_listings'] += $liveStats['count'];
                $series[$lastIdx]['new_listings'] += $liveStats['recent_count'];
                $series[$lastIdx]['leased_listings'] += $liveStats['active_leases'];
            }
        }

        $latest = $series[count($series) - 1] ?? [
            'period_month' => now()->format('Y-m'),
            'median_rent' => $muniMeta['base_rent'],
            'median_price' => $muniMeta['base_price'],
            'avg_dom' => $muniMeta['base_dom'],
            'new_listings' => $muniMeta['base_leased'],
            'active_listings' => $muniMeta['base_active'],
            'leased_listings' => $muniMeta['base_leased'],
            'gross_yield_pct' => 4.4,
        ];

        $yearAgoIdx = max(0, count($series) - 13);
        $yearAgo = $series[$yearAgoIdx] ?? $latest;
        $yoyPct = $yearAgo['median_rent'] > 0
            ? round((($latest['median_rent'] - $yearAgo['median_rent']) / $yearAgo['median_rent']) * 100, 1)
            : 0.0;

        $absorptionPct = $latest['active_listings'] > 0
            ? round(($latest['leased_listings'] / $latest['active_listings']) * 100, 1)
            : 0.0;

        $temperature = match (true) {
            $absorptionPct >= 75.0 => ['label' => 'Competitive Landlord Market', 'tone' => 'emerald', 'summary' => 'High lease absorption and faster placement velocity across well-priced suites.'],
            $absorptionPct >= 55.0 => ['label' => 'Balanced Rental Market', 'tone' => 'cyan', 'summary' => 'Healthy supply-demand balance with predictable 2-to-3 week lease-ups.'],
            default => ['label' => 'Renter-Friendly Market', 'tone' => 'amber', 'summary' => 'Higher active inventory gives qualified renters broader selection and leverage.'],
        };

        $medianPrice = (int) ($latest['median_price'] ?: ($latest['median_rent'] * 265));
        $estimatedYieldPct = $latest['gross_yield_pct'] ?: ($medianPrice > 0 ? round((($latest['median_rent'] * 12) / $medianPrice) * 100, 2) : 4.2);
        $priceToRentRatio = $latest['median_rent'] > 0 ? round($medianPrice / ($latest['median_rent'] * 12), 1) : 22.5;

        return [
            'filters' => [
                'municipality' => $muniSlug,
                'municipality_name' => $muniMeta['name'],
                'region' => $muniMeta['region'],
                'community' => $commSlug,
                'community_name' => $commMeta['name'],
                'property_type' => $propType,
                'property_type_label' => $propertyTypes[$propType]['label'],
                'range' => $rangeKey,
                'months_count' => $monthsCount,
            ],
            'options' => [
                'municipalities' => collect($municipalities)->map(fn (array $m, string $slug): array => [
                    'slug' => $slug,
                    'name' => $m['name'],
                    'region' => $m['region'],
                ])->values()->all(),
                'communities' => collect($communities)->map(fn (array $c, string $slug): array => [
                    'slug' => $slug,
                    'name' => $c['name'],
                ])->values()->all(),
                'property_types' => collect($propertyTypes)->map(fn (array $t, string $key): array => [
                    'key' => $key,
                    'label' => $t['label'],
                ])->values()->all(),
                'ranges' => [
                    ['key' => '1y', 'label' => '1 Year'],
                    ['key' => '3y', 'label' => '3 Years'],
                    ['key' => '5y', 'label' => '5 Years'],
                ],
            ],
            'kpis' => [
                'median_rent' => (int) $latest['median_rent'],
                'yoy_change_pct' => $yoyPct,
                'avg_dom' => round((float) $latest['avg_dom'], 1),
                'active_listings' => (int) $latest['active_listings'],
                'new_listings' => (int) $latest['new_listings'],
                'leased_listings' => (int) $latest['leased_listings'],
                'absorption_rate_pct' => $absorptionPct,
                'market_temperature' => $temperature,
                'median_price' => $medianPrice,
                'gross_yield_pct' => round((float) $estimatedYieldPct, 2),
                'price_to_rent_ratio' => $priceToRentRatio,
                'live_h365_listings' => $liveStats['count'],
                'live_h365_leases' => $liveStats['active_leases'],
                'period_label' => Carbon::createFromFormat('Y-m', $latest['period_month'])->format('M Y'),
            ],
            'charts' => [
                'labels' => array_map(
                    fn (array $row): string => Carbon::createFromFormat('Y-m', $row['period_month'])->format('M y'),
                    $series
                ),
                'median_rent' => array_map(fn (array $row): int => (int) $row['median_rent'], $series),
                'avg_dom' => array_map(fn (array $row): float => round((float) $row['avg_dom'], 1), $series),
                'new_listings' => array_map(fn (array $row): int => (int) $row['new_listings'], $series),
                'active_listings' => array_map(fn (array $row): int => (int) $row['active_listings'], $series),
                'leased_listings' => array_map(fn (array $row): int => (int) $row['leased_listings'], $series),
                'rent_distribution' => $this->buildRentDistribution((int) $latest['median_rent'], (int) $latest['leased_listings']),
            ],
            'leaderboard' => $this->buildLeaderboard($muniSlug, $propType),
            'matching_properties' => $liveStats['sample_properties'],
        ];
    }

    /**
     * Compact snapshot cards for the Homepage Ontario/GTA preview strip.
     *
     * @return list<array<string, mixed>>
     */
    public function getHomepageSnapshots(): array
    {
        $featured = ['toronto', 'north-york', 'mississauga', 'markham'];
        $cards = [];

        foreach ($featured as $slug) {
            $report = $this->getTrendsReport($slug, 'all', 'All', '1y');
            $cards[] = [
                'slug' => $slug,
                'name' => $report['filters']['municipality_name'],
                'region' => $report['filters']['region'],
                'median_rent' => $report['kpis']['median_rent'],
                'yoy_change_pct' => $report['kpis']['yoy_change_pct'],
                'avg_dom' => $report['kpis']['avg_dom'],
                'absorption_rate_pct' => $report['kpis']['absorption_rate_pct'],
                'temperature' => $report['kpis']['market_temperature']['label'],
                'url' => route('market-trends.index', ['municipality' => $slug]),
            ];
        }

        return $cards;
    }

    /**
     * Seed 60-month baseline Ontario/GTA snapshots idempotently (called by migration, seeder, and Admin action).
     */
    public function seedBaselineSnapshots(): int
    {
        if (! Schema::hasTable('market_trend_snapshots')) {
            return 0;
        }

        $rows = [];
        $now = now();
        $endMonth = $now->copy()->startOfMonth();
        $municipalities = $this->municipalities();
        $propertyTypes = $this->propertyTypes();

        foreach ($municipalities as $muniSlug => $muni) {
            // Seed 60 months for municipality-level ('all' community) across all property types
            foreach ($propertyTypes as $propType => $typeMeta) {
                for ($i = 59; $i >= 0; $i--) {
                    $period = $endMonth->copy()->subMonths($i);
                    $rows[] = $this->synthesizeRow(
                        $muniSlug,
                        $muni['name'],
                        'all',
                        $muni['communities']['all']['name'],
                        $propType,
                        $period,
                        $muni,
                        $muni['communities']['all'],
                        $typeMeta,
                        $i,
                        $now
                    );
                }
            }

            // Seed 60 months for each community under 'All' property type (and 12 months for each specific type)
            foreach ($muni['communities'] as $commSlug => $commMeta) {
                if ($commSlug === 'all') {
                    continue;
                }
                for ($i = 59; $i >= 0; $i--) {
                    $period = $endMonth->copy()->subMonths($i);
                    $rows[] = $this->synthesizeRow(
                        $muniSlug,
                        $muni['name'],
                        $commSlug,
                        $commMeta['name'],
                        'All',
                        $period,
                        $muni,
                        $commMeta,
                        $propertyTypes['All'],
                        $i,
                        $now
                    );
                }
            }
        }

        $inserted = 0;
        foreach (array_chunk($rows, 250) as $chunk) {
            DB::table('market_trend_snapshots')->upsert(
                $chunk,
                ['municipality_slug', 'community_slug', 'property_type', 'period_month'],
                ['municipality_name', 'community_name', 'median_rent', 'median_price', 'avg_dom', 'new_listings', 'active_listings', 'leased_listings', 'gross_yield_pct', 'is_published', 'updated_at']
            );
            $inserted += count($chunk);
        }

        return $inserted;
    }

    /**
     * Load historical time-series from DB snapshots with deterministic fallback if a slice isn't explicitly seeded.
     *
     * @return list<array<string, mixed>>
     */
    protected function loadSeries(string $muniSlug, string $commSlug, string $propType, int $monthsCount): array
    {
        $endMonth = now()->startOfMonth();
        $startKey = $endMonth->copy()->subMonths($monthsCount - 1)->format('Y-m');

        if (Schema::hasTable('market_trend_snapshots')) {
            $records = MarketTrendSnapshot::published()
                ->where('municipality_slug', $muniSlug)
                ->where('community_slug', $commSlug)
                ->where('property_type', $propType)
                ->where('period_month', '>=', $startKey)
                ->orderBy('period_month')
                ->get();

            if ($records->count() >= min(12, $monthsCount)) {
                return $records->map(fn (MarketTrendSnapshot $r): array => [
                    'period_month' => $r->period_month,
                    'median_rent' => $r->median_rent,
                    'median_price' => $r->median_price,
                    'avg_dom' => $r->avg_dom,
                    'new_listings' => $r->new_listings,
                    'active_listings' => $r->active_listings,
                    'leased_listings' => $r->leased_listings,
                    'gross_yield_pct' => $r->gross_yield_pct,
                    'blend_live_data' => $r->blend_live_data,
                ])->values()->all();
            }
        }

        // Deterministic synthesis fallback (e.g. community + specific property type combination)
        $muni = $this->municipalities()[$muniSlug];
        $comm = $muni['communities'][$commSlug] ?? $muni['communities']['all'];
        $typeMeta = $this->propertyTypes()[$propType] ?? $this->propertyTypes()['All'];
        $now = now();
        $series = [];

        for ($i = $monthsCount - 1; $i >= 0; $i--) {
            $period = $endMonth->copy()->subMonths($i);
            $series[] = $this->synthesizeRow(
                $muniSlug,
                $muni['name'],
                $commSlug,
                $comm['name'],
                $propType,
                $period,
                $muni,
                $comm,
                $typeMeta,
                $i,
                $now
            );
        }

        return $series;
    }

    /**
     * @param  array<string, mixed>  $muni
     * @param  array<string, mixed>  $comm
     * @param  array<string, mixed>  $typeMeta
     * @return array<string, mixed>
     */
    protected function synthesizeRow(
        string $muniSlug,
        string $muniName,
        string $commSlug,
        string $commName,
        string $propType,
        Carbon $period,
        array $muni,
        array $comm,
        array $typeMeta,
        int $monthsAgo,
        Carbon $timestamp
    ): array {
        // Multi-year GTA rental cycle curve (2021-2026 realistic seasonality & moderation)
        $monthNum = (int) $period->format('n');
        $seasonFactor = 1.0 + (sin((($monthNum - 4) / 12) * 2 * M_PI) * 0.032);
        // Earlier years slightly lower with 2023-2024 peak and steady 2025-2026 plateau
        $cycleFactor = match (true) {
            $monthsAgo >= 48 => 0.84,
            $monthsAgo >= 36 => 0.92,
            $monthsAgo >= 24 => 1.01,
            $monthsAgo >= 12 => 1.02,
            default => 1.00 - ($monthsAgo * 0.0015),
        };

        $seedOffset = (crc32($muniSlug . $commSlug . $propType . $period->format('Y-m')) % 29) - 14;
        $medianRent = (int) round(
            ($muni['base_rent'] * $comm['multiplier'] * $typeMeta['rent_multiplier'] * $seasonFactor * $cycleFactor)
            + $seedOffset
        );
        $medianRent = max(1450, (int) (round($medianRent / 10) * 10));

        $medianPrice = (int) round(
            ($muni['base_price'] * $comm['multiplier'] * $typeMeta['price_multiplier'] * (0.94 + ($cycleFactor * 0.06))) / 1000
        ) * 1000;

        $seasonalDomDelta = cos((($monthNum - 1) / 12) * 2 * M_PI) * 2.2;
        $avgDom = round(max(8.0, $muni['base_dom'] + $comm['dom_delta'] + $typeMeta['dom_delta'] + $seasonalDomDelta), 1);

        $volumeScale = $comm['weight'] * $typeMeta['volume_weight'] * (0.92 + ($seasonFactor - 0.97) * 2.1);
        $active = max(18, (int) round($muni['base_active'] * $volumeScale));
        $leased = max(12, (int) round($muni['base_leased'] * $volumeScale * (1.03 - ($seasonalDomDelta * 0.015))));
        $newListings = max($leased, (int) round($leased * 1.12));

        $yieldPct = $medianPrice > 0 ? round((($medianRent * 12) / $medianPrice) * 100, 2) : 4.25;

        return [
            'municipality_slug' => $muniSlug,
            'municipality_name' => $muniName,
            'community_slug' => $commSlug,
            'community_name' => $commName,
            'property_type' => $propType,
            'period_month' => $period->format('Y-m'),
            'median_rent' => $medianRent,
            'median_price' => $medianPrice,
            'avg_dom' => $avgDom,
            'new_listings' => $newListings,
            'active_listings' => $active,
            'leased_listings' => $leased,
            'gross_yield_pct' => $yieldPct,
            'blend_live_data' => true,
            'is_published' => true,
            'created_at' => $timestamp,
            'updated_at' => $timestamp,
        ];
    }

    /**
     * Collect live Housing365 DB + CRM Lease + DDF (if enabled) stats for Ontario municipality.
     *
     * @return array{count: int, recent_count: int, active_leases: int, median_rent: int, sample_properties: Collection<int, Property>}
     */
    protected function collectLiveOntarioStats(string $municipalityName, string $propType): array
    {
        $count = 0;
        $recentCount = 0;
        $activeLeases = 0;
        $medianRent = 0;
        $sampleProperties = collect();

        try {
            if (Schema::hasTable('properties')) {
                $baseQuery = Property::query()->where('status', 'Available');
                if (Schema::hasColumn('properties', 'details')) {
                    $baseQuery->where(function ($q): void {
                        $q->whereNull('details->show_on_website')
                            ->orWhere('details->show_on_website', true)
                            ->orWhere('details->show_on_website', '1')
                            ->orWhere('details->show_on_website', 1);
                    });
                }

                // Match Toronto + North York for Toronto queries cleanly
                if (strtolower($municipalityName) === 'toronto') {
                    $baseQuery->whereIn(DB::raw('LOWER(city)'), ['toronto', 'north york', 'etobicoke', 'scarborough']);
                } else {
                    $baseQuery->whereRaw('LOWER(city) = ?', [strtolower($municipalityName)]);
                }

                if ($propType !== 'All') {
                    $baseQuery->where('property_type', $propType);
                }

                $prices = (clone $baseQuery)->pluck('price')->map(fn ($v): float => (float) $v)->filter(fn ($v): bool => $v > 0)->sort()->values();
                $count = $prices->count();
                if ($count > 0) {
                    $mid = (int) floor($count / 2);
                    $medianRent = (int) round($count % 2 === 0 ? ($prices[$mid - 1] + $prices[$mid]) / 2 : $prices[$mid]);
                }

                $recentCount = (clone $baseQuery)->where('created_at', '>=', now()->subDays(30))->count();
                $sampleProperties = (clone $baseQuery)->latest()->take(3)->get();
            }

            if (Schema::hasTable('leases')) {
                $activeLeases = Lease::where('status', 'active')->count();
            }

            if (
                Schema::hasTable('ddf_properties')
                && class_exists(DdfConfigService::class)
                && app(DdfConfigService::class)->isPublicationEnabled()
            ) {
                $ddfCount = DdfProperty::published()
                    ->whereRaw('LOWER(city) = ?', [strtolower($municipalityName)])
                    ->count();
                $count += $ddfCount;
            }
        } catch (\Throwable) {
            // Keep resilient if tables aren't migrated yet
        }

        return [
            'count' => $count,
            'recent_count' => $recentCount,
            'active_leases' => $activeLeases,
            'median_rent' => $medianRent,
            'sample_properties' => $sampleProperties,
        ];
    }

    /**
     * Build 5 rent price distribution brackets around the local median.
     *
     * @return array{labels: list<string>, counts: list<int>}
     */
    protected function buildRentDistribution(int $medianRent, int $leasedListings): array
    {
        $total = max(40, $leasedListings);
        $weights = match (true) {
            $medianRent >= 2900 => [0.08, 0.20, 0.34, 0.24, 0.14],
            $medianRent >= 2500 => [0.14, 0.32, 0.30, 0.16, 0.08],
            default => [0.24, 0.38, 0.24, 0.10, 0.04],
        };

        return [
            'labels' => ['Under $2,000', '$2,000–$2,600', '$2,600–$3,200', '$3,200–$4,000', '$4,000+'],
            'counts' => array_map(fn (float $w): int => max(1, (int) round($total * $w)), $weights),
        ];
    }

    /**
     * Build community leaderboard if a municipality is selected, or municipality leaderboard across Ontario/GTA.
     *
     * @return list<array<string, mixed>>
     */
    protected function buildLeaderboard(string $muniSlug, string $propType): array
    {
        $muni = $this->municipalities()[$muniSlug];
        $rows = [];

        foreach ($muni['communities'] as $commSlug => $commMeta) {
            if ($commSlug === 'all') {
                continue;
            }
            $series = $this->loadSeries($muniSlug, $commSlug, $propType, 13);
            $latest = $series[count($series) - 1];
            $prev = $series[0] ?? $latest;
            $yoy = $prev['median_rent'] > 0 ? round((($latest['median_rent'] - $prev['median_rent']) / $prev['median_rent']) * 100, 1) : 0.0;
            $absorption = $latest['active_listings'] > 0 ? round(($latest['leased_listings'] / $latest['active_listings']) * 100, 1) : 0.0;

            $rows[] = [
                'scope' => 'community',
                'municipality_slug' => $muniSlug,
                'community_slug' => $commSlug,
                'label' => $commMeta['name'],
                'sublabel' => $muni['name'] . ', ON',
                'median_rent' => (int) $latest['median_rent'],
                'yoy_pct' => $yoy,
                'avg_dom' => round((float) $latest['avg_dom'], 1),
                'active_listings' => (int) $latest['active_listings'],
                'absorption_pct' => $absorption,
                'yield_pct' => round((float) ($latest['gross_yield_pct'] ?? 4.3), 2),
                'drill_url' => route('market-trends.index', [
                    'municipality' => $muniSlug,
                    'community' => $commSlug,
                    'property_type' => $propType,
                ]),
                'listings_url' => route('properties.index', ['city' => $muni['name']]),
            ];
        }

        // Also include GTA sibling municipalities comparison rows
        foreach ($this->municipalities() as $otherSlug => $otherMeta) {
            if ($otherSlug === $muniSlug) {
                continue;
            }
            $series = $this->loadSeries($otherSlug, 'all', $propType, 13);
            $latest = $series[count($series) - 1];
            $prev = $series[0] ?? $latest;
            $yoy = $prev['median_rent'] > 0 ? round((($latest['median_rent'] - $prev['median_rent']) / $prev['median_rent']) * 100, 1) : 0.0;
            $absorption = $latest['active_listings'] > 0 ? round(($latest['leased_listings'] / $latest['active_listings']) * 100, 1) : 0.0;

            $rows[] = [
                'scope' => 'municipality',
                'municipality_slug' => $otherSlug,
                'community_slug' => 'all',
                'label' => $otherMeta['name'],
                'sublabel' => $otherMeta['region'],
                'median_rent' => (int) $latest['median_rent'],
                'yoy_pct' => $yoy,
                'avg_dom' => round((float) $latest['avg_dom'], 1),
                'active_listings' => (int) $latest['active_listings'],
                'absorption_pct' => $absorption,
                'yield_pct' => round((float) ($latest['gross_yield_pct'] ?? 4.3), 2),
                'drill_url' => route('market-trends.index', [
                    'municipality' => $otherSlug,
                    'property_type' => $propType,
                ]),
                'listings_url' => route('properties.index', ['city' => $otherMeta['name']]),
            ];
        }

        return $rows;
    }
}
