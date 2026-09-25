@extends('layouts.app')

@section('title', 'Available Rental Properties & Suites')
@section('meta_description', 'Search and filter verified rental apartments, condos, townhouses, and lofts across major cities.')

@section('content')

<!-- Header Banner -->
<div class="bg-navy-950 text-white py-12 px-4 sm:px-6 lg:px-8 border-b border-navy-900">
    <div class="max-w-7xl mx-auto">
        <span class="text-xs font-extrabold uppercase tracking-widest text-cyan block mb-2">Verified Rentals</span>
        <h1 class="text-3xl sm:text-4xl font-extrabold text-white tracking-tight">Search Available Properties</h1>
        <p class="text-slate-400 text-sm sm:text-base mt-2 max-w-2xl">Browse our curated selection of high-standard apartments, lofts, and suites. Zero duplicate listings, real-time availability.</p>
    </div>
</div>

<!-- Search & Listings Section -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
    <!-- Filter Bar -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm mb-10">
        <form action="{{ route('properties.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
            <!-- City -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">City</label>
                <select name="city" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-cyan focus:border-cyan">
                    <option value="">All Cities</option>
                    @foreach($cities as $c)
                        <option value="{{ $c }}" {{ request('city') == $c ? 'selected' : '' }}>{{ $c }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Property Type -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Type</label>
                <select name="property_type" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-cyan focus:border-cyan">
                    <option value="">All Types</option>
                    @foreach($types as $t)
                        <option value="{{ $t }}" {{ request('property_type') == $t ? 'selected' : '' }}>{{ $t }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Bedrooms -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Min Bedrooms</label>
                <select name="bedrooms" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-cyan focus:border-cyan">
                    <option value="">Any Beds</option>
                    <option value="1" {{ request('bedrooms') == '1' ? 'selected' : '' }}>1+ Bed</option>
                    <option value="2" {{ request('bedrooms') == '2' ? 'selected' : '' }}>2+ Beds</option>
                    <option value="3" {{ request('bedrooms') == '3' ? 'selected' : '' }}>3+ Beds</option>
                </select>
            </div>

            <!-- Max Price -->
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1.5">Max Price</label>
                <input type="number" name="max_price" value="{{ request('max_price') }}" placeholder="Max Rent" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-cyan focus:border-cyan">
            </div>

            <!-- Submit & Reset -->
            <div class="flex gap-2">
                <button type="submit" class="w-full bg-navy-800 hover:bg-navy-900 text-white font-bold py-2.5 px-4 rounded-xl text-xs transition shadow-sm">
                    Filter
                </button>
                <a href="{{ route('properties.index') }}" class="py-2.5 px-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold text-xs transition flex items-center justify-center">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Listings Count -->
    <div class="mb-6 flex justify-between items-center text-xs font-semibold text-slate-500">
        <span>Showing {{ $properties->total() }} available listings</span>
    </div>

    <!-- Properties Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        @forelse($properties as $prop)
            <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col group">
                <!-- Image Header -->
                <div class="relative h-60 bg-slate-100 overflow-hidden">
                    <img src="{{ $prop->image ?? '/city-placeholder-b.svg' }}" 
                         alt="{{ $prop->title }}" 
                         onerror="this.src='/city-placeholder-b.svg'"
                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                    <div class="absolute top-4 left-4 flex gap-2">
                        <span class="px-2.5 py-1 rounded-md text-xs font-extrabold bg-navy-900/90 text-white backdrop-blur-sm">
                            {{ $prop->property_type }}
                        </span>
                        @if($prop->featured)
                            <span class="px-2.5 py-1 rounded-md text-xs font-extrabold bg-cyan text-white shadow-sm">
                                Featured
                            </span>
                        @endif
                    </div>
                    <div class="absolute bottom-4 right-4 bg-white/95 backdrop-blur-md px-3 py-1.5 rounded-lg shadow-md">
                        <span class="text-lg font-extrabold text-navy-900">${{ number_format($prop->price, 0) }}</span>
                        <span class="text-xs text-slate-500 font-semibold">/{{ $prop->price_frequency }}</span>
                    </div>
                </div>

                <!-- Body -->
                <div class="p-6 flex-grow flex flex-col justify-between">
                    <div>
                        <div class="text-xs font-bold text-cyan mb-1 flex items-center gap-1.5">
                            <i class="fa-solid fa-location-dot"></i>
                            <span>{{ $prop->city }}, {{ $prop->state }}</span>
                        </div>
                        <h3 class="text-lg font-bold text-navy-900 line-clamp-1 group-hover:text-cyan transition-colors mb-2">
                            <a href="{{ route('properties.show', $prop->slug) }}">{{ $prop->title }}</a>
                        </h3>
                        <p class="text-slate-500 text-xs line-clamp-2 mb-4 leading-relaxed">{{ $prop->description }}</p>
                    </div>

                    <!-- Amenities Bar -->
                    <div class="pt-4 border-t border-slate-100">
                        <div class="flex items-center justify-between text-xs text-slate-600 font-medium mb-4">
                            <span class="flex items-center gap-1.5"><i class="fa-solid fa-bed text-slate-400"></i> {{ $prop->bedrooms }} Beds</span>
                            <span class="flex items-center gap-1.5"><i class="fa-solid fa-bath text-slate-400"></i> {{ $prop->bathrooms }} Baths</span>
                            <span class="flex items-center gap-1.5"><i class="fa-solid fa-ruler-combined text-slate-400"></i> {{ $prop->sqft ? $prop->sqft . ' sqft' : 'Spacious' }}</span>
                        </div>
                        <a href="{{ route('properties.show', $prop->slug) }}" class="w-full block text-center py-2.5 rounded-xl bg-slate-50 hover:bg-navy-900 hover:text-white text-navy-900 font-bold text-xs transition duration-200">
                            View Details & Apply
                        </a>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-3 text-center py-16 bg-white rounded-2xl border border-slate-200">
                <div class="w-16 h-16 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-4 text-2xl">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </div>
                <h3 class="text-lg font-bold text-navy-900 mb-1">No matching properties found</h3>
                <p class="text-slate-500 text-sm mb-6">Try clearing some of your search filters or check nearby locations.</p>
                <a href="{{ route('properties.index') }}" class="px-5 py-2.5 rounded-xl bg-cyan text-white text-xs font-bold">Clear All Filters</a>
            </div>
        @endforelse
    </div>

    <!-- Pagination -->
    <div class="mt-12">
        {{ $properties->links() }}
    </div>
</div>

@endsection
