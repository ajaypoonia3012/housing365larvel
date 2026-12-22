<?php

namespace Tests\Feature;

use App\Cms\Models\CityLocation;
use App\Core\Models\Property;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PropertyListingTest extends TestCase
{
    use RefreshDatabase;

    public function test_properties_page_returns_http_200_with_zero_properties(): void
    {
        $response = $this->get(route('properties.index'));

        $response->assertStatus(200);
        $response->assertViewIs('properties.index');
        $response->assertViewHas('properties');
        $response->assertViewHas('allProperties');
        $response->assertSee('No matching properties found');
    }

    public function test_properties_page_works_with_existing_records_and_missing_coordinates(): void
    {
        $property = Property::create([
            'title' => 'Harbourfront Suite',
            'slug' => 'harbourfront-suite',
            'address' => '10 Queens Quay W',
            'city' => 'Toronto',
            'state' => 'Ontario',
            'country' => 'CA',
            'postal_code' => 'M5J 2R9',
            'price' => 2800.00,
            'price_frequency' => 'month',
            'bedrooms' => 2,
            'bathrooms' => 2.0,
            'sqft' => 900,
            'property_type' => 'Condo',
            'status' => 'Available',
            'featured' => true,
            'latitude' => null,
            'longitude' => null,
            'image' => '/images/sample.jpg',
            'description' => 'Bright condo on waterfront with null coordinates.',
        ]);

        $response = $this->get(route('properties.index'));

        $response->assertStatus(200);
        $response->assertSee('Harbourfront Suite');
        $response->assertSee('$2,800');

        $allProperties = $response->viewData('allProperties');
        $this->assertCount(1, $allProperties);
        $this->assertNull($allProperties->first()->latitude);
        $this->assertNull($allProperties->first()->longitude);
    }

    public function test_properties_page_works_with_valid_coordinates(): void
    {
        Property::create([
            'title' => 'Downtown Toronto Loft',
            'slug' => 'downtown-toronto-loft',
            'address' => '100 King St W',
            'city' => 'Toronto',
            'state' => 'Ontario',
            'country' => 'CA',
            'price' => 3200.00,
            'bedrooms' => 1,
            'bathrooms' => 1.0,
            'property_type' => 'Loft',
            'status' => 'Available',
            'latitude' => 43.6487000,
            'longitude' => -79.3817000,
            'description' => 'Loft with valid GPS coordinates.',
        ]);

        $response = $this->get(route('properties.index'));

        $response->assertStatus(200);
        $response->assertSee('Downtown Toronto Loft');

        $allProperties = $response->viewData('allProperties');
        $this->assertCount(1, $allProperties);
        $this->assertEquals(43.6487, round($allProperties->first()->latitude, 4));
        $this->assertEquals(-79.3817, round($allProperties->first()->longitude, 4));
    }

    public function test_page_does_not_crash_even_if_coordinates_columns_are_missing_from_database(): void
    {
        Schema::table('properties', function ($table) {
            $table->dropColumn(['latitude', 'longitude']);
        });

        $this->assertFalse(Schema::hasColumn('properties', 'latitude'));
        $this->assertFalse(Schema::hasColumn('properties', 'longitude'));

        Property::create([
            'title' => 'Unmigrated DB Suite',
            'slug' => 'unmigrated-db-suite',
            'city' => 'Toronto',
            'price' => 2000.00,
            'status' => 'Available',
        ]);

        $response = $this->get(route('properties.index'));

        $response->assertStatus(200);
        $response->assertSee('Unmigrated DB Suite');
    }

    public function test_default_availability_filtering_only_shows_available(): void
    {
        Property::create([
            'title' => 'Available Suite',
            'slug' => 'available-suite',
            'city' => 'Toronto',
            'price' => 2000.00,
            'bedrooms' => 1,
            'bathrooms' => 1.0,
            'property_type' => 'Apartment',
            'status' => 'Available',
        ]);

        Property::create([
            'title' => 'Rented Suite',
            'slug' => 'rented-suite',
            'city' => 'Toronto',
            'price' => 2100.00,
            'bedrooms' => 1,
            'bathrooms' => 1.0,
            'property_type' => 'Apartment',
            'status' => 'Rented',
        ]);

        Property::create([
            'title' => 'Pending Suite',
            'slug' => 'pending-suite',
            'city' => 'Toronto',
            'price' => 2200.00,
            'bedrooms' => 1,
            'bathrooms' => 1.0,
            'property_type' => 'Apartment',
            'status' => 'Pending',
        ]);

        $response = $this->get(route('properties.index'));

        $response->assertStatus(200);
        $response->assertSee('Available Suite');
        $response->assertDontSee('Rented Suite');
        $response->assertDontSee('Pending Suite');
    }

    public function test_custom_status_filter(): void
    {
        Property::create([
            'title' => 'Pending Review Unit',
            'slug' => 'pending-review-unit',
            'city' => 'Toronto',
            'price' => 2500.00,
            'bedrooms' => 2,
            'bathrooms' => 1.0,
            'property_type' => 'Condo',
            'status' => 'Pending',
        ]);

        $response = $this->get(route('properties.index', ['status' => 'Pending']));

        $response->assertStatus(200);
        $response->assertSee('Pending Review Unit');
    }

    public function test_city_filter(): void
    {
        Property::create([
            'title' => 'Toronto Flat',
            'slug' => 'toronto-flat',
            'city' => 'Toronto',
            'price' => 2400.00,
            'status' => 'Available',
        ]);

        Property::create([
            'title' => 'Vancouver Waterfront',
            'slug' => 'vancouver-waterfront',
            'city' => 'Vancouver',
            'price' => 3400.00,
            'status' => 'Available',
        ]);

        $response = $this->get(route('properties.index', ['city' => 'Toronto']));

        $response->assertStatus(200);
        $response->assertSee('Toronto Flat');
        $response->assertDontSee('Vancouver Waterfront');
    }

    public function test_property_type_filter(): void
    {
        Property::create([
            'title' => 'Downtown Condo',
            'slug' => 'downtown-condo',
            'city' => 'Toronto',
            'price' => 2500.00,
            'property_type' => 'Condo',
            'status' => 'Available',
        ]);

        Property::create([
            'title' => 'Suburban House',
            'slug' => 'suburban-house',
            'city' => 'Toronto',
            'price' => 4500.00,
            'property_type' => 'House',
            'status' => 'Available',
        ]);

        $response = $this->get(route('properties.index', ['property_type' => 'Condo']));

        $response->assertStatus(200);
        $response->assertSee('Downtown Condo');
        $response->assertDontSee('Suburban House');
    }

    public function test_bedroom_filter(): void
    {
        Property::create([
            'title' => 'Studio 1 Bed',
            'slug' => 'studio-1-bed',
            'city' => 'Toronto',
            'price' => 1800.00,
            'bedrooms' => 1,
            'status' => 'Available',
        ]);

        Property::create([
            'title' => 'Spacious 3 Bed',
            'slug' => 'spacious-3-bed',
            'city' => 'Toronto',
            'price' => 3800.00,
            'bedrooms' => 3,
            'status' => 'Available',
        ]);

        $response = $this->get(route('properties.index', ['bedrooms' => 2]));

        $response->assertStatus(200);
        $response->assertSee('Spacious 3 Bed');
        $response->assertDontSee('Studio 1 Bed');
    }

    public function test_price_filter(): void
    {
        Property::create([
            'title' => 'Affordable Room',
            'slug' => 'affordable-room',
            'city' => 'Toronto',
            'price' => 1600.00,
            'status' => 'Available',
        ]);

        Property::create([
            'title' => 'Luxury Penthouse',
            'slug' => 'luxury-penthouse',
            'city' => 'Toronto',
            'price' => 5000.00,
            'status' => 'Available',
        ]);

        $response = $this->get(route('properties.index', ['max_price' => 2000]));

        $response->assertStatus(200);
        $response->assertSee('Affordable Room');
        $response->assertDontSee('Luxury Penthouse');
    }

    public function test_pagination_remains_functional(): void
    {
        for ($i = 1; $i <= 14; $i++) {
            Property::create([
                'title' => sprintf('Listing Unit %02d', $i),
                'slug' => sprintf('listing-unit-%02d', $i),
                'city' => 'Toronto',
                'price' => 2000.00 + $i,
                'status' => 'Available',
                'created_at' => now()->addMinutes($i),
            ]);
        }

        $page1 = $this->get(route('properties.index'));
        $page1->assertStatus(200);
        $page1Properties = $page1->viewData('properties');
        $this->assertCount(9, $page1Properties);

        $page2 = $this->get(route('properties.index', ['page' => 2]));
        $page2->assertStatus(200);
        $page2Properties = $page2->viewData('properties');
        $this->assertCount(5, $page2Properties);
    }

    public function test_property_detail_page_loads(): void
    {
        $prop = Property::create([
            'title' => 'Yorkville Luxury Suite',
            'slug' => 'yorkville-luxury-suite',
            'city' => 'Toronto',
            'state' => 'Ontario',
            'price' => 4200.00,
            'bedrooms' => 2,
            'bathrooms' => 2.0,
            'property_type' => 'Condo',
            'status' => 'Available',
            'description' => 'Exclusive Yorkville residence.',
        ]);

        $response = $this->get(route('properties.show', $prop->slug));

        $response->assertStatus(200);
        $response->assertSee('Yorkville Luxury Suite');
    }

    public function test_property_detail_page_returns_404_for_unknown_slug(): void
    {
        $response = $this->get(route('properties.show', 'non-existent-slug-12345'));

        $response->assertStatus(404);
    }

    public function test_migration_adds_coordinates_columns_and_preserves_records(): void
    {
        $this->assertTrue(Schema::hasColumn('properties', 'latitude'));
        $this->assertTrue(Schema::hasColumn('properties', 'longitude'));

        $prop = Property::create([
            'title' => 'Persisted Record',
            'slug' => 'persisted-record',
            'city' => 'Toronto',
            'price' => 2500.00,
            'status' => 'Available',
            'latitude' => 43.6532,
            'longitude' => -79.3832,
        ]);

        $this->assertDatabaseHas('properties', [
            'id' => $prop->id,
            'title' => 'Persisted Record',
        ]);
    }

    public function test_published_property_is_accessible_through_actual_stored_slug(): void
    {
        $property = Property::create([
            'title' => 'Downtown Modern Condo',
            'slug' => 'downtown-modern-condo',
            'city' => 'Toronto',
            'price' => 2600.00,
            'status' => 'Available',
            'details' => [
                'show_on_website' => true,
            ],
        ]);

        $response = $this->get(route('properties.show', $property->slug));
        $response->assertStatus(200);
        $response->assertSee('Downtown Modern Condo');
    }

    public function test_property_id_1_slug_2_bedroom_condo_toronto_resolves_when_published(): void
    {
        $property = Property::create([
            'id' => 1,
            'title' => '2 Bedroom Apartment',
            'slug' => '2-bedroom-condo-toronto',
            'city' => 'Toronto',
            'price' => 2450.00,
            'status' => 'Available',
            'details' => [
                'show_on_website' => true,
            ],
        ]);

        $response = $this->get('/properties/2-bedroom-condo-toronto');
        $response->assertStatus(200);
        $response->assertSee('2 Bedroom Apartment');
    }

    public function test_unpublished_property_remains_inaccessible_to_public_visitors(): void
    {
        $property = Property::create([
            'title' => 'Private Internal Listing',
            'slug' => 'private-internal-listing',
            'city' => 'Toronto',
            'price' => 3100.00,
            'status' => 'Available',
            'details' => [
                'show_on_website' => false,
            ],
        ]);

        $showResponse = $this->get(route('properties.show', $property->slug));
        $showResponse->assertStatus(404);

        $indexResponse = $this->get(route('properties.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertDontSee('Private Internal Listing');
    }

    public function test_genuinely_nonexistent_slug_returns_404(): void
    {
        $response = $this->get('/properties/this-slug-definitely-does-not-exist-xyz-999');
        $response->assertStatus(404);
    }

    public function test_public_listings_page_links_to_correct_detail_url(): void
    {
        $property = Property::create([
            'title' => 'Waterfront Penthouse',
            'slug' => 'waterfront-penthouse-queen',
            'city' => 'Toronto',
            'price' => 4500.00,
            'status' => 'Available',
            'details' => [
                'show_on_website' => true,
            ],
        ]);

        $response = $this->get(route('properties.index'));
        $response->assertStatus(200);
        $response->assertSee(route('properties.show', 'waterfront-penthouse-queen'));
    }
}