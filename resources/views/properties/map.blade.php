@extends('layouts.app')

@section('title', 'Explore Rentals on Map | Verified Apartments & Homes | Housing 365')
@section('meta_description', 'Explore verified apartments, condos, townhouses, and homes for rent on an interactive map across Canada and the United States. Filter by price, bedrooms, and area.')

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin=""/>
<link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" crossorigin=""/>
<style>
    .h365-cluster-badge {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 46px;
        height: 46px;
        border-radius: 9999px;
        background: #00AEEF;
        color: #FFFFFF;
        font-family: 'DM Sans', sans-serif;
        font-weight: 800;
        font-size: 13px;
        border: 3px solid #FFFFFF;
        box-shadow: 0 6px 18px rgba(3, 35, 75, 0.28);
        transition: transform 0.15s ease, background-color 0.15s ease;
    }
    .h365-cluster-badge:hover {
        transform: scale(1.08);
        background: #03234B;
    }
    .h365-price-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        background: #FFFFFF;
        color: #03234B;
        font-family: 'DM Sans', sans-serif;
        font-weight: 800;
        font-size: 11px;
        padding: 4px 10px;
        border-radius: 9999px;
        border: 1.5px solid #CBD5E1;
        box-shadow: 0 4px 12px rgba(3, 35, 75, 0.22);
        white-space: nowrap;
        cursor: pointer;
        transform: translate(-50%, -50%);
        transition: all 0.15s ease;
    }
    .h365-price-pill:hover,
    .h365-price-pill.is-active {
        background: #03234B;
        color: #FFFFFF;
        border-color: #00AEEF;
        transform: translate(-50%, -50%) scale(1.08);
    }
    .leaflet-top.leaflet-left {
        top: 12px;
        left: 12px;
    }
</style>
@endpush

@section('content')

<!-- ── SLIM CONTEXT STRIP (MATCHING TENANT.CA/MAP) ── -->
<div class="border-b border-slate-200 bg-white px-4 sm:px-6 py-2.5">
    <div class="mx-auto flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs text-slate-500">
        <p class="leading-snug">
            Results and counts cover the visible map area. Text and drawn-area filters narrow loaded listings. List results also include rentals without exact map coordinates.
        </p>
        <button type="button" onclick="resetAllMapFilters()" class="shrink-0 text-left sm:text-right font-bold text-brand-cyan hover:text-brand-navy transition">
            View the whole search
        </button>
    </div>
</div>

<!-- ── SINGLE-ROW FILTER TOOLBAR ── -->
<div class="border-b border-slate-200 bg-white px-4 sm:px-6 py-3 relative z-30">
    <div class="mx-auto flex flex-wrap lg:flex-nowrap items-stretch gap-2.5">
        <!-- Search Input -->
        <div class="relative flex-1 min-w-[240px]">
            <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-xs"></i>
            <input id="map-search-input"
                   type="text"
                   value="{{ \App\Core\Support\SqlSafe::stringInput(request('q'), 120) ?? \App\Core\Support\SqlSafe::stringInput(request('city'), 100) }}"
                   oninput="applyClientFilters()"
                   placeholder="City, neighbourhood, address or postal code"
                   aria-label="City, neighbourhood, address or postal code"
                   class="w-full h-11 rounded-xl border border-slate-200 bg-white pl-9 pr-3 text-xs sm:text-sm text-brand-navy placeholder-slate-400 focus:border-brand-cyan focus:outline-none focus:ring-2 focus:ring-brand-cyan/20 transition">
        </div>

        <!-- Stacked Select: Monthly Rent -->
        <div class="relative min-w-[140px] flex-1 lg:flex-none rounded-xl border border-slate-200 bg-white px-3 py-1.5 hover:border-slate-300 transition">
            <label for="map-rent-select" class="block text-[10px] font-semibold text-slate-400 leading-tight">Monthly rent</label>
            <select id="map-rent-select" onchange="applyClientFilters()" class="w-full bg-transparent text-xs font-extrabold text-brand-navy focus:outline-none cursor-pointer">
                @php
                    $mapMaxPrice = \App\Core\Support\SqlSafe::stringInput(request('max_price'), 20);
                    $mapBedrooms = \App\Core\Support\SqlSafe::stringInput(request('bedrooms'), 10);
                    $mapType = \App\Core\Support\SqlSafe::stringInput(request('property_type'), 80);
                @endphp
                <option value="">Any</option>
                <option value="2000" {{ $mapMaxPrice === '2000' ? 'selected' : '' }}>Up to $2,000</option>
                <option value="2500" {{ $mapMaxPrice === '2500' ? 'selected' : '' }}>Up to $2,500</option>
                <option value="3000" {{ $mapMaxPrice === '3000' ? 'selected' : '' }}>Up to $3,000</option>
                <option value="4000" {{ $mapMaxPrice === '4000' ? 'selected' : '' }}>Up to $4,000</option>
                <option value="5000" {{ $mapMaxPrice === '5000' ? 'selected' : '' }}>Up to $5,000</option>
            </select>
        </div>

        <!-- Stacked Select: Beds / Baths -->
        <div class="relative min-w-[140px] flex-1 lg:flex-none rounded-xl border border-slate-200 bg-white px-3 py-1.5 hover:border-slate-300 transition">
            <label for="map-beds-select" class="block text-[10px] font-semibold text-slate-400 leading-tight">Beds / baths</label>
            <select id="map-beds-select" onchange="applyClientFilters()" class="w-full bg-transparent text-xs font-extrabold text-brand-navy focus:outline-none cursor-pointer">
                <option value="">Any</option>
                <option value="1" {{ $mapBedrooms === '1' ? 'selected' : '' }}>1+ Bed</option>
                <option value="2" {{ $mapBedrooms === '2' ? 'selected' : '' }}>2+ Beds</option>
                <option value="3" {{ $mapBedrooms === '3' ? 'selected' : '' }}>3+ Beds</option>
                <option value="4" {{ $mapBedrooms === '4' ? 'selected' : '' }}>4+ Beds</option>
            </select>
        </div>

        <!-- Stacked Select: Property Type -->
        <div class="relative min-w-[145px] flex-1 lg:flex-none rounded-xl border border-slate-200 bg-white px-3 py-1.5 hover:border-slate-300 transition">
            <label for="map-type-select" class="block text-[10px] font-semibold text-slate-400 leading-tight">Property type</label>
            <select id="map-type-select" onchange="syncTypeFromSelect(this.value)" class="w-full bg-transparent text-xs font-extrabold text-brand-navy focus:outline-none cursor-pointer">
                <option value="">Any</option>
                @foreach($types as $t)
                    <option value="{{ $t }}" {{ $mapType === $t ? 'selected' : '' }}>{{ $t }}</option>
                @endforeach
            </select>
        </div>

        <!-- More Filters Popover Button -->
        <div class="relative">
            <button type="button" id="more-filters-btn" onclick="toggleMoreFilters()" aria-expanded="false" class="h-11 inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-extrabold text-brand-navy hover:border-brand-cyan transition">
                <i class="fa-solid fa-sliders text-slate-500"></i>
                <span>More filters</span>
                <span id="more-filters-badge" class="hidden size-5 items-center justify-center rounded-full bg-brand-cyan text-[10px] text-white">0</span>
            </button>

            <!-- Popover Panel -->
            <div id="more-filters-popover" class="hidden absolute right-0 top-full mt-2 w-72 rounded-2xl border border-slate-200 bg-white p-4 shadow-2xl z-50">
                <p class="text-xs font-extrabold text-brand-navy mb-3">Additional Rental Filters</p>
                <div class="space-y-2.5 text-xs">
                    <label class="flex items-center justify-between cursor-pointer">
                        <span class="font-semibold text-slate-700">2+ Bathrooms</span>
                        <input type="checkbox" id="filter-min-baths" onchange="applyClientFilters()" class="rounded border-slate-300 text-brand-cyan focus:ring-brand-cyan">
                    </label>
                    <label class="flex items-center justify-between cursor-pointer">
                        <span class="font-semibold text-slate-700">Parking Included</span>
                        <input type="checkbox" id="filter-parking" onchange="applyClientFilters()" class="rounded border-slate-300 text-brand-cyan focus:ring-brand-cyan">
                    </label>
                    <label class="flex items-center justify-between cursor-pointer">
                        <span class="font-semibold text-slate-700">Utilities Included</span>
                        <input type="checkbox" id="filter-utilities" onchange="applyClientFilters()" class="rounded border-slate-300 text-brand-cyan focus:ring-brand-cyan">
                    </label>
                    <label class="flex items-center justify-between cursor-pointer">
                        <span class="font-semibold text-slate-700">Furnished Only</span>
                        <input type="checkbox" id="filter-furnished" onchange="applyClientFilters()" class="rounded border-slate-300 text-brand-cyan focus:ring-brand-cyan">
                    </label>
                    <label class="flex items-center justify-between cursor-pointer">
                        <span class="font-semibold text-rose-600">Saved Favorites Only (<span data-saved-count>0</span>)</span>
                        <input type="checkbox" id="filter-saved-only" onchange="applyClientFilters()" class="rounded border-slate-300 text-rose-500 focus:ring-rose-500">
                    </label>
                </div>
                <div class="mt-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                    <button type="button" onclick="clearMoreFilters()" class="text-xs font-bold text-slate-500 hover:text-brand-navy">Clear</button>
                    <button type="button" onclick="toggleMoreFilters()" class="rounded-lg bg-brand-cyan px-4 py-1.5 text-xs font-bold text-white">Done</button>
                </div>
            </div>
        </div>

        <!-- Saved Drawer Trigger -->
        <button type="button" onclick="window.Housing365Favorites && window.Housing365Favorites.openDrawer()" class="h-11 inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 text-xs font-extrabold text-brand-navy hover:border-rose-300 hover:text-rose-600 transition shrink-0">
            <i class="fa-regular fa-heart text-rose-500"></i>
            <span>Saved (<span data-saved-count>0</span>)</span>
        </button>

        <!-- Primary Search This Area Button -->
        <button type="button" onclick="searchVisibleMapArea()" class="h-11 inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan hover:bg-brand-cyan-hover px-5 text-xs font-extrabold text-white shadow-sm transition shrink-0">
            <span>Search this area</span>
        </button>
    </div>
</div>

