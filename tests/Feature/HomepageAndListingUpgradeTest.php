<?php

namespace Tests\Feature;

use App\Models\Property;
use App\Models\Service;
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
        $response->assertSee('RECO Compliant');
        $response->assertSee('From Vacant Unit to Qualified Tenant in 4 Clear Steps');
        $response->assertSee('Leasing Fee &amp; Annual Savings Estimator', false);
        $response->assertSee('calc-rent-slider', false);
        $response->assertSee('CLIENT TESTIMONIALS');
        $response->assertSee('Frequently Asked Questions');
        $response->assertSee('/services/tenant-placement', false);
        $response->assertSee('List a Property');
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
    }
}
