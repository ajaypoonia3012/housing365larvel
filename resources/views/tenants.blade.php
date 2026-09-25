@extends('layouts.app')

@section('title', $page->meta_title ?? 'Rental Homes Canada & US | Apartments, Condos & Houses for Rent | Housing 365')
@section('meta_description', $page->meta_description ?? 'Browse verified rental apartments, condos, houses, and suites across Canada and the United States. 100% verified listings, rapid digital applications, and direct landlord coordination.')

@section('content')

<!-- ── BREADCRUMB ── -->
<div class="bg-white border-b border-slate-100 py-3.5 text-xs text-slate-500">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16 flex items-center space-x-2">
        <a href="{{ route('home') }}" class="hover:text-brand-cyan transition font-medium">Home</a>
        <span class="text-slate-300">/</span>
        <span class="text-brand-navy font-bold">For Tenants</span>
    </div>
</div>

<!-- ── HERO SHOWCASE ── -->
<section class="relative overflow-hidden bg-gradient-to-b from-[#F7FAFD] via-white to-white pt-10 pb-16 sm:pt-16 sm:pb-20 lg:pt-20 lg:pb-24">
    <div class="pointer-events-none absolute -left-40 top-0 h-[500px] w-[500px] rounded-full opacity-40 blur-3xl" style="background: radial-gradient(circle, rgba(0,174,239,0.18) 0%, transparent 70%)" aria-hidden="true"></div>

    <div class="relative mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="grid grid-cols-1 lg:grid-cols-12 items-center gap-12">
            <div class="lg:col-span-6">
                <!-- Eyebrow Badge -->
                <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-brand-cyan/20 bg-brand-cyan/5 px-3.5 py-1 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                    {{ $page->hero_badge ?? 'FOR TENANTS & RENTERS' }}
                </div>

                <!-- Headline -->
                <h1 class="font-display text-4xl font-normal leading-[1.12] tracking-tight text-brand-navy sm:text-5xl md:text-6xl">
                    {!! $page->hero_title ?? 'Find a Home <br><span class="font-display font-medium text-brand-cyan">You\'ll Truly Love.</span>' !!}
                </h1>

                <!-- Subheadline -->
                <p class="mt-5 text-base sm:text-lg leading-relaxed text-slate-600 max-w-xl">
                    {{ $page->hero_subtitle ?? 'Explore curated, verified rental properties across Ontario, Canada, and major US cities. We eliminate fake listings, hidden fees, and application confusion with an honest, streamlined rental experience.' }}
                </p>

                <!-- Search Bar -->
                <div class="mt-8 max-w-xl">
                    <form action="{{ route('properties.index') }}" method="GET" class="flex items-center gap-2 p-2 bg-white rounded-2xl border border-slate-200 shadow-md">
                        <div class="relative flex-1">
                            <i class="fa-solid fa-location-dot absolute left-4 top-1/2 -translate-y-1/2 text-brand-cyan text-sm"></i>
                            <input type="text" name="city" placeholder="Enter city, neighbourhood or postal code..." 
                                   class="w-full pl-10 pr-4 py-3 text-xs sm:text-sm text-brand-navy placeholder-slate-400 outline-none rounded-xl">
                        </div>
                        <button type="submit" class="flex items-center gap-2 rounded-xl bg-brand-cyan px-6 py-3.5 text-xs sm:text-sm font-bold text-white shadow-md shadow-brand-cyan/25 transition hover:bg-brand-cyan-hover shrink-0">
                            <i class="fa-solid fa-magnifying-glass text-xs"></i>
                            <span>Search</span>
                        </button>
                    </form>
                </div>

                <!-- 3 Pillars -->
                <div class="mt-10 grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="flex items-start gap-3">
                        <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                            <i class="fa-solid fa-shield-halved text-base"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-brand-navy">100% Verified</p>
                            <p class="text-[11px] text-slate-500">No scams or duplicates</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                            <i class="fa-solid fa-file-circle-check text-base"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-brand-navy">Digital Applications</p>
                            <p class="text-[11px] text-slate-500">Decisions within 24-48h</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                            <i class="fa-solid fa-headset text-base"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-brand-navy">Direct Support</p>
                            <p class="text-[11px] text-slate-500">Assistance at every step</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column Visual -->
            <div class="lg:col-span-6">
                <div class="relative aspect-[16/11] w-full overflow-hidden rounded-3xl shadow-2xl border border-slate-200/80">
                    <img src="https://images.unsplash.com/photo-1522071820081-009f0129c71c?w=1200&auto=format&fit=crop&q=80" 
                         alt="Happy tenants in their new rental apartment" 
                         class="w-full h-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/60 via-transparent to-transparent"></div>
                    
                    <div class="absolute bottom-6 left-6 right-6 bg-white/95 backdrop-blur-md p-5 rounded-2xl border border-white/80 shadow-lg flex items-center justify-between">
                        <div>
                            <span class="text-xs font-bold text-brand-navy block">Ready to tour your next home?</span>
                            <span class="text-[11px] text-slate-500">Schedule in-person or live 4K virtual tours instantly.</span>
                        </div>
                        <a href="{{ route('properties.index') }}" class="px-4 py-2 bg-brand-cyan hover:bg-brand-cyan-hover text-white text-xs font-bold rounded-xl transition shadow">
                            Browse Rentals
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ── STEP-BY-STEP TENANT WORKFLOW ── -->
<section class="bg-white py-16 sm:py-20 border-t border-slate-100">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="max-w-3xl mb-12">
            <div class="mb-3 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                THE RENTAL JOURNEY
            </div>
            <h2 class="font-display text-3xl font-normal tracking-tight text-brand-navy sm:text-4xl">
                How Renting with Housing365 Works
            </h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
            <div class="rounded-2xl border border-slate-100 bg-[#F8FAFD] p-6 flex flex-col justify-between">
                <div>
                    <span class="font-display text-3xl font-bold text-brand-cyan">01</span>
                    <h3 class="text-base font-bold text-brand-navy mt-3 mb-2">Browse Verified Homes</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Filter by bedrooms, price, location, and amenities with real photographs and floor plans.
                    </p>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-[#F8FAFD] p-6 flex flex-col justify-between">
                <div>
                    <span class="font-display text-3xl font-bold text-brand-cyan">02</span>
                    <h3 class="text-base font-bold text-brand-navy mt-3 mb-2">Book a Viewing</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Select a showing time that fits your calendar for an in-person tour or video walkthrough.
                    </p>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-[#F8FAFD] p-6 flex flex-col justify-between">
                <div>
                    <span class="font-display text-3xl font-bold text-brand-cyan">03</span>
                    <h3 class="text-base font-bold text-brand-navy mt-3 mb-2">Submit Online File</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Upload ID, proof of income, and credit info via our secure portal. Receive a prompt decision.
                    </p>
                </div>
            </div>

            <div class="rounded-2xl border border-slate-100 bg-[#F8FAFD] p-6 flex flex-col justify-between">
                <div>
                    <span class="font-display text-3xl font-bold text-brand-cyan">04</span>
                    <h3 class="text-base font-bold text-brand-navy mt-3 mb-2">Sign &amp; Move In</h3>
                    <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                        Sign standard legal tenancy agreements electronically, collect keys, and settle into your new home.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ── CTA BANNER ── -->
<section class="relative overflow-hidden bg-brand-navy py-16 text-white sm:py-20">
    <div class="relative mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16 flex flex-col md:flex-row items-center justify-between gap-8">
        <div>
            <h2 class="font-display text-3xl sm:text-4xl font-normal">Ready to Find Your Next Home?</h2>
            <p class="text-white/70 text-sm mt-2">Explore available properties with instant showing availability.</p>
        </div>
        <a href="{{ route('properties.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-brand-cyan px-7 py-3.5 text-sm font-bold text-white shadow-xl hover:bg-brand-cyan-hover transition">
            <span>Browse All Rentals</span>
            <i class="fa-solid fa-arrow-right text-xs"></i>
        </a>
    </div>
</section>

@endsection
