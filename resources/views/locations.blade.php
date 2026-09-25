@extends('layouts.app')

@section('title', 'Metros & City Locations | Housing 365')
@section('meta_description', 'Explore residential and corporate rental locations across Canada and the United States managed by Housing 365.')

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
                CROSS-BORDER COVERAGE
            </div>

            <!-- Headline -->
            <h1 class="font-display text-4xl font-normal leading-[1.12] tracking-tight text-brand-navy sm:text-5xl md:text-6xl">
                Active Markets across 
                <span class="font-display font-medium text-brand-cyan">Canada & United States.</span>
            </h1>

            <!-- Subheadline -->
            <p class="mt-5 text-base leading-relaxed text-slate-600 sm:text-lg">
                Discover verified rental properties and localized on-the-ground property management teams across 160+ major metropolitan areas.
            </p>

            <!-- Value Highlights -->
            <div class="mt-8 flex flex-wrap justify-center items-center gap-6 text-xs font-semibold text-slate-700">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                    <span>25+ Tier-1 Metros</span>
                </div>
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                    <span>Local Licensed Brokers</span>
                </div>
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                    <span>Real-Time Market Data</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ── SECTION 2: METROS DIRECTORY ── -->
<section class="py-12 sm:py-16 lg:py-20 bg-[#F8FAFD]">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16 space-y-16">
        
        <!-- Canada Section -->
        <div>
            <div class="flex items-center gap-3 mb-8">
                <span class="text-3xl">🇨🇦</span>
                <div>
                    <h2 class="font-display text-2xl sm:text-3xl font-normal text-brand-navy tracking-tight">Canadian Metros</h2>
                    <p class="text-xs text-slate-500 font-medium">Ontario, British Columbia, Alberta, Quebec & Atlantic Canada</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                @foreach($canadaCities as $city)
                    <div class="bg-white rounded-3xl p-7 border border-slate-200/80 shadow-sm transition-all duration-300 hover:shadow-xl hover:-translate-y-1 flex flex-col justify-between">
                        <div>
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <h3 class="font-heading font-bold text-xl text-brand-navy">{{ $city->name }}</h3>
                                    <span class="text-xs text-slate-500 font-semibold">{{ $city->province_or_state }}</span>
                                </div>
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-brand-cyan/10 text-brand-cyan">
                                    Tier {{ $city->tier }} Metro
                                </span>
                            </div>
                            <p class="text-slate-600 text-xs sm:text-sm leading-relaxed mb-6">{{ $city->description }}</p>
                        </div>

                        <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                            <div>
                                <span class="text-[11px] text-slate-400 block font-semibold uppercase tracking-wider">Average Rent</span>
                                <span class="text-sm font-bold text-brand-navy">{{ $city->avg_rent ?? 'Market Rate' }}</span>
                            </div>
                            <a href="{{ route('properties.index', ['city' => $city->name]) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-brand-cyan hover:bg-brand-cyan-hover text-white font-bold text-xs transition shadow-sm">
                                <span>Explore Units</span>
                                <span class="text-[11px] opacity-80">({{ $city->available_units_count ?? 15 }}+)</span>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- US Section -->
        <div>
            <div class="flex items-center gap-3 mb-8">
                <span class="text-3xl">🇺🇸</span>
                <div>
                    <h2 class="font-display text-2xl sm:text-3xl font-normal text-brand-navy tracking-tight">United States Metros</h2>
                    <p class="text-xs text-slate-500 font-medium">Texas, Florida, California, North Carolina, Arizona & Major US Hubs</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                @foreach($usCities as $city)
                    <div class="bg-white rounded-3xl p-7 border border-slate-200/80 shadow-sm transition-all duration-300 hover:shadow-xl hover:-translate-y-1 flex flex-col justify-between">
                        <div>
                            <div class="flex justify-between items-start mb-3">
                                <div>
                                    <h3 class="font-heading font-bold text-xl text-brand-navy">{{ $city->name }}</h3>
                                    <span class="text-xs text-slate-500 font-semibold">{{ $city->province_or_state }}</span>
                                </div>
                                <span class="px-3 py-1 rounded-full text-xs font-bold bg-brand-cyan/10 text-brand-cyan">
                                    Tier {{ $city->tier }} Metro
                                </span>
                            </div>
                            <p class="text-slate-600 text-xs sm:text-sm leading-relaxed mb-6">{{ $city->description }}</p>
                        </div>

                        <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                            <div>
                                <span class="text-[11px] text-slate-400 block font-semibold uppercase tracking-wider">Average Rent</span>
                                <span class="text-sm font-bold text-brand-navy">{{ $city->avg_rent ?? 'Market Rate' }}</span>
                            </div>
                            <a href="{{ route('properties.index', ['city' => $city->name]) }}" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-brand-cyan hover:bg-brand-cyan-hover text-white font-bold text-xs transition shadow-sm">
                                <span>Explore Units</span>
                                <span class="text-[11px] opacity-80">({{ $city->available_units_count ?? 10 }}+)</span>
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

    </div>
</section>

<!-- ── SECTION 3: CALL TO ACTION BANNER ── -->
<section class="py-16 sm:py-20 lg:py-24 bg-white border-t border-slate-200/80">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="relative overflow-hidden rounded-3xl bg-brand-navy px-8 py-12 text-white shadow-2xl sm:px-14 sm:py-16 lg:px-20 lg:py-20">
            <div class="pointer-events-none absolute -right-20 -top-20 size-96 rounded-full bg-brand-cyan/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -left-20 -bottom-20 size-96 rounded-full bg-brand-cyan/15 blur-3xl"></div>

            <div class="relative z-10 flex flex-col items-start justify-between gap-8 lg:flex-row lg:items-center">
                <div class="max-w-2xl">
                    <div class="mb-3 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                        <span class="size-2 rounded-full bg-brand-cyan animate-pulse"></span>
                        EXPANDING PORTFOLIO
                    </div>
                    <h2 class="font-display text-3xl font-normal tracking-tight text-white sm:text-4xl lg:text-5xl">
                        Looking to Lease in a Specific Metro?
                    </h2>
                    <p class="mt-4 text-base text-white/70 sm:text-lg">
                        Our regional real estate directors provide immediate local market rent estimates and tenant placement services.
                    </p>
                </div>

                <div class="shrink-0">
                    <a href="{{ route('contact') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan px-8 py-4 text-base font-bold text-white shadow-xl shadow-brand-cyan/25 transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand-cyan-hover hover:shadow-brand-cyan/40">
                        <span>Talk to an Expert</span>
                        <i class="fa-solid fa-arrow-right text-sm"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection
