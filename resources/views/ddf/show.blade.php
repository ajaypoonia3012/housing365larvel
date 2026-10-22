@extends('layouts.app')

@section('title', ($property->formatted_address ?? 'MLS® Listing') . ' | Housing 365')
@section('meta_description', 'View full MLS® listing details, photos, and brokerage attribution for ' . ($property->formatted_address ?? 'this property') . ' on Housing365.')

@section('content')
<section class="py-10 sm:py-14 bg-[#F8FAFD]">
    <div class="mx-auto w-full max-w-[1440px] px-4 sm:px-6 lg:px-8">
        
        <!-- Breadcrumbs -->
        <div class="mb-6 flex items-center gap-2 text-xs font-semibold text-slate-500">
            <a href="{{ route('home') }}" class="hover:text-brand-cyan">Home</a>
            <i class="fa-solid fa-chevron-right text-[10px] text-slate-300"></i>
            <a href="{{ route('ddf.index') }}" class="hover:text-brand-cyan">Property Discovery (MLS®)</a>
            <i class="fa-solid fa-chevron-right text-[10px] text-slate-300"></i>
            <span class="text-slate-800 truncate max-w-xs">{{ $property->formatted_address }}</span>
        </div>

        @if(session('success'))
            <div class="mb-6 rounded-2xl bg-emerald-50 border border-emerald-200 p-4 text-sm font-semibold text-emerald-800 flex items-center gap-3">
                <i class="fa-solid fa-circle-check text-emerald-600 text-lg"></i>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="mb-6 rounded-2xl bg-rose-50 border border-rose-200 p-4 text-sm font-semibold text-rose-800 flex items-center gap-3">
                <i class="fa-solid fa-circle-exclamation text-rose-600 text-lg"></i>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-10">
            
            <!-- Main Content (2 Cols) -->
            <div class="lg:col-span-2 space-y-8">
                
                <!-- Photos Section -->
                <div class="rounded-3xl overflow-hidden border border-slate-200/90 bg-white shadow-sm">
                    @php
                        $media = $property->media;
                        $primary = $property->primary_photo_url;
                    @endphp

                    <div class="relative h-[400px] sm:h-[480px] bg-slate-900">
                        @if($primary)
                            <img src="{{ $primary }}" alt="{{ $property->formatted_address }}" class="h-full w-full object-cover">
                        @else
                            <div class="flex h-full w-full items-center justify-center text-slate-500">
                                <i class="fa-solid fa-image text-5xl"></i>
                            </div>
                        @endif

                        <div class="absolute top-4 left-4 rounded-full bg-brand-navy/90 backdrop-blur-sm px-3.5 py-1 text-xs font-bold text-white">
                            {{ $property->property_type ?? 'Residential' }}
                        </div>

                        @if($property->listing_id)
                            <div class="absolute top-4 right-4 rounded-full bg-white/95 backdrop-blur-sm px-3 py-1 text-xs font-bold text-slate-800 shadow-sm">
                                MLS® #{{ $property->listing_id }}
                            </div>
                        @endif
                    </div>

                    @if($media->count() > 1)
                        <div class="p-4 grid grid-cols-4 sm:grid-cols-6 gap-3 bg-slate-50 border-t border-slate-100">
                            @foreach($media->take(6) as $m)
                                <div class="h-16 rounded-xl overflow-hidden border border-slate-200 bg-white">
                                    <img src="{{ $m->media_url }}" alt="Thumbnail" class="h-full w-full object-cover">
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Headline & Key Details -->
                <div class="rounded-3xl border border-slate-200/90 bg-white p-6 sm:p-8 shadow-sm">
                    <div class="flex flex-wrap items-baseline justify-between gap-4">
                        <div class="text-3xl sm:text-4xl font-extrabold text-brand-navy">
                            @if($property->price)
                                ${{ number_format($property->price) }}
                            @else
                                Price on Request
                            @endif
                        </div>
                        <div class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 border border-emerald-200 px-3 py-1 text-xs font-bold text-emerald-700">
                            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                            {{ $property->standard_status ?? 'Active' }}
                        </div>
                    </div>

                    <h1 class="mt-3 text-xl sm:text-2xl font-bold text-slate-900">
                        {{ $property->formatted_address }}
                    </h1>

                    <!-- Key Spec Strip -->
                    <div class="mt-6 grid grid-cols-2 sm:grid-cols-4 gap-4 border-y border-slate-100 py-4 text-center">
                        <div>
                            <div class="text-xs uppercase font-bold text-slate-400">Bedrooms</div>
                            <div class="text-lg font-bold text-slate-800 mt-1">{{ $property->bedrooms_total ?? '—' }}</div>
                        </div>
                        <div>
                            <div class="text-xs uppercase font-bold text-slate-400">Bathrooms</div>
                            <div class="text-lg font-bold text-slate-800 mt-1">{{ $property->bathrooms_total_integer ?? '—' }}</div>
                        </div>
                        <div>
                            <div class="text-xs uppercase font-bold text-slate-400">Living Area</div>
                            <div class="text-lg font-bold text-slate-800 mt-1">{{ $property->living_area ? number_format($property->living_area) . ' sqft' : '—' }}</div>
                        </div>
                        <div>
                            <div class="text-xs uppercase font-bold text-slate-400">Property Sub-Type</div>
                            <div class="text-lg font-bold text-slate-800 mt-1">{{ $property->property_sub_type ?? ($property->property_type ?? 'Single Family') }}</div>
                        </div>
                    </div>

                    <!-- Description / Remarks -->
                    <div class="mt-8">
                        <h2 class="text-base font-bold text-slate-900 mb-3">Property Overview</h2>
                        <div class="text-sm leading-relaxed text-slate-600 whitespace-pre-line">
                            {{ $property->public_remarks ?? 'No additional public remarks provided for this listing.' }}
                        </div>
                    </div>
                </div>

                <!-- Attribution Card (Mandatory CREA Rule) -->
                <div class="rounded-3xl border border-slate-200/90 bg-white p-6 sm:p-8 shadow-sm">
                    <h3 class="text-sm font-bold uppercase tracking-wider text-slate-500 mb-4 flex items-center gap-2">
                        <i class="fa-solid fa-certificate text-brand-cyan"></i>
                        Listing Attribution & Representation
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm text-slate-700">
                        <div class="rounded-2xl bg-slate-50 p-4 border border-slate-100">
                            <span class="text-xs font-semibold text-slate-400 block mb-1">Listing Brokerage</span>
                            <span class="font-bold text-brand-navy">{{ $property->list_office_name ?? 'Authorized Listing Brokerage' }}</span>
                        </div>
                        <div class="rounded-2xl bg-slate-50 p-4 border border-slate-100">
                            <span class="text-xs font-semibold text-slate-400 block mb-1">Listing Agent</span>
                            <span class="font-bold text-brand-navy">{{ $property->list_agent_name ?? 'Authorized Real Estate Agent' }}</span>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Sidebar (1 Col): Inquiry Form & Branding -->
            <div class="space-y-6">
                
                <!-- Inquiry Box -->
                <div class="rounded-3xl border border-slate-200/90 bg-white p-6 sm:p-8 shadow-sm">
                    <h2 class="text-xl font-bold text-brand-navy">Inquire About This Property</h2>
                    <p class="mt-1 text-xs text-slate-500">
                        Your inquiry will be registered and transmitted directly to the listing brokerage.
                    </p>

                    <form action="{{ route('ddf.inquire', $property->listing_key) }}" method="POST" class="mt-6 space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">Your Name</label>
                            <input type="text" name="name" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-cyan focus:ring-1 focus:ring-brand-cyan" placeholder="Full Name">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">Email Address</label>
                            <input type="email" name="email" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-cyan focus:ring-1 focus:ring-brand-cyan" placeholder="name@example.com">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">Phone (Optional)</label>
                            <input type="tel" name="phone" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-cyan focus:ring-1 focus:ring-brand-cyan" placeholder="(555) 000-0000">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-1">Message</label>
                            <textarea name="message" rows="4" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-brand-cyan focus:ring-1 focus:ring-brand-cyan" placeholder="I am interested in {{ $property->formatted_address }}...">I would like more information or to request a showing for {{ $property->formatted_address }}.</textarea>
                        </div>

                        <div class="pt-2">
                            <label class="flex items-start gap-2.5 text-xs text-slate-600 cursor-pointer">
                                <input type="checkbox" name="consent" value="1" required class="mt-0.5 rounded border-slate-300 text-brand-cyan focus:ring-brand-cyan">
                                <span>I consent to having my contact information transmitted to the listing brokerage <strong>{{ $property->list_office_name ?? 'listing office' }}</strong> regarding this inquiry.</span>
                            </label>
                        </div>

                        <button type="submit" class="w-full rounded-xl bg-brand-cyan py-3 text-sm font-bold text-white shadow-md hover:bg-brand-cyan/90 transition flex items-center justify-center gap-2">
                            <i class="fa-solid fa-paper-plane"></i>
                            Send Inquiry to Brokerage
                        </button>
                    </form>
                </div>

                <!-- Official Powered by REALTOR.ca Badge -->
                <div class="rounded-3xl border border-slate-200 bg-white p-6 text-center shadow-sm">
                    <div class="inline-block rounded-lg bg-brand-navy px-3 py-1 font-bold text-white text-xs mb-3">
                        {{ $attribution['powered_by_text'] ?? 'Powered by REALTOR.ca' }}
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        {{ $attribution['data_source_text'] ?? 'Data provided by the Canadian Real Estate Association (CREA) Data Distribution Facility (DDF®).' }}
                    </p>
                    <div class="mt-4 pt-4 border-t border-slate-100">
                        <a href="{{ $attribution['powered_by_url'] ?? 'https://www.realtor.ca' }}" target="_blank" rel="noopener noreferrer" class="text-xs font-bold text-brand-cyan hover:underline inline-flex items-center gap-1.5">
                            Visit official listing on REALTOR.ca <i class="fa-solid fa-arrow-up-right-from-square text-[10px]"></i>
                        </a>
                    </div>
                </div>

            </div>

        </div>

        <!-- Mandatory Legal & Trademark Notice Footer -->
        <div class="mt-14 rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 text-xs text-slate-500 leading-relaxed">
            <h4 class="font-bold text-slate-700 mb-2">Trademark Disclaimers & Regulatory Notices</h4>
            <p>{{ $attribution['trademark_disclaimer'] ?? '' }}</p>
        </div>

    </div>
</section>
@endsection
