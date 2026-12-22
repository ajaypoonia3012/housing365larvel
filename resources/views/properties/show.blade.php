@extends('layouts.app')

@section('title', (!empty($property->details['ad_title']) ? $property->details['ad_title'] : $property->title) . ' | Housing 365')
@section('meta_description', !empty($property->details['meta_description']) ? $property->details['meta_description'] : Str::limit(strip_tags($property->description), 150))

@section('content')

@php
    $publicImages = $property->all_public_images;
    $totalImages = count($publicImages);
    $details = (array) ($property->details ?? []);
@endphp

@php
    $schemaData = [
        '@context' => 'https://schema.org',
        '@type' => 'Apartment',
        'name' => $property->title,
        'description' => Str::limit(strip_tags($property->description), 250),
        'url' => route('properties.show', $property->slug),
        'image' => $publicImages,
        'address' => [
            '@type' => 'PostalAddress',
            'streetAddress' => $property->address,
            'addressLocality' => $property->city,
            'addressRegion' => $property->state,
            'postalCode' => $property->postal_code,
            'addressCountry' => $property->country ?? 'CA',
        ],
        'numberOfRooms' => (int) $property->bedrooms,
        'numberOfBathroomsTotal' => (float) $property->bathrooms,
        'offers' => [
            '@type' => 'Offer',
            'price' => number_format($property->price, 2, '.', ''),
            'priceCurrency' => $details['currency'] ?? 'CAD',
            'availability' => $property->status === 'Available' ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
        ],
    ];

    if ($property->latitude && $property->longitude) {
        $schemaData['geo'] = [
            '@type' => 'GeoCoordinates',
            'latitude' => (float) $property->latitude,
            'longitude' => (float) $property->longitude,
        ];
    }

    if ($property->sqft) {
        $schemaData['floorSize'] = [
            '@type' => 'QuantitativeValue',
            'value' => (int) $property->sqft,
            'unitCode' => 'FTK',
        ];
    }
@endphp

