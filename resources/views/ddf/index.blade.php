@extends('layouts.app')

@section('title', 'MLS® Property Discovery | Housing 365')
@section('meta_description', 'Discover authorized MLS® real estate listings across Canada powered by CREA Data Distribution Facility (DDF®).')

@section('content')
<!-- Hero Showcase -->
<section class="relative overflow-hidden bg-gradient-to-b from-[#F7FAFD] via-white to-white pt-10 pb-12 sm:pt-16 sm:pb-16">
    <div class="pointer-events-none absolute -left-40 top-0 h-[450px] w-[450px] rounded-full opacity-30 blur-3xl" style="background: radial-gradient(circle, rgba(0,174,239,0.18) 0%, transparent 70%)" aria-hidden="true"></div>

    <div class="relative mx-auto w-full max-w-[1600px] px-4 sm:px-8 lg:px-12">
        <div class="max-w-3xl mx-auto text-center">
            <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-brand-cyan/20 bg-brand-cyan/5 px-3.5 py-1 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                <i class="fa-solid fa-map-location-dot"></i>
                AUTHORIZED CREA DDF® FEED
            </div>

            <h1 class="font-display text-4xl font-normal leading-[1.12] tracking-tight text-brand-navy sm:text-5xl">
                Explore MLS® 
                <span class="font-display font-medium text-brand-cyan">Property Discovery.</span>
            </h1>

            <p class="mt-4 text-base leading-relaxed text-slate-600 sm:text-lg">
                Browse verified real estate listings across Canada provided through the Canadian Real Estate Association (CREA) Data Distribution Facility (DDF®).
            </p>

            <!-- Mandatory Powered by REALTOR.ca Branding -->
            <div class="mt-6 inline-flex items-center gap-3 rounded-full border border-slate-200 bg-white px-4 py-2 shadow-sm">
                <span class="text-xs font-semibold text-slate-500">{{ $attribution['powered_by_text'] ?? 'Powered by REALTOR.ca' }}</span>
                <span class="text-slate-300">|</span>
                <a href="{{ $attribution['powered_by_url'] ?? 'https://www.realtor.ca' }}" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-brand-cyan hover:underline flex items-center gap-1">
                    Visit REALTOR.ca <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Search Filters & Listing Grid -->
