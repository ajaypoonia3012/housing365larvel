<?php

namespace Tests\Feature;

use App\Core\Models\Property;
use App\Core\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PropertyManagementAndGalleryTest extends TestCase
{
    use RefreshDatabase;

    public function test_property_can_be_created_with_full_details_and_15_image_gallery(): void
    {
        $galleryImages = [];
        for ($i = 1; $i <= 15; $i++) {
            $galleryImages[] = "properties/gallery/photo_{$i}.jpg";
        }

        $property = Property::create([
            'title' => 'Harbourfront Executive Penthouse',
            'slug' => 'harbourfront-executive-penthouse',
            'address' => '250 Queens Quay W, Suite 3201',
            'city' => 'Toronto',
            'state' => 'Ontario',
            'country' => 'CA',
            'postal_code' => 'M5J 2N8',
            'price' => 4850.00,
            'price_frequency' => 'month',
            'bedrooms' => 3,
            'bathrooms' => 2.5,
            'sqft' => 1650,
            'property_type' => 'Penthouse',
            'status' => 'Available',
            'featured' => true,
            'image' => 'properties/covers/cover_main.jpg',
            'gallery' => $galleryImages,
            'amenities' => ['Balcony', 'In-Suite Laundry', 'Concierge 24/7', 'Fitness Centre', 'Underground Parking'],
            'description' => 'Spectacular lake-view penthouse with designer Italian finishes, quartz countertops, and wrap-around terrace.',
            'details' => [
                'show_on_website' => true,
                'incentives' => '1 Month Free on 13-Month Lease',
                'listing_overview' => 'Ultra-luxury living on the Toronto waterfront.',
                'appliance_finishes' => 'Integrated / Panel-Ready',
                'countertops_kitchen' => 'Calacatta Quartz',
                'dishwasher_included' => true,
                'refrigerator_mfr' => 'Miele',
                'range_mfr' => 'Bosch 800 Series',
                'laundry_type' => 'In-Suite Stacked',
                'washer_mfr' => 'Miele TwinDos',
                'heating_ac_unit' => 'Central Heat Pump',
                'individual_thermostat' => true,
                'heated_floors' => true,
                'balcony_type' => 'Private Terrace',
                'view' => 'Panoramic Lake Ontario & CN Tower Skyline',
                'parking_spaces' => 2,
                'parking_details' => 'Underground Heated EV Stall P2-14',
                'lockers_count' => 1,
                'heat_included' => true,
                'water_included' => true,
                'ac_included' => true,
                'electricity_included' => false,
                // Private operational fields that MUST NEVER leak publicly
                'unit_owner_name' => 'Secret Investment Corp',
                'unit_owner_contact' => 'owner.private@example.com',
                'tenant_contact_name' => 'Prior Tenant Private',
                'insurance_policy_number' => 'PRIV-INS-999888',
                'showing_instructions' => 'Lockbox on railing code 9988 DO NOT LEAK',
                'creator_record_id' => 'SYS-REC-994411',
            ],
        ]);

        $this->assertDatabaseHas('properties', [
            'id' => $property->id,
            'slug' => 'harbourfront-executive-penthouse',
            'price' => '4850.00',
        ]);

        $this->assertCount(15, $property->gallery);
        $this->assertCount(15, $property->all_public_images);
        $this->assertEquals(asset('storage/properties/covers/cover_main.jpg'), $property->primary_image_url);
    }

    public function test_primary_image_falls_back_to_gallery_first_item_or_placeholder(): void
    {
        // 1. Property with no cover image, but gallery has images
        $propertyWithGallery = Property::create([
            'title' => 'King West Studio',
            'slug' => 'king-west-studio',
            'city' => 'Toronto',
            'price' => 1950.00,
            'image' => null,
            'gallery' => ['properties/gallery/first_photo.jpg', 'properties/gallery/second_photo.jpg'],
        ]);

        $this->assertEquals(asset('storage/properties/gallery/first_photo.jpg'), $propertyWithGallery->primary_image_url);

        // 2. Property with neither cover nor gallery
        $emptyProperty = Property::create([
            'title' => 'Bare Listing',
            'slug' => 'bare-listing',
            'city' => 'Toronto',
            'price' => 2000.00,
            'image' => null,
            'gallery' => null,
        ]);

        $this->assertEquals('/city-placeholder-c.svg', $emptyProperty->primary_image_url);
    }

    public function test_external_image_urls_and_relative_storage_paths_resolve_accurately(): void
    {
        $externalUrl = 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?w=800';
        $property = Property::create([
            'title' => 'Unsplash Listing',
            'slug' => 'unsplash-listing',
            'city' => 'Toronto',
            'price' => 2500.00,
            'image' => $externalUrl,
            'gallery' => [
                'properties/gallery/local_pic.png',
                'https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?w=800'
            ],
        ]);

        $this->assertEquals($externalUrl, $property->primary_image_url);
        $allImages = $property->all_public_images;
        $this->assertCount(3, $allImages);
        $this->assertEquals($externalUrl, $allImages[0]);
        $this->assertEquals(asset('storage/properties/gallery/local_pic.png'), $allImages[1]);
        $this->assertEquals('https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?w=800', $allImages[2]);
    }

    public function test_public_details_page_renders_15_image_gallery_specs_and_incentives(): void
    {
        $gallery = [];
        for ($i = 1; $i <= 15; $i++) {
            $gallery[] = "properties/gallery/view_{$i}.jpg";
        }

        $property = Property::create([
            'title' => 'Luxury 3BR Sub-Penthouse',
            'slug' => 'luxury-3br-sub-penthouse',
            'address' => '88 Scott Street',
            'city' => 'Toronto',
            'state' => 'Ontario',
            'postal_code' => 'M5E 0A9',
            'price' => 5200.00,
            'bedrooms' => 3,
            'bathrooms' => 3.0,
            'sqft' => 1800,
            'property_type' => 'Condo',
            'status' => 'Available',
            'image' => 'properties/covers/cover_luxury.jpg',
            'gallery' => $gallery,
            'amenities' => ['Sky Lounge', 'Infinity Pool', 'Valet Parking'],
            'description' => 'Remarkable luxury living in Financial District.',
            'details' => [
                'show_on_website' => true,
                'incentives' => '$1,000 Signing Bonus',
                'listing_overview' => 'Premier high-rise residence.',
                'appliance_finishes' => 'Integrated / Panel-Ready',
                'refrigerator_mfr' => 'Sub-Zero',
                'dishwasher_included' => true,
                'laundry_type' => 'In-Suite Side-by-Side',
                'parking_spaces' => 2,
                'heat_included' => true,
                'water_included' => true,
                // Private fields
                'unit_owner_name' => 'Confidential HighNetWorth Client',
                'insurance_policy_number' => 'INS-CONFIDENTIAL-4422',
                'showing_instructions' => 'Strict Secret Access Code: 1234',
            ],
        ]);

        $response = $this->get(route('properties.show', $property->slug));

        $response->assertStatus(200);
        $response->assertSee('Luxury 3BR Sub-Penthouse');
        $response->assertSee('$5,200');
        $response->assertSee('$1,000 Signing Bonus');
        $response->assertSee('Sub-Zero');
        $response->assertSee('15 Photos');
        $response->assertSee('housing365-gallery-section', false);
        $response->assertSee('galleryLightboxModal', false);

        // Verify Strict Privacy - sensitive owner/tenant fields must NEVER appear in HTML
        $response->assertDontSee('Confidential HighNetWorth Client');
        $response->assertDontSee('INS-CONFIDENTIAL-4422');
        $response->assertDontSee('Strict Secret Access Code: 1234');
    }

    public function test_unpublished_property_is_excluded_from_public_listings_and_returns_404(): void
    {
        $property = Property::create([
            'title' => 'Draft Internal Unit',
            'slug' => 'draft-internal-unit',
            'city' => 'Toronto',
            'price' => 3000.00,
            'status' => 'Available',
            'details' => [
                'show_on_website' => false, // explicitly unpublished
            ],
        ]);

        // 1. Should not appear on public /properties index
        $indexResponse = $this->get(route('properties.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertDontSee('Draft Internal Unit');

        // 2. Direct route access should 404
        $showResponse = $this->get(route('properties.show', $property->slug));
        $showResponse->assertStatus(404);
    }

    public function test_legacy_local_storage_urls_are_safely_normalized(): void
    {
        $legacyUrls = [
            'http://localhost/storage/properties/covers/legacy1.jpg',
            'http://127.0.0.1:8000/storage/properties/covers/legacy2.jpg',
            'https://localhost:8000/storage/properties/covers/legacy3.jpg',
            '//127.0.0.1/storage/properties/covers/legacy4.jpg',
            '/storage/properties/covers/legacy5.jpg',
            'storage/properties/covers/legacy6.jpg',
        ];

        foreach ($legacyUrls as $legacyUrl) {
            $normalized = Property::normalizeStoragePath($legacyUrl);
            $this->assertNotNull($normalized);
            $this->assertStringStartsWith('properties/covers/legacy', $normalized);
            $resolved = Property::resolveImageUrl($legacyUrl);
            $this->assertStringContainsString('storage/properties/covers/legacy', $resolved);
        }
    }

    public function test_unsafe_paths_and_traversal_are_rejected(): void
    {
        $unsafePaths = [
            '../../etc/passwd',
            '..\\..\\windows\\system32\\cmd.exe',
            "properties/covers/image.jpg\0.php",
            'C:\\inetpub\\wwwroot\\image.png',
            'D:/housing365-laravel/secret.key',
            '/etc/shadow',
            '/var/www/html/exploit.jpg',
        ];

        foreach ($unsafePaths as $unsafe) {
            $this->assertTrue(Property::isUnsafePath($unsafe));
            $this->assertFalse(Property::isImageValid($unsafe));
            $this->assertEquals('/city-placeholder-c.svg', Property::resolveImageUrl($unsafe));
        }
    }

    public function test_homepage_and_public_listings_render_resolved_images(): void
    {
        $property = Property::create([
            'title' => 'Waterfront Beacon Penthouse',
            'slug' => 'waterfront-beacon-penthouse',
            'city' => 'Toronto',
            'price' => 3800.00,
            'featured' => true,
            'status' => 'Available',
            'image' => 'properties/covers/beacon.jpg',
            'details' => ['show_on_website' => true],
        ]);

        // 1. Homepage featured property cards render primary_image_url
        $homeResponse = $this->get(route('home'));
        $homeResponse->assertStatus(200);
        $homeResponse->assertSee($property->primary_image_url, false);
        $homeResponse->assertSee('onerror="this.onerror=null; this.src=\'/city-placeholder-c.svg\';"', false);

        // 2. Public listings page renders primary_image_url
        $indexResponse = $this->get(route('properties.index'));
        $indexResponse->assertStatus(200);
        $indexResponse->assertSee($property->primary_image_url, false);
        $indexResponse->assertSee('onerror="this.onerror=null; this.src=\'/city-placeholder-c.svg\';"', false);
    }
}