<!-- ── FULL-BLEED EDGE-TO-EDGE SPLIT WORKSPACE ── -->
<section id="map-split-workspace" class="bg-white border-b border-slate-200">
    <div id="map-split-grid" class="flex flex-col lg:flex-row lg:h-[calc(100vh-195px)] min-h-[620px]">

        <!-- LEFT PANE: Explore Rentals List (2-Column Photo Grid) -->
        <div id="map-list-pane" class="w-full lg:w-[44%] xl:w-[42%] flex flex-col border-r border-slate-200 bg-white overflow-hidden">
            <!-- Sticky Left Subheader -->
            <div class="px-4 sm:px-5 pt-4 pb-3 border-b border-slate-100 bg-white shrink-0">
                <div class="flex items-baseline justify-between gap-2">
                    <h1 class="font-display text-lg font-extrabold text-brand-navy">Explore rentals on map</h1>
                    <span id="map-area-pill" class="hidden rounded-full bg-sky-50 px-2.5 py-0.5 text-[10px] font-bold text-brand-cyan">Area filter active</span>
                </div>
                <p class="mt-0.5 text-xs font-semibold text-slate-500">
                    <span id="map-results-count" class="text-brand-navy font-bold">{{ $properties->count() }}</span> rentals found
                </p>

                <!-- Quick Property Type Pills -->
                <div class="mt-3 flex flex-wrap items-center gap-1.5" role="group" aria-label="Quick property type filters">
                    <button type="button" onclick="setQuickTypePill('', this)" class="quick-type-pill rounded-xl bg-brand-cyan px-3 py-1.5 text-xs font-bold text-white shadow-xs transition">All</button>
                    <button type="button" onclick="setQuickTypePill('House', this)" class="quick-type-pill rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:border-brand-cyan transition">House</button>
                    <button type="button" onclick="setQuickTypePill('Condo', this)" class="quick-type-pill rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:border-brand-cyan transition">Condo</button>
                    <button type="button" onclick="setQuickTypePill('Townhouse', this)" class="quick-type-pill rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:border-brand-cyan transition">Townhouse</button>
                    <button type="button" onclick="setQuickTypePill('Apartment', this)" class="quick-type-pill rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:border-brand-cyan transition">Apartment</button>
                    <button type="button" onclick="setQuickTypePill('Loft', this)" class="quick-type-pill rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:border-brand-cyan transition">Loft</button>
                </div>

                <!-- Sort Selector -->
                <div class="mt-3 flex items-center justify-between">
                    <div class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs">
                        <i class="fa-solid fa-arrow-up-wide-short text-slate-400 text-[11px]"></i>
                        <span class="text-slate-500 font-medium">Sort by:</span>
                        <select id="map-sort-select" onchange="applyClientFilters()" aria-label="Sort rental listings" class="bg-transparent font-extrabold text-brand-navy focus:outline-none cursor-pointer">
                            <option value="recommended">Recommended</option>
                            <option value="price_asc">Price: Low to High</option>
                            <option value="price_desc">Price: High to Low</option>
                            <option value="newest">Newest</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Scrollable 2-Column Photo Cards Grid -->
            <div class="flex-1 overflow-y-auto p-4 sm:px-5 bg-white">
                <div id="map-cards-grid" class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    @forelse($properties as $prop)
                        @php
                            $photoCount = count($prop->all_public_images ?? []);
                        @endphp
                        <div data-map-card-id="{{ $prop->id }}"
                             onmouseenter="highlightMapMarker({{ $prop->id }}, true)"
                             onmouseleave="highlightMapMarker({{ $prop->id }}, false)"
                             class="map-ssr-card group rounded-2xl border border-slate-200/90 bg-white overflow-hidden shadow-xs hover:border-brand-cyan/50 hover:shadow-md transition flex flex-col">
                            <div class="relative aspect-[16/11] w-full bg-slate-100 overflow-hidden">
                                <a href="{{ route('properties.show', $prop->slug) }}" class="block w-full h-full">
                                    <img src="{{ $prop->primary_image_url }}"
                                         alt="{{ $prop->title }}"
                                         loading="lazy"
                                         decoding="async"
                                         onerror="this.onerror=null; this.src='/city-placeholder-c.svg';"
                                         class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                                </a>

                                <span class="absolute top-2.5 left-2.5 rounded-md bg-brand-navy/90 px-2 py-0.5 text-[10px] font-extrabold text-white backdrop-blur-xs">
                                    {{ $prop->featured ? 'Featured' : $prop->property_type }}
                                </span>

                                <button type="button"
                                        onclick="window.Housing365Favorites && window.Housing365Favorites.toggle({{ $prop->id }})"
                                        data-favorite-id="{{ $prop->id }}"
                                        aria-label="Save {{ $prop->title }}"
                                        aria-pressed="false"
                                        class="absolute top-2.5 right-2.5 flex size-7 items-center justify-center rounded-full bg-black/45 text-white backdrop-blur-xs hover:bg-black/70 transition">
                                    <i class="fa-regular fa-heart text-[11px]"></i>
                                </button>

                                <span class="absolute bottom-2.5 right-2.5 rounded-md bg-slate-950/75 px-2 py-0.5 text-[10px] font-bold text-white backdrop-blur-xs">
                                    {{ $photoCount }} {{ $photoCount === 1 ? 'photo' : 'photos' }}
                                </span>
                            </div>

                            <div class="p-3 flex-1 flex flex-col justify-between">
                                <div>
                                    <div class="flex items-baseline justify-between gap-1">
                                        <span class="font-display text-base font-extrabold text-brand-navy">${{ number_format($prop->price, 0) }}<span class="text-[11px] font-medium text-slate-500">/mo</span></span>
                                        <button type="button" onclick="focusPropertyOnMap({{ $prop->id }})" class="text-[10px] font-bold text-brand-cyan hover:underline">Locate pin</button>
                                    </div>
                                    <h2 class="mt-0.5 text-xs font-extrabold text-brand-navy truncate group-hover:text-brand-cyan">
                                        <a href="{{ route('properties.show', $prop->slug) }}">{{ $prop->title }}</a>
                                    </h2>
                                    <p class="text-[11px] text-slate-500 truncate">{{ $prop->city }}{{ $prop->state ? ', ' . $prop->state : '' }}</p>
                                </div>
                                <div class="mt-2 pt-2 border-t border-slate-100 flex items-center gap-2 text-[11px] font-semibold text-slate-600">
                                    <span>{{ $prop->bedrooms }} bd</span>
                                    <span>&bull;</span>
                                    <span>{{ $prop->bathrooms }} ba</span>
                                    @if($prop->sqft)
                                        <span>&bull;</span>
                                        <span>{{ number_format($prop->sqft) }} sqft</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="sm:col-span-2 rounded-2xl border border-slate-200 bg-slate-50 p-8 text-center">
                            <p class="text-sm font-bold text-brand-navy">No rentals match these filters</p>
                            <p class="mt-1 text-xs text-slate-500">Reset filters or zoom out the map to explore all cities.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Left Bottom Action Bar -->
            <div class="p-3.5 border-t border-slate-200 bg-white shrink-0">
                <a href="{{ route('properties.index', request()->query()) }}" class="w-full inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white py-2.5 text-xs font-extrabold text-brand-navy hover:border-brand-cyan hover:text-brand-cyan transition">
                    View all listings
                </a>
            </div>
        </div>

        <!-- RIGHT PANE: Full-Bleed Interactive Map -->
        <div id="map-canvas-pane" class="w-full lg:w-[56%] xl:w-[58%] relative h-[520px] lg:h-full bg-slate-100">
            <div id="interactive-rental-map" class="w-full h-full z-10"></div>

            <!-- Top-Left Custom Locate Me Button (below Leaflet +/- zoom) -->
            <button type="button"
                    onclick="locateUserOnMap()"
                    title="Center map near my location"
                    aria-label="Center map near my location"
                    class="absolute left-[12px] top-[86px] z-20 flex size-[30px] items-center justify-center rounded bg-white text-brand-navy border-2 border-black/20 shadow-sm hover:bg-slate-50 transition">
                <i class="fa-solid fa-location-crosshairs text-xs"></i>
            </button>

            <!-- Top-Right Draw Search Area Button -->
            <div class="absolute top-3 right-3 z-20 flex items-center gap-2">
                <button type="button"
                        id="btn-clear-drawn-area"
                        onclick="clearDrawnArea()"
                        class="hidden items-center gap-1.5 rounded-xl border border-rose-200 bg-white px-3.5 py-2 text-xs font-bold text-rose-600 shadow-lg hover:bg-rose-50 transition">
                    <i class="fa-solid fa-xmark"></i>
                    <span>Clear drawn area</span>
                </button>
                <button type="button"
                        id="btn-draw-area"
                        onclick="toggleDrawSearchArea()"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-extrabold text-brand-navy shadow-lg hover:border-brand-cyan transition">
                    <i class="fa-solid fa-pen text-brand-cyan text-[11px]"></i>
                    <span id="draw-area-label">Draw search area</span>
                </button>
            </div>

            <!-- Drawing Helper Banner -->
            <div id="draw-instructions-banner" class="hidden absolute top-16 right-3 z-20 rounded-xl bg-brand-navy/95 px-3.5 py-2 text-[11px] font-semibold text-white shadow-xl backdrop-blur-md">
                Click points on the map to outline your area, then click <strong>Apply area</strong>.
                <button type="button" onclick="finishDrawnPolygon()" class="ml-2 rounded-md bg-brand-cyan px-2.5 py-1 text-[10px] font-extrabold text-white">Apply area</button>
            </div>

            <!-- Bottom-Center Floating "Search this area" Pill -->
            <button type="button"
                    onclick="searchVisibleMapArea()"
                    class="absolute bottom-5 left-1/2 -translate-x-1/2 z-20 inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-xs font-extrabold text-brand-navy shadow-xl hover:border-brand-cyan hover:text-brand-cyan transition">
                <i class="fa-solid fa-location-crosshairs text-brand-cyan"></i>
                <span>Search this area</span>
            </button>

            <!-- Bottom-Right Floating List / Mixed / Map Switcher -->
            <div class="absolute bottom-5 right-3 z-20 inline-flex items-center rounded-xl border border-slate-200 bg-white p-1 shadow-xl text-xs font-bold">
                <button type="button" onclick="setWorkspaceLayout('list')" id="layout-btn-list" class="layout-mode-btn inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-slate-600 hover:text-brand-navy transition">
                    <i class="fa-solid fa-list text-[11px]"></i>
                    <span>List</span>
                </button>
                <button type="button" onclick="setWorkspaceLayout('mixed')" id="layout-btn-mixed" class="layout-mode-btn inline-flex items-center gap-1.5 rounded-lg bg-sky-50 text-brand-cyan px-3 py-1.5 transition">
                    <i class="fa-solid fa-table-columns text-[11px]"></i>
                    <span>Mixed</span>
                </button>
                <button type="button" onclick="setWorkspaceLayout('map')" id="layout-btn-map" class="layout-mode-btn inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-slate-600 hover:text-brand-navy transition">
                    <i class="fa-regular fa-map text-[11px]"></i>
                    <span>Map</span>
                </button>
            </div>
        </div>
    </div>
</section>

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js" crossorigin=""></script>
<script>
const MAP_PROPERTIES = @json($mapProperties ?? []);

const CITY_CENTROIDS = {
    'toronto': [43.6532, -79.3832],
    'mississauga': [43.5890, -79.6441],
    'brampton': [43.7315, -79.7624],
    'oakville': [43.4675, -79.6877],
    'vancouver': [49.2827, -123.1207],
    'montreal': [45.5017, -73.5673],
    'calgary': [51.0447, -114.0719],
    'ottawa': [45.4215, -75.6972],
    'new york': [40.7128, -74.0060],
    'new york city': [40.7128, -74.0060],
    'miami': [25.7617, -80.1918],
    'chicago': [41.8781, -87.6298],
    'austin': [30.2672, -97.7431],
    'los angeles': [34.0522, -118.2437],
    'atlanta': [33.7490, -84.3880],
    'denver': [39.7392, -104.9903],
    'houston': [29.7604, -95.3698],
    'dallas': [32.7767, -96.7970]
};

let rentalMap = null;
let clusterGroup = null;
const markerRegistry = {};
let activeTypeFilter = @json(\App\Core\Support\SqlSafe::stringInput(request('property_type'), 80) ?? '');
let boundsFilterActive = false;
let activeBounds = null;
let drawnPolygonLatLngs = null;
let drawnPolygonLayer = null;
let isDrawingMode = false;
let draftDrawPoints = [];
let draftPolylineLayer = null;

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
    const t = url.trim();
    if (t.startsWith('https://') || t.startsWith('http://') || t.startsWith('/')) {
        return encodeURI(t);
    }
    return fallback;
}

