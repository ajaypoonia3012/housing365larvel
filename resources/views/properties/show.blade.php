@extends('layouts.app')

@section('title', $property->title)
@section('meta_description', Str::limit(strip_tags($property->description), 150))

@section('content')

<!-- Breadcrumb -->
<div class="bg-slate-100 border-b border-slate-200 py-3 text-xs text-slate-500">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center space-x-2">
        <a href="{{ route('home') }}" class="hover:text-cyan">Home</a>
        <span>/</span>
        <a href="{{ route('properties.index') }}" class="hover:text-cyan">Properties</a>
        <span>/</span>
        <span class="text-navy-900 font-bold truncate max-w-xs">{{ $property->title }}</span>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <!-- Top Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <span class="px-2.5 py-0.5 rounded text-xs font-bold bg-navy-800 text-white">{{ $property->property_type }}</span>
                <span class="px-2.5 py-0.5 rounded text-xs font-bold bg-emerald-100 text-emerald-800">{{ $property->status }}</span>
                <span class="text-xs text-slate-400">&bull; Listing ID: MSR-{{ $property->id + 1000 }}</span>
            </div>
            <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-navy-900">{{ $property->title }}</h1>
            <p class="text-slate-500 text-sm mt-1 flex items-center gap-1.5">
                <i class="fa-solid fa-location-dot text-cyan"></i>
                <span>{{ $property->address }}, {{ $property->city }}, {{ $property->state }} {{ $property->postal_code }}</span>
            </p>
        </div>

        <div class="bg-slate-50 p-4 rounded-2xl border border-slate-200/80 text-right md:min-w-[220px]">
            <span class="text-xs text-slate-400 font-bold uppercase tracking-wider block">Monthly Rental</span>
            <div class="flex items-baseline justify-end gap-1">
                <span class="text-3xl font-extrabold text-navy-900">${{ number_format($property->price, 0) }}</span>
                <span class="text-sm font-semibold text-slate-500">/{{ $property->price_frequency }}</span>
            </div>
            <span class="text-[11px] text-emerald-600 font-semibold block mt-0.5"><i class="fa-solid fa-shield-check mr-1"></i> Utilities assistance ready</span>
        </div>
    </div>

    <!-- Main Image -->
    <div class="rounded-3xl overflow-hidden shadow-lg h-[380px] sm:h-[480px] bg-slate-900 relative mb-12">
        <img src="{{ $property->image ?? '/city-placeholder-c.svg' }}" 
             alt="{{ $property->title }}" 
             onerror="this.src='/city-placeholder-c.svg'"
             class="w-full h-full object-cover">
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-12">
        <!-- Left 2 Cols: Details -->
        <div class="lg:col-span-2 space-y-10">
            <!-- Key Specs Bar -->
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 bg-white p-6 rounded-2xl border border-slate-200/80 shadow-sm text-center">
                <div class="p-3 bg-slate-50 rounded-xl">
                    <span class="block text-slate-400 text-xs font-semibold mb-1"><i class="fa-solid fa-bed text-cyan mr-1"></i> Bedrooms</span>
                    <span class="text-lg font-bold text-navy-900">{{ $property->bedrooms }} Bed{{ $property->bedrooms > 1 ? 's' : '' }}</span>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl">
                    <span class="block text-slate-400 text-xs font-semibold mb-1"><i class="fa-solid fa-bath text-cyan mr-1"></i> Bathrooms</span>
                    <span class="text-lg font-bold text-navy-900">{{ $property->bathrooms }} Bath{{ $property->bathrooms > 1 ? 's' : '' }}</span>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl">
                    <span class="block text-slate-400 text-xs font-semibold mb-1"><i class="fa-solid fa-ruler-combined text-cyan mr-1"></i> Floor Area</span>
                    <span class="text-lg font-bold text-navy-900">{{ $property->sqft ? $property->sqft . ' Sq Ft' : 'Spacious' }}</span>
                </div>
                <div class="p-3 bg-slate-50 rounded-xl">
                    <span class="block text-slate-400 text-xs font-semibold mb-1"><i class="fa-solid fa-key text-cyan mr-1"></i> Occupancy</span>
                    <span class="text-lg font-bold text-navy-900">Immediate</span>
                </div>
            </div>

            <!-- Description -->
            <div class="bg-white p-8 rounded-2xl border border-slate-200/80 shadow-sm">
                <h3 class="text-xl font-bold text-navy-900 mb-4 pb-3 border-b border-slate-100">About This Residence</h3>
                <div class="text-slate-600 text-sm leading-relaxed space-y-4">
                    <p>{{ $property->description }}</p>
                </div>
            </div>

            <!-- Amenities -->
            @if($property->amenities && is_array($property->amenities))
            <div class="bg-white p-8 rounded-2xl border border-slate-200/80 shadow-sm">
                <h3 class="text-xl font-bold text-navy-900 mb-6 pb-3 border-b border-slate-100">Features & Building Amenities</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach($property->amenities as $amenity)
                        <div class="flex items-center text-sm text-slate-700 gap-3">
                            <div class="w-6 h-6 rounded-full bg-cyan-muted text-cyan flex items-center justify-center text-xs">
                                <i class="fa-solid fa-check"></i>
                            </div>
                            <span class="font-medium">{{ $amenity }}</span>
                        </div>
                    @endforeach
                </div>
            </div>
            @endif

            <!-- Lease Terms & Policy -->
            <div class="bg-white p-8 rounded-2xl border border-slate-200/80 shadow-sm">
                <h3 class="text-xl font-bold text-navy-900 mb-4 pb-3 border-b border-slate-100">Housing 365 Guarantee</h3>
                <ul class="space-y-3 text-xs sm:text-sm text-slate-600">
                    <li class="flex items-start gap-2.5">
                        <i class="fa-solid fa-circle-check text-cyan mt-1"></i>
                        <span><strong>Standard Legal Lease:</strong> Fully compliant with provincial / state residential tenancy boards.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <i class="fa-solid fa-circle-check text-cyan mt-1"></i>
                        <span><strong>Rapid Online Screening:</strong> Approvals within 24-48 business hours with verified credit checks.</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <i class="fa-solid fa-circle-check text-cyan mt-1"></i>
                        <span><strong>24/7 Concierge Support:</strong> Direct access to localized emergency maintenance portal.</span>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Right Col: Booking & Inquiry Form -->
        <div class="lg:col-span-1">
            <div class="sticky top-28 bg-white p-6 sm:p-8 rounded-3xl border border-slate-200/80 shadow-xl">
                <h3 class="text-xl font-extrabold text-navy-900 mb-1">Book a Tour / Apply</h3>
                <p class="text-xs text-slate-500 mb-6">Schedule an in-person or live virtual showing with our property specialist.</p>

                <form action="{{ route('inquiry.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <input type="hidden" name="service_type" value="Property Tour / Application">
                    <input type="hidden" name="subject" value="Inquiry for {{ $property->title }} (ID: {{ $property->id }})">

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Your Full Name</label>
                        <input type="text" name="name" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs focus:outline-none focus:ring-2 focus:ring-cyan" placeholder="Jane Doe">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Email Address</label>
                        <input type="email" name="email" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs focus:outline-none focus:ring-2 focus:ring-cyan" placeholder="jane@example.com">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Phone Number</label>
                        <input type="tel" name="phone" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2.5 text-xs focus:outline-none focus:ring-2 focus:ring-cyan" placeholder="+1 (555) 000-0000">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Message or Preferred Tour Date</label>
                        <textarea name="message" rows="3" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-3.5 py-2 text-xs focus:outline-none focus:ring-2 focus:ring-cyan" placeholder="I would like to schedule a tour this Saturday..."></textarea>
                    </div>

                    <button type="submit" class="w-full py-3.5 px-4 rounded-xl bg-cyan hover:bg-cyan-hover text-white font-bold text-xs uppercase tracking-wider shadow-md hover:shadow-cyan/30 transition">
                        Submit Inquiry & Book Tour
                    </button>

                    <p class="text-[10px] text-center text-slate-400 mt-3">
                        <i class="fa-solid fa-lock text-[9px] mr-1"></i> Your details are encrypted and will never be shared.
                    </p>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection
