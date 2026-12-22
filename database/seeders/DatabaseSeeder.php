<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Core\Models\User;
use App\Core\Models\Setting;
use App\Cms\Models\Page;
use App\Cms\Models\Service;
use App\Core\Models\Property;
use App\Cms\Models\CityLocation;
use App\Cms\Models\Testimonial;
use App\Cms\Models\TeamMember;
use App\Cms\Models\BlogPost;
use App\Cms\Models\Faq;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Admin User
        User::firstOrCreate(
            ['email' => 'admin@housing365.com'],
            [
                'name' => 'Housing365 Administrator',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
            ]
        );

        // 2. Exact Housing365 Dynamic Brand & Site Settings
        $settings = [
            ['key' => 'site_name', 'value' => 'Housing365', 'group' => 'brand', 'label' => 'Brand Name'],
            ['key' => 'site_tagline', 'value' => 'Full-Service Leasing & Property Management Across Canada and the United States', 'group' => 'brand', 'label' => 'Brand Tagline'],
            ['key' => 'contact_email', 'value' => 'contact@housing365.ca', 'group' => 'contact', 'label' => 'Contact Email'],
            ['key' => 'contact_phone', 'value' => '+1 (417) 804-3904', 'group' => 'contact', 'label' => 'Primary Phone'],
            ['key' => 'contact_phone_alt', 'value' => '', 'group' => 'contact', 'label' => 'Secondary Phone'],
            ['key' => 'whatsapp_number', 'value' => '+1 (417) 804-3904', 'group' => 'contact', 'label' => 'Official WhatsApp Number'],
            ['key' => 'whatsapp_enabled', 'value' => '1', 'group' => 'contact', 'label' => 'Enable WhatsApp Chatbot Widget'],
            ['key' => 'whatsapp_agent_name', 'value' => 'Housing365 Concierge', 'group' => 'contact', 'label' => 'WhatsApp Agent Display Name'],
            ['key' => 'office_address', 'value' => '1108 - 250 Consumers Road, North York, ON M2J 4V6, Canada', 'group' => 'contact', 'label' => 'Head Office Address'],
            
            // Hero Section Settings
            ['key' => 'hero_eyebrow', 'value' => 'CANADA & UNITED STATES', 'group' => 'hero', 'label' => 'Hero Eyebrow Badge'],
            ['key' => 'hero_title_part1', 'value' => 'Stress-Free Property Ownership, ', 'group' => 'hero', 'label' => 'Hero Title Regular'],
            ['key' => 'hero_title_part2', 'value' => 'Higher Returns.', 'group' => 'hero', 'label' => 'Hero Title Highlight'],
            ['key' => 'hero_subtitle', 'value' => 'Full-service leasing and property management company delivering end-to-end leasing execution for landlords, property managers, and institutional rental operators across Canada and the United States.', 'group' => 'hero', 'label' => 'Hero Subheadline'],
            ['key' => 'hero_cta_primary_text', 'value' => 'Talk to an Expert', 'group' => 'hero', 'label' => 'Primary Button Text'],
            ['key' => 'hero_cta_primary_link', 'value' => '/contact', 'group' => 'hero', 'label' => 'Primary Button Link'],
            ['key' => 'hero_cta_secondary_text', 'value' => 'Explore Services', 'group' => 'hero', 'label' => 'Secondary Button Text'],
            ['key' => 'hero_cta_secondary_link', 'value' => '/services', 'group' => 'hero', 'label' => 'Secondary Button Link'],

            // 5 Hero Stats
            ['key' => 'hero_stat_1_val', 'value' => '10K+', 'group' => 'hero_stats', 'label' => 'Stat 1 Value'],
            ['key' => 'hero_stat_1_lbl', 'value' => 'Properties Leased', 'group' => 'hero_stats', 'label' => 'Stat 1 Label'],
            ['key' => 'hero_stat_2_val', 'value' => '98%', 'group' => 'hero_stats', 'label' => 'Stat 2 Value'],
            ['key' => 'hero_stat_2_lbl', 'value' => 'Owner Satisfaction', 'group' => 'hero_stats', 'label' => 'Stat 2 Label'],
            ['key' => 'hero_stat_3_val', 'value' => '50+', 'group' => 'hero_stats', 'label' => 'Stat 3 Value'],
            ['key' => 'hero_stat_3_lbl', 'value' => 'Major Cities', 'group' => 'hero_stats', 'label' => 'Stat 3 Label'],
            ['key' => 'hero_stat_4_val', 'value' => 'End-to-End', 'group' => 'hero_stats', 'label' => 'Stat 4 Value'],
            ['key' => 'hero_stat_4_lbl', 'value' => 'Leasing Execution', 'group' => 'hero_stats', 'label' => 'Stat 4 Label'],
            ['key' => 'hero_stat_5_val', 'value' => 'Trusted by', 'group' => 'hero_stats', 'label' => 'Stat 5 Value'],
            ['key' => 'hero_stat_5_lbl', 'value' => 'Landlords & Institutions', 'group' => 'hero_stats', 'label' => 'Stat 5 Label'],

            // Performance Card Floating Widget
            ['key' => 'perf_rental_income', 'value' => '$16,500', 'group' => 'perf_card', 'label' => 'Card: Rental Income'],
            ['key' => 'perf_occupancy', 'value' => '100%', 'group' => 'perf_card', 'label' => 'Card: Occupancy Rate'],
            ['key' => 'perf_time_to_lease', 'value' => '12 Days', 'group' => 'perf_card', 'label' => 'Card: Avg Time to Lease'],

            // Owner Value Section
            ['key' => 'owner_val_eyebrow', 'value' => 'OWNERS', 'group' => 'owner_block', 'label' => 'Owner Eyebrow'],
            ['key' => 'owner_val_title', 'value' => 'Maximize Rental Value with a Trusted Partner', 'group' => 'owner_block', 'label' => 'Owner Title'],
            ['key' => 'owner_val_desc', 'value' => 'From single-family homes to multi-unit buildings, we help landlords and institutional owners achieve higher returns with less stress.', 'group' => 'owner_block', 'label' => 'Owner Subtitle'],
            ['key' => 'owner_metric_1_val', 'value' => '30%', 'group' => 'owner_block', 'label' => 'Owner Metric 1 Val'],
            ['key' => 'owner_metric_1_lbl', 'value' => 'Faster Lease-Up', 'group' => 'owner_block', 'label' => 'Owner Metric 1 Lbl'],
            ['key' => 'owner_metric_2_val', 'value' => '15%', 'group' => 'owner_block', 'label' => 'Owner Metric 2 Val'],
            ['key' => 'owner_metric_2_lbl', 'value' => 'Higher Rental Value', 'group' => 'owner_block', 'label' => 'Owner Metric 2 Lbl'],
            ['key' => 'owner_metric_3_val', 'value' => '98%', 'group' => 'owner_block', 'label' => 'Owner Metric 3 Val'],
            ['key' => 'owner_metric_3_lbl', 'value' => 'Owner Satisfaction', 'group' => 'owner_block', 'label' => 'Owner Metric 3 Lbl'],

            // Tenant Section
            ['key' => 'tenant_eyebrow', 'value' => 'FOR TENANTS', 'group' => 'tenant_block', 'label' => 'Tenant Eyebrow'],
            ['key' => 'tenant_title', 'value' => "Find a Home You'll Love", 'group' => 'tenant_block', 'label' => 'Tenant Title'],
            ['key' => 'tenant_desc', 'value' => 'Explore high-quality rental properties across Canada and the United States. We make the rental process simple, transparent, and stress-free.', 'group' => 'tenant_block', 'label' => 'Tenant Subtitle'],

            // CTA Banner
            ['key' => 'cta_banner_eyebrow', 'value' => 'GET STARTED TODAY', 'group' => 'cta_banner', 'label' => 'CTA Eyebrow'],
            ['key' => 'cta_banner_title', 'value' => "Let's Make Your Rental Property a Success", 'group' => 'cta_banner', 'label' => 'CTA Title'],
            ['key' => 'cta_banner_desc', 'value' => 'Connect with our dedicated leasing and property management team today.', 'group' => 'cta_banner', 'label' => 'CTA Subtitle'],
            ['key' => 'cta_banner_button_text', 'value' => 'Talk to an Expert', 'group' => 'cta_banner', 'label' => 'CTA Button Text'],
            ['key' => 'cta_banner_button_link', 'value' => '/contact', 'group' => 'cta_banner', 'label' => 'CTA Button Link'],

            // Social & Footer
            ['key' => 'facebook_url', 'value' => 'https://facebook.com/housing365', 'group' => 'social', 'label' => 'Facebook'],
            ['key' => 'instagram_url', 'value' => 'https://instagram.com/housing365', 'group' => 'social', 'label' => 'Instagram'],
            ['key' => 'linkedin_url', 'value' => 'https://www.linkedin.com/company/housing365/', 'group' => 'social', 'label' => 'LinkedIn'],
            ['key' => 'tiktok_url', 'value' => 'https://www.tiktok.com/@housing365', 'group' => 'social', 'label' => 'TikTok'],
            ['key' => 'x_url', 'value' => 'https://x.com/housing365', 'group' => 'social', 'label' => 'X / Twitter'],
            ['key' => 'nextdoor_url', 'value' => 'https://nextdoor.com/agency-detail/ca/ontario/city-of-ontario/', 'group' => 'social', 'label' => 'Nextdoor'],
            ['key' => 'footer_copyright', 'value' => '© 2026 Housing365 Inc. All rights reserved.', 'group' => 'brand', 'label' => 'Copyright'],
        ];

        foreach ($settings as $s) {
            Setting::updateOrCreate(['key' => $s['key']], $s);
        }

        // 3. Exact 8 Housing365 Services
        Service::truncate();
        $services = [
            [
                'title' => 'Tenant Placement',
                'slug' => 'tenant-placement',
                'category' => 'owners',
                'icon' => 'home',
                'short_description' => 'Market, show and place high-quality tenants quickly.',
                'full_description' => 'Complete tenant placement execution: professional staging, HDR photography, MLS syndication, full Equifax credit validation, employment verification, and standard legal lease execution.',
                'features' => ['MLS & Multi-Portal Syndication', 'Equifax & TransUnion Credit Check', 'Employment & Income Verification', 'Standard Tenancy Agreement Drafting'],
                'pricing_info' => '50% of first month rent',
                'order' => 1,
                'is_active' => true,
            ],
            [
                'title' => 'Leasing Services',
                'slug' => 'leasing-services',
                'category' => 'owners',
                'icon' => 'clipboard-check',
                'short_description' => 'End-to-end leasing execution and support.',
                'full_description' => 'Dedicated leasing management with proactive lease renewals, dispute resolution, compliance, and ongoing owner advisory.',
                'features' => ['End-to-End File Handling', 'Legal Tenancy Board Compliance', 'Lease Renewal Optimization', 'Dedicated Leasing Specialist'],
                'pricing_info' => 'Full-service package',
                'order' => 2,
                'is_active' => true,
            ],
            [
                'title' => 'Tenant Screening',
                'slug' => 'tenant-screening',
                'category' => 'owners',
                'icon' => 'shield-check',
                'short_description' => 'Comprehensive background, credit and income verification.',
                'full_description' => 'Protect your asset with our multi-layered screening process covering Canadian & US credit histories, public records, and landlord reference checks.',
                'features' => ['Criminal & Background Checks', 'Cross-Border Credit Bureaus', 'Previous Landlord Reference Calls', 'Bank Statement & Paystub Verification'],
                'pricing_info' => 'Included in placement',
                'order' => 3,
                'is_active' => true,
            ],
            [
                'title' => 'Rent Guarantee',
                'slug' => 'rent-guarantee',
                'category' => 'owners',
                'icon' => 'badge-dollar-sign',
                'short_description' => 'Reduced risk with our rental guarantee program.',
                'full_description' => 'Never worry about rent payment interruptions. Receive uninterrupted monthly rent payments even if a resident experiences temporary payment delays.',
                'features' => ['Guaranteed Monthly Direct Deposit', 'Legal Eviction Coverage Protection', 'Zero Interruption Cash Flow', 'Automated Pre-Authorized Debit'],
                'pricing_info' => 'Optional add-on coverage',
                'order' => 4,
                'is_active' => true,
            ],
            [
                'title' => 'Tenant Insurance',
                'slug' => 'tenant-insurance',
                'category' => 'tenants',
                'icon' => 'shield',
                'short_description' => 'Protect your property and rental income.',
                'full_description' => 'Mandatory content and liability insurance built directly into the tenant lease signup workflow.',
                'features' => ['$1M-$2M Third-Party Liability', 'Water Damage & Fire Coverage', 'Temporary Relocation Living Costs', 'Digital Policy Issuance'],
                'pricing_info' => 'Starting at $18/mo for tenants',
                'order' => 5,
                'is_active' => true,
            ],
            [
                'title' => 'Tenant Guarantor',
                'slug' => 'tenant-guarantor',
                'category' => 'tenants',
                'icon' => 'user-check',
                'short_description' => 'Additional security for peace of mind.',
                'full_description' => 'Co-signer and institutional guarantee support for international students, newcomers, and remote workers with overseas income.',
                'features' => ['Newcomer Friendly', 'International Guarantor Validation', 'Institutional Lease Backing', 'Fast 24-hr Approvals'],
                'pricing_info' => 'Tiered guarantor plans',
                'order' => 6,
                'is_active' => true,
            ],
            [
                'title' => 'Rental Preparation',
                'slug' => 'rental-preparation',
                'category' => 'owners',
                'icon' => 'sparkles',
                'short_description' => 'Get your property market-ready with professional support.',
                'full_description' => 'Professional interior staging, 4K video tours, floor plan laser measurements, and minor repairs to ensure maximum rental yield.',
                'features' => ['Virtual & Physical Staging', 'HDR Photography & 3D Matterport', 'Touch-up & Paint Refresh', 'Keyless Lockbox Setup'],
                'pricing_info' => 'Custom property quote',
                'order' => 7,
                'is_active' => true,
            ],
            [
                'title' => 'Portal & Technology',
                'slug' => 'portal-and-technology',
                'category' => 'technology',
                'icon' => 'monitor',
                'short_description' => 'Manage your property anytime with our owner portal.',
                'full_description' => 'Cloud-based 24/7 owner command centre with real-time financial statements, maintenance logs, lease docs, and tax summaries.',
                'features' => ['24/7 Cloud Access', 'Live Rent Collection Tracking', 'Maintenance Ticket Status', 'Annual Tax Year-End Exports'],
                'pricing_info' => 'Complimentary with management',
                'order' => 8,
                'is_active' => true,
            ],
        ];

        foreach ($services as $srv) {
            Service::create($srv);
        }

        // 4. Exact 4 Featured Properties from HomeFeaturedPropertiesBlock
        Property::truncate();
        $properties = [
            [
                'title' => '2 Bedroom Condo',
                'slug' => '2-bedroom-condo-toronto',
                'address' => 'Downtown Toronto Waterfront',
                'city' => 'Toronto',
                'state' => 'Ontario',
                'country' => 'CA',
                'postal_code' => 'M5J 2N8',
                'price' => 2450.00,
                'price_frequency' => 'month',
                'bedrooms' => 2,
                'bathrooms' => 2.0,
                'sqft' => 850,
                'property_type' => 'Condo',
                'status' => 'Available',
                'featured' => true,
                'image' => 'https://images.unsplash.com/photo-1522708323590-d24dbb6b0267?w=800&auto=format&fit=crop&q=80',
                'amenities' => ['Balcony', 'In-Suite Laundry', 'Concierge', 'Gym', 'Dishwasher'],
                'description' => 'Stunning modern 2 bedroom condo with open concept kitchen, floor-to-ceiling windows, and lake views.',
            ],
            [
                'title' => 'Spacious Family Home',
                'slug' => 'spacious-family-home-vancouver',
                'address' => 'West Point Grey',
                'city' => 'Vancouver',
                'state' => 'British Columbia',
                'country' => 'CA',
                'postal_code' => 'V6R 1B2',
                'price' => 3200.00,
                'price_frequency' => 'month',
                'bedrooms' => 4,
                'bathrooms' => 3.0,
                'sqft' => 2100,
                'property_type' => 'House',
                'status' => 'Available',
                'featured' => true,
                'image' => 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?w=800&auto=format&fit=crop&q=80',
                'amenities' => ['Private Garden', 'Garage Parking', 'Fireplace', 'Modern Kitchen', 'Basement Suite'],
                'description' => 'Beautiful 4 bedroom family residence located in top school catchments with private yard and updated interiors.',
            ],
            [
                'title' => 'Luxury 1 Bedroom Condo',
                'slug' => 'luxury-1-bedroom-condo-new-york',
                'address' => 'Midtown West',
                'city' => 'New York',
                'state' => 'New York',
                'country' => 'US',
                'postal_code' => '10019',
                'price' => 4500.00,
                'price_frequency' => 'month',
                'bedrooms' => 1,
                'bathrooms' => 1.0,
                'sqft' => 650,
                'property_type' => 'Condo',
                'status' => 'Available',
                'featured' => true,
                'image' => 'https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?w=800&auto=format&fit=crop&q=80',
                'amenities' => ['Doorman 24/7', 'Rooftop Lounge', 'Fitness Center', 'Keyless Entry', 'Subway Access'],
                'description' => 'Ultra-chic Midtown Manhattan residence with designer Italian fixtures, high ceilings, and skyline vistas.',
            ],
            [
                'title' => 'Modern Townhouse',
                'slug' => 'modern-townhouse-miami',
                'address' => 'Brickell Financial District',
                'city' => 'Miami',
                'state' => 'Florida',
                'country' => 'US',
                'postal_code' => '33131',
                'price' => 3800.00,
                'price_frequency' => 'month',
                'bedrooms' => 3,
                'bathrooms' => 3.0,
                'sqft' => 1800,
                'property_type' => 'Townhouse',
                'status' => 'Available',
                'featured' => true,
                'image' => 'https://images.unsplash.com/photo-1580587771525-78b9dba3b914?w=800&auto=format&fit=crop&q=80',
                'amenities' => ['Private Pool', 'Covered Patio', 'Impact Windows', 'Smart Thermostat', 'EV Charger'],
                'description' => 'Sophisticated multi-level townhouse in prime Brickell area with private terrace and premium architectural finishes.',
            ],
        ];

        foreach ($properties as $prop) {
            Property::create($prop);
        }

        // 5. Exact 6 Cities from HomeCitiesShowcaseBlock
        CityLocation::truncate();
        $cities = [
            [
                'name' => 'Toronto',
                'slug' => 'toronto',
                'province_or_state' => 'Ontario',
                'country' => 'CA',
                'tier' => 1,
                'avg_rent' => '$2,450',
                'available_units_count' => 140,
                'description' => 'Canada financial hub with premier downtown and midtown residential communities.',
                'image' => 'https://images.unsplash.com/photo-1517090504586-fde19ea6066f?w=800&auto=format&fit=crop&q=80',
                'is_featured' => true
            ],
            [
                'name' => 'Vancouver',
                'slug' => 'vancouver',
                'province_or_state' => 'British Columbia',
                'country' => 'CA',
                'tier' => 1,
                'avg_rent' => '$2,850',
                'available_units_count' => 95,
                'description' => 'Breathtaking coastal and mountain backdrop with high-end downtown and suburban suites.',
                'image' => 'https://images.unsplash.com/photo-1559511260-66a654ae982a?w=600&auto=format&fit=crop&q=80',
                'is_featured' => true
            ],
            [
                'name' => 'Montreal',
                'slug' => 'montreal',
                'province_or_state' => 'Quebec',
                'country' => 'CA',
                'tier' => 1,
                'avg_rent' => '$1,950',
                'available_units_count' => 88,
                'description' => 'Historic architecture and vibrant urban lifestyle along the Saint Lawrence river.',
                'image' => 'https://images.unsplash.com/photo-1519178614-68673b201f36?w=600&auto=format&fit=crop&q=80',
                'is_featured' => true
            ],
            [
                'name' => 'Calgary',
                'slug' => 'calgary',
                'province_or_state' => 'Alberta',
                'country' => 'CA',
                'tier' => 2,
                'avg_rent' => '$1,850',
                'available_units_count' => 62,
                'description' => 'Booming economic centre with spacious single-family homes and luxury Beltline high-rises.',
                'image' => 'https://images.unsplash.com/photo-1591474200742-8e512e6f98f8?w=600&auto=format&fit=crop&q=80',
                'is_featured' => true
            ],
            [
                'name' => 'New York',
                'slug' => 'new-york',
                'province_or_state' => 'New York',
                'country' => 'US',
                'tier' => 1,
                'avg_rent' => '$4,200',
                'available_units_count' => 120,
                'description' => 'Global capital offering prestigious apartments in Manhattan, Brooklyn, and Queens.',
                'image' => 'https://images.unsplash.com/photo-1496442226666-8d4d0e62e6e9?w=600&auto=format&fit=crop&q=80',
                'is_featured' => true
            ],
            [
                'name' => 'Miami',
                'slug' => 'miami',
                'province_or_state' => 'Florida',
                'country' => 'US',
                'tier' => 1,
                'avg_rent' => '$3,600',
                'available_units_count' => 78,
                'description' => 'Year-round tropical climate, waterfront condos, and vibrant nightlife.',
                'image' => 'https://images.unsplash.com/photo-1535498730771-e735b998cd64?w=600&auto=format&fit=crop&q=80',
                'is_featured' => true
            ],
        ];

        foreach ($cities as $c) {
            CityLocation::create($c);
        }

        // 6. Blog Topics for Automated Claude Generation
        $this->call(BlogTopicsSeeder::class);
    }
}