function resolvePropertyCoords(prop, idx) {
    const lat = parseFloat(prop.latitude);
    const lng = parseFloat(prop.longitude);
    if (!isNaN(lat) && !isNaN(lng) && lat >= -90 && lat <= 90 && lng >= -180 && lng <= 180) {
        return { lat, lng, approx: false };
    }
    const cityKey = String(prop.city || '').trim().toLowerCase();
    const base = CITY_CENTROIDS[cityKey];
    if (base) {
        const offset = ((idx % 7) - 3) * 0.004;
        return { lat: base[0] + offset, lng: base[1] - offset, approx: true };
    }
    return null;
}

// Ray-casting algorithm for polygon containment
function isPointInPolygon(lat, lng, polygon) {
    if (!polygon || polygon.length < 3) return true;
    let inside = false;
    for (let i = 0, j = polygon.length - 1; i < polygon.length; j = i++) {
        const xi = polygon[i].lat, yi = polygon[i].lng;
        const xj = polygon[j].lat, yj = polygon[j].lng;
        const intersect = ((yi > lng) !== (yj > lng)) &&
            (lat < (xj - xi) * (lng - yi) / ((yj - yi) || 1e-12) + xi);
        if (intersect) inside = !inside;
    }
    return inside;
}

function createPricePillIcon(label, active) {
    return L.divIcon({
        className: 'h365-pin-wrapper',
        html: `<div class="h365-price-pill ${active ? 'is-active' : ''}">${label}</div>`,
        iconSize: [0, 0],
        iconAnchor: [0, 0]
    });
}

function initInteractiveRentalMap() {
    if (rentalMap) return;

    rentalMap = L.map('interactive-rental-map', { zoomControl: true }).setView([43.6532, -79.3832], 5);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors',
        maxZoom: 19
    }).addTo(rentalMap);

    clusterGroup = L.markerClusterGroup({
        showCoverageOnHover: false,
        maxClusterRadius: 55,
        iconCreateFunction: function(cluster) {
            const count = cluster.getChildCount();
            const label = count >= 1000 ? (count / 1000).toFixed(1) + 'k' : String(count);
            return L.divIcon({
                html: `<div class="h365-cluster-badge">${label}</div>`,
                className: 'h365-cluster-wrapper',
                iconSize: L.point(46, 46)
            });
        }
    });

    rentalMap.addLayer(clusterGroup);

    rentalMap.on('click', function(e) {
        if (!isDrawingMode) return;
        draftDrawPoints.push(e.latlng);
        if (draftPolylineLayer) {
            rentalMap.removeLayer(draftPolylineLayer);
        }
        draftPolylineLayer = L.polygon(draftDrawPoints, {
            color: '#00AEEF',
            weight: 2.5,
            fillColor: '#00AEEF',
            fillOpacity: 0.14
        }).addTo(rentalMap);
    });

    applyClientFilters(true);
}

function getFilteredProperties() {
    const q = (document.getElementById('map-search-input')?.value || '').trim().toLowerCase();
    const maxRent = parseFloat(document.getElementById('map-rent-select')?.value || '');
    const minBeds = parseInt(document.getElementById('map-beds-select')?.value || '', 10);
    const minBaths2 = document.getElementById('filter-min-baths')?.checked || false;
    const parkingOnly = document.getElementById('filter-parking')?.checked || false;
    const utilitiesOnly = document.getElementById('filter-utilities')?.checked || false;
    const furnishedOnly = document.getElementById('filter-furnished')?.checked || false;
    const savedOnly = document.getElementById('filter-saved-only')?.checked || false;
    const savedIds = window.Housing365Favorites ? window.Housing365Favorites.getSaved() : [];
    const sortMode = document.getElementById('map-sort-select')?.value || 'recommended';

    let list = MAP_PROPERTIES.map((p, idx) => ({
        ...p,
        _coords: resolvePropertyCoords(p, idx)
    })).filter(p => {
        if (q) {
            const haystack = [p.title, p.address, p.city, p.state, p.postal_code].join(' ').toLowerCase();
            if (!haystack.includes(q)) return false;
        }
        if (!isNaN(maxRent) && p.price > maxRent) return false;
        if (!isNaN(minBeds) && p.bedrooms < minBeds) return false;
        if (activeTypeFilter && String(p.property_type || '').toLowerCase() !== activeTypeFilter.toLowerCase()) return false;
        if (minBaths2 && p.bathrooms < 2) return false;
        if (parkingOnly && (!p.parking_spaces || p.parking_spaces < 1)) return false;
        if (utilitiesOnly && !p.utilities_included) return false;
        if (furnishedOnly && String(p.furnished || '').toLowerCase() !== 'furnished') return false;
        if (savedOnly && savedIds.indexOf(String(p.id)) === -1) return false;

        if (drawnPolygonLatLngs && drawnPolygonLatLngs.length >= 3) {
            if (!p._coords || !isPointInPolygon(p._coords.lat, p._coords.lng, drawnPolygonLatLngs)) {
                return false;
            }
        } else if (boundsFilterActive && activeBounds) {
            if (p._coords && !activeBounds.contains([p._coords.lat, p._coords.lng])) {
                return false;
            }
        }
        return true;
    });

    if (sortMode === 'price_asc') {
        list.sort((a, b) => a.price - b.price);
    } else if (sortMode === 'price_desc') {
        list.sort((a, b) => b.price - a.price);
    } else if (sortMode === 'newest') {
        list.sort((a, b) => (b.created_ts || 0) - (a.created_ts || 0));
    } else {
        list.sort((a, b) => Number(b.featured) - Number(a.featured));
    }

    return list;
}

