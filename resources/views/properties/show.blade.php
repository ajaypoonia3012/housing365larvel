@extends('layouts.app')

@section('title', $property->title . ' | Housing 365')
@section('meta_description', Str::limit(strip_tags($property->description), 150))

@section('content')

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
                    <span class="px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider bg-emerald-100 text-emerald-800">
                        {{ $property->status }}
                    </span>
                    <span class="text-xs text-slate-400 font-semibold">&bull; Suite ID: H365-{{ $property->id + 1000 }}</span>
                </div>
                <h1 class="font-display text-2xl sm:text-3xl lg:text-4xl font-normal text-brand-navy tracking-tight">{{ $property->title }}</h1>
                <p class="text-slate-500 text-xs sm:text-sm mt-2 flex items-center gap-1.5">
                    <i class="fa-solid fa-location-dot text-brand-cyan"></i>
                    <span>{{ $property->address }}, {{ $property->city }}, {{ $property->state }} {{ $property->postal_code }}</span>
                </p>
            </div>

            <div class="bg-[#F8FAFD] p-5 rounded-2xl border border-slate-200/80 text-left md:text-right md:min-w-[240px]">
                <span class="text-xs text-slate-400 font-bold uppercase tracking-wider block">Monthly Rental</span>
                <div class="flex items-baseline md:justify-end gap-1 my-1">
                    <span class="font-display text-3xl sm:text-4xl font-normal text-brand-navy">${{ number_format($property->price, 0) }}</span>
                    <span class="text-xs font-semibold text-slate-500">/{{ $property->price_frequency }}</span>
                </div>
                <span class="text-[11px] text-emerald-600 font-bold flex items-center md:justify-end gap-1.5">
                    <i class="fa-solid fa-circle-check text-xs"></i> 75-Point Inspection Passed
                </span>
            </div>
        </div>

        <!-- Main Property Hero Showcase -->
        <div class="rounded-3xl overflow-hidden shadow-2xl h-[400px] sm:h-[500px] lg:h-[560px] bg-slate-900 relative mb-12 border border-slate-200/80">
            <img src="{{ $property->image ?? '/city-placeholder-c.svg' }}" 
                 alt="{{ $property->title }}" 
                 onerror="this.src='/city-placeholder-c.svg'"
                 class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950/60 via-transparent to-transparent"></div>
            
            <div class="absolute bottom-6 left-6 right-6 flex justify-between items-end">
                <span class="px-4 py-2 rounded-xl bg-slate-950/70 backdrop-blur-md text-white text-xs font-bold border border-white/10 flex items-center gap-2">
                    <i class="fa-solid fa-camera text-brand-cyan"></i>
                    High-Definition Architectural Tour
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12">
            <!-- Left 8 Cols: Specs, Story & Amenities -->
            <div class="lg:col-span-8 space-y-10">
                <!-- Key Specs Grid -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 bg-white p-6 sm:p-7 rounded-3xl border border-slate-200/80 shadow-sm text-center">
                    <div class="p-4 bg-[#F8FAFD] rounded-2xl border border-slate-100">
                        <span class="block text-slate-400 text-xs font-bold uppercase tracking-wider mb-1"><i class="fa-solid fa-bed text-brand-cyan mr-1"></i> Bedrooms</span>
                        <span class="font-display text-xl sm:text-2xl font-normal text-brand-navy">{{ $property->bedrooms }} Bed{{ $property->bedrooms > 1 ? 's' : '' }}</span>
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
                        <span class="block text-slate-400 text-xs font-bold uppercase tracking-wider mb-1"><i class="fa-solid fa-key text-brand-cyan mr-1"></i> Move-In</span>
                        <span class="font-display text-xl sm:text-2xl font-normal text-brand-navy">Immediate</span>
                    </div>
                </div>

                <!-- Description Card -->
                <div class="bg-white p-8 sm:p-10 rounded-3xl border border-slate-200/80 shadow-sm">
                    <h3 class="font-display text-2xl font-normal text-brand-navy mb-4 pb-4 border-b border-slate-100">About This Residence</h3>
                    <div class="text-slate-600 text-sm sm:text-base leading-relaxed space-y-4">
                        <p>{{ $property->description }}</p>
                    </div>
                </div>

                <!-- Amenities -->
                @if($property->amenities && is_array($property->amenities))
                <div class="bg-white p-8 sm:p-10 rounded-3xl border border-slate-200/80 shadow-sm">
                    <h3 class="font-display text-2xl font-normal text-brand-navy mb-6 pb-4 border-b border-slate-100">Features & Building Amenities</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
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
                        <input type="hidden" name="service_type" value="Property Tour / Application">
                        <input type="hidden" name="subject" value="Inquiry for {{ $property->title }} (ID: {{ $property->id }})">

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Your Full Name *</label>
                            <input type="text" name="name" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-brand-cyan focus:border-brand-cyan transition" placeholder="Jane Doe">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Email Address *</label>
                            <input type="email" name="email" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-brand-cyan focus:border-brand-cyan transition" placeholder="jane@example.com">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Phone Number</label>
                            <input type="tel" name="phone" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-brand-cyan focus:border-brand-cyan transition" placeholder="+1 (555) 000-0000">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Preferred Date / Message</label>
                            <textarea name="message" rows="3" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-2.5 text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-brand-cyan focus:border-brand-cyan transition" placeholder="I would like to schedule a tour this weekend..."></textarea>
                        </div>

                        <button type="submit" class="w-full py-3.5 px-4 rounded-xl bg-brand-cyan hover:bg-brand-cyan-hover text-white font-bold text-xs uppercase tracking-wider shadow-lg shadow-brand-cyan/25 transition-all duration-200 hover:-translate-y-0.5">
                            Submit Inquiry & Book Tour
                        </button>

                        <p class="text-[11px] text-center text-slate-400 mt-3 flex items-center justify-center gap-1">
                            <i class="fa-solid fa-lock text-[10px]"></i> Your information is private & encrypted.
                        </p>
                    </form>
                </div>
            </div>
        </div>

    </div>
</section>

@endsection
