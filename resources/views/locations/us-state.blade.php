@extends('layouts.app')

@php
    $stateName = $state['name'] ?? 'State';
    $stateAbbr = $state['abbreviation'] ?? 'US';
    $stateDesc = $state['description'] ?? "Full-service residential leasing and tenant screening operations across {$stateName}.";
    $bgImage = $state['heroImageUrl'] ?? 'https://images.unsplash.com/photo-1531218150217-54595bc2b934?auto=format&fit=crop&w=2000&q=80';
@endphp

@section('title', "Leasing Services & Property Management in {$stateName} ({$stateAbbr}) | Housing 365")
@section('meta_description', "Full-service leasing and tenant placement platform across {$stateName}: compliant leases, 75-point tenant screening, guaranteed rent, and fast placement.")

@section('content')

<!-- ── BREADCRUMB ── -->
<div class="bg-white border-b border-slate-100 py-3.5 text-xs text-slate-500">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16 flex items-center space-x-2">
        <a href="{{ route('home') }}" class="hover:text-brand-cyan transition font-medium">Home</a>
        <span class="text-slate-300">/</span>
        <a href="{{ url('/us') }}" class="hover:text-brand-cyan transition font-medium">United States</a>
        <span class="text-slate-300">/</span>
        <span class="text-brand-navy font-bold truncate">{{ $stateName }}</span>
    </div>
</div>

<!-- ── HERO BLOCK ── -->
<section class="relative bg-brand-navy text-white overflow-hidden py-16 sm:py-24 lg:py-28">
    <div class="absolute inset-0 z-0">
        <img src="{{ $bgImage }}" 
             alt="{{ $state['heroImageAlt'] ?? ($stateName . ' landscape') }}" 
             class="w-full h-full object-cover opacity-25 filter brightness-75 scale-105 transition-transform duration-1000">
        <div class="absolute inset-0 bg-gradient-to-r from-brand-navy via-brand-navy/90 to-brand-navy/60"></div>
    </div>

    <div class="relative z-10 mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="max-w-3xl">
            <div class="inline-flex items-center gap-2 rounded-full border border-brand-cyan/40 bg-brand-cyan/15 px-3.5 py-1 text-xs font-bold uppercase tracking-wider text-brand-cyan mb-4">
                <span class="size-2 rounded-full bg-brand-cyan animate-pulse"></span>
                STATEWIDE COVERAGE &bull; {{ $stateAbbr }}
            </div>

            <h1 class="font-display text-4xl sm:text-5xl lg:text-6xl font-normal tracking-tight text-white leading-[1.1]">
                Leasing Services in <br>
                <span class="font-medium text-brand-cyan">{{ $stateName }}</span>
            </h1>

            <p class="mt-6 text-base sm:text-lg text-slate-300 leading-relaxed max-w-2xl">
                {{ $stateDesc }}
            </p>

            <div class="mt-8 flex flex-wrap gap-4 items-center">
                <a href="#cities-directory" class="px-7 py-3.5 rounded-full bg-brand-cyan hover:bg-brand-cyan-hover text-white text-xs sm:text-sm font-bold uppercase tracking-wider shadow-lg shadow-brand-cyan/30 transition-all duration-200 hover:-translate-y-0.5">
                    Explore {{ count($cities) }} Active Metros
                </a>
                <a href="{{ route('contact') }}" class="px-7 py-3.5 rounded-full bg-white/10 hover:bg-white/20 text-white text-xs sm:text-sm font-bold uppercase tracking-wider border border-white/20 transition-all duration-200">
                    Speak With A {{ $stateAbbr }} Specialist
                </a>
            </div>
        </div>
    </div>
</section>