function renderFilteredResults(fitBounds) {
    const filtered = getFilteredProperties();
    const countEl = document.getElementById('map-results-count');
    if (countEl) countEl.textContent = filtered.length;

    const grid = document.getElementById('map-cards-grid');
    if (grid) {
        if (filtered.length === 0) {
            grid.innerHTML = `
                <div class="sm:col-span-2 rounded-2xl border border-slate-200 bg-slate-50 p-8 text-center">
                    <p class="text-sm font-extrabold text-brand-navy">No rentals match these filters</p>
                    <p class="mt-1 text-xs text-slate-500">Try clearing filters, zooming out, or resetting the drawn area.</p>
                    <button type="button" onclick="resetAllMapFilters()" class="mt-4 rounded-xl bg-brand-cyan px-4 py-2 text-xs font-bold text-white">View the whole search</button>
                </div>`;
        } else {
            const savedIds = window.Housing365Favorites ? window.Housing365Favorites.getSaved() : [];
            grid.innerHTML = filtered.map(p => {
                const isSaved = savedIds.indexOf(String(p.id)) !== -1;
                const safeImg = sanitizeUrl(p.primary_image_url, '/city-placeholder-c.svg');
                const safeUrl = sanitizeUrl(p.url, '/properties');
                const safeTitle = escapeHtml(p.title);
                const safeLoc = escapeHtml([p.city, p.state].filter(Boolean).join(', '));
                const priceText = '$' + Math.round(p.price).toLocaleString();
                const badge = p.featured ? 'Featured' : escapeHtml(p.property_type);
                const photos = p.photo_count || 1;

                return `
                    <div data-map-card-id="${p.id}"
                         onmouseenter="highlightMapMarker(${p.id}, true)"
                         onmouseleave="highlightMapMarker(${p.id}, false)"
                         class="group rounded-2xl border border-slate-200/90 bg-white overflow-hidden shadow-xs hover:border-brand-cyan/50 hover:shadow-md transition flex flex-col">
                        <div class="relative aspect-[16/11] w-full bg-slate-100 overflow-hidden">
                            <a href="${safeUrl}" class="block w-full h-full">
                                <img src="${safeImg}" alt="${safeTitle}" loading="lazy" decoding="async" onerror="this.onerror=null; this.src='/city-placeholder-c.svg';" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                            </a>
                            <span class="absolute top-2.5 left-2.5 rounded-md bg-brand-navy/90 px-2 py-0.5 text-[10px] font-extrabold text-white backdrop-blur-xs">${badge}</span>
                            <button type="button" onclick="window.Housing365Favorites && window.Housing365Favorites.toggle(${p.id})" data-favorite-id="${p.id}" aria-label="Save ${safeTitle}" aria-pressed="${isSaved ? 'true' : 'false'}" class="absolute top-2.5 right-2.5 flex size-7 items-center justify-center rounded-full ${isSaved ? 'bg-rose-500 text-white' : 'bg-black/45 text-white'} backdrop-blur-xs hover:bg-black/70 transition">
                                <i class="${isSaved ? 'fa-solid' : 'fa-regular'} fa-heart text-[11px]"></i>
                            </button>
                            <span class="absolute bottom-2.5 right-2.5 rounded-md bg-slate-950/75 px-2 py-0.5 text-[10px] font-bold text-white backdrop-blur-xs">${photos} ${photos === 1 ? 'photo' : 'photos'}</span>
                        </div>
                        <div class="p-3 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="flex items-baseline justify-between gap-1">
                                    <span class="font-display text-base font-extrabold text-brand-navy">${priceText}<span class="text-[11px] font-medium text-slate-500">/mo</span></span>
                                    <button type="button" onclick="focusPropertyOnMap(${p.id})" class="text-[10px] font-bold text-brand-cyan hover:underline">Locate pin</button>
                                </div>
                                <h2 class="mt-0.5 text-xs font-extrabold text-brand-navy truncate group-hover:text-brand-cyan">
                                    <a href="${safeUrl}">${safeTitle}</a>
                                </h2>
                                <p class="text-[11px] text-slate-500 truncate">${safeLoc}</p>
                            </div>
                            <div class="mt-2 pt-2 border-t border-slate-100 flex items-center gap-2 text-[11px] font-semibold text-slate-600">
                                <span>${p.bedrooms} bd</span><span>&bull;</span><span>${p.bathrooms} ba</span>${p.sqft ? `<span>&bull;</span><span>${Number(p.sqft).toLocaleString()} sqft</span>` : ''}
                            </div>
                        </div>
                    </div>`;
            }).join('');
        }
    }

    if (clusterGroup && rentalMap) {
        clusterGroup.clearLayers();
        Object.keys(markerRegistry).forEach(k => delete markerRegistry[k]);
        const bounds = [];

        filtered.forEach(p => {
            if (!p._coords) return;
            bounds.push([p._coords.lat, p._coords.lng]);

            const priceLabel = '$' + Math.round(p.price).toLocaleString() + '/mo';
            const safeImg = sanitizeUrl(p.primary_image_url, '/city-placeholder-c.svg');
            const safeUrl = sanitizeUrl(p.url, '/properties');
            const safeTitle = escapeHtml(p.title);
            const safeLoc = escapeHtml([p.city, p.state].filter(Boolean).join(', '));
            const approxBadge = p._coords.approx ? `<div style="font-size:10px;color:#64748B;">Approx. city location</div>` : '';

            const marker = L.marker([p._coords.lat, p._coords.lng], {
                icon: createPricePillIcon(priceLabel, false)
            });

            marker.bindPopup(`
                <div style="width:225px;font-family:'DM Sans',sans-serif;">
                    <a href="${safeUrl}" style="display:block;text-decoration:none;">
                        <img src="${safeImg}" alt="${safeTitle}" style="width:100%;height:112px;object-fit:cover;border-radius:10px;margin-bottom:8px;" onerror="this.onerror=null;this.src='/city-placeholder-c.svg';" />
                    </a>
                    <div style="font-weight:800;font-size:15px;color:#03234B;">${priceLabel}</div>
                    <div style="font-weight:800;font-size:12px;color:#0F172A;margin-top:2px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${safeTitle}</div>
                    <div style="font-size:11px;color:#64748B;">${safeLoc}</div>
                    ${approxBadge}
                    <div style="font-size:11px;color:#03234B;font-weight:700;margin-top:5px;">${p.bedrooms} bd &bull; ${p.bathrooms} ba${p.sqft ? ' &bull; ' + Number(p.sqft).toLocaleString() + ' sqft' : ''}</div>
                    <a href="${safeUrl}" style="display:block;text-align:center;background:#00AEEF;color:#fff;font-size:11px;font-weight:700;padding:6px 10px;border-radius:8px;margin-top:8px;text-decoration:none;">View Suite Details &rarr;</a>
                </div>
            `);

            clusterGroup.addLayer(marker);
            markerRegistry[p.id] = { marker, priceLabel, coords: p._coords };
        });

        if (fitBounds && bounds.length > 0) {
            if (bounds.length === 1) {
                rentalMap.setView(bounds[0], 13);
            } else {
                rentalMap.fitBounds(bounds, { padding: [50, 50], maxZoom: 13 });
            }
        }
    }

    updateMoreFiltersBadge();
}

