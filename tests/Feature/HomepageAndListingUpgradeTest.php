<?php

namespace Tests\Feature;

use App\Core\Models\Property;
use App\Cms\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageAndListingUpgradeTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_upgraded_sections_calculator_testimonials_and_faq(): void
    {
        Service::create([
            'title' => 'Tenant Placement',
            'slug' => 'tenant-placement',
            'short_description' => 'End-to-end marketing and lease signing.',
            'is_active' => true,
            'order' => 1,
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Ontario Standard Lease (OSL)');
        $response->assertSee('From Vacant Unit to Qualified Tenant in 4 Clear Steps');
        $response->assertSee('Leasing Fee &amp; Annual Savings Estimator', false);
        $response->assertSee('calc-rent-slider', false);
        $response->assertSee('TWO-SIDED SERVICE STANDARDS');
        $response->assertDontSee('David K.');
        $response->assertDontSee('BBB Accredited');
        $response->assertSee('Portal Login');
        $response->assertSee('Find a Rental');
        $response->assertSee('Owner Rent &amp; Yield Appraisal', false);
        $response->assertSee('h365-yield-modal', false);
        $response->assertSee('Frequently Asked Questions');
        $response->assertSee('/services/tenant-placement', false);
        $response->assertSee('List a Property');
        $response->assertDontSee('chart.umd.min.js', false);
    }

    public function test_properties_index_renders_saved_filter_and_active_filter_chips(): void
    {
        $property = Property::create([
            'title' => 'Upgraded Harbourview Condo',
            'slug' => 'upgraded-harbourview-condo',
            'city' => 'Toronto',
            'state' => 'Ontario',
            'price' => 3100.00,
            'price_frequency' => 'month',
            'bedrooms' => 2,
            'bathrooms' => 2.0,
            'property_type' => 'Condo',
            'status' => 'Available',
            'featured' => true,
            'amenities' => ['In-Suite Laundry', 'Concierge 24/7'],
            'details' => ['show_on_website' => true, 'virtual_tour_url' => 'https://my.matterport.com/show/?m=test'],
        ]);

        $response = $this->get(route('properties.index', ['city' => 'Toronto', 'property_type' => 'Condo']));

        $response->assertStatus(200);
        $response->assertSee('btn-filter-saved', false);
        $response->assertSee('data-favorite-id="' . $property->id . '"', false);
        $response->assertSee('3D Tour');
        $response->assertSee('In-Suite Laundry');
        $response->assertSee('Toronto');
        $response->assertSee('Condo');
        $response->assertSee(route('properties.map'), false);
    }

    public function test_interactive_rental_map_page_loads_filters_and_hides_unpublished(): void
    {
        Property::create([
            'title' => 'Downtown Map Loft',
            'slug' => 'downtown-map-loft',
            'city' => 'Toronto',
            'state' => 'Ontario',
            'price' => 2700.00,
            'bedrooms' => 1,
            'bathrooms' => 1.0,
            'property_type' => 'Loft',
            'status' => 'Available',
            'latitude' => 43.6487,
            'longitude' => -79.3817,
            'details' => ['show_on_website' => true],
        ]);

        Property::create([
            'title' => 'Hidden Private Suite',
            'slug' => 'hidden-private-suite',
            'city' => 'Toronto',
            'price' => 2100.00,
            'status' => 'Available',
            'details' => ['show_on_website' => false],
        ]);

        Property::create([
            'title' => 'Montreal Studio Unit',
            'slug' => 'montreal-studio-unit',
            'city' => 'Montreal',
            'price' => 1900.00,
            'status' => 'Available',
            'details' => ['show_on_website' => true],
        ]);

        // 1. Unfiltered /map shows published properties, excludes unpublished
        $mapResponse = $this->get(route('properties.map'));
        $mapResponse->assertStatus(200);
        $mapResponse->assertSee('Explore rentals on map');
        $mapResponse->assertSee('Draw search area');
        $mapResponse->assertSee('Search this area');
        $mapResponse->assertSee('More filters');
        $mapResponse->assertSee('Downtown Map Loft');
        $mapResponse->assertSee('Montreal Studio Unit');
        $mapResponse->assertDontSee('Hidden Private Suite');
        $mapResponse->assertSee('interactive-rental-map', false);

        // 2. Filtered /map?city=Toronto narrows cleanly
        $filtered = $this->get(route('properties.map', ['city' => 'Toronto']));
        $filtered->assertStatus(200);
        $filtered->assertSee('Downtown Map Loft');
        $filtered->assertDontSee('Montreal Studio Unit');

        // 3. Header & Footer link to /map, and /sitemap.xml includes /map
        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee(route('properties.map'), false);

        $sitemap = $this->get('/sitemap.xml');
        $sitemap->assertStatus(200);
        $sitemap->assertSee(htmlspecialchars(route('properties.map'), ENT_XML1, 'UTF-8'), false);
    }
}