<section class="py-10 bg-[#F8FAFD]">
    <div class="mx-auto w-full max-w-[1600px] px-4 sm:px-8 lg:px-12">
        
        <!-- Filter Bar -->
        <div class="bg-white p-6 sm:p-8 rounded-3xl border border-slate-200/80 shadow-sm mb-10">
            <form action="{{ route('ddf.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4 items-end">
                <!-- City -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">City</label>
                    @php
                        $ddfCity = \App\Core\Support\SqlSafe::stringInput(request('city'), 100);
                        $ddfType = \App\Core\Support\SqlSafe::stringInput(request('property_type'), 80);
                        $ddfBedrooms = \App\Core\Support\SqlSafe::stringInput(request('bedrooms'), 10);
                        $ddfMaxPrice = \App\Core\Support\SqlSafe::stringInput(request('max_price'), 20);
                        $ddfSort = \App\Core\Support\SqlSafe::stringInput(request('sort'), 30);
                    @endphp
                    <select name="city" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 focus:border-brand-cyan focus:ring-1 focus:ring-brand-cyan">
                        <option value="">All Cities</option>
                        @foreach($cities as $c)
                            <option value="{{ $c }}" {{ $ddfCity === $c ? 'selected' : '' }}>{{ $c }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Property Type -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Property Type</label>
                    <select name="property_type" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 focus:border-brand-cyan focus:ring-1 focus:ring-brand-cyan">
                        <option value="">All Types</option>
                        @foreach($types as $t)
                            <option value="{{ $t }}" {{ $ddfType === $t ? 'selected' : '' }}>{{ $t }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Bedrooms -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Bedrooms</label>
                    <select name="bedrooms" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 focus:border-brand-cyan focus:ring-1 focus:ring-brand-cyan">
                        <option value="">Any</option>
                        <option value="1" {{ $ddfBedrooms === '1' ? 'selected' : '' }}>1+ Bed</option>
                        <option value="2" {{ $ddfBedrooms === '2' ? 'selected' : '' }}>2+ Beds</option>
                        <option value="3" {{ $ddfBedrooms === '3' ? 'selected' : '' }}>3+ Beds</option>
                        <option value="4" {{ $ddfBedrooms === '4' ? 'selected' : '' }}>4+ Beds</option>
                    </select>
                </div>

                <!-- Max Price -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Max Price</label>
                    <input type="number" name="max_price" value="{{ $ddfMaxPrice }}" placeholder="e.g. 1500000" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 focus:border-brand-cyan focus:ring-1 focus:ring-brand-cyan">
                </div>

                <!-- Sort -->
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">Sort By</label>
                    <select name="sort" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-800 focus:border-brand-cyan focus:ring-1 focus:ring-brand-cyan">
                        <option value="newest" {{ $ddfSort === 'newest' ? 'selected' : '' }}>Newest Updates</option>
                        <option value="price_asc" {{ $ddfSort === 'price_asc' ? 'selected' : '' }}>Price: Low to High</option>
                        <option value="price_desc" {{ $ddfSort === 'price_desc' ? 'selected' : '' }}>Price: High to Low</option>
                    </select>
                </div>

                <!-- Submit Button -->
                <div>
                    <button type="submit" class="w-full rounded-xl bg-brand-cyan py-2.5 text-sm font-bold text-white hover:bg-brand-cyan/90 transition shadow-sm flex items-center justify-center gap-2">
                        <i class="fa-solid fa-magnifying-glass"></i>
                        Filter Listings
                    </button>
                </div>
            </form>
        </div>

        <!-- Listing Grid -->
        @if($properties->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                @foreach($properties as $property)
                    <div class="rounded-3xl border border-slate-200/90 bg-white overflow-hidden shadow-sm hover:shadow-md transition flex flex-col">
                        <!-- Photo -->
                        <div class="relative h-64 bg-slate-100 overflow-hidden">
                            @if($property->primary_photo_url)
                                <img src="{{ $property->primary_photo_url }}" alt="{{ $property->formatted_address }}" class="h-full w-full object-cover">
                            @else
                                <div class="flex h-full w-full items-center justify-center text-slate-400">
                                    <i class="fa-solid fa-image text-4xl"></i>
                                </div>
                            @endif

                            <div class="absolute top-4 left-4 rounded-full bg-brand-navy/90 backdrop-blur-sm px-3 py-1 text-xs font-bold text-white">
                                {{ $property->property_type ?? 'Residential' }}
                            </div>

                            @if($property->listing_id)
                                <div class="absolute top-4 right-4 rounded-full bg-white/95 backdrop-blur-sm px-2.5 py-1 text-[11px] font-bold text-slate-700 shadow-sm">
                                    MLS® #{{ $property->listing_id }}
                                </div>
                            @endif
                        </div>

                        <!-- Content -->
                        <div class="p-6 flex-1 flex flex-col justify-between">
                            <div>
                                <div class="text-2xl font-bold text-brand-navy">
                                    @if($property->price)
                                        ${{ number_format($property->price) }}
                                    @else
                                        Price on Request
                                    @endif
                                </div>

                                <h3 class="mt-2 text-base font-semibold text-slate-900 line-clamp-1">
                                    {{ $property->formatted_address }}
                                </h3>

                                <div class="mt-4 flex items-center gap-4 text-xs font-medium text-slate-600 border-y border-slate-100 py-3">
                                    @if($property->bedrooms_total)
                                        <span class="flex items-center gap-1.5"><i class="fa-solid fa-bed text-brand-cyan"></i> {{ $property->bedrooms_total }} Beds</span>
                                    @endif
                                    @if($property->bathrooms_total_integer)
                                        <span class="flex items-center gap-1.5"><i class="fa-solid fa-bath text-brand-cyan"></i> {{ $property->bathrooms_total_integer }} Baths</span>
                                    @endif
                                    @if($property->living_area)
                                        <span class="flex items-center gap-1.5"><i class="fa-solid fa-ruler-combined text-brand-cyan"></i> {{ number_format($property->living_area) }} sqft</span>
                                    @endif
                                </div>
                            </div>

                            <!-- Attribution Line (Mandatory CREA Rule) -->
                            <div class="mt-5 pt-3 border-t border-slate-100">
                                <p class="text-[11px] text-slate-500 leading-tight">
                                    Listing courtesy of: <strong class="text-slate-700">{{ $property->list_office_name ?? 'Authorized Listing Brokerage' }}</strong>
                                </p>
                                <div class="mt-3 flex items-center justify-between">
                                    <a href="{{ route('ddf.show', $property->listing_key) }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-cyan hover:underline">
                                        View Listing Details <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <!-- Pagination -->
            <div class="mt-10">
                {{ $properties->links() }}
            </div>
        @else
            <div class="rounded-3xl border border-slate-200 bg-white p-12 text-center">
                <i class="fa-solid fa-magnifying-glass text-4xl text-slate-300 mb-4"></i>
                <h3 class="text-lg font-bold text-slate-800">No matching MLS® listings found</h3>
                <p class="text-sm text-slate-600 mt-1 max-w-md mx-auto">
                    Try adjusting your search criteria, or browse our Housing365 verified rental suites.
                </p>
                <div class="mt-6">
                    <a href="{{ route('properties.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-brand-cyan px-5 py-2.5 text-sm font-bold text-white shadow-sm hover:bg-brand-cyan/90 transition">
                        View Housing365 Rentals
                    </a>
                </div>
            </div>
        @endif

        <!-- Mandatory CREA DDF Attribution & Trademark Disclaimer Section -->
        <div class="mt-16 rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 text-xs text-slate-500 leading-relaxed space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-4 pb-4 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <span class="inline-block rounded-md bg-brand-navy px-2.5 py-1 font-bold text-white text-[11px]">
                        {{ $attribution['powered_by_text'] ?? 'Powered by REALTOR.ca' }}
                    </span>
                    <span class="font-semibold text-slate-700">{{ $attribution['data_source_text'] ?? 'Data provided by CREA DDF®' }}</span>
                </div>
                <a href="{{ $attribution['powered_by_url'] ?? 'https://www.realtor.ca' }}" target="_blank" rel="noopener noreferrer" class="font-bold text-brand-cyan hover:underline">
                    www.realtor.ca
                </a>
            </div>
            <p>{{ $attribution['trademark_disclaimer'] ?? '' }}</p>
        </div>
    </div>
</section>
@endsection