function applyClientFilters(fitBounds = false) {
    renderFilteredResults(fitBounds);
}

function setQuickTypePill(type, btn) {
    activeTypeFilter = type;
    const typeSelect = document.getElementById('map-type-select');
    if (typeSelect) typeSelect.value = type;

    document.querySelectorAll('.quick-type-pill').forEach(b => {
        b.className = 'quick-type-pill rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:border-brand-cyan transition';
    });
    if (btn) {
        btn.className = 'quick-type-pill rounded-xl bg-brand-cyan px-3 py-1.5 text-xs font-bold text-white shadow-xs transition';
    }
    applyClientFilters(false);
}

function syncTypeFromSelect(val) {
    activeTypeFilter = val;
    document.querySelectorAll('.quick-type-pill').forEach(b => {
        const pillText = b.textContent.trim();
        const matches = (val === '' && pillText === 'All') || (val !== '' && pillText.toLowerCase() === val.toLowerCase());
        b.className = matches
            ? 'quick-type-pill rounded-xl bg-brand-cyan px-3 py-1.5 text-xs font-bold text-white shadow-xs transition'
            : 'quick-type-pill rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:border-brand-cyan transition';
    });
    applyClientFilters(false);
}

function searchVisibleMapArea() {
    if (!rentalMap) return;
    boundsFilterActive = true;
    activeBounds = rentalMap.getBounds();
    document.getElementById('map-area-pill')?.classList.remove('hidden');
    applyClientFilters(false);
}

function resetAllMapFilters() {
    const searchInput = document.getElementById('map-search-input');
    const rentSelect = document.getElementById('map-rent-select');
    const bedsSelect = document.getElementById('map-beds-select');
    const typeSelect = document.getElementById('map-type-select');
    const sortSelect = document.getElementById('map-sort-select');

    if (searchInput) searchInput.value = '';
    if (rentSelect) rentSelect.value = '';
    if (bedsSelect) bedsSelect.value = '';
    if (typeSelect) typeSelect.value = '';
    if (sortSelect) sortSelect.value = 'recommended';

    clearMoreFilters(false);
    clearDrawnArea(false);

    boundsFilterActive = false;
    activeBounds = null;
    document.getElementById('map-area-pill')?.classList.add('hidden');
    setQuickTypePill('', document.querySelector('.quick-type-pill'));
    applyClientFilters(true);
}

function highlightMapMarker(id, active) {
    const entry = markerRegistry[id];
    if (!entry) return;
    entry.marker.setIcon(createPricePillIcon(entry.priceLabel, active));
    entry.marker.setZIndexOffset(active ? 1000 : 0);
}

function focusPropertyOnMap(id) {
    const entry = markerRegistry[id];
    if (!entry || !rentalMap) return;
    if (window.innerWidth < 1024) {
        setWorkspaceLayout('map');
    }
    rentalMap.setView([entry.coords.lat, entry.coords.lng], 14, { animate: true });
    setTimeout(() => {
        entry.marker.openPopup();
        highlightMapMarker(id, true);
    }, 250);
}

