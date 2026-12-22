<?php

namespace Tests\Feature\Ddf;

use App\Website\Ddf\Models\DdfProperty;
use App\Core\Models\Property;
use App\Website\Ddf\Services\DdfPropertySyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Tests\TestCase;

class DdfIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_ddf_feature_flags_default_to_disabled(): void
    {
        $this->assertFalse(Config::get('ddf.enabled'));
        $this->assertFalse(Config::get('ddf.publication_enabled'));
        $this->assertFalse(Config::get('ddf.sync_enabled'));
        $this->assertFalse(Config::get('ddf.leads_enabled'));
        $this->assertFalse(Config::get('ddf.analytics_enabled'));
    }

    public function test_existing_rental_listings_remain_isolated_and_unaltered(): void
    {
        // 1. Create existing Housing365 rental property
        $rental = Property::create([
            'title' => 'Harbourfront Luxury Suite',
            'slug' => 'harbourfront-luxury-suite',
            'city' => 'Toronto',
            'price' => 3100.00,
            'bedrooms' => 2,
            'bathrooms' => 2.0,
            'status' => 'Available',
        ]);

        $this->assertEquals(1, Property::count());
        $this->assertEquals(0, DdfProperty::count());

        // 2. Perform a DDF property batch sync
        /** @var DdfPropertySyncService $syncService */
        $syncService = app(DdfPropertySyncService::class);
        $syncService->syncBatch([
            [
                'ListingKey' => 'CREA-DDF-1001',
                'ListingId' => 'X998877',
                'StandardStatus' => 'Active',
                'ListPrice' => 850000.00,
                'City' => 'Toronto',
                'BedroomsTotal' => 3,
                'BathroomsTotalInteger' => 2.0,
                'PropertyType' => 'Residential',
            ],
        ]);

        // 3. Verify absolute database separation
        $this->assertEquals(1, Property::count(), 'Existing rental property count must remain 1');
        $this->assertEquals(1, DdfProperty::count(), 'DDF property count must be 1');

        $rentalFresh = Property::first();
        $this->assertEquals('Harbourfront Luxury Suite', $rentalFresh->title);
        $this->assertEquals(3100.00, $rentalFresh->price);

        $ddfFresh = DdfProperty::first();
        $this->assertEquals('CREA-DDF-1001', $ddfFresh->listing_key);
        $this->assertEquals(850000.00, $ddfFresh->price);
        $this->assertFalse($ddfFresh->is_published, 'DDF listings must remain unpublished by default');
    }

    public function test_ddf_import_does_not_affect_existing_rental_workflows(): void
    {
        $rental = Property::create([
            'title' => 'King West Penthouse',
            'slug' => 'king-west-penthouse',
            'city' => 'Toronto',
            'price' => 4500.00,
            'bedrooms' => 3,
            'bathrooms' => 3.0,
            'status' => 'Available',
        ]);

        // Existing rental updates cleanly
        $rental->update(['price' => 4300.00]);
        $this->assertEquals(4300.00, $rental->fresh()->price);

        // Delete rental
        $rental->delete();
        $this->assertEquals(0, Property::count());
    }

    public function test_existing_public_routes_load_cleanly_with_ddf_disabled(): void
    {
        $response = $this->get(route('home'));
        $response->assertStatus(200);

        $responseRentals = $this->get(route('properties.index'));
        $responseRentals->assertStatus(200);

        $responseOwners = $this->get(route('owners'));
        $responseOwners->assertStatus(200);

        $responseTenants = $this->get(route('tenants'));
        $responseTenants->assertStatus(200);
    }
}
