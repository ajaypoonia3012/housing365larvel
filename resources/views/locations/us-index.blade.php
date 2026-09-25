@extends('layouts.app')

@section('title', 'United States Rental Markets & Leasing Coverage | Housing 365')
@section('meta_description', 'Explore Housing 365 leasing services across priority US states including Florida, Texas, California, New York, Illinois, and more.')

@section('content')

<!-- ── BREADCRUMB ── -->
<div class="bg-white border-b border-slate-100 py-3.5 text-xs text-slate-500">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16 flex items-center space-x-2">
        <a href="{{ route('home') }}" class="hover:text-brand-cyan transition font-medium">Home</a>
        <span class="text-slate-300">/</span>
        <span class="text-brand-navy font-bold">United States</span>
    </div>
</div>

<!-- ── HERO BLOCK ── -->
<section class="relative bg-brand-navy text-white overflow-hidden py-16 sm:py-24">
    <div class="relative z-10 mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="max-w-3xl">
            <div class="inline-flex items-center gap-2 rounded-full border border-brand-cyan/40 bg-brand-cyan/15 px-3.5 py-1 text-xs font-bold uppercase tracking-wider text-brand-cyan mb-4">
                <span class="size-2 rounded-full bg-brand-cyan"></span>
                U.S. EXPANSION DIRECTORY
            </div>

            <h1 class="font-display text-4xl sm:text-5xl lg:text-6xl font-normal tracking-tight text-white leading-[1.1]">
                Full-Service Leasing Across <br>
                <span class="font-medium text-brand-cyan">Major U.S. Rental Markets</span>
            </h1>

            <p class="mt-6 text-base sm:text-lg text-slate-300 leading-relaxed max-w-2xl">
                On-the-ground leasing operations, 75-point tenant screening, state-specific legal compliance, and guaranteed rent protection in 10 priority states and 57 metropolitan cities.
            </p>
        </div>
    </div>
</section>

<!-- ── STATES DIRECTORY GRID ── -->
<section class="py-16 sm:py-20 lg:py-24 bg-[#F8FAFD]">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="mb-12">
            <span class="text-xs font-bold uppercase tracking-widest text-brand-cyan">JURISDICTIONS</span>
            <h2 class="font-display text-3xl sm:text-4xl text-brand-navy font-normal mt-2">
                Active U.S. States
            </h2>
            <p class="text-slate-500 text-sm mt-2">Select a state to explore metropolitan coverage and localized rental statistics.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-8">
            @foreach($states as $state)
            @php
                $stateCities = \App\Services\LocationCatalog::getCities($state['slug']);
            @endphp
            <div class="bg-white rounded-3xl overflow-hidden border border-slate-200/80 shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col group">
                <div class="h-48 bg-slate-900 relative overflow-hidden">
                    <img src="{{ $state['heroImageUrl'] ?? 'https://images.unsplash.com/photo-1531218150217-54595bc2b934?auto=format&fit=crop&w=1200&q=80' }}" 
                         alt="{{ $state['name'] }}" 
                         class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-transparent to-transparent"></div>
                    <div class="absolute bottom-4 left-4 right-4 flex justify-between items-end text-white">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-brand-cyan">{{ $state['abbreviation'] }}</span>
                            <h3 class="font-display text-2xl font-bold leading-tight">{{ $state['name'] }}</h3>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-white/20 backdrop-blur-sm text-xs font-bold text-white">
                            {{ count($stateCities) }} Cities
                        </span>
                    </div>
                </div>

                <div class="p-6 flex flex-col flex-1">
                    <p class="text-xs sm:text-sm text-slate-600 line-clamp-3 leading-relaxed mb-6">
                        {{ $state['description'] }}
                    </p>
                    <div class="mt-auto pt-4 border-t border-slate-100 flex items-center justify-between">
                        <span class="text-xs text-brand-cyan font-bold">Compliant Leasing</span>
                        <a href="{{ url('/us/' . $state['slug']) }}" class="text-xs font-bold text-brand-navy group-hover:text-brand-cyan transition flex items-center gap-1.5">
                            View State Hub <i class="fa-solid fa-arrow-right text-[10px] group-hover:translate-x-1 transition"></i>
                        </a>
                    </div>
                </div>
            </div>
            @endforeach
        </div>
    </div>
</section>

@endsection
