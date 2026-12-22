<?php

namespace App\Cms\Filament\Resources\Properties\Schemas;

use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PropertyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('PropertyManagementForm')
                    ->vertical()
                    ->columnSpanFull()
                    ->tabs([
                        // 1. BASIC & LOCATION
                        Tab::make('Location & Address')
                            ->icon('heroicon-o-map-pin')
                            ->schema([
                                Section::make('Core Property Identity')
                                    ->description('Public unit name, category, and canonical URL slug.')
                                    ->schema([
                                        Grid::make(3)->schema([
                                            TextInput::make('title')
                                                ->label('Units Name / Listing Title')
                                                ->required()
                                                ->live(onBlur: true)
                                                ->afterStateUpdated(function ($state, callable $set, $record): void {
                                                    if (! $record && filled($state)) {
                                                        $set('slug', Str::slug($state));
                                                    }
                                                })
                                                ->placeholder('e.g. 2 Bedroom Luxury Waterfront Condo')
                                                ->columnSpan(2),
                                            TextInput::make('slug')
                                                ->label('URL Slug')
                                                ->unique(ignoreRecord: true)
                                                ->maxLength(255)
                                                ->helperText('Auto-generated from title if left blank.')
                                                ->placeholder('e.g. 2-bedroom-luxury-waterfront-condo'),
                                            Select::make('property_type')
                                                ->label('Unit Type')
                                                ->required()
                                                ->options([
                                                    'Apartment' => 'Apartment',
                                                    'Condo' => 'Condo',
                                                    'House' => 'Detached House',
                                                    'Townhouse' => 'Townhouse',
                                                    'Loft' => 'Loft',
                                                    'Penthouse' => 'Penthouse',
                                                    'Suite' => 'Basement / In-Law Suite',
                                                    'Multiplex' => 'Multiplex / Duplex',
                                                ])
                                                ->default('Apartment'),
                                            Select::make('details.property_category')
                                                ->label('Property Category')
                                                ->options([
                                                    'Residential Rental' => 'Residential Rental',
                                                    'Luxury Condo' => 'Luxury Condo',
                                                    'Executive Living' => 'Executive Living',
                                                    'Student Living' => 'Student Living',
                                                    'Single Family Home' => 'Single Family Home',
                                                    'Multi-Unit Building' => 'Multi-Unit Building',
                                                ])
                                                ->default('Residential Rental'),
                                            TextInput::make('details.mailbox_number')
                                                ->label('Mailbox Number')
                                                ->placeholder('e.g. Box 42'),
                                        ]),
                                    ]),

                                Section::make('Street Address & Geo Location')
                                    ->description('Physical location, street components, and coordinates for mapping.')
                                    ->schema([
                                        Grid::make(3)->schema([
                                            TextInput::make('details.street_number')
                                                ->label('Street Number')
                                                ->placeholder('e.g. 250'),
                                            TextInput::make('details.street_name')
                                                ->label('Street Name')
                                                ->placeholder('e.g. Queens Quay West')
                                                ->columnSpan(2),
                                            TextInput::make('details.unit_number')
                                                ->label('Unit / Suite (ex. Unit 1404)')
                                                ->placeholder('e.g. Unit 1404'),
                                            TextInput::make('address')
                                                ->label('Formatted Street Address')
                                                ->placeholder('e.g. 250 Queens Quay West, Unit 1404')
                                                ->columnSpan(2),
                                        ]),
                                        Grid::make(4)->schema([
                                            TextInput::make('city')
                                                ->label('City')
                                                ->required()
                                                ->placeholder('e.g. Toronto'),
                                            TextInput::make('state')
                                                ->label('Province / State')
                                                ->placeholder('e.g. Ontario'),
                                            TextInput::make('country')
                                                ->label('Country')
                                                ->required()
                                                ->default('CA'),
                                            TextInput::make('postal_code')
                                                ->label('Postal Code')
                                                ->placeholder('e.g. M5J 2N8'),
                                        ]),
                                        Grid::make(4)->schema([
                                            TextInput::make('details.neighbourhood')
                                                ->label('Neighbourhood')
                                                ->placeholder('e.g. Harbourfront / South Core'),
                                            TextInput::make('details.intersection')
                                                ->label('Major Intersection')
                                                ->placeholder('e.g. Bay St & Queens Quay W'),
                                            TextInput::make('latitude')
                                                ->label('Latitude')
                                                ->numeric()
                                                ->placeholder('43.6401000'),
                                            TextInput::make('longitude')
                                                ->label('Longitude')
                                                ->numeric()
                                                ->placeholder('-79.3812000'),
                                        ]),
                                        Grid::make(2)->schema([
                                            TextInput::make('details.associated_building')
                                                ->label('Associated Property / Building')
                                                ->placeholder('e.g. Residences at Pier 27'),
                                            TextInput::make('details.similar_units')
                                                ->label('Similar Units / Alternate Layouts')
                                                ->placeholder('e.g. Unit 1204, Unit 1504'),
                                        ]),
                                    ]),
                            ]),

                        // 2. PRICING & AVAILABILITY
                        Tab::make('Pricing & Availability')
                            ->icon('heroicon-o-currency-dollar')
                            ->schema([
                                Section::make('Rent & Financial Terms')
                                    ->schema([
                                        Grid::make(3)->schema([
                                            TextInput::make('price')
                                                ->label('Monthly Rent (Approved Price)')
                                                ->required()
                                                ->numeric()
                                                ->prefix('$')
                                                ->placeholder('2450.00'),
                                            TextInput::make('price_frequency')
                                                ->label('Price Frequency')
                                                ->required()
                                                ->default('month'),
                                            TextInput::make('details.owner_asking_price')
                                                ->label("Owner's Asking Price")
                                                ->numeric()
                                                ->prefix('$')
                                                ->placeholder('2600.00'),
                                            TextInput::make('details.rented_out_for')
                                                ->label('Rented Out For (Final Agreed Rent)')
                                                ->numeric()
                                                ->prefix('$'),
                                            TextInput::make('details.last_month_deposit')
                                                ->label('Last Month Rent / Deposit')
                                                ->numeric()
                                                ->prefix('$'),
                                            Select::make('details.currency')
                                                ->label('Currency')
                                                ->options(['CAD' => 'CAD ($)', 'USD' => 'USD ($)'])
                                                ->default('CAD'),
                                        ]),
                                    ]),

                                Section::make('Occupancy, Status & Visibility')
                                    ->schema([
                                        Grid::make(3)->schema([
                                            Select::make('status')
                                                ->label('Listing Status')
                                                ->required()
                                                ->options([
                                                    'Available' => 'Available',
                                                    'Pending' => 'Pending Application',
                                                    'Rented' => 'Rented / Leased',
                                                    'Under Review' => 'Under Review',
                                                ])
                                                ->default('Available'),
                                            Select::make('details.occupancy_status')
                                                ->label('Occupancy Status')
                                                ->options([
                                                    'Vacant' => 'Vacant',
                                                    'Tenanted' => 'Tenanted',
                                                    'Owner Occupied' => 'Owner Occupied',
                                                ])
                                                ->default('Vacant'),
                                            DatePicker::make('details.available_date')
                                                ->label('Available Move-In Date')
                                                ->placeholder('Select date'),
                                        ]),
                                        Grid::make(3)->schema([
                                            Toggle::make('featured')
                                                ->label('Featured Property')
                                                ->helperText('Spotlight this unit on the homepage and top of listings.'),
                                            Toggle::make('details.show_on_website')
                                                ->label('Show on Website')
                                                ->default(true)
                                                ->formatStateUsing(function ($state, $record) {
                                                    if ($record && isset($record->details) && array_key_exists('show_on_website', (array) $record->details)) {
                                                        $val = $record->details['show_on_website'];
                                                        return $val !== null ? (bool) $val : true;
                                                    }
                                                    return $state ?? true;
                                                })
                                                ->helperText('Toggle public visibility on the website.'),
                                            Toggle::make('details.tenanted')
                                                ->label('Currently Tenanted?')
                                                ->helperText('Indicate whether tenants are currently occupying the unit.'),
                                        ]),
                                        Grid::make(2)->schema([
                                            Toggle::make('details.tenant_paying_rent')
                                                ->label('Tenant Currently Paying Rent?'),
                                            DatePicker::make('details.property_leased_date')
                                                ->label('When Was Property Leased?'),
                                        ]),
                                    ]),
                            ]),

                        // 3. PROPERTY SPECS & ROOMS
                        Tab::make('Specs & Rooms')
                            ->icon('heroicon-o-home')
                            ->schema([
                                Section::make('General Dimensions & Architecture')
                                    ->schema([
                                        Grid::make(4)->schema([
                                            TextInput::make('sqft')
                                                ->label('Approximate Sq Ft')
                                                ->numeric()
                                                ->suffix('sq ft')
                                                ->placeholder('850'),
                                            TextInput::make('details.levels_in_unit')
                                                ->label('Levels in Unit')
                                                ->numeric()
                                                ->default(1),
                                            Select::make('details.property_condition')
                                                ->label('Property Condition')
                                                ->options([
                                                    'Brand New' => 'Brand New (Never Lived In)',
                                                    'Renovated' => 'Fully Renovated',
                                                    'Excellent' => 'Excellent',
                                                    'Good' => 'Good Condition',
                                                    'Fair' => 'Fair Condition',
                                                ])
                                                ->default('Excellent'),
                                            TextInput::make('details.year_renovated')
                                                ->label('Year Last Renovated')
                                                ->numeric()
                                                ->placeholder('2024'),
                                        ]),
                                        Grid::make(4)->schema([
                                            TextInput::make('details.max_occupants')
                                                ->label('Maximum Occupants')
                                                ->numeric()
                                                ->default(2),
                                            Select::make('details.unit_facing')
                                                ->label('Unit Facing Direction')
                                                ->options([
                                                    'North' => 'North',
                                                    'South' => 'South',
                                                    'East' => 'East',
                                                    'West' => 'West',
                                                    'North-East' => 'North-East',
                                                    'North-West' => 'North-West',
                                                    'South-East' => 'South-East',
                                                    'South-West' => 'South-West',
                                                ]),
                                            Select::make('details.furnished')
                                                ->label('Furnished Status')
                                                ->options([
                                                    'Unfurnished' => 'Unfurnished',
                                                    'Furnished' => 'Fully Furnished',
                                                    'Semi-Furnished' => 'Semi-Furnished',
                                                ])
                                                ->default('Unfurnished'),
                                            Select::make('details.lawn_snow_care')
                                                ->label('Lawn & Snow Care')
                                                ->options([
                                                    'Included by Landlord / Condo' => 'Included by Landlord / Condo',
                                                    'Tenant Responsibility' => 'Tenant Responsibility',
                                                    'N/A' => 'Not Applicable',
                                                ]),
                                        ]),
                                        Grid::make(3)->schema([
                                            Toggle::make('details.corner_unit')
                                                ->label('Corner Unit'),
                                            Toggle::make('details.penthouse')
                                                ->label('Penthouse Level'),
                                            Toggle::make('details.central_vacuum')
                                                ->label('Central Vacuum System'),
                                        ]),
                                        Grid::make(2)->schema([
                                            Toggle::make('details.basement_included')
                                                ->label('Basement Included'),
                                            TextInput::make('details.basement_details')
                                                ->label('Basement Details / Entrance')
                                                ->placeholder('e.g. Finished with separate private walkout entrance'),
                                        ]),
                                    ]),

                                Section::make('Bedrooms & Layout')
                                    ->schema([
                                        Grid::make(3)->schema([
                                            TextInput::make('bedrooms')
                                                ->label('Bedrooms Count')
                                                ->required()
                                                ->numeric()
                                                ->default(1),
                                            TextInput::make('details.ensuite_bathrooms')
                                                ->label('En-Suite Bathrooms')
                                                ->numeric()
                                                ->default(1),
                                            Select::make('details.closets')
                                                ->label('Closets Type')
                                                ->options([
                                                    'Walk-in Closet' => 'Walk-in Closet',
                                                    'Custom Built-in Closets' => 'Custom Built-in Closets',
                                                    'Standard Sliding Closets' => 'Standard Sliding Closets',
                                                ]),
                                        ]),
                                        Grid::make(3)->schema([
                                            Toggle::make('details.den_as_bedroom')
                                                ->label('Den Can Be Used as Bedroom'),
                                            Toggle::make('details.no_den')
                                                ->label('No Den (Standard Layout)'),
                                            TextInput::make('details.bedroom_layout')
                                                ->label('Bedroom Layout')
                                                ->placeholder('e.g. Split layout on opposite sides'),
                                        ]),
                                        Grid::make(3)->schema([
                                            TextInput::make('details.flooring_bedrooms')
                                                ->label('Flooring - Bedrooms')
                                                ->placeholder('e.g. Engineered Hardwood'),
                                            TextInput::make('details.window_coverings_bedrooms')
                                                ->label('Window Coverings - Bedrooms')
                                                ->placeholder('e.g. Custom Blackout Roller Blinds'),
                                            TextInput::make('details.fireplace_bedroom')
                                                ->label('Fireplace - Bedroom')
                                                ->placeholder('e.g. None or Electric Inset'),
                                        ]),
                                    ]),

                                Section::make('Bathrooms & Common Areas')
                                    ->schema([
                                        Grid::make(3)->schema([
                                            TextInput::make('bathrooms')
                                                ->label('Bathrooms Count')
                                                ->required()
                                                ->numeric()
                                                ->default(1.0),
                                            Select::make('details.shower_type')
                                                ->label('Shower Type')
                                                ->options([
                                                    'Walk-in Glass Shower' => 'Walk-in Glass Shower',
                                                    'Tub & Shower Combo' => 'Tub & Shower Combo',
                                                    'Deep Soaker Tub' => 'Deep Soaker Tub with Rainhead',
                                                    'Multiple' => 'Multiple Bathroom Configurations',
                                                ]),
                                            TextInput::make('details.countertops_bath')
                                                ->label('Countertops - Bathroom')
                                                ->placeholder('e.g. Quartz / Italian Porcelain'),
                                        ]),
                                        Grid::make(3)->schema([
                                            Toggle::make('details.upgraded_bathrooms')
                                                ->label('Upgraded Bathrooms'),
                                            TextInput::make('details.ceiling_height')
                                                ->label('Ceiling Height')
                                                ->placeholder('e.g. 9 Ft or 10 Ft Smooth Ceilings'),
                                            Select::make('details.natural_sunlight')
                                                ->label('Natural Sunlight')
                                                ->options([
                                                    'Abundant' => 'Abundant Floor-to-Ceiling Light',
                                                    'Moderate' => 'Moderate Natural Light',
                                                    'Cozy' => 'Cozy / Indirect Light',
                                                ])
                                                ->default('Abundant'),
                                        ]),
                                        Grid::make(3)->schema([
                                            TextInput::make('details.flooring_common')
                                                ->label('Flooring - Common Area')
                                                ->placeholder('e.g. Wide-Plank Hardwood'),
                                            TextInput::make('details.window_coverings_common')
                                                ->label('Window Coverings - Common Area')
                                                ->placeholder('e.g. Motorized Sheer Blinds'),
                                            TextInput::make('details.fireplace_common')
                                                ->label('Fireplace - Common Area')
                                                ->placeholder('e.g. Built-in Modern Linear Gas Fireplace'),
                                        ]),
                                    ]),
                            ]),

                        // 4. KITCHEN, LAUNDRY & HVAC
                        Tab::make('Kitchen, Laundry & HVAC')
                            ->icon('heroicon-o-wrench-screwdriver')
                            ->schema([
                                Section::make('Kitchen Finishes & Appliances')
                                    ->schema([
                                        Grid::make(3)->schema([
                                            Select::make('details.appliance_finishes')
                                                ->label('Appliance Finishes')
                                                ->options([
                                                    'Stainless Steel' => 'Stainless Steel',
                                                    'Integrated / Panel-Ready' => 'Integrated / Panel-Ready',
                                                    'Matte Black' => 'Matte Black',
                                                    'White Glass' => 'White Glass',
                                                ])
                                                ->default('Stainless Steel'),
                                            TextInput::make('details.countertops_kitchen')
                                                ->label('Countertops - Kitchen')
                                                ->placeholder('e.g. Polished Quartz with Waterfall Edge'),
                                            TextInput::make('details.backsplash_kitchen')
                                                ->label('Back Splash - Kitchen')
                                                ->placeholder('e.g. Full Height Marble / Subway Tile'),
                                        ]),
                                        Grid::make(3)->schema([
                                            Toggle::make('details.upgraded_kitchen')
                                                ->label('Upgraded Kitchen'),
                                            Toggle::make('details.dishwasher_included')
                                                ->label('Dishwasher Included')
                                                ->default(true),
                                            Toggle::make('details.ice_maker')
                                                ->label('Refrigerator Ice Maker Included'),
                                        ]),
                                        Grid::make(3)->schema([
                                            TextInput::make('details.refrigerator_mfr')
                                                ->label('Refrigerator - Manufacturer')
                                                ->placeholder('e.g. Bosch / Samsung'),
                                            TextInput::make('details.range_mfr')
                                                ->label('Range/Stove - Manufacturer')
                                                ->placeholder('e.g. Bosch / LG'),
                                            TextInput::make('details.dishwasher_mfr')
                                                ->label('Dishwasher - Manufacturer')
                                                ->placeholder('e.g. Miele / Bosch'),
                                        ]),
                                        Grid::make(3)->schema([
                                            TextInput::make('details.microwave_mfr')
                                                ->label('Microwave - Manufacturer')
                                                ->placeholder('e.g. Panasonic'),
                                            TextInput::make('details.vent_hood_mfr')
                                                ->label('Ventilation Hood - Manufacturer')
                                                ->placeholder('e.g. Faber / Broan'),
                                            TextInput::make('details.wine_cooler_mfr')
                                                ->label('Wine Cooler - Manufacturer')
                                                ->placeholder('e.g. Marvel / Sub-Zero'),
                                        ]),
                                    ]),

                                Section::make('Laundry Facilities')
                                    ->schema([
                                        Grid::make(3)->schema([
                                            Select::make('details.laundry_type')
                                                ->label('Laundry Setup')
                                                ->options([
                                                    'In-Suite Stacked' => 'In-Suite Stacked Washer & Dryer',
                                                    'In-Suite Side-by-Side' => 'In-Suite Side-by-Side',
                                                    'On-Site Building Laundry' => 'On-Site Building Laundry Room',
                                                    'None / Laundromat' => 'None',
                                                ])
                                                ->default('In-Suite Stacked'),
                                            TextInput::make('details.washer_mfr')
                                                ->label('Washer - Manufacturer')
                                                ->placeholder('e.g. Whirlpool / LG'),
                                            TextInput::make('details.dryer_mfr')
                                                ->label('Dryer - Manufacturer')
                                                ->placeholder('e.g. Whirlpool / LG'),
                                        ]),
                                        Grid::make(2)->schema([
                                            Toggle::make('details.washer_dryer_included')
                                                ->label('Washer and Dryer Included')
                                                ->default(true),
                                            Toggle::make('details.on_site_laundry')
                                                ->label('On-site Laundry Available in Building'),
                                        ]),
                                    ]),

                                Section::make('Heating & Air Conditioning (HVAC)')
                                    ->schema([
                                        Grid::make(3)->schema([
                                            Select::make('details.heating_ac_unit')
                                                ->label('Heating and A/C Unit')
                                                ->options([
                                                    'Central Heat Pump' => 'Central Heat Pump (Heating & Cooling)',
                                                    'Forced Air Gas & Central AC' => 'Forced Air Gas & Central AC',
                                                    'Ductless Mini-Split' => 'Ductless Mini-Split',
                                                    'Baseboard Heating & Window AC' => 'Baseboard Heating & Window AC',
                                                ])
                                                ->default('Central Heat Pump'),
                                            TextInput::make('details.furnace_boiler_mfr')
                                                ->label('Furnace/Boiler - Manufacturer')
                                                ->placeholder('e.g. Carrier / Lennox'),
                                            TextInput::make('details.ac_mfr')
                                                ->label('Air Conditioning - Manufacturer')
                                                ->placeholder('e.g. Carrier / Trane'),
                                        ]),
                                        Grid::make(3)->schema([
                                            TextInput::make('details.hot_water_tank_mfr')
                                                ->label('Hot Water Heater Tank - Manufacturer')
                                                ->placeholder('e.g. Rheem / Bradford White'),
                                            Toggle::make('details.individual_thermostat')
                                                ->label('Individual Thermostat (Smart Control)')
                                                ->default(true),
                                            Toggle::make('details.heated_floors')
                                                ->label('Heated Radiant Floors'),
                                        ]),
                                    ]),
                            ]),

                        // 5. OUTDOOR, PARKING & STORAGE
                        Tab::make('Outdoor, Parking & Storage')
                            ->icon('heroicon-o-truck')
                            ->schema([
                                Section::make('Outdoor Living & Views')
                                    ->schema([
                                        Grid::make(3)->schema([
                                            Select::make('details.balcony_type')
                                                ->label('Balcony Type')
                                                ->options([
                                                    'Private Balcony' => 'Private Open Balcony',
                                                    'Private Terrace' => 'Large Private Terrace',
                                                    'Juliette Balcony' => 'Juliette Balcony',
                                                    'Covered Patio' => 'Covered Patio',
                                                    'None' => 'No Balcony',
                                                ])
                                                ->default('Private Balcony'),
                                            TextInput::make('details.view')
                                                ->label('View / Outlook')
                                                ->placeholder('e.g. Unobstructed Lake Ontario & City Skyline'),
                                            Select::make('details.backyard')
                                                ->label('Backyard')
                                                ->options([
                                                    'Private Fenced' => 'Private Fully Fenced Backyard',
                                                    'Shared Yard' => 'Shared Landscaped Yard',
                                                    'None' => 'None',
                                                ])
                                                ->default('None'),
                                        ]),
                                        Grid::make(3)->schema([
                                            Toggle::make('details.backyard_fenced')
                                                ->label('Is Backyard Fenced?'),
                                            Toggle::make('details.guest_parking')
                                                ->label('Visitor / Guest Parking Available'),
                                            Toggle::make('details.walkout_to_garage')
                                                ->label('Direct Walk-out to Garage'),
                                        ]),
                                    ]),

                                Section::make('Parking & Lockers')
                                    ->schema([
                                        Grid::make(3)->schema([
                                            TextInput::make('details.parking_spaces')
                                                ->label('Number of Parking Spaces')
                                                ->numeric()
                                                ->default(1),
                                            TextInput::make('details.parking_level_number')
                                                ->label('Parking Level and Number')
                                                ->placeholder('e.g. Level P2, Stall 44'),
                                            TextInput::make('details.parking_details')
                                                ->label('Parking Details')
                                                ->placeholder('e.g. Underground, Heated, EV Charger Ready'),
                                        ]),
                                        Grid::make(3)->schema([
                                            TextInput::make('details.lockers_count')
                                                ->label('Number of Lockers/Storage')
                                                ->numeric()
                                                ->default(1),
                                            TextInput::make('details.locker_level_number')
                                                ->label('Locker Level and Number')
                                                ->placeholder('e.g. Level P1, Locker 12B'),
                                            TextInput::make('details.locker_details')
                                                ->label('Locker/Storage Details')
                                                ->placeholder('e.g. Full Height Wire Mesh Locker'),
                                        ]),
                                        Toggle::make('details.private_garage')
                                            ->label('Private Garage Included'),
                                    ]),
                            ]),

                        // 6. UTILITIES & INSURANCE
                        Tab::make('Utilities & Insurance')
                            ->icon('heroicon-o-bolt')
                            ->schema([
                                Section::make('Utility Inclusions & Responsibility')
                                    ->description('Indicate which utilities are included in monthly rent and specify service providers.')
                                    ->schema([
                                        Select::make('details.utilities_responsibility')
                                            ->label('Utilities - Financial Responsibility')
                                            ->options([
                                                'Tenant Pays All' => 'Tenant Pays All Utilities',
                                                'Water & Heat Included' => 'Water & Heat Included (Tenant pays Hydro)',
                                                'All Inclusive' => 'All Inclusive (Landlord covers all utilities)',
                                                'Custom Split' => 'Custom Split (See Utility Notes)',
                                            ])
                                            ->default('Water & Heat Included'),
                                        Grid::make(4)->schema([
                                            Toggle::make('details.heat_included')
                                                ->label('Heat - Included')
                                                ->default(true),
                                            Toggle::make('details.water_included')
                                                ->label('Water - Included')
                                                ->default(true),
                                            Toggle::make('details.ac_included')
                                                ->label('A/C - Included')
                                                ->default(true),
                                            Toggle::make('details.electricity_included')
                                                ->label('Electricity - Included')
                                                ->default(false),
                                        ]),
                                        Grid::make(3)->schema([
                                            Toggle::make('details.internet_included')
                                                ->label('High-Speed Internet - Included'),
                                            Toggle::make('details.cable_included')
                                                ->label('Cable TV - Included'),
                                            Toggle::make('details.communication_portal')
                                                ->label('Tenant Portal App Access Included')
                                                ->default(true),
                                        ]),
                                        Grid::make(3)->schema([
                                            TextInput::make('details.electricity_provider')
                                                ->label('Electricity Provider')
                                                ->placeholder('e.g. Toronto Hydro / Alectra'),
                                            TextInput::make('details.gas_provider')
                                                ->label('Gas Provider')
                                                ->placeholder('e.g. Enbridge Gas'),
                                            TextInput::make('details.water_provider')
                                                ->label('Water Provider')
                                                ->placeholder('e.g. City of Toronto'),
                                        ]),
                                        Textarea::make('details.utility_notes')
                                            ->label('Utility Notes & Instructions')
                                            ->rows(3)
                                            ->placeholder('e.g. Tenant must register Toronto Hydro account prior to key release.')
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Insurance Information')
                                    ->schema([
                                        Grid::make(3)->schema([
                                            Toggle::make('details.homeowner_insurance')
                                                ->label('Homeowner Insurance Active')
                                                ->default(true),
                                            TextInput::make('details.insurance_policy_number')
                                                ->label('Insurance Policy Number (Private)')
                                                ->placeholder('e.g. POL-9988231-X'),
                                            Toggle::make('details.tenant_insurance_required')
                                                ->label('Tenant Insurance Mandatory ($2M Liability)')
                                                ->default(true),
                                        ]),
                                    ]),
                            ]),

                        // 7. 15-IMAGE GALLERY & MEDIA (PRIORITY)
                        Tab::make('15-Image Gallery & Media')
                            ->icon('heroicon-o-photo')
                            ->schema([
                                Section::make('Primary / Cover Image')
                                    ->description('The main image displayed on property listing cards, search results, and hero banners.')
                                    ->schema([
                                        FileUpload::make('image')
                                            ->label('Primary Listing Cover Image')
                                            ->image()
                                            ->disk('public')
                                            ->visibility('public')
                                            ->directory('properties/covers')
                                            ->openable()
                                            ->imagePreviewHeight('280')
                                            ->helperText('Select the best landscape photo for the hero cover. Formats: JPG, PNG, WEBP, AVIF.'),
                                    ]),

                                Section::make('High-Definition 15-Image Gallery')
                                    ->description('Upload up to 15 gallery photos. Reorder images by dragging and dropping them into desired presentation sequence.')
                                    ->schema([
                                        FileUpload::make('gallery')
                                            ->label('Property Image Gallery (Max 15 Images)')
                                            ->multiple()
                                            ->maxFiles(15)
                                            ->reorderable()
                                            ->image()
                                            ->disk('public')
                                            ->visibility('public')
                                            ->directory('properties/gallery')
                                            ->openable()
                                            ->panelLayout('grid')
                                            ->helperText('Upload up to 15 property photos. The order here determines the public gallery and lightbox slideshow sequence.')
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Virtual Tour & Video Links')
                                    ->schema([
                                        Grid::make(3)->schema([
                                            TextInput::make('details.virtual_tour_url')
                                                ->label('Workdrive / Matterport 3D Tour Link')
                                                ->url()
                                                ->placeholder('https://my.matterport.com/show/?m=...'),
                                            TextInput::make('details.youtube_url')
                                                ->label('YouTube Architectural Video Tour')
                                                ->url()
                                                ->placeholder('https://www.youtube.com/watch?v=...'),
                                            TextInput::make('details.scheduling_link')
                                                ->label('Showing Scheduling Link')
                                                ->url()
                                                ->placeholder('https://calendly.com/...'),
                                        ]),
                                        Grid::make(2)->schema([
                                            DateTimePicker::make('details.scheduled_shoot_datetime')
                                                ->label('Scheduled Media Shoot Date & Time'),
                                            TextInput::make('details.shoot_to_be_done_by')
                                                ->label('Shoot To Be Done By (Photographer)'),
                                        ]),
                                    ]),

                                Section::make('Approved Public Amenities & Badges')
                                    ->schema([
                                        TagsInput::make('amenities')
                                            ->label('Public Amenities Tags')
                                            ->placeholder('Add amenity and press Enter')
                                            ->suggestions([
                                                'Balcony',
                                                'In-Suite Laundry',
                                                'Dishwasher',
                                                'Concierge 24/7',
                                                'Fitness Centre',
                                                'Rooftop Terrace',
                                                'Underground Parking',
                                                'Locker Included',
                                                'Air Conditioning',
                                                'Pet Friendly',
                                                'EV Charging',
                                                'Storage Locker',
                                                'Floor-to-Ceiling Windows',
                                            ])
                                            ->columnSpanFull(),
                                    ]),
                            ]),

                        // 8. MARKETING, SEO & SYNDICATION
                        Tab::make('Marketing & SEO')
                            ->icon('heroicon-o-megaphone')
                            ->schema([
                                Section::make('Public Listing Copy & Incentives')
                                    ->schema([
                                        TextInput::make('details.incentives')
                                            ->label('Approved Incentives / Move-In Promo Badge')
                                            ->placeholder('e.g. 1 Month Free Rent on 13-Month Lease or $500 Move-in Bonus')
                                            ->columnSpanFull(),
                                        Textarea::make('details.listing_overview')
                                            ->label('Listing Overview Paragraph')
                                            ->rows(3)
                                            ->placeholder('Brief summary displayed at the top of the public property page.')
                                            ->columnSpanFull(),
                                        Textarea::make('description')
                                            ->label('Full Website Description')
                                            ->rows(8)
                                            ->placeholder('Comprehensive narrative describing the home, finishes, lifestyle, and neighborhood.')
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('SEO & Social Descriptions')
                                    ->schema([
                                        Grid::make(2)->schema([
                                            TextInput::make('details.ad_title')
                                                ->label('Ad / Syndication Title')
                                                ->placeholder('e.g. Stunning 2BR Condo Waterfront Views'),
                                            TextInput::make('details.ad_price')
                                                ->label('Ad Display Price')
                                                ->placeholder('$2,450/month'),
                                        ]),
                                        Textarea::make('details.meta_description')
                                            ->label('Meta Description (SEO)')
                                            ->rows(3)
                                            ->placeholder('Clean 150-160 character description for search engines.')
                                            ->columnSpanFull(),
                                        Textarea::make('details.ad_description_long')
                                            ->label('Syndication Long Description (Kijiji / Zillow / Facebook)')
                                            ->rows(5)
                                            ->columnSpanFull(),
                                    ]),

                                Section::make('Syndication & Distribution Platforms')
                                    ->schema([
                                        Grid::make(4)->schema([
                                            Toggle::make('details.syndicate_rentsync')
                                                ->label('RentSync'),
                                            Toggle::make('details.syndicate_livrent')
                                                ->label('Liv.rent'),
                                            Toggle::make('details.syndicate_kijiji')
                                                ->label('Kijiji'),
                                            Toggle::make('details.syndicate_zillow')
                                                ->label('Zillow'),
                                        ]),
                                        Grid::make(4)->schema([
                                            Toggle::make('details.syndicate_craigslist')
                                                ->label('Craigslist'),
                                            Toggle::make('details.syndicate_facebook')
                                                ->label('Facebook Marketplace'),
                                            Toggle::make('details.syndicate_instagram')
                                                ->label('Instagram'),
                                            Toggle::make('details.syndicate_linkedin')
                                                ->label('LinkedIn'),
                                        ]),
                                    ]),
                            ]),

                        // 9. TEAM, OPERATIONS & SAFETY (ADMIN ONLY)
                        Tab::make('Team, Operations & Safety')
                            ->icon('heroicon-o-shield-check')
                            ->schema([
                                Section::make('Team & Ownership Contacts (Strictly Private)')
                                    ->description('Internal property management and ownership records. Never exposed on public endpoints.')
                                    ->schema([
                                        Grid::make(3)->schema([
                                            TextInput::make('details.property_manager')
                                                ->label('Property Manager')
                                                ->placeholder('e.g. John Doe'),
                                            TextInput::make('details.team')
                                                ->label('Team / Division')
                                                ->placeholder('e.g. GTA Downtown Portfolio Team'),
                                            TextInput::make('details.unit_owner_name')
                                                ->label('Units Owner / Client')
                                                ->placeholder('e.g. Acme Properties Holdings Inc.'),
                                        ]),
                                        Grid::make(3)->schema([
                                            TextInput::make('details.unit_owner_contact')
                                                ->label('Owner Contact / Phone / Email')
                                                ->placeholder('owner@example.com'),
                                            TextInput::make('details.tenant_contact_name')
                                                ->label('Tenant Contact Name')
                                                ->placeholder('e.g. Jane Smith'),
                                            TextInput::make('details.tenant_contact_phone')
                                                ->label('Tenant Contact Phone / Email')
                                                ->placeholder('tenant@example.com'),
                                        ]),
                                        Grid::make(4)->schema([
                                            TextInput::make('details.setup_fee_tp')
                                                ->label('Setup Fee - Tenant Placement')
                                                ->prefix('$'),
                                            TextInput::make('details.setup_fee_pm')
                                                ->label('Setup Fee - Property Management')
                                                ->prefix('$'),
                                            TextInput::make('details.management_fees')
                                                ->label('Management Fees')
                                                ->placeholder('e.g. 6% or $150/mo'),
                                            TextInput::make('details.retainer_balance')
                                                ->label('Retainer Balance')
                                                ->prefix('$'),
                                        ]),
                                        Grid::make(3)->schema([
                                            DatePicker::make('details.date_under_management')
                                                ->label('Date Under Management'),
                                            DatePicker::make('details.renewal_date')
                                                ->label('Lease Renewal Date'),
                                            DatePicker::make('details.termination_date')
                                                ->label('Termination Date'),
                                        ]),
                                    ]),

                                Section::make('Health & Safety Compliance')
                                    ->schema([
                                        Grid::make(3)->schema([
                                            TextInput::make('details.smoke_alarms_count')
                                                ->label('How many smoke alarms present?')
                                                ->numeric()
                                                ->default(2),
                                            TextInput::make('details.co_detectors_count')
                                                ->label('How many CO detectors present?')
                                                ->numeric()
                                                ->default(1),
                                            TextInput::make('details.fire_extinguishers_count')
                                                ->label('How many fire extinguishers present?')
                                                ->numeric()
                                                ->default(1),
                                        ]),
                                        Grid::make(3)->schema([
                                            DatePicker::make('details.smoke_alarm_last_check')
                                                ->label('Smoke Alarm Check On'),
                                            DatePicker::make('details.co_detector_last_check')
                                                ->label('Carbon Monoxide Detector Check On'),
                                            DatePicker::make('details.fire_extinguisher_last_check')
                                                ->label('Fire Extinguisher Check On'),
                                        ]),
                                        Grid::make(3)->schema([
                                            DatePicker::make('details.furnace_filter_last_check')
                                                ->label('Furnace Filter Check On'),
                                            DatePicker::make('details.duct_cleaning_last_done')
                                                ->label('Duct Cleaning Last Done'),
                                            Toggle::make('details.self_closing_garage_door')
                                                ->label('Self-closing mechanism on garage door'),
                                        ]),
                                    ]),

                                Section::make('Notice of Entry & Showing Instructions')
                                    ->schema([
                                        Grid::make(3)->schema([
                                            Toggle::make('details.noe_required')
                                                ->label('Notice of Entry Required')
                                                ->default(false),
                                            DateTimePicker::make('details.noe_date_time')
                                                ->label('NOE Date & Time'),
                                            TextInput::make('details.noe_reason')
                                                ->label('Reason for Entry')
                                                ->placeholder('e.g. Scheduled Prospective Tenant Showing'),
                                        ]),
                                        Textarea::make('details.showing_instructions')
                                            ->label('Important Showing Instructions')
                                            ->rows(3)
                                            ->placeholder('e.g. Lockbox on west railing code 4492. Remove shoes. Ensure cat does not leave.')
                                            ->columnSpanFull(),
                                        TextInput::make('details.key_release_form_link')
                                            ->label('Link to Key Release Form')
                                            ->url()
                                            ->placeholder('https://...'),
                                    ]),

                                Section::make('System & Integration Identifiers')
                                    ->description('Internal system IDs and integration tracking values (Read-only reference).')
                                    ->collapsed()
                                    ->schema([
                                        Grid::make(4)->schema([
                                            TextInput::make('details.project_id')
                                                ->label('Project ID')
                                                ->placeholder('PRJ-365'),
                                            TextInput::make('details.territory_id')
                                                ->label('Territory ID')
                                                ->placeholder('TERR-GTA'),
                                            TextInput::make('details.portal_id')
                                                ->label('Portal ID')
                                                ->placeholder('PORT-001'),
                                            TextInput::make('details.creator_record_id')
                                                ->label('Creator Record ID')
                                                ->placeholder('REC-AUTO'),
                                        ]),
                                    ]),
                            ]),
                    ]),
            ]);
    }
}
