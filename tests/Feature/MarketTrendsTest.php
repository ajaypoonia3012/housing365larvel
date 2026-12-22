<?php

namespace Tests\Feature;

use App\Cms\Models\MarketTrendSnapshot;
use App\Core\Models\Property;
use App\Core\Models\User;
use App\Website\Services\OntarioMarketTrendsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MarketTrendsTest extends TestCase
{
    use RefreshDatabase;

    public function test_market_trends_is_scoped_to_ontario_gta_lazy_loads_chartjs_and_has_clean_canonical(): void
    {
        $response = $this->get('/market-trends?municipality=mississauga&community=port-credit&property_type=Condo&range=5y');
        $response->assertStatus(200);

        $html = $response->getContent();
        $expectedCanonical = '<link rel="canonical" href="' . route('market-trends.index') . '">';
        $this->assertStringContainsString($expectedCanonical, $html);
        $this->assertStringNotContainsString('rel="canonical" href="' . route('market-trends.index') . '?', $html);

        // Chart.js lazy-loaded ONLY on /market-trends
        $this->assertStringContainsString('chart.umd.min.js', $html);
        $this->assertStringContainsString('Mississauga', $html);
        $this->assertStringContainsString('Port Credit', $html);

        // Strictly Ontario/GTA (no US metros inside municipality selector)
        $this->assertStringNotContainsString('value="miami"', $html);
        $this->assertStringNotContainsString('value="austin"', $html);
    }

    public function test_market_trends_data_endpoint_blends_live_ontario_listings_and_validates_inputs(): void
    {
        Property::create([
            'title' => 'Square One Executive Condo',
            'slug' => 'square-one-executive-condo',
            'city' => 'Mississauga',
            'state' => 'Ontario',
            'price' => 2950,
            'price_frequency' => 'month',
            'bedrooms' => 2,
            'bathrooms' => 2,
            'property_type' => 'Condo',
            'status' => 'Available',
            'details' => ['show_on_website' => true],
        ]);

        $resp = $this->getJson('/market-trends/data?municipality=mississauga&community=all&property_type=Condo&range=3y');
        $resp->assertStatus(200)
            ->assertJsonPath('filters.municipality', 'mississauga')
            ->assertJsonPath('filters.property_type', 'Condo')
            ->assertJsonPath('filters.range', '3y')
            ->assertJsonPath('filters.months_count', 36)
            ->assertJsonPath('kpis.live_h365_listings', 1);

        $data = $resp->json();
        $this->assertCount(36, $data['charts']['labels']);
        $this->assertCount(36, $data['charts']['median_rent']);
        $this->assertNotEmpty($data['leaderboard']);

        // Unknown / SQLi inputs safely fall back to defaults
        $badResp = $this->getJson("/market-trends/data?municipality=' OR 1=1--&range=99y");
        $badResp->assertStatus(200)
            ->assertJsonPath('filters.municipality', 'toronto')
            ->assertJsonPath('filters.range', '1y');
    }

    public function test_market_trends_appears_in_sitemaps_and_admin_resource_respects_rbac(): void
    {
        $this->get('/sitemap.xml')
            ->assertStatus(200)
            ->assertSee(route('market-trends.index'), false);

        $this->get('/sitemap')
            ->assertStatus(200)
            ->assertSee(route('market-trends.index'), false);

        $this->assertGreaterThan(0, MarketTrendSnapshot::count());

        $admin = User::factory()->create([
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);
        $this->actingAs($admin)
            ->get('/admin/market-trends')
            ->assertStatus(200);

        $tenant = User::factory()->create([
            'role' => User::ROLE_TENANT,
            'is_active' => true,
        ]);
        $this->actingAs($tenant)
            ->get('/admin/market-trends')
            ->assertStatus(403);
    }
}