function locateUserOnMap() {
    if (!navigator.geolocation || !rentalMap) return;
    navigator.geolocation.getCurrentPosition(pos => {
        rentalMap.setView([pos.coords.latitude, pos.coords.longitude], 12);
    });
}

function toggleMoreFilters() {
    const pop = document.getElementById('more-filters-popover');
    const btn = document.getElementById('more-filters-btn');
    if (!pop || !btn) return;
    const isHidden = pop.classList.toggle('hidden');
    btn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
}

function clearMoreFilters(rerender = true) {
    ['filter-min-baths', 'filter-parking', 'filter-utilities', 'filter-furnished', 'filter-saved-only'].forEach(id => {
        const el = document.getElementById(id);
        if (el) el.checked = false;
    });
    if (rerender) applyClientFilters(false);
}

function updateMoreFiltersBadge() {
    const activeCount = ['filter-min-baths', 'filter-parking', 'filter-utilities', 'filter-furnished', 'filter-saved-only']
        .filter(id => document.getElementById(id)?.checked).length;
    const badge = document.getElementById('more-filters-badge');
    if (!badge) return;
    if (activeCount > 0) {
        badge.textContent = String(activeCount);
        badge.classList.remove('hidden');
        badge.classList.add('inline-flex');
    } else {
        badge.classList.add('hidden');
        badge.classList.remove('inline-flex');
    }
}

function toggleDrawSearchArea() {
    isDrawingMode = !isDrawingMode;
    const banner = document.getElementById('draw-instructions-banner');
    const label = document.getElementById('draw-area-label');
    const mapEl = document.getElementById('interactive-rental-map');

    if (isDrawingMode) {
        draftDrawPoints = [];
        if (draftPolylineLayer && rentalMap) {
            rentalMap.removeLayer(draftPolylineLayer);
            draftPolylineLayer = null;
        }
        banner?.classList.remove('hidden');
        if (label) label.textContent = 'Drawing... (click map)';
        if (mapEl) mapEl.style.cursor = 'crosshair';
    } else {
        banner?.classList.add('hidden');
        if (label) label.textContent = 'Draw search area';
        if (mapEl) mapEl.style.cursor = '';
    }
}

function finishDrawnPolygon() {
    if (draftDrawPoints.length < 3) {
        toggleDrawSearchArea();
        return;
    }
    drawnPolygonLatLngs = [...draftDrawPoints];
    if (drawnPolygonLayer && rentalMap) {
        rentalMap.removeLayer(drawnPolygonLayer);
    }
    drawnPolygonLayer = draftPolylineLayer;
    draftPolylineLayer = null;
    isDrawingMode = false;
    document.getElementById('draw-instructions-banner')?.classList.add('hidden');
    document.getElementById('btn-clear-drawn-area')?.classList.remove('hidden');
    document.getElementById('btn-clear-drawn-area')?.classList.add('inline-flex');
    document.getElementById('map-area-pill')?.classList.remove('hidden');
    const label = document.getElementById('draw-area-label');
    if (label) label.textContent = 'Draw search area';
    const mapEl = document.getElementById('interactive-rental-map');
    if (mapEl) mapEl.style.cursor = '';
    applyClientFilters(false);
}

function clearDrawnArea(rerender = true) {
    drawnPolygonLatLngs = null;
    if (drawnPolygonLayer && rentalMap) {
        rentalMap.removeLayer(drawnPolygonLayer);
        drawnPolygonLayer = null;
    }
    if (draftPolylineLayer && rentalMap) {
        rentalMap.removeLayer(draftPolylineLayer);
        draftPolylineLayer = null;
    }
    document.getElementById('btn-clear-drawn-area')?.classList.add('hidden');
    document.getElementById('btn-clear-drawn-area')?.classList.remove('inline-flex');
    if (!boundsFilterActive) {
        document.getElementById('map-area-pill')?.classList.add('hidden');
    }
    if (rerender) applyClientFilters(false);
}

function setWorkspaceLayout(mode) {
    const listPane = document.getElementById('map-list-pane');
    const mapPane = document.getElementById('map-canvas-pane');
    if (!listPane || !mapPane) return;

    if (mode === 'list') {
        listPane.className = 'w-full flex flex-col bg-white overflow-hidden';
        mapPane.className = 'hidden';
    } else if (mode === 'map') {
        listPane.className = 'hidden';
        mapPane.className = 'w-full relative h-[640px] lg:h-full bg-slate-100';
    } else {
        listPane.className = 'w-full lg:w-[44%] xl:w-[42%] flex flex-col border-r border-slate-200 bg-white overflow-hidden';
        mapPane.className = 'w-full lg:w-[56%] xl:w-[58%] relative h-[520px] lg:h-full bg-slate-100';
    }

    ['list', 'mixed', 'map'].forEach(k => {
        const btn = document.getElementById('layout-btn-' + k);
        if (!btn) return;
        btn.className = k === mode
            ? 'layout-mode-btn inline-flex items-center gap-1.5 rounded-lg bg-sky-50 text-brand-cyan px-3 py-1.5 transition'
            : 'layout-mode-btn inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-slate-600 hover:text-brand-navy transition';
    });

    if (mode !== 'list') {
        setTimeout(() => rentalMap?.invalidateSize(), 150);
    }
}

document.addEventListener('housing365:favorites-updated', function() {
    if (document.getElementById('filter-saved-only')?.checked) {
        applyClientFilters(false);
    }
});

document.addEventListener('DOMContentLoaded', initInteractiveRentalMap);
</script>
@endpush

@endsection