<!-- JSON-LD Structured Data -->
<script type="application/ld+json">
{!! json_encode($schemaData, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
</script>

<!-- ── BREADCRUMB ── -->
<div class="bg-white border-b border-slate-100 py-3.5 text-xs text-slate-500">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16 flex items-center space-x-2">
        <a href="{{ route('home') }}" class="hover:text-brand-cyan transition font-medium">Home</a>
        <span class="text-slate-300">/</span>
        <a href="{{ route('properties.index') }}" class="hover:text-brand-cyan transition font-medium">Properties</a>
        <span class="text-slate-300">/</span>
        <span class="text-brand-navy font-bold truncate max-w-xs">{{ $property->title }}</span>
    </div>
</div>

<!-- ── PROPERTY DETAILS ── -->
<section class="py-10 sm:py-14 lg:py-16 bg-[#F8FAFD]">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        
        <!-- Header Row -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-8 bg-white p-6 sm:p-8 rounded-3xl border border-slate-200/80 shadow-sm">
            <div>
                <div class="flex flex-wrap items-center gap-2 mb-3">
                    <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-brand-navy text-white">
                        {{ $property->property_type }}
                    </span>
                    <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider {{ $property->status === 'Available' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                        {{ $property->status }}
                    </span>
                    @if(!empty($details['furnished']))
                        <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-slate-100 text-slate-700">
                            {{ $details['furnished'] }}
                        </span>
                    @endif
                    <span class="text-xs text-slate-400 font-semibold">&bull; Suite ID: H365-{{ $property->id + 1000 }}</span>
                </div>
                <h1 class="font-display text-2xl sm:text-3xl lg:text-4xl font-normal text-brand-navy tracking-tight">{{ $property->title }}</h1>
                <p class="text-slate-500 text-xs sm:text-sm mt-2 flex items-center gap-1.5">
                    <i class="fa-solid fa-location-dot text-brand-cyan"></i>
                    <span>{{ $property->address }}, {{ $property->city }}, {{ $property->state }} {{ $property->postal_code }}</span>
                </p>
            </div>

            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                <div class="bg-[#F8FAFD] p-5 rounded-2xl border border-slate-200/80 text-left md:text-right md:min-w-[200px]">
                    <span class="text-xs text-slate-400 font-bold uppercase tracking-wider block">Monthly Rental</span>
                    <div class="flex items-baseline md:justify-end gap-1 my-1">
                        <span class="font-display text-3xl sm:text-4xl font-normal text-brand-navy">${{ number_format($property->price, 0) }}</span>
                        <span class="text-xs font-semibold text-slate-500">/{{ $property->price_frequency }}</span>
                    </div>
                    <span class="text-[11px] text-emerald-600 font-bold flex items-center md:justify-end gap-1.5">
                        <i class="fa-solid fa-circle-check text-xs"></i> 75-Point Inspection Passed
                    </span>
                </div>
                <button type="button" onclick="openTourModal()" class="w-full sm:w-auto px-6 py-4 rounded-2xl bg-brand-cyan hover:bg-brand-cyan-hover text-white text-xs sm:text-sm font-bold uppercase tracking-wider shadow-lg shadow-brand-cyan/30 flex items-center justify-center gap-2 transition hover:-translate-y-0.5">
                    <i class="fa-regular fa-calendar-check text-base"></i>
                    Schedule a Tour
                </button>
            </div>
        </div>

        <!-- Approved Incentives Alert Banner (If present) -->
        @if(!empty($details['incentives']))
            <div class="mb-8 p-5 bg-gradient-to-r from-amber-500/10 via-amber-500/5 to-transparent border-l-4 border-amber-500 rounded-2xl flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div class="size-10 rounded-xl bg-amber-500 text-white flex items-center justify-center shrink-0 shadow-md">
                        <i class="fa-solid fa-gift text-lg"></i>
                    </div>
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-amber-800 block">Move-in Special Incentive</span>
                        <span class="text-sm font-bold text-slate-800">{{ $details['incentives'] }}</span>
                    </div>
                </div>
                <button type="button" onclick="openTourModal()" class="hidden sm:inline-flex px-4 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold uppercase tracking-wider shadow transition">
                    Claim Incentive
                </button>
            </div>
        @endif

        <!-- ── 15-IMAGE INTERACTIVE GALLERY & HERO SHOWCASE ── -->
        <div id="housing365-gallery-section" class="mb-12">
            <!-- Main Hero Display Card -->
            <div class="rounded-3xl overflow-hidden shadow-2xl h-[380px] sm:h-[480px] lg:h-[580px] bg-slate-950 relative border border-slate-200/80 group">
                <img id="mainGalleryImage" 
                     src="{{ $publicImages[0] }}" 
                     alt="{{ $property->title }}" 
                     width="1200"
                     height="580"
                     fetchpriority="high"
                     decoding="sync"
                     onerror="this.onerror=null; this.src='/city-placeholder-c.svg';"
                     class="w-full h-full object-cover transition-opacity duration-300 cursor-pointer"
                     onclick="openLightbox(currentGalleryIndex)">
                
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950/70 via-transparent to-slate-950/20 pointer-events-none"></div>

                <!-- Top Left: Suite & Photo Count Badge -->
                <div class="absolute top-5 left-5 flex flex-wrap items-center gap-2">
                    <span class="px-4 py-2 rounded-xl bg-slate-950/75 backdrop-blur-md text-white text-xs font-bold border border-white/10 flex items-center gap-2 shadow-lg">
                        <i class="fa-solid fa-camera text-brand-cyan"></i>
                        <span>High-Definition Architectural Tour</span>
                    </span>
                    <span id="galleryCounterBadge" class="px-3 py-2 rounded-xl bg-slate-950/75 backdrop-blur-md text-white text-xs font-bold border border-white/10 shadow-lg">
                        Photo <span id="currentImageNum">1</span> of {{ $totalImages }}
                    </span>
                </div>

                <!-- Top Right: Interactive Media Links -->
                <div class="absolute top-5 right-5 flex items-center gap-2">
                    @if(!empty($details['virtual_tour_url']))
                        <a href="{{ $details['virtual_tour_url'] }}" target="_blank" rel="noopener noreferrer" class="px-4 py-2 rounded-xl bg-brand-cyan/90 hover:bg-brand-cyan backdrop-blur-md text-white text-xs font-bold uppercase tracking-wider border border-white/20 flex items-center gap-2 shadow-lg transition">
                            <i class="fa-solid fa-cube"></i>
                            <span class="hidden sm:inline">3D Virtual Tour</span>
                        </a>
                    @endif
                    @if(!empty($details['youtube_url']))
                        <a href="{{ $details['youtube_url'] }}" target="_blank" rel="noopener noreferrer" class="px-4 py-2 rounded-xl bg-red-600/90 hover:bg-red-600 backdrop-blur-md text-white text-xs font-bold uppercase tracking-wider border border-white/20 flex items-center gap-2 shadow-lg transition">
                            <i class="fa-brands fa-youtube"></i>
                            <span class="hidden sm:inline">Video Tour</span>
                        </a>
                    @endif
                    <button type="button" onclick="openLightbox(currentGalleryIndex)" class="px-3.5 py-2 rounded-xl bg-slate-900/80 hover:bg-slate-900 text-white text-xs font-bold backdrop-blur-md border border-white/20 shadow-lg transition" title="Full Screen View">
                        <i class="fa-solid fa-expand"></i>
                    </button>
                </div>

                <!-- Left / Right Navigation Arrows -->
                @if($totalImages > 1)
                    <button type="button" 
                            onclick="prevGalleryImage()" 
                            class="absolute left-4 top-1/2 -translate-y-1/2 size-12 rounded-2xl bg-slate-950/60 hover:bg-slate-950/90 backdrop-blur-md text-white flex items-center justify-center border border-white/20 shadow-xl transition-all hover:scale-105 active:scale-95" 
                            aria-label="Previous Image">
                        <i class="fa-solid fa-chevron-left text-base"></i>
                    </button>
                    <button type="button" 
                            onclick="nextGalleryImage()" 
                            class="absolute right-4 top-1/2 -translate-y-1/2 size-12 rounded-2xl bg-slate-950/60 hover:bg-slate-950/90 backdrop-blur-md text-white flex items-center justify-center border border-white/20 shadow-xl transition-all hover:scale-105 active:scale-95" 
                            aria-label="Next Image">
                        <i class="fa-solid fa-chevron-right text-base"></i>
                    </button>
                @endif

                <!-- Bottom Floating Action Bar -->
                <div class="absolute bottom-6 left-6 right-6 flex flex-wrap justify-between items-end gap-4">
                    <button type="button" onclick="openLightbox(0)" class="px-4 py-2 rounded-xl bg-white/90 hover:bg-white text-brand-navy text-xs font-bold backdrop-blur-md shadow-lg border border-slate-200/50 flex items-center gap-2 transition">
                        <i class="fa-solid fa-grid-2 text-brand-cyan"></i>
                        <span>View All {{ $totalImages }} Photos</span>
                    </button>
                    <button type="button" onclick="openTourModal()" class="px-5 py-2.5 rounded-xl bg-brand-cyan hover:bg-brand-cyan-hover text-white text-xs font-bold uppercase tracking-wider border border-white/20 flex items-center gap-2 shadow-lg transition hover:-translate-y-0.5">
                        <i class="fa-regular fa-calendar-check"></i> Book Showing Slot
                    </button>
                </div>
            </div>

            <!-- Thumbnail Strip (Up to 15 Images) -->
            @if($totalImages > 1)
                <div class="mt-4 flex items-center gap-3 overflow-x-auto pb-2 scrollbar-thin">
                    @foreach($publicImages as $idx => $imgUrl)
                        <button type="button" 
                                onclick="setGalleryImage({{ $idx }})" 
                                id="thumb-btn-{{ $idx }}"
                                class="thumb-selector shrink-0 size-20 sm:size-24 rounded-2xl overflow-hidden border-2 transition-all duration-200 relative {{ $idx === 0 ? 'border-brand-cyan ring-4 ring-brand-cyan/20 scale-105' : 'border-slate-200 hover:border-slate-400 opacity-75 hover:opacity-100' }}">
                            <img src="{{ $imgUrl }}" 
                                 alt="Thumbnail {{ $idx + 1 }}" 
                                 onerror="this.onerror=null; this.src='/city-placeholder-c.svg';"
                                 class="w-full h-full object-cover">
                            <span class="absolute bottom-1 right-1 bg-slate-950/70 text-[9px] text-white px-1.5 py-0.5 rounded font-bold">
                                {{ $idx + 1 }}
                            </span>
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12">
            <!-- Left 8 Cols: Specs, Story & Amenities -->
            <div class="lg:col-span-8 space-y-10">
                <!-- Key Specs Grid -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 bg-white p-6 sm:p-7 rounded-3xl border border-slate-200/80 shadow-sm text-center">
                    <div class="p-4 bg-[#F8FAFD] rounded-2xl border border-slate-100">
                        <span class="block text-slate-400 text-xs font-bold uppercase tracking-wider mb-1"><i class="fa-solid fa-bed text-brand-cyan mr-1"></i> Bedrooms</span>
                        <span class="font-display text-xl sm:text-2xl font-normal text-brand-navy">{{ $property->bedrooms }} Bedroom{{ $property->bedrooms > 1 ? 's' : '' }}</span>
                    </div>
                    <div class="p-4 bg-[#F8FAFD] rounded-2xl border border-slate-100">
                        <span class="block text-slate-400 text-xs font-bold uppercase tracking-wider mb-1"><i class="fa-solid fa-bath text-brand-cyan mr-1"></i> Bathrooms</span>
                        <span class="font-display text-xl sm:text-2xl font-normal text-brand-navy">{{ $property->bathrooms }} Bath{{ $property->bathrooms > 1 ? 's' : '' }}</span>
                    </div>
                    <div class="p-4 bg-[#F8FAFD] rounded-2xl border border-slate-100">
                        <span class="block text-slate-400 text-xs font-bold uppercase tracking-wider mb-1"><i class="fa-solid fa-ruler-combined text-brand-cyan mr-1"></i> Area</span>
                        <span class="font-display text-xl sm:text-2xl font-normal text-brand-navy">{{ $property->sqft ? $property->sqft . ' Sq Ft' : 'Spacious' }}</span>
                    </div>
                    <div class="p-4 bg-[#F8FAFD] rounded-2xl border border-slate-100">
                        <span class="block text-slate-400 text-xs font-bold uppercase tracking-wider mb-1"><i class="fa-solid fa-calendar-check text-brand-cyan mr-1"></i> Move-In</span>
                        <span class="font-display text-xl sm:text-2xl font-normal text-brand-navy">{{ !empty($details['available_date']) ? date('M j, Y', strtotime($details['available_date'])) : 'Immediate' }}</span>
                    </div>
                </div>

                <!-- Description Card -->
                <div class="bg-white p-8 sm:p-10 rounded-3xl border border-slate-200/80 shadow-sm">
                    <h3 class="font-display text-2xl font-normal text-brand-navy mb-4 pb-4 border-b border-slate-100">About This Residence</h3>
                    @if(!empty($details['listing_overview']))
                        <p class="text-base text-slate-800 font-medium leading-relaxed mb-4 italic bg-slate-50 p-4 rounded-2xl border border-slate-100">
                            "{{ $details['listing_overview'] }}"
                        </p>
                    @endif
                    <div class="text-slate-600 text-sm sm:text-base leading-relaxed space-y-4">
                        <p>{!! nl2br(e($property->description)) !!}</p>
                    </div>
                </div>

                <!-- Comprehensive Residence Specifications -->
                <div class="bg-white p-8 sm:p-10 rounded-3xl border border-slate-200/80 shadow-sm space-y-8">
                    <h3 class="font-display text-2xl font-normal text-brand-navy pb-4 border-b border-slate-100 flex items-center justify-between">
                        <span>Property Details & Features</span>
                        <span class="text-xs font-bold uppercase tracking-wider text-brand-cyan">Verified Specifications</span>
                    </h3>

                    <!-- Specs Categories Grid -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
                        
                        <!-- 1. Kitchen & Appliances -->
                        <div class="p-5 rounded-2xl bg-[#F8FAFD] border border-slate-100 space-y-3">
                            <h4 class="font-bold text-brand-navy text-xs uppercase tracking-wider flex items-center gap-2">
                                <i class="fa-solid fa-kitchen-set text-brand-cyan"></i> Kitchen & Appliances
                            </h4>
                            <ul class="space-y-2 text-slate-600 text-xs sm:text-sm">
                                <li class="flex justify-between"><span>Appliance Finishes:</span> <strong class="text-slate-800">{{ $details['appliance_finishes'] ?? 'Stainless Steel' }}</strong></li>
                                @if(!empty($details['countertops_kitchen']))
                                    <li class="flex justify-between"><span>Countertops:</span> <strong class="text-slate-800">{{ $details['countertops_kitchen'] }}</strong></li>
                                @endif
                                @if(!empty($details['backsplash_kitchen']))
                                    <li class="flex justify-between"><span>Backsplash:</span> <strong class="text-slate-800">{{ $details['backsplash_kitchen'] }}</strong></li>
                                @endif
                                <li class="flex justify-between"><span>Dishwasher:</span> <strong class="text-slate-800">{{ !empty($details['dishwasher_included']) ? 'Included' : 'Available' }}</strong></li>
                                @if(!empty($details['refrigerator_mfr']))
                                    <li class="flex justify-between"><span>Refrigerator:</span> <strong class="text-slate-800">{{ $details['refrigerator_mfr'] }}</strong></li>
                                @endif
                                @if(!empty($details['range_mfr']))
                                    <li class="flex justify-between"><span>Range / Stove:</span> <strong class="text-slate-800">{{ $details['range_mfr'] }}</strong></li>
                                @endif
                                @if(!empty($details['wine_cooler_mfr']))
                                    <li class="flex justify-between"><span>Wine Cooler:</span> <strong class="text-slate-800">{{ $details['wine_cooler_mfr'] }}</strong></li>
                                @endif
                            </ul>
                        </div>

                        <!-- 2. Laundry & Climate -->
                        <div class="p-5 rounded-2xl bg-[#F8FAFD] border border-slate-100 space-y-3">
                            <h4 class="font-bold text-brand-navy text-xs uppercase tracking-wider flex items-center gap-2">
                                <i class="fa-solid fa-temperature-half text-brand-cyan"></i> Climate & Laundry
                            </h4>
                            <ul class="space-y-2 text-slate-600 text-xs sm:text-sm">
                                <li class="flex justify-between"><span>Laundry:</span> <strong class="text-slate-800">{{ $details['laundry_type'] ?? 'In-Suite Laundry' }}</strong></li>
                                <li class="flex justify-between"><span>Climate System:</span> <strong class="text-slate-800">{{ $details['heating_ac_unit'] ?? 'Central HVAC' }}</strong></li>
                                <li class="flex justify-between"><span>Smart Thermostat:</span> <strong class="text-slate-800">{{ !empty($details['individual_thermostat']) ? 'Yes, Individual Control' : 'Standard' }}</strong></li>
                                @if(!empty($details['heated_floors']))
                                    <li class="flex justify-between"><span>Heated Floors:</span> <strong class="text-slate-800">Yes, Radiant Heating</strong></li>
                                @endif
                                @if(!empty($details['washer_mfr']))
                                    <li class="flex justify-between"><span>Washer & Dryer:</span> <strong class="text-slate-800">{{ $details['washer_mfr'] }}</strong></li>
                                @endif
                            </ul>
                        </div>

                        <!-- 3. Parking & Storage -->
                        <div class="p-5 rounded-2xl bg-[#F8FAFD] border border-slate-100 space-y-3">
                            <h4 class="font-bold text-brand-navy text-xs uppercase tracking-wider flex items-center gap-2">
                                <i class="fa-solid fa-car text-brand-cyan"></i> Parking & Storage
                            </h4>
                            <ul class="space-y-2 text-slate-600 text-xs sm:text-sm">
                                <li class="flex justify-between"><span>Parking Spaces:</span> <strong class="text-slate-800">{{ $details['parking_spaces'] ?? '1 Included' }}</strong></li>
                                @if(!empty($details['parking_details']))
                                    <li class="flex justify-between"><span>Parking Type:</span> <strong class="text-slate-800">{{ $details['parking_details'] }}</strong></li>
                                @endif
                                <li class="flex justify-between"><span>Lockers:</span> <strong class="text-slate-800">{{ $details['lockers_count'] ?? '1 Included' }}</strong></li>
                                @if(!empty($details['locker_details']))
                                    <li class="flex justify-between"><span>Locker Details:</span> <strong class="text-slate-800">{{ $details['locker_details'] }}</strong></li>
                                @endif
                                @if(!empty($details['guest_parking']))
                                    <li class="flex justify-between"><span>Guest Parking:</span> <strong class="text-slate-800">Available on Site</strong></li>
                                @endif
                            </ul>
                        </div>

                        <!-- 4. Outdoor & Interior Specs -->
                        <div class="p-5 rounded-2xl bg-[#F8FAFD] border border-slate-100 space-y-3">
                            <h4 class="font-bold text-brand-navy text-xs uppercase tracking-wider flex items-center gap-2">
                                <i class="fa-solid fa-compass-drafting text-brand-cyan"></i> Outdoor & Architecture
                            </h4>
                            <ul class="space-y-2 text-slate-600 text-xs sm:text-sm">
                                <li class="flex justify-between"><span>Balcony / Outdoor:</span> <strong class="text-slate-800">{{ $details['balcony_type'] ?? 'Private Balcony' }}</strong></li>
                                @if(!empty($details['view']))
                                    <li class="flex justify-between"><span>View:</span> <strong class="text-slate-800">{{ $details['view'] }}</strong></li>
                                @endif
                                @if(!empty($details['ceiling_height']))
                                    <li class="flex justify-between"><span>Ceiling Height:</span> <strong class="text-slate-800">{{ $details['ceiling_height'] }}</strong></li>
                                @endif
                                @if(!empty($details['unit_facing']))
                                    <li class="flex justify-between"><span>Orientation:</span> <strong class="text-slate-800">{{ $details['unit_facing'] }} Facing</strong></li>
                                @endif
                                @if(!empty($details['shower_type']))
                                    <li class="flex justify-between"><span>Bath Configuration:</span> <strong class="text-slate-800">{{ $details['shower_type'] }}</strong></li>
                                @endif
                            </ul>
                        </div>
                    </div>

                    <!-- Utilities Inclusions Checklist -->
                    <div class="pt-6 border-t border-slate-100">
                        <h4 class="font-bold text-brand-navy text-xs uppercase tracking-wider mb-4 flex items-center gap-2">
                            <i class="fa-solid fa-bolt text-brand-cyan"></i> Utility Inclusions & Responsibilities
                        </h4>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div class="p-3 rounded-xl border {{ !empty($details['heat_included']) ? 'border-emerald-200 bg-emerald-50/50 text-emerald-800' : 'border-slate-200 bg-slate-50 text-slate-600' }} flex items-center gap-2 text-xs font-semibold">
                                <i class="fa-solid {{ !empty($details['heat_included']) ? 'fa-check text-emerald-600' : 'fa-xmark text-slate-400' }}"></i>
                                <span>Heat / Gas</span>
                            </div>
                            <div class="p-3 rounded-xl border {{ !empty($details['water_included']) ? 'border-emerald-200 bg-emerald-50/50 text-emerald-800' : 'border-slate-200 bg-slate-50 text-slate-600' }} flex items-center gap-2 text-xs font-semibold">
                                <i class="fa-solid {{ !empty($details['water_included']) ? 'fa-check text-emerald-600' : 'fa-xmark text-slate-400' }}"></i>
                                <span>Water & Sewage</span>
                            </div>
                            <div class="p-3 rounded-xl border {{ !empty($details['ac_included']) ? 'border-emerald-200 bg-emerald-50/50 text-emerald-800' : 'border-slate-200 bg-slate-50 text-slate-600' }} flex items-center gap-2 text-xs font-semibold">
                                <i class="fa-solid {{ !empty($details['ac_included']) ? 'fa-check text-emerald-600' : 'fa-xmark text-slate-400' }}"></i>
                                <span>Air Conditioning</span>
                            </div>
                            <div class="p-3 rounded-xl border {{ !empty($details['electricity_included']) ? 'border-emerald-200 bg-emerald-50/50 text-emerald-800' : 'border-slate-200 bg-slate-50 text-slate-600' }} flex items-center gap-2 text-xs font-semibold">
                                <i class="fa-solid {{ !empty($details['electricity_included']) ? 'fa-check text-emerald-600' : 'fa-xmark text-slate-400' }}"></i>
                                <span>Electricity / Hydro</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Amenities Tags -->
                @if($property->amenities && is_array($property->amenities))
                <div class="bg-white p-8 sm:p-10 rounded-3xl border border-slate-200/80 shadow-sm">
                    <h3 class="font-display text-2xl font-normal text-brand-navy mb-6 pb-4 border-b border-slate-100">Building Amenities & Lifestyle</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-4">
                        @foreach($property->amenities as $amenity)
                            <div class="flex items-center text-sm text-slate-700 gap-3">
                                <div class="size-6 rounded-full bg-brand-cyan/10 text-brand-cyan flex items-center justify-center text-xs shrink-0">
                                    <i class="fa-solid fa-check"></i>
                                </div>
                                <span class="font-medium">{{ $amenity }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
                @endif

                <!-- Lease Terms & Policy -->
                <div class="bg-white p-8 sm:p-10 rounded-3xl border border-slate-200/80 shadow-sm">
                    <h3 class="font-display text-2xl font-normal text-brand-navy mb-4 pb-4 border-b border-slate-100">Housing 365 Resident Assurance</h3>
                    <ul class="space-y-3.5 text-xs sm:text-sm text-slate-600">
                        <li class="flex items-start gap-3">
                            <i class="fa-solid fa-circle-check text-brand-cyan text-sm mt-0.5"></i>
                            <span><strong>Standard Legal Tenancy Lease:</strong> Fully compliant with provincial and state residential tenancy boards.</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <i class="fa-solid fa-circle-check text-brand-cyan text-sm mt-0.5"></i>
                            <span><strong>Rapid Digital Verification:</strong> Fast application approval within 24-48 business hours with verified credit checks.</span>
                        </li>
                        <li class="flex items-start gap-3">
                            <i class="fa-solid fa-circle-check text-brand-cyan text-sm mt-0.5"></i>
                            <span><strong>24/7 Concierge & Maintenance Portal:</strong> Direct emergency support and ticket tracking throughout your tenancy.</span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Right 4 Cols: Booking & Tour Application Form -->
            <div class="lg:col-span-4">
                <div class="sticky top-28 bg-white p-8 rounded-3xl border border-slate-200/80 shadow-xl">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-brand-cyan/10 text-brand-cyan mb-3">
                        <span class="size-1.5 rounded-full bg-brand-cyan"></span> Instant Showing
                    </span>
                    <h3 class="font-display text-2xl font-normal text-brand-navy mb-1">Book a Tour / Apply</h3>
                    <p class="text-xs text-slate-500 mb-6">Schedule an in-person or live virtual showing with our property specialist.</p>

                    <form action="{{ route('inquiry.store') }}" method="POST" class="space-y-4">
                        @csrf
                        <div class="hidden" style="display:none !important;" aria-hidden="true">
                            <label for="website_url_hp">Security Check - Leave Empty</label>
                            <input type="text" name="website_url_hp" id="website_url_hp" tabindex="-1" autocomplete="off">
                        </div>
                        <input type="hidden" name="service_type" value="Property Tour / Application">
                        <input type="hidden" name="subject" value="Inquiry for {{ $property->title }} (ID: {{ $property->id }})">

                        <div>
                            <label for="tour-name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Your Full Name *</label>
                            <input id="tour-name" type="text" name="name" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-brand-cyan focus:border-brand-cyan transition" placeholder="Jane Doe">
                        </div>

                        <div>
                            <label for="tour-email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Email Address *</label>
                            <input id="tour-email" type="email" name="email" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-brand-cyan focus:border-brand-cyan transition" placeholder="jane@example.com">
                        </div>

                        <div>
                            <label for="tour-phone" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Phone Number</label>
                            <input id="tour-phone" type="tel" name="phone" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-brand-cyan focus:border-brand-cyan transition" placeholder="+1 (555) 000-0000">
                        </div>

                        <div>
                            <label for="tour-message" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Preferred Date / Message</label>
                            <textarea id="tour-message" name="message" rows="3" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-brand-cyan focus:border-brand-cyan transition" placeholder="I would like to schedule a tour this weekend..."></textarea>
                        </div>

                        <button type="submit" class="w-full py-3.5 px-4 rounded-xl bg-brand-cyan hover:bg-brand-cyan-hover text-white font-bold text-xs uppercase tracking-wider shadow-lg shadow-brand-cyan/25 transition-all duration-200 hover:-translate-y-0.5">
                            Submit Inquiry & Book Tour
                        </button>

                        <a href="{{ route('properties.apply', $property->slug) }}" class="w-full py-3 px-4 rounded-xl border border-brand-navy/20 bg-slate-50 hover:bg-brand-navy hover:text-white text-brand-navy font-bold text-xs uppercase tracking-wider transition flex items-center justify-center gap-2">
                            <i class="fa-solid fa-file-signature"></i>
                            <span>Submit Formal Rental Application</span>
                        </a>

                        <p class="text-[11px] text-center text-slate-400 mt-3 flex items-center justify-center gap-1">
                            <i class="fa-solid fa-lock text-[10px]"></i> Your information is private & encrypted.
                        </p>
                    </form>

                    <!-- Ask Housing365 AI Property Concierge -->
                    <div class="mt-6 pt-6 border-t border-slate-100">
                        <div class="flex items-center justify-between mb-2.5">
                            <span class="text-xs font-bold uppercase tracking-wider text-brand-navy flex items-center gap-1.5">
                                <i class="fa-solid fa-wand-magic-sparkles text-brand-cyan"></i>
                                Ask Housing365 AI
                            </span>
                            <span class="text-[10px] font-semibold text-slate-400">Instant Listing Q&amp;A</span>
                        </div>
                        <div class="flex flex-wrap gap-1.5 mb-2.5">
                            @foreach([
                                'Are utilities & parking included?',
                                'When is it available & lease term?',
                                'How do I apply?',
                            ] as $chip)
                                <button type="button"
                                        onclick="askPropertyAiPrompt(@js($chip))"
                                        class="text-[11px] font-semibold px-2.5 py-1 rounded-full bg-slate-100 hover:bg-brand-cyan/10 hover:text-brand-navy text-slate-600 transition">
                                    {{ $chip }}
                                </button>
                            @endforeach
                        </div>
                        <form onsubmit="submitPropertyAiQuestion(event)" class="flex gap-2">
                            <input id="propertyAiQuestion"
                                   type="text"
                                   maxlength="400"
                                   placeholder="Ask about utilities, laundry, parking..."
                                   class="flex-1 bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-3 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-brand-cyan focus:border-brand-cyan">
                            <button id="propertyAiSubmit"
                                    type="submit"
                                    class="px-3.5 py-2 rounded-xl bg-brand-navy hover:bg-slate-800 text-white text-xs font-bold shrink-0 transition">
                                Ask
                            </button>
                        </form>
                        <div id="propertyAiAnswerBox" class="hidden mt-3 p-3 rounded-xl bg-sky-50 border border-sky-200 text-xs text-slate-700 leading-relaxed whitespace-pre-line"></div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

<!-- ── 15-IMAGE LIGHTBOX MODAL ── -->
<div id="galleryLightboxModal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/95 backdrop-blur-md p-4 transition-all duration-300" role="dialog" aria-modal="true">
    <!-- Close Button -->
    <button type="button" onclick="closeLightbox()" class="absolute top-6 right-6 size-12 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-xl transition z-50" aria-label="Close Lightbox">
        <i class="fa-solid fa-xmark"></i>
    </button>

    <!-- Image Counter -->
    <div class="absolute top-6 left-6 px-4 py-2 rounded-xl bg-white/10 backdrop-blur-md text-white text-xs font-bold border border-white/10 z-50">
        <span id="lightboxCounter">1</span> / {{ $totalImages }} Photos
    </div>

    <!-- Main Lightbox Display -->
    <div class="relative max-w-6xl w-full h-[80vh] flex items-center justify-center">
        <img id="lightboxImage" 
             src="{{ $publicImages[0] }}" 
             alt="{{ $property->title }}" 
             onerror="this.onerror=null; this.src='/city-placeholder-c.svg';"
             class="max-w-full max-h-full object-contain rounded-2xl shadow-2xl transition-opacity duration-200 select-none">

        <!-- Navigation Arrows -->
        @if($totalImages > 1)
            <button type="button" 
                    onclick="prevLightboxImage()" 
                    class="absolute left-2 sm:-left-14 top-1/2 -translate-y-1/2 size-12 sm:size-14 rounded-full bg-white/10 hover:bg-white/25 text-white flex items-center justify-center text-lg sm:text-xl transition active:scale-95" 
                    aria-label="Previous Photo">
                <i class="fa-solid fa-chevron-left"></i>
            </button>
            <button type="button" 
                    onclick="nextLightboxImage()" 
                    class="absolute right-2 sm:-right-14 top-1/2 -translate-y-1/2 size-12 sm:size-14 rounded-full bg-white/10 hover:bg-white/25 text-white flex items-center justify-center text-lg sm:text-xl transition active:scale-95" 
                    aria-label="Next Photo">
                <i class="fa-solid fa-chevron-right"></i>
            </button>
        @endif
    </div>

    <!-- Bottom Thumbnail Strip inside Lightbox -->
    @if($totalImages > 1)
        <div class="absolute bottom-6 left-0 right-0 px-6 flex justify-center">
            <div class="flex items-center gap-2 overflow-x-auto max-w-3xl py-2 px-4 rounded-2xl bg-black/40 backdrop-blur-md border border-white/10 scrollbar-none">
                @foreach($publicImages as $idx => $imgUrl)
                    <button type="button" 
                            onclick="setLightboxImage({{ $idx }})" 
                            id="lb-thumb-{{ $idx }}"
                            class="lb-thumb shrink-0 size-12 sm:size-14 rounded-xl overflow-hidden border-2 transition-all {{ $idx === 0 ? 'border-brand-cyan scale-105' : 'border-transparent opacity-50 hover:opacity-100' }}">
                        <img src="{{ $imgUrl }}" alt="Thumb {{ $idx + 1 }}" onerror="this.onerror=null; this.src='/city-placeholder-c.svg';" class="w-full h-full object-cover">
                    </button>
                @endforeach
            </div>
        </div>
    @endif
</div>

<!-- ── SCHEDULE TOUR MODAL (PRESERVED) ── -->
<div id="tourModal" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-950/75 backdrop-blur-sm transition-opacity duration-300" role="dialog" aria-modal="true">
    <div class="bg-white rounded-3xl max-w-xl w-full p-6 sm:p-8 shadow-2xl relative max-h-[92vh] overflow-y-auto border border-slate-100">
        <!-- Close Button -->
        <button type="button" onclick="closeTourModal()" class="absolute top-5 right-5 size-9 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-800 flex items-center justify-center text-sm transition">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <!-- Initial Form State -->
        <div id="tourFormContainer">
            <div class="mb-5 pr-8">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-brand-cyan/10 text-brand-cyan mb-2">
                    <span class="size-1.5 rounded-full bg-brand-cyan animate-pulse"></span> Instant Tour Booking
                </span>
                <h3 class="font-display text-2xl font-bold text-brand-navy">Schedule a Showing</h3>
                <p class="text-xs text-slate-500 mt-0.5 truncate">{{ $property->title }} &bull; {{ $property->city }}, {{ $property->state }}</p>
            </div>

            <!-- Tour Type Selector -->
            <div class="mb-6">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Select Tour Experience</label>
                <div class="grid grid-cols-2 gap-3">
                    <button type="button" id="tourTypeInPerson" onclick="setTourType('In-Person Tour')" class="flex items-center justify-center gap-2 p-3 rounded-2xl border-2 border-brand-cyan bg-brand-cyan/5 text-brand-navy text-xs font-bold transition">
                        <i class="fa-solid fa-person-walking text-brand-cyan"></i>
                        <span>In-Person Tour</span>
                    </button>
                    <button type="button" id="tourTypeVideo" onclick="setTourType('Live Video Walkthrough')" class="flex items-center justify-center gap-2 p-3 rounded-2xl border-2 border-slate-200 hover:border-slate-300 bg-white text-slate-600 text-xs font-bold transition">
                        <i class="fa-solid fa-video text-slate-400"></i>
                        <span>Live Video Tour</span>
                    </button>
                </div>
            </div>

            <!-- Date Picker Carousel -->
            <div class="mb-6">
                <div class="flex items-center justify-between mb-2">
                    <label class="text-xs font-bold uppercase tracking-wider text-slate-700">Choose Showing Date</label>
                    <span id="selectedDateLabel" class="text-xs font-bold text-brand-cyan"></span>
                </div>
                <div id="datesContainer" class="flex gap-2.5 overflow-x-auto pb-2 scrollbar-thin">
                    <!-- Dynamic Date Buttons rendered by JS -->
                </div>
            </div>

            <!-- Time Slots Grid -->
            <div class="mb-6">
                <div class="flex items-center justify-between mb-2">
                    <label class="text-xs font-bold uppercase tracking-wider text-slate-700">Available Time Slots</label>
                    <span id="selectedTimeLabel" class="text-xs font-bold text-brand-cyan"></span>
                </div>
                <div id="slotsGrid" class="grid grid-cols-3 gap-2.5">
                    @php
                        $slots = ['10:00 AM', '11:30 AM', '1:00 PM', '2:30 PM', '4:00 PM', '5:30 PM'];
                    @endphp
                    @foreach($slots as $idx => $slot)
                        <button type="button" onclick="selectSlot('{{ $slot }}', this)" class="slot-btn p-2.5 rounded-xl border border-slate-200 hover:border-brand-cyan text-center text-xs font-bold text-slate-700 hover:text-brand-navy transition {{ $idx === 0 ? 'border-2 border-brand-cyan bg-brand-cyan/10 text-brand-navy' : '' }}">
                            {{ $slot }}
                        </button>
                    @endforeach
                </div>
            </div>

            <!-- Contact Input Section -->
            <form id="tourBookingForm" onsubmit="handleTourSubmit(event)" class="space-y-4">
                <input type="hidden" id="tourTypeInput" value="In-Person Tour">
                <input type="hidden" id="selectedDateInput" value="">
                <input type="hidden" id="selectedTimeInput" value="10:00 AM">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">First Name *</label>
                        <input type="text" id="tourFirstName" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2 text-xs focus:ring-2 focus:ring-brand-cyan focus:outline-none" placeholder="Jane">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Last Name *</label>
                        <input type="text" id="tourLastName" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2 text-xs focus:ring-2 focus:ring-brand-cyan focus:outline-none" placeholder="Doe">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Email Address *</label>
                        <input type="email" id="tourEmail" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2 text-xs focus:ring-2 focus:ring-brand-cyan focus:outline-none" placeholder="jane@example.com">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Phone Number *</label>
                        <input type="tel" id="tourPhone" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2 text-xs focus:ring-2 focus:ring-brand-cyan focus:outline-none" placeholder="+1 (555) 000-0000">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Target Move-in Date</label>
                    <input type="text" id="tourMoveIn" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2 text-xs focus:ring-2 focus:ring-brand-cyan focus:outline-none" placeholder="e.g. Next Month / Immediate">
                </div>

                <div id="tourSubmitError" class="hidden p-3 rounded-xl bg-red-50 text-red-600 text-xs font-bold"></div>

                <button type="submit" id="tourSubmitBtn" class="w-full py-3.5 px-4 rounded-xl bg-brand-cyan hover:bg-brand-cyan-hover text-white font-bold text-xs uppercase tracking-wider shadow-lg shadow-brand-cyan/25 transition-all duration-200 hover:-translate-y-0.5 flex items-center justify-center gap-2">
                    <span id="tourSubmitText">Confirm & Schedule Tour</span>
                    <i id="tourSpinner" class="fa-solid fa-circle-notch fa-spin hidden"></i>
                </button>
            </form>
        </div>

        <!-- Success Confirmation State -->
        <div id="tourSuccessContainer" class="hidden text-center py-6">
            <div class="size-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mx-auto mb-4 text-2xl">
                <i class="fa-solid fa-check"></i>
            </div>
            <h3 class="font-display text-2xl font-bold text-brand-navy mb-2">Showing Requested!</h3>
            <p class="text-xs text-slate-600 max-w-sm mx-auto mb-6">We have received your showing appointment request. A leasing representative will confirm your slot shortly via email and SMS.</p>
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 max-w-xs mx-auto text-left text-xs space-y-1.5 mb-6">
                <div><span class="text-slate-400">Date:</span> <strong id="confirmDate" class="text-slate-800"></strong></div>
                <div><span class="text-slate-400">Time:</span> <strong id="confirmTime" class="text-slate-800"></strong></div>
                <div><span class="text-slate-400">Type:</span> <strong id="confirmType" class="text-slate-800"></strong></div>
            </div>
            <button type="button" onclick="closeTourModal()" class="px-6 py-2.5 rounded-xl bg-brand-navy text-white text-xs font-bold uppercase tracking-wider">Done</button>
        </div>
    </div>
</div>

<!-- ── INTERACTIVE GALLERY & LIGHTBOX JAVASCRIPT ── -->
<script>
const galleryImages = @json($publicImages);
const totalGalleryImages = galleryImages.length;
let currentGalleryIndex = 0;
let currentLightboxIndex = 0;

function setGalleryImage(index) {
    if (index < 0 || index >= totalGalleryImages) return;
    currentGalleryIndex = index;
    const mainImg = document.getElementById('mainGalleryImage');
    if (mainImg) {
        mainImg.style.opacity = '0.3';
        setTimeout(() => {
            mainImg.src = galleryImages[index];
            mainImg.style.opacity = '1';
        }, 150);
    }
    const badge = document.getElementById('currentImageNum');
    if (badge) badge.innerText = index + 1;

    document.querySelectorAll('.thumb-selector').forEach((btn, idx) => {
        if (idx === index) {
            btn.className = 'thumb-selector shrink-0 size-20 sm:size-24 rounded-2xl overflow-hidden border-2 border-brand-cyan ring-4 ring-brand-cyan/20 scale-105 transition-all duration-200 relative';
        } else {
            btn.className = 'thumb-selector shrink-0 size-20 sm:size-24 rounded-2xl overflow-hidden border-2 border-slate-200 hover:border-slate-400 opacity-75 hover:opacity-100 transition-all duration-200 relative';
        }
    });
}

function nextGalleryImage() {
    let next = (currentGalleryIndex + 1) % totalGalleryImages;
    setGalleryImage(next);
}

function prevGalleryImage() {
    let prev = (currentGalleryIndex - 1 + totalGalleryImages) % totalGalleryImages;
    setGalleryImage(prev);
}

// Lightbox Functions
function openLightbox(index) {
    currentLightboxIndex = index;
    const modal = document.getElementById('galleryLightboxModal');
    if (!modal) return;
    updateLightbox();
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';
}

function closeLightbox() {
    const modal = document.getElementById('galleryLightboxModal');
    if (!modal) return;
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.body.style.overflow = '';
}

function updateLightbox() {
    const lbImg = document.getElementById('lightboxImage');
    const counter = document.getElementById('lightboxCounter');
    if (lbImg) {
        lbImg.style.opacity = '0.3';
        setTimeout(() => {
            lbImg.src = galleryImages[currentLightboxIndex];
            lbImg.style.opacity = '1';
        }, 120);
    }
    if (counter) counter.innerText = currentLightboxIndex + 1;

    document.querySelectorAll('.lb-thumb').forEach((btn, idx) => {
        if (idx === currentLightboxIndex) {
            btn.className = 'lb-thumb shrink-0 size-12 sm:size-14 rounded-xl overflow-hidden border-2 border-brand-cyan scale-105 transition-all';
        } else {
            btn.className = 'lb-thumb shrink-0 size-12 sm:size-14 rounded-xl overflow-hidden border-2 border-transparent opacity-50 hover:opacity-100 transition-all';
        }
    });
}

function nextLightboxImage() {
    currentLightboxIndex = (currentLightboxIndex + 1) % totalGalleryImages;
    updateLightbox();
}

function prevLightboxImage() {
    currentLightboxIndex = (currentLightboxIndex - 1 + totalGalleryImages) % totalGalleryImages;
    updateLightbox();
}

function setLightboxImage(idx) {
    currentLightboxIndex = idx;
    updateLightbox();
}

// Keyboard shortcuts for gallery
document.addEventListener('keydown', (e) => {
    const lbModal = document.getElementById('galleryLightboxModal');
    if (lbModal && !lbModal.classList.contains('hidden')) {
        if (e.key === 'Escape') closeLightbox();
        if (e.key === 'ArrowRight') nextLightboxImage();
        if (e.key === 'ArrowLeft') prevLightboxImage();
    }
});

// Tour booking logic (preserved)
let currentSelectedDate = '';
let currentSelectedTime = '10:00 AM';
let currentTourType = 'In-Person Tour';

function generateTourDates() {
    const container = document.getElementById('datesContainer');
    if (!container || container.children.length > 0) return;

    const days = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const today = new Date();
    let count = 0;

    for (let i = 1; count < 7; i++) {
        const dateObj = new Date();
        dateObj.setDate(today.getDate() + i);

        // Skip Sundays if desired, or allow all
        const dayName = days[dateObj.getDay()];
        const monthName = months[dateObj.getMonth()];
        const dayNum = dateObj.getDate();
        const dateStr = `${dateObj.getFullYear()}-${String(dateObj.getMonth() + 1).padStart(2, '0')}-${String(dayNum).padStart(2, '0')}`;

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = `date-btn shrink-0 flex flex-col items-center justify-center p-3 rounded-2xl border min-w-[70px] text-center transition ${count === 0 ? 'border-brand-cyan bg-brand-cyan text-white shadow-md' : 'border-slate-200 hover:border-brand-cyan bg-slate-50 text-slate-700'}`;
        btn.innerHTML = `
            <span class="text-[10px] font-bold uppercase tracking-wider ${count === 0 ? 'text-white/80' : 'text-slate-400'}">${dayName}</span>
            <span class="font-display text-lg font-bold my-0.5">${dayNum}</span>
            <span class="text-[9px] uppercase font-bold ${count === 0 ? 'text-white/90' : 'text-slate-500'}">${monthName}</span>
        `;

        btn.onclick = () => selectDate(dateStr, `${dayName}, ${monthName} ${dayNum}`, btn);
        container.appendChild(btn);

        if (count === 0) {
            currentSelectedDate = dateStr;
            document.getElementById('selectedDateInput').value = dateStr;
            document.getElementById('selectedDateLabel').innerText = `${dayName}, ${monthName} ${dayNum}`;
        }

        count++;
    }
}

function selectDate(dateStr, label, element) {
    currentSelectedDate = dateStr;
    document.getElementById('selectedDateInput').value = dateStr;
    document.getElementById('selectedDateLabel').innerText = label;

    document.querySelectorAll('.date-btn').forEach(b => {
        b.className = 'date-btn shrink-0 flex flex-col items-center justify-center p-3 rounded-2xl border min-w-[70px] text-center transition border-slate-200 hover:border-brand-cyan bg-slate-50 text-slate-700';
    });
    element.className = 'date-btn shrink-0 flex flex-col items-center justify-center p-3 rounded-2xl border min-w-[70px] text-center transition border-brand-cyan bg-brand-cyan text-white shadow-md';
}

function selectSlot(timeStr, element) {
    currentSelectedTime = timeStr;
    document.getElementById('selectedTimeInput').value = timeStr;
    document.getElementById('selectedTimeLabel').innerText = timeStr;

    document.querySelectorAll('.slot-btn').forEach(b => {
        b.className = 'slot-btn p-2.5 rounded-xl border border-slate-200 hover:border-brand-cyan text-center text-xs font-bold text-slate-700 hover:text-brand-navy transition';
    });
    element.className = 'slot-btn p-2.5 rounded-xl border-2 border-brand-cyan bg-brand-cyan/10 text-center text-xs font-bold text-brand-navy transition';
}

function setTourType(type) {
    currentTourType = type;
    document.getElementById('tourTypeInput').value = type;
    const inPersonBtn = document.getElementById('tourTypeInPerson');
    const videoBtn = document.getElementById('tourTypeVideo');

    if (type === 'In-Person Tour') {
        inPersonBtn.className = 'flex items-center justify-center gap-2 p-3 rounded-2xl border-2 border-brand-cyan bg-brand-cyan/5 text-brand-navy text-xs font-bold transition';
        videoBtn.className = 'flex items-center justify-center gap-2 p-3 rounded-2xl border-2 border-slate-200 hover:border-slate-300 bg-white text-slate-600 text-xs font-bold transition';
    } else {
        videoBtn.className = 'flex items-center justify-center gap-2 p-3 rounded-2xl border-2 border-brand-cyan bg-brand-cyan/5 text-brand-navy text-xs font-bold transition';
        inPersonBtn.className = 'flex items-center justify-center gap-2 p-3 rounded-2xl border-2 border-slate-200 hover:border-slate-300 bg-white text-slate-600 text-xs font-bold transition';
    }
}

function openTourModal() {
    const modal = document.getElementById('tourModal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    document.body.style.overflow = 'hidden';
    generateTourDates();
}

function closeTourModal() {
    const modal = document.getElementById('tourModal');
    modal.classList.add('hidden');
    modal.classList.remove('flex');
    document.body.style.overflow = '';
}

async function handleTourSubmit(e) {
    e.preventDefault();
    const errorEl = document.getElementById('tourSubmitError');
    const submitBtn = document.getElementById('tourSubmitBtn');
    const spinnerText = document.getElementById('tourSubmitText');
    const spinner = document.getElementById('tourSpinner');

    errorEl.classList.add('hidden');
    submitBtn.disabled = true;
    spinnerText.innerText = 'Scheduling Tour...';
    spinner.classList.remove('hidden');

    const firstName = document.getElementById('tourFirstName').value;
    const lastName = document.getElementById('tourLastName').value;
    const email = document.getElementById('tourEmail').value;
    const phone = document.getElementById('tourPhone').value;
    const moveIn = document.getElementById('tourMoveIn').value;

    const payload = {
        name: `${firstName} ${lastName}`,
        email: email,
        phone: phone,
        service_type: 'Property Tour',
        subject: `Tour Request: ${currentTourType} for {{ $property->title }}`,
        message: `Preferred Tour Date: ${currentSelectedDate}\nTime Slot: ${currentSelectedTime}\nTour Type: ${currentTourType}\nTarget Move-in: ${moveIn || 'Immediate'}\nProperty: {{ $property->title }} (ID: {{ $property->id }})`,
        _token: '{{ csrf_token() }}'
    };

    try {
        const res = await fetch('{{ route("inquiry.store") }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify(payload)
        });

        if (res.ok) {
            document.getElementById('tourFormContainer').classList.add('hidden');
            document.getElementById('confirmDate').innerText = currentSelectedDate;
            document.getElementById('confirmTime').innerText = currentSelectedTime;
            document.getElementById('confirmType').innerText = currentTourType;
            document.getElementById('tourSuccessContainer').classList.remove('hidden');
        } else {
            const data = await res.json().catch(() => ({}));
            throw new Error(data.message || 'Unable to schedule tour. Please try again or contact us directly.');
        }
    } catch (err) {
        errorEl.innerText = err.message || 'An error occurred while booking. Please try again.';
        errorEl.classList.remove('hidden');
    } finally {
        submitBtn.disabled = false;
        spinnerText.innerText = 'Confirm & Schedule Tour';
        spinner.classList.add('hidden');
    }
}

let propertyAiInteractionId = null;

function askPropertyAiPrompt(promptText) {
    const input = document.getElementById('propertyAiQuestion');
    if (!input) return;
    input.value = promptText;
    submitPropertyAiQuestion();
}

async function submitPropertyAiQuestion(e) {
    if (e) e.preventDefault();
    const input = document.getElementById('propertyAiQuestion');
    const btn = document.getElementById('propertyAiSubmit');
    const box = document.getElementById('propertyAiAnswerBox');
    if (!input || !btn || !box) return;

    const question = input.value.trim();
    if (question.length < 3) return;

    btn.disabled = true;
    btn.innerText = '...';
    box.classList.remove('hidden');
    box.innerText = 'Checking property details...';

    try {
        const res = await fetch('{{ route("properties.ask-ai", $property->slug) }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}'
            },
            body: JSON.stringify({
                question: question,
                previous_interaction_id: propertyAiInteractionId
            })
        });

        const data = await res.json().catch(() => ({}));
        if (res.ok && data.ok) {
            box.innerText = data.answer;
            if (data.interaction_id) {
                propertyAiInteractionId = data.interaction_id;
            }
        } else {
            box.innerText = data.message || 'Unable to answer right now. Please use the inquiry form above.';
        }
    } catch (err) {
        box.innerText = 'Unable to connect right now. Please submit the inquiry form above.';
    } finally {
        btn.disabled = false;
        btn.innerText = 'Ask';
    }
}
</script>

@endsection