<!-- ── CITIES DIRECTORY GRID ── -->
<section id="cities-directory" class="py-16 sm:py-20 lg:py-24 bg-[#F8FAFD]">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="flex flex-col md:flex-row md:items-end justify-between mb-12">
            <div>
                <span class="text-xs font-bold uppercase tracking-widest text-brand-cyan">LOCAL MARKETS</span>
                <h2 class="font-display text-3xl sm:text-4xl text-brand-navy font-normal mt-2">
                    Metropolitan Areas in {{ $stateName }}
                </h2>
                <p class="text-slate-500 text-sm mt-2">Every metro features localized listing syndication, showings, and licensed tenancy enforcement.</p>
            </div>
            <div class="mt-4 md:mt-0 text-xs font-bold text-slate-400">
                Showing {{ count($cities) }} Supported Cities
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
            @forelse($cities as $city)
            @php
                $cSlug = is_array($city['slug']) ? ($city['slug']['current'] ?? '') : $city['slug'];
                $cRent = isset($city['medianRent']) ? '$' . number_format($city['medianRent']) : '$2,100';
                $cPop = isset($city['population']) ? number_format($city['population']) : '250K+';
            @endphp
            <div class="bg-white rounded-3xl overflow-hidden border border-slate-200/80 shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col group">
                <div class="h-52 bg-slate-900 relative overflow-hidden">
                    <img src="{{ $city['heroImageUrl'] ?? 'https://images.unsplash.com/photo-1444723121867-7a241cacace9?auto=format&fit=crop&w=1200&q=80' }}" 
                         alt="{{ $city['heroImageAlt'] ?? ($city['title'] . ' cityscape') }}" 
                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-transparent to-transparent"></div>
                    <div class="absolute bottom-4 left-4 right-4 flex justify-between items-end text-white">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-brand-cyan">{{ $stateAbbr }} Metro</span>
                            <h3 class="font-display text-2xl font-bold leading-tight">{{ $city['title'] }}</h3>
                        </div>
                        <div class="text-right">
                            <span class="text-[10px] text-slate-300 block uppercase font-bold">Median</span>
                            <span class="font-display text-lg font-bold text-brand-cyan">{{ $cRent }}</span>
                        </div>
                    </div>
                </div>

                <div class="p-6 flex flex-col flex-1">
                    <p class="text-xs sm:text-sm text-slate-600 line-clamp-3 leading-relaxed mb-6">
                        {{ $city['marketNote'] ?? "Premier leasing services, tenant screening, and rent guarantee across {$city['title']} and surrounding neighbourhoods." }}
                    </p>
                    <div class="mt-auto pt-4 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-xs text-slate-400 font-semibold"><i class="fa-solid fa-users text-slate-400 mr-1"></i> {{ $cPop }} pop</span>
                        <a href="{{ url('/us/' . $state['slug'] . '/' . $cSlug) }}" class="text-xs font-bold text-brand-navy group-hover:text-brand-cyan transition flex items-center gap-1.5">
                            City Hub <i class="fa-solid fa-arrow-right text-[10px] group-hover:translate-x-1 transition"></i>
                        </a>
                    </div>
                </div>
            </div>
            @empty
            <div class="col-span-3 text-center py-12 bg-white rounded-3xl border border-slate-200">
                <p class="text-slate-500 text-sm">No cities cataloged for this state yet.</p>
            </div>
            @endforelse
        </div>
    </div>
</section>

<!-- ── STATE ADVANTAGE ── -->
<section class="py-16 sm:py-20 bg-white">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="p-8 rounded-3xl bg-[#F8FAFD] border border-slate-200/80">
                <div class="size-12 rounded-2xl bg-brand-navy text-brand-cyan flex items-center justify-center text-xl mb-6">
                    <i class="fa-solid fa-gavel"></i>
                </div>
                <h3 class="font-display text-xl text-brand-navy font-bold mb-2">{{ $stateAbbr }} Lease Compliance</h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                    Custom lease packets compliant with {{ $stateName }} statutory disclosure rules, security deposit banking, and notice periods.
                </p>
            </div>
            <div class="p-8 rounded-3xl bg-[#F8FAFD] border border-slate-200/80">
                <div class="size-12 rounded-2xl bg-brand-navy text-brand-cyan flex items-center justify-center text-xl mb-6">
                    <i class="fa-solid fa-network-wired"></i>
                </div>
                <h3 class="font-display text-xl text-brand-navy font-bold mb-2">High-Velocity Syndication</h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                    Automated push distribution to 40+ leading rental portals, capturing incoming residents relocating to {{ $stateName }}.
                </p>
            </div>
            <div class="p-8 rounded-3xl bg-[#F8FAFD] border border-slate-200/80">
                <div class="size-12 rounded-2xl bg-brand-navy text-brand-cyan flex items-center justify-center text-xl mb-6">
                    <i class="fa-solid fa-hand-holding-dollar"></i>
                </div>
                <h3 class="font-display text-xl text-brand-navy font-bold mb-2">Success-Fee Pricing</h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                    Zero onboarding charges, zero listing setup fees. You only pay upon verified placement and move-in of an approved tenant.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- ── CTA BANNER ── -->
<section class="py-16 sm:py-20 bg-brand-navy text-white text-center">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="max-w-2xl mx-auto">
            <h2 class="font-display text-3xl sm:text-4xl text-white font-normal mb-4">
                Partner with Housing 365 in <span class="text-brand-cyan">{{ $stateName }}</span>
            </h2>
            <p class="text-slate-300 text-sm sm:text-base mb-8">
                Connect with our local leasing directors for tailored pricing, landlord portal access, or portfolio lease-ups.
            </p>
            <a href="{{ route('contact') }}" class="inline-block px-8 py-4 rounded-full bg-brand-cyan hover:bg-brand-cyan-hover text-white font-bold text-xs uppercase tracking-wider shadow-lg shadow-brand-cyan/30 transition">
                Consult With A {{ $stateAbbr }} Leasing Agent
            </a>
        </div>
    </div>
</section>

@endsection
