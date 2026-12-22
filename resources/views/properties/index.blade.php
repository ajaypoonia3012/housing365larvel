@extends('layouts.app')

@section('title', 'Available Rental Properties & Suites | Housing 365')
@section('meta_description', 'Search and filter verified rental apartments, condos, townhouses, and lofts across Canada and the United States.')

@section('content')

<!-- ── SECTION 1: HERO SHOWCASE ── -->
<section class="relative overflow-hidden bg-gradient-to-b from-[#F7FAFD] via-white to-white pt-10 pb-14 sm:pt-16 sm:pb-20 lg:pt-20 lg:pb-24">
    <!-- Ambient Glow Effects -->
    <div class="pointer-events-none absolute -left-40 top-0 h-[500px] w-[500px] rounded-full opacity-40 blur-3xl" style="background: radial-gradient(circle, rgba(0,174,239,0.18) 0%, transparent 70%)" aria-hidden="true"></div>
    <div class="pointer-events-none absolute right-0 top-20 h-[600px] w-[600px] rounded-full opacity-30 blur-3xl" style="background: radial-gradient(circle, rgba(0,174,239,0.12) 0%, transparent 70%)" aria-hidden="true"></div>

    <div class="relative mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="max-w-3xl mx-auto text-center">
            <!-- Eyebrow Badge -->
            <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-brand-cyan/20 bg-brand-cyan/5 px-3.5 py-1 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                VERIFIED SUITES & HOMES
            </div>

            <!-- Headline -->
            <h1 class="font-display text-4xl font-extrabold leading-[1.1] tracking-tight text-brand-navy sm:text-5xl md:text-6xl">
                Explore Available
                <span class="font-display font-extrabold text-brand-cyan">Rental Properties.</span>
            </h1>

            <!-- Subheadline -->
            <p class="mt-5 text-base leading-relaxed text-slate-600 sm:text-lg">
                Browse our curated portfolio of verified apartments, luxury condos, and executive townhomes with 360° virtual tours and rapid digital lease applications.
            </p>

            <!-- Value Highlights -->
            <div class="mt-8 flex flex-wrap justify-center items-center gap-6 text-xs font-semibold text-slate-700">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                    <span>75-Point Physical Inspection</span>
                </div>
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                    <span>24/7 Digital Lease Application</span>
                </div>
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                    <span>Zero Duplicate Listings</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ── SECTION 2: SEARCH & LISTINGS ── -->
<section class="py-12 sm:py-16 bg-[#F8FAFD]">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        
        <!-- Sticky Filter Bar -->
        <div class="bg-white p-5 sm:p-6 rounded-3xl border border-slate-200/80 shadow-md mb-10 lg:sticky lg:top-[76px] z-20">
            <form action="{{ route('properties.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
                <!-- City -->
                <div>
                    <label for="filter-city" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">City</label>
                    <select id="filter-city" name="city" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-cyan focus:border-brand-cyan transition">
                        <option value="">All Cities</option>
                        @foreach($cities as $c)
                            <option value="{{ $c }}" {{ \App\Core\Support\SqlSafe::stringInput(request('city'), 100) === $c ? 'selected' : '' }}>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Property Type -->
                <div>
                    <label for="filter-property-type" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Property Type</label>
                    <select id="filter-property-type" name="property_type" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-cyan focus:border-brand-cyan transition">
                        <option value="">All Types</option>
                        @foreach($types as $t)
                            <option value="{{ $t }}" {{ \App\Core\Support\SqlSafe::stringInput(request('property_type'), 80) === $t ? 'selected' : '' }}>{{ $t }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Bedrooms -->
                <div>
                    <label for="filter-bedrooms" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Bedrooms</label>
                    <select id="filter-bedrooms" name="bedrooms" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-cyan focus:border-brand-cyan transition">
                        <option value="">Any Bedrooms</option>
                        <option value="1" {{ \App\Core\Support\SqlSafe::stringInput(request('bedrooms'), 10) === '1' ? 'selected' : '' }}>1+ Bedroom</option>
                        <option value="2" {{ \App\Core\Support\SqlSafe::stringInput(request('bedrooms'), 10) === '2' ? 'selected' : '' }}>2+ Bedrooms</option>
                        <option value="3" {{ \App\Core\Support\SqlSafe::stringInput(request('bedrooms'), 10) === '3' ? 'selected' : '' }}>3+ Bedrooms</option>
                    </select>
                </div>

                <!-- Max Price -->
                <div>
                    <label for="filter-max-price" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Max Rent</label>
                    <input id="filter-max-price" type="number" name="max_price" value="{{ \App\Core\Support\SqlSafe::stringInput(request('max_price'), 20) }}" placeholder="Max Monthly Rent" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-brand-cyan focus:border-brand-cyan transition">
                </div>

                <!-- Action Buttons -->
                <div class="flex gap-2">
                    <button type="submit" class="flex-1 bg-brand-cyan hover:bg-brand-cyan-hover text-white font-bold py-2.5 px-4 rounded-xl text-xs uppercase tracking-wider transition shadow-md shadow-brand-cyan/20">
                        Filter
                    </button>
                    <a href="{{ route('properties.index') }}" class="py-2.5 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs uppercase tracking-wider transition flex items-center justify-center">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Listings Header & View Switcher -->
        <div class="mb-8 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 text-xs font-semibold text-slate-500">
            <div class="flex flex-wrap items-center gap-2.5">
                <span>Showing <strong class="text-brand-navy" id="visible-suite-count">{{ $properties->total() }}</strong> verified available suites</span>
                @php
                    $activeCity = \App\Core\Support\SqlSafe::stringInput(request('city'), 100);
                    $activeType = \App\Core\Support\SqlSafe::stringInput(request('property_type'), 80);
                    $activeBedrooms = \App\Core\Support\SqlSafe::stringInput(request('bedrooms'), 10);
                    $rawMaxPrice = request('max_price');
                    $activeMaxPrice = (is_scalar($rawMaxPrice) && is_numeric($rawMaxPrice) && (float) $rawMaxPrice >= 0) ? (float) $rawMaxPrice : null;
                @endphp
                @if($activeCity || $activeType || $activeBedrooms || $activeMaxPrice !== null)
                    <span class="text-slate-300">|</span>
                    @if($activeCity)
                        <span class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2.5 py-1 text-[11px] font-bold text-brand-cyan">
                            <i class="fa-solid fa-location-dot text-[10px]"></i> {{ $activeCity }}
                        </span>
                    @endif
                    @if($activeType)
                        <span class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2.5 py-1 text-[11px] font-bold text-brand-cyan">
                            {{ $activeType }}
                        </span>
                    @endif
                    @if($activeBedrooms)
                        <span class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2.5 py-1 text-[11px] font-bold text-brand-cyan">
                            {{ $activeBedrooms }}+ Beds
                        </span>
                    @endif
                    @if($activeMaxPrice !== null)
                        <span class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2.5 py-1 text-[11px] font-bold text-brand-cyan">
                            Up to ${{ number_format($activeMaxPrice, 0) }}
                        </span>
                    @endif
                @endif
            </div>

            <!-- Saved Filter + Drawer + Grid vs Map Switcher -->
            <div class="flex flex-wrap items-center gap-2.5">
                <button type="button" id="btn-filter-saved" onclick="toggleSavedFilter()" aria-pressed="false" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-2xl border border-slate-200 bg-white text-xs font-bold text-slate-600 hover:border-rose-300 hover:text-rose-600 shadow-sm transition">
                    <i class="fa-regular fa-heart text-rose-500"></i>
                    <span>Saved (<span data-saved-count>0</span>)</span>
                </button>
                <button type="button" onclick="window.Housing365Favorites && window.Housing365Favorites.openDrawer()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-2xl border border-slate-200 bg-white text-xs font-bold text-brand-navy hover:border-brand-cyan hover:text-brand-cyan shadow-sm transition">
                    <i class="fa-solid fa-layer-group text-brand-cyan text-xs"></i>
                    <span>Saved Drawer</span>
                </button>

                <div class="flex items-center gap-1.5 p-1 bg-white rounded-2xl border border-slate-200 shadow-sm">
                    <button type="button" id="btn-view-grid" onclick="switchView('grid')" class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold bg-brand-cyan text-white shadow-sm transition">
                        <i class="fa-solid fa-grip text-xs"></i>
                        <span>Grid</span>
                    </button>
                    <button type="button" id="btn-view-map" onclick="switchView('map')" class="flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold text-slate-500 hover:text-brand-navy transition">
                        <i class="fa-solid fa-map-location-dot text-xs"></i>
                        <span>Map View</span>
                    </button>
                </div>

                <a href="{{ route('properties.map', request()->query()) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-2xl border border-brand-cyan/30 bg-sky-50 text-xs font-bold text-brand-cyan hover:bg-brand-cyan hover:text-white shadow-sm transition">
                    <i class="fa-solid fa-up-right-from-square text-[10px]"></i>
                    <span>Full Map Explorer</span>
                </a>
            </div>
        </div>

        <!-- Interactive Leaflet Map Container -->
        <div id="properties-map-wrapper" class="hidden mb-12">
            <div class="relative w-full h-[600px] rounded-3xl overflow-hidden border border-slate-200/80 shadow-xl bg-slate-100">
                <div id="properties-leaflet-map" class="w-full h-full"></div>
            </div>
        </div>

        <!-- Properties Grid -->
        <div id="properties-grid-container" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            @forelse($properties as $prop)
                @php
                    $photoCount = count($prop->all_public_images ?? []);
                    $cardAmenities = array_slice((array) ($prop->amenities ?? []), 0, 2);
                @endphp
                <div data-property-card-id="{{ $prop->id }}" class="property-listing-card bg-white rounded-3xl border border-slate-200/80 overflow-hidden shadow-sm transition-all duration-300 hover:border-brand-cyan/30 hover:shadow-xl hover:-translate-y-1 flex flex-col group">
                    <!-- Image Header -->
                    <div class="relative h-64 bg-slate-100 overflow-hidden">
                        <a href="{{ route('properties.show', $prop->slug) }}" class="block w-full h-full">
                            <img src="{{ $prop->primary_image_url }}"
                                 alt="{{ $prop->title }}"
                                 loading="lazy"
                                 decoding="async"
                                 width="400"
                                 height="256"
                                 onerror="this.onerror=null; this.src='/city-placeholder-c.svg';"
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                        </a>
                        <div class="absolute top-4 left-4 right-14 flex flex-wrap gap-2 pointer-events-none">
                            <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-brand-navy/90 text-white backdrop-blur-md">
                                {{ $prop->property_type }}
                            </span>
                            @if($prop->featured)
                                <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-brand-cyan text-white shadow-md">
                                    Featured
                                </span>
                            @endif
                            @if(!empty($prop->details['incentives']))
                                <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-amber-500 text-white shadow-md flex items-center gap-1">
                                    <i class="fa-solid fa-gift text-[10px]"></i> {{ \Illuminate\Support\Str::limit($prop->details['incentives'], 24) }}
                                </span>
                            @endif
                            @if(!empty($prop->details['virtual_tour_url']))
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-slate-900/80 text-white backdrop-blur-md flex items-center gap-1">
                                    <i class="fa-solid fa-cube text-brand-cyan"></i> 3D Tour
                                </span>
                            @endif
                        </div>

                        <!-- Working Save / Heart Button -->
                        <button type="button"
                                onclick="window.Housing365Favorites && window.Housing365Favorites.toggle({{ $prop->id }}, { title: @js($prop->title), location: @js($prop->city . ', ' . $prop->state), price: {{ (float) $prop->price }}, url: @js(route('properties.show', $prop->slug)) })"
                                data-favorite-id="{{ $prop->id }}"
                                aria-label="Save {{ $prop->title }}"
                                aria-pressed="false"
                                class="absolute top-4 right-4 flex size-9 items-center justify-center rounded-full bg-black/40 text-white backdrop-blur-md transition hover:bg-black/65 shadow-sm">
                            <i class="fa-regular fa-heart text-xs"></i>
                        </button>

                        @if($photoCount > 1)
                            <span class="absolute bottom-4 left-4 bg-slate-950/75 backdrop-blur-md px-2.5 py-1 rounded-lg text-white text-[11px] font-semibold flex items-center gap-1.5 border border-white/10 shadow-sm pointer-events-none">
                                <i class="fa-regular fa-images text-brand-cyan"></i> {{ $photoCount }} Photos
                            </span>
                        @endif
                        <div class="absolute bottom-4 right-4 bg-white/95 backdrop-blur-md px-3.5 py-1.5 rounded-xl shadow-lg border border-white/60 pointer-events-none">
                            <span class="text-base sm:text-lg font-extrabold text-brand-navy">${{ number_format($prop->price, 0) }}</span>
                            <span class="text-xs text-slate-500 font-medium">/{{ $prop->price_frequency }}</span>
                        </div>
                    </div>

                    <!-- Body -->
                    <div class="p-6 sm:p-7 flex-grow flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-2">
                                <div class="text-xs font-bold text-brand-cyan flex items-center gap-1.5">
                                    <i class="fa-solid fa-location-dot"></i>
                                    <span>{{ $prop->city }}, {{ $prop->state }}</span>
                                </div>
                                <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full">
                                    <i class="fa-solid fa-circle-check text-emerald-500"></i> Verified
                                </span>
                            </div>
                            <h3 class="font-heading font-extrabold text-lg text-brand-navy line-clamp-1 group-hover:text-brand-cyan transition-colors mb-2">
                                <a href="{{ route('properties.show', $prop->slug) }}">{{ $prop->title }}</a>
                            </h3>
                            <p class="text-slate-500 text-xs sm:text-sm line-clamp-2 mb-4 leading-relaxed">{{ $prop->description }}</p>

                            @if(!empty($cardAmenities))
                                <div class="flex flex-wrap gap-1.5 mb-4">
                                    @foreach($cardAmenities as $am)
                                        <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-[11px] font-semibold text-slate-600">{{ $am }}</span>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <!-- Amenities Bar & Dual Tour/Apply CTAs -->
                        <div class="pt-4 border-t border-slate-100">
                            <div class="flex items-center justify-between text-xs text-slate-600 font-semibold mb-4">
                                <span class="flex items-center gap-1.5"><i class="fa-solid fa-bed text-brand-cyan"></i> {{ $prop->bedrooms }} {{ $prop->bedrooms == 1 ? 'Bedroom' : 'Bedrooms' }}</span>
                                <span class="flex items-center gap-1.5"><i class="fa-solid fa-bath text-brand-cyan"></i> {{ $prop->bathrooms }} Baths</span>
                                <span class="flex items-center gap-1.5"><i class="fa-solid fa-ruler-combined text-brand-cyan"></i> {{ $prop->sqft ? $prop->sqft . ' sqft' : 'Spacious' }}</span>
                            </div>
                            <div class="grid grid-cols-2 gap-2">
                                <a href="{{ route('properties.show', $prop->slug) }}" class="inline-flex items-center justify-center gap-1.5 py-2.5 rounded-xl bg-slate-100 hover:bg-brand-navy hover:text-white text-brand-navy font-bold text-xs uppercase tracking-wider transition duration-200">
                                    <i class="fa-regular fa-calendar text-[11px]"></i>
                                    <span>Book Tour</span>
                                </a>
                                <a href="{{ route('properties.apply', $prop->slug) }}" class="inline-flex items-center justify-center gap-1.5 py-2.5 rounded-xl bg-brand-cyan hover:bg-brand-cyan-hover text-white font-bold text-xs uppercase tracking-wider transition duration-200 shadow-xs">
                                    <span>Apply Online</span>
                                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-3 text-center py-16 bg-white rounded-3xl border border-slate-200/80 shadow-sm">
                    <div class="w-16 h-16 rounded-full bg-slate-50 text-slate-400 flex items-center justify-center mx-auto mb-4 text-2xl">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </div>
                    <h3 class="font-heading text-lg font-bold text-brand-navy mb-1">No matching properties found</h3>
                    <p class="text-slate-500 text-sm mb-6">Try clearing some of your search filters or check nearby locations.</p>
                    <a href="{{ route('properties.index') }}" class="inline-flex items-center justify-center px-6 py-3 rounded-xl bg-brand-cyan text-white text-xs font-bold uppercase tracking-wider">Clear All Filters</a>
                </div>
            @endforelse
        </div>

        <!-- Pagination -->
        <div class="mt-12">
            {{ $properties->links() }}
        </div>
    </div>
</section>

<!-- ── SECTION 3: CALL TO ACTION BANNER (DARK NAVY CONTRAST) ── -->
<section class="py-16 sm:py-20 lg:py-24 bg-[#F8FAFD] border-t border-slate-200/80">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#03234B] via-[#062C5C] to-[#0D3261] p-8 sm:p-14 lg:p-16 shadow-2xl flex flex-col md:flex-row items-center justify-between gap-8 text-white">
            <div class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full bg-[#00AEEF]/20 blur-3xl" aria-hidden="true"></div>
            <div class="relative max-w-2xl">
                <div class="mb-3 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#38BDF8]">
                    <span class="size-2 rounded-full bg-[#00AEEF] animate-pulse"></span>
                    LOOKING TO LEASE YOUR PROPERTY?
                </div>
                <h2 class="font-display text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white">
                    Have a Property to Add to Our Portfolio?
                </h2>
                <p class="mt-4 text-base sm:text-lg text-slate-300">
                    List your suite with Housing365 for full-service marketing, verified Equifax tenant screening, digital OSL leases, and $0 monthly retainers.
                </p>
            </div>

            <div class="relative shrink-0">
                <a href="{{ url('/contact?type=owner') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan px-8 py-4 text-base font-bold text-white shadow-lg shadow-brand-cyan/30 transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand-cyan-hover">
                    <span>Talk to an Expert</span>
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                </a>
            </div>
        </div>
    </div>
</section>

@push('scripts')
<!-- Leaflet JS & CSS -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin=""/>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script>
    const geoProperties = @json($allProperties ?? []);
    let mapInstance = null;

    function switchView(mode) {
        const gridEl = document.getElementById('properties-grid-container');
        const mapEl = document.getElementById('properties-map-wrapper');
        const btnGrid = document.getElementById('btn-view-grid');
        const btnMap = document.getElementById('btn-view-map');

        if (mode === 'map') {
            if (gridEl) gridEl.classList.add('hidden');
            if (mapEl) mapEl.classList.remove('hidden');
            if (btnGrid) btnGrid.className = 'flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold text-slate-500 hover:text-brand-navy transition';
            if (btnMap) btnMap.className = 'flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold bg-brand-cyan text-white shadow-sm transition';
            initMap();
        } else {
            if (mapEl) mapEl.classList.add('hidden');
            if (gridEl) gridEl.classList.remove('hidden');
            if (btnMap) btnMap.className = 'flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold text-slate-500 hover:text-brand-navy transition';
            if (btnGrid) btnGrid.className = 'flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl text-xs font-bold bg-brand-cyan text-white shadow-sm transition';
        }
    }

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function sanitizeUrl(url, fallback) {
        if (!url || typeof url !== 'string') return fallback;
        const trimmed = url.trim();
        if (trimmed.startsWith('https://') || trimmed.startsWith('http://') || trimmed.startsWith('/')) {
            return encodeURI(trimmed);
        }
        return fallback;
    }

    function isValidCoordinate(lat, lng) {
        if (lat === null || lng === null || lat === undefined || lng === undefined) return false;
        if (typeof lat === 'string' && lat.trim() === '') return false;
        if (typeof lng === 'string' && lng.trim() === '') return false;
        const numLat = parseFloat(lat);
        const numLng = parseFloat(lng);
        return !isNaN(numLat) && !isNaN(numLng) && numLat >= -90 && numLat <= 90 && numLng >= -180 && numLng <= 180;
    }

    function initMap() {
        if (mapInstance) {
            setTimeout(() => mapInstance.invalidateSize(), 150);
            return;
        }

        const defaultLat = 43.6532; // Toronto
        const defaultLng = -79.3832;

        mapInstance = L.map('properties-leaflet-map').setView([defaultLat, defaultLng], 11);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap contributors',
            maxZoom: 19
        }).addTo(mapInstance);

        const bounds = [];

        if (Array.isArray(geoProperties)) {
            geoProperties.forEach(p => {
                if (!p) return;

                // Only plot verified coordinates; omit properties without valid coordinates
                if (!isValidCoordinate(p.latitude, p.longitude)) {
                    return;
                }

                const lat = parseFloat(p.latitude);
                const lng = parseFloat(p.longitude);

                bounds.push([lat, lng]);

                const priceNum = Number(p.price) || 0;
                const priceFormatted = '$' + priceNum.toLocaleString();

                const safeTitle = escapeHtml(p.title || 'Property');
                const safeCity = escapeHtml(p.city || '');
                const safeState = escapeHtml(p.state || '');
                const safeLocation = [safeCity, safeState].filter(Boolean).join(', ');
                const safeSlug = encodeURIComponent(p.slug || '');
                const safeImage = sanitizeUrl(p.primary_image_url || p.image, '/city-placeholder-c.svg');
                const bedrooms = parseInt(p.bedrooms, 10) || 1;
                const bathrooms = parseFloat(p.bathrooms) || 1;

                const icon = L.divIcon({
                    className: 'custom-map-marker',
                    html: `<div style="background:#03234B; color:white; font-weight:bold; font-size:11px; padding:4px 8px; border-radius:9999px; border:2px solid #00AEEF; box-shadow:0 4px 12px rgba(0,0,0,0.3); white-space:nowrap; cursor:pointer;">${priceFormatted}</div>`,
                    iconSize: [60, 24],
                    iconAnchor: [30, 12]
                });

                const popupContent = `
                    <div style="width:230px; font-family:'DM Sans', sans-serif; padding:4px;">
                        <img src="${safeImage}" alt="${safeTitle}" style="width:100%; height:110px; object-fit:cover; border-radius:10px; margin-bottom:8px;" onerror="this.onerror=null; this.src='/city-placeholder-c.svg';" />
                        <div style="font-weight:bold; font-size:15px; color:#03234B;">${priceFormatted}<span style="font-size:11px; color:#64748B; font-weight:normal;">/mo</span></div>
                        <div style="font-weight:bold; font-size:12px; color:#0F172A; margin-top:2px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="${safeTitle}">${safeTitle}</div>
                        <div style="font-size:11px; color:#64748B; margin-top:2px;">${safeLocation}</div>
                        <div style="font-size:11px; color:#00AEEF; font-weight:bold; margin-top:6px; display:flex; gap:8px;">
                            <span>${bedrooms} ${bedrooms === 1 ? 'Bedroom' : 'Bedrooms'}</span> &bull; <span>${bathrooms} Baths</span>
                        </div>
                        <a href="/properties/${safeSlug}" style="display:block; text-align:center; background:#00AEEF; color:white; font-size:11px; font-weight:bold; padding:6px 12px; border-radius:8px; margin-top:8px; text-decoration:none;">View Details &rarr;</a>
                    </div>
                `;

                L.marker([lat, lng], { icon: icon })
                    .addTo(mapInstance)
                    .bindPopup(popupContent);
            });
        }

        if (bounds.length > 0) {
            mapInstance.fitBounds(bounds, { padding: [50, 50], maxZoom: 14 });
        } else {
            mapInstance.setView([defaultLat, defaultLng], 11);
        }
    }

    let showingSavedOnly = false;
    function applySavedFilter() {
        const savedIds = window.Housing365Favorites ? window.Housing365Favorites.getSaved() : [];
        const cards = document.querySelectorAll('.property-listing-card');
        let visibleCount = 0;

        cards.forEach(card => {
            const id = String(card.getAttribute('data-property-card-id'));
            const show = !showingSavedOnly || savedIds.indexOf(id) !== -1;
            card.classList.toggle('hidden', !show);
            if (show) visibleCount++;
        });

        const countEl = document.getElementById('visible-suite-count');
        if (countEl && cards.length > 0) {
            countEl.textContent = showingSavedOnly ? visibleCount : '{{ $properties->total() }}';
        }
    }

    function toggleSavedFilter() {
        showingSavedOnly = !showingSavedOnly;
        const btn = document.getElementById('btn-filter-saved');
        if (btn) {
            btn.setAttribute('aria-pressed', showingSavedOnly ? 'true' : 'false');
            btn.className = showingSavedOnly
                ? 'inline-flex items-center gap-1.5 px-3.5 py-2 rounded-2xl border border-rose-500 bg-rose-500 text-xs font-bold text-white shadow-sm transition'
                : 'inline-flex items-center gap-1.5 px-3.5 py-2 rounded-2xl border border-slate-200 bg-white text-xs font-bold text-slate-600 hover:border-rose-300 hover:text-rose-600 shadow-sm transition';
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = showingSavedOnly ? 'fa-solid fa-heart text-white' : 'fa-regular fa-heart text-rose-500';
            }
        }
        applySavedFilter();
    }

    document.addEventListener('housing365:favorites-updated', function() {
        if (showingSavedOnly) applySavedFilter();
    });
</script>
@endpush

@endsection
