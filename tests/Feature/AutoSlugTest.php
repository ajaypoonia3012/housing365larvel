<?php

namespace Tests\Feature;

use App\Cms\Filament\Resources\BlogPosts\Pages\CreateBlogPost;
use App\Cms\Filament\Resources\CityLocations\Pages\CreateCityLocation;
use App\Cms\Filament\Resources\Pages\Pages\CreatePage;
use App\Cms\Models\BlogPost;
use App\Cms\Models\CityLocation;
use App\Cms\Models\JobPosting;
use App\Cms\Models\MarketTrendSnapshot;
use App\Cms\Models\Page;
use App\Cms\Models\Service;
use App\Core\Models\Property;
use App\Core\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AutoSlugTest extends TestCase
{
    use RefreshDatabase;

    public function test_models_auto_generate_unique_slugs_with_numeric_suffix_and_preserve_manual_slugs(): void
    {
        $p1 = Property::create([
            'title' => 'Luxury Harbour Condo',
            'property_type' => 'Condo',
            'status' => 'Available',
            'price' => 3200,
            'address' => '18 Harbour St',
            'city' => 'Toronto',
            'country' => 'CA',
        ]);
        $p2 = Property::create([
            'title' => 'Luxury Harbour Condo',
            'property_type' => 'Condo',
            'status' => 'Available',
            'price' => 3400,
            'address' => '20 Harbour St',
            'city' => 'Toronto',
            'country' => 'CA',
        ]);
        $p3 = Property::create([
            'title' => 'Luxury Harbour Condo',
            'slug' => 'custom-harbour-penthouse',
            'property_type' => 'Condo',
            'status' => 'Available',
            'price' => 4500,
            'address' => '22 Harbour St',
            'city' => 'Toronto',
            'country' => 'CA',
        ]);

        $this->assertSame('luxury-harbour-condo', $p1->slug);
        $this->assertSame('luxury-harbour-condo-2', $p2->slug);
        $this->assertSame('custom-harbour-penthouse', $p3->slug);

        // Updating an existing record with an empty slug does not break or collide with itself
        $p1->update(['title' => 'Updated Harbour Condo']);
        $this->assertSame('luxury-harbour-condo', $p1->fresh()->slug);

        $city1 = CityLocation::create([
            'name' => 'North York',
            'province_or_state' => 'Ontario',
            'country' => 'CA',
        ]);
        $city2 = CityLocation::create([
            'name' => 'North York',
            'slug' => '   ',
            'province_or_state' => 'Ontario',
            'country' => 'CA',
        ]);
        $this->assertSame('north-york', $city1->slug);
        $this->assertSame('north-york-2', $city2->slug);

        $post1 = BlogPost::create([
            'title' => 'Toronto Rent Index Q4',
            'content' => '<p>Body</p>',
        ]);
        $post2 = BlogPost::create([
            'title' => 'Toronto Rent Index Q4',
            'content' => '<p>Body</p>',
        ]);
        $this->assertSame('toronto-rent-index-q4', $post1->slug);
        $this->assertSame('toronto-rent-index-q4-2', $post2->slug);

        $job1 = JobPosting::create([
            'title' => 'Leasing Coordinator',
            'department' => 'Leasing & Property Management',
            'employment_type' => 'Full-time',
            'location' => 'Toronto, ON',
            'summary' => 'Coordinate unit showings and lease execution.',
            'description' => 'Full leasing coordinator description.',
        ]);
        $job2 = JobPosting::create([
            'title' => 'Leasing Coordinator',
            'department' => 'Leasing & Property Management',
            'employment_type' => 'Full-time',
            'location' => 'Toronto, ON',
            'summary' => 'Coordinate unit showings and lease execution.',
            'description' => 'Full leasing coordinator description.',
        ]);
        $this->assertSame('leasing-coordinator', $job1->slug);
        $this->assertSame('leasing-coordinator-2', $job2->slug);

        $page1 = Page::create(['title' => 'Landlord Handbook']);
        $page2 = Page::create(['title' => 'Landlord Handbook']);
        $this->assertSame('landlord-handbook', $page1->slug);
        $this->assertSame('landlord-handbook-2', $page2->slug);

        $service1 = Service::create(['title' => 'Full Leasing', 'category' => 'landlords']);
        $service2 = Service::create(['title' => 'Full Leasing', 'category' => 'landlords']);
        $this->assertSame('full-leasing', $service1->slug);
        $this->assertSame('full-leasing-2', $service2->slug);
    }

    public function test_market_trend_snapshot_populates_blank_community_slug_from_community_name(): void
    {
        $snap1 = MarketTrendSnapshot::create([
            'municipality_slug' => 'toronto',
            'municipality_name' => 'Toronto',
            'community_name' => 'Waterfront Communities C1',
            'community_slug' => '',
            'property_type' => 'condo_apt',
            'period_month' => '2026-08',
            'median_rent' => 2800,
        ]);
        $snap2 = MarketTrendSnapshot::create([
            'municipality_slug' => 'toronto',
            'municipality_name' => 'Toronto',
            'community_name' => 'Waterfront Communities C1',
            'community_slug' => '',
            'property_type' => 'condo_apt',
            'period_month' => '2026-09',
            'median_rent' => 2825,
        ]);

        $this->assertSame('waterfront-communities-c1', $snap1->community_slug);
        $this->assertSame('waterfront-communities-c1', $snap2->community_slug);
    }

    public function test_filament_forms_auto_populate_slug_on_create_and_allow_editing_or_blank_save(): void
    {
        $admin = User::factory()->create([
            'role' => 'super_admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin);
        Filament::setCurrentPanel('admin');

        // Live preview populates slug from title, and user can edit slug before save
        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Mississauga Guide',
            ])
            ->assertFormSet([
                'slug' => 'mississauga-guide',
            ])
            ->fillForm([
                'slug' => 'custom-mississauga-page',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('pages', [
            'title' => 'Mississauga Guide',
            'slug' => 'custom-mississauga-page',
        ]);

        // Leaving slug blank in Filament form saves cleanly via HasAutoSlug
        Livewire::test(CreateCityLocation::class)
            ->fillForm([
                'name' => 'Vaughan',
                'slug' => '',
                'province_or_state' => 'Ontario',
                'country' => 'CA',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('city_locations', [
            'name' => 'Vaughan',
            'slug' => 'vaughan',
        ]);

        Livewire::test(CreateBlogPost::class)
            ->fillForm([
                'title' => 'GTA Winter Maintenance Checklist',
                'category' => 'Owner Tips',
                'content' => '<p>Checklist content.</p>',
            ])
            ->assertFormSet([
                'slug' => 'gta-winter-maintenance-checklist',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('blog_posts', [
            'title' => 'GTA Winter Maintenance Checklist',
            'slug' => 'gta-winter-maintenance-checklist',
        ]);
    }
}
