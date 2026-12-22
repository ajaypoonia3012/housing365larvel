<?php

namespace Tests\Feature\Ddf;

use App\Website\Ddf\Models\DdfProperty;
use App\Core\Models\Property;
use App\Core\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class DdfDiscoveryTest extends TestCase
{
    use RefreshDatabase;

    public function test_disabled_public_discovery_route_returns_safe_notice_with_noindex(): void
    {
        Config::set('ddf.enabled', false);

        $response = $this->get(route('ddf.index'));

        $response->assertStatus(200);
        $response->assertViewIs('ddf.disabled');
        $response->assertSee('Property Discovery');
        $response->assertSee('Integration Module Pre-Approval Status');
        $response->assertSee('noindex, nofollow');
        $response->assertSee(route('properties.index'));
    }

    public function test_unpublished_records_are_inaccessible_on_public_routes(): void
    {
        // Enable publication prerequisites
        Config::set('ddf.enabled', true);
        Config::set('ddf.client_id', 'test-id');
        Config::set('ddf.client_secret', 'test-secret');
        Config::set('ddf.publication_enabled', true);
        Setting::set('ddf_agreement_confirmed', true);
        Setting::set('ddf_feed_access_confirmed', true);
        Setting::set('ddf_last_auth_test_status', 'passed');

        // Create an UNPUBLISHED listing
        $unpub = DdfProperty::create([
            'listing_key' => 'UNPUB-001',
            'city' => 'Toronto',
            'standard_status' => 'Active',
            'is_published' => false,
            'price' => 750000.00,
        ]);

        $response = $this->get(route('ddf.show', 'UNPUB-001'));
        $response->assertStatus(404);
    }

    public function test_published_records_render_with_mandatory_attribution_and_branding(): void
    {
        // Enable publication prerequisites
        Config::set('ddf.enabled', true);
        Config::set('ddf.client_id', 'test-id');
        Config::set('ddf.client_secret', 'test-secret');
        Config::set('ddf.publication_enabled', true);
        Setting::set('ddf_agreement_confirmed', true);
        Setting::set('ddf_feed_access_confirmed', true);
        Setting::set('ddf_last_auth_test_status', 'passed');

        $pub = DdfProperty::create([
            'listing_key' => 'PUB-777',
            'listing_id' => 'MLS777888',
            'city' => 'Vancouver',
            'street_number' => '1200',
            'street_name' => 'Burrard St',
            'standard_status' => 'Active',
            'is_published' => true,
            'price' => 1250000.00,
            'bedrooms_total' => 2,
            'bathrooms_total_integer' => 2.0,
            'list_office_name' => 'Royal LePage Signature Realty',
            'list_agent_name' => 'Jane Realtor',
            'public_remarks' => 'Stunning west coast condo with views.',
            'raw_data' => ['SecretInternalToken' => 'SENSITIVE_12345'],
        ]);

        // 1. Check Index page
        $responseIndex = $this->get(route('ddf.index'));
        $responseIndex->assertStatus(200);
        $responseIndex->assertSee('Powered by REALTOR.ca');
        $responseIndex->assertSee('Royal LePage Signature Realty');
        $responseIndex->assertSee('$1,250,000');

        // 2. Check Detail page
        $responseShow = $this->get(route('ddf.show', 'PUB-777'));
        $responseShow->assertStatus(200);
        $responseShow->assertSee('1200 Burrard St, Vancouver');
        $responseShow->assertSee('Royal LePage Signature Realty');
        $responseShow->assertSee('Jane Realtor');
        $responseShow->assertSee('Powered by REALTOR.ca');
        $responseShow->assertSee('https://www.realtor.ca');
        $responseShow->assertSee('The trademarks REALTOR®, REALTORS®');

        // Sensitive raw JSON metadata must NEVER be exposed
        $responseShow->assertDontSee('SENSITIVE_12345');
        $responseShow->assertDontSee('SecretInternalToken');
    }

    public function test_existing_rental_page_never_includes_ddf_records(): void
    {
        // Housing365 Rental
        Property::create([
            'title' => 'Yorkville Luxury Flat',
            'slug' => 'yorkville-luxury-flat',
            'city' => 'Toronto',
            'price' => 3800.00,
            'bedrooms' => 2,
            'bathrooms' => 2.0,
            'status' => 'Available',
        ]);

        // DDF Record
        DdfProperty::create([
            'listing_key' => 'DDF-EXCLUDE',
            'city' => 'Toronto',
            'price' => 999000.00,
            'is_published' => true,
            'standard_status' => 'Active',
        ]);

        $response = $this->get(route('properties.index'));
        $response->assertStatus(200);
        $response->assertSee('Yorkville Luxury Flat');
        $response->assertDontSee('DDF-EXCLUDE');
        $response->assertDontSee('999000');
    }

    public function test_inquire_is_blocked_with_403_when_publication_is_disabled(): void
    {
        Config::set('ddf.enabled', false);
        Config::set('ddf.publication_enabled', false);

        \Illuminate\Support\Facades\Http::fake();

        DdfProperty::create([
            'listing_key' => 'BLOCKED-INQ-KEY',
            'city' => 'Toronto',
            'standard_status' => 'Active',
            'is_published' => false,
        ]);

        $response = $this->post(route('ddf.inquire', 'BLOCKED-INQ-KEY'), [
            'name' => 'Alice Prospective',
            'email' => 'alice@example.com',
            'message' => 'Want to view this property.',
            'consent' => '1',
        ]);

        $response->assertStatus(403);

        // Verify zero leads created and zero outbound requests
        $this->assertEquals(0, \App\Website\Ddf\Models\DdfLead::count());
        \Illuminate\Support\Facades\Http::assertNothingSent();
    }

    public function test_inquire_succeeds_when_publication_is_authorized(): void
    {
        Config::set('ddf.enabled', true);
        Config::set('ddf.client_id', 'test-id');
        Config::set('ddf.client_secret', 'test-secret');
        Config::set('ddf.publication_enabled', true);
        Setting::set('ddf_agreement_confirmed', true);
        Setting::set('ddf_feed_access_confirmed', true);
        Setting::set('ddf_last_auth_test_status', 'passed');

        DdfProperty::create([
            'listing_key' => 'AUTH-INQ-KEY',
            'city' => 'Toronto',
            'standard_status' => 'Active',
            'is_published' => true,
        ]);

        $response = $this->post(route('ddf.inquire', 'AUTH-INQ-KEY'), [
            'name' => 'Bob Inquirer',
            'email' => 'bob@example.com',
            'phone' => '4165551234',
            'message' => 'Please connect me with the listing brokerage.',
            'consent' => '1',
        ]);

        $response->assertSessionHas('success');
        $this->assertEquals(1, \App\Website\Ddf\Models\DdfLead::where('listing_key', 'AUTH-INQ-KEY')->count());
    }
}
