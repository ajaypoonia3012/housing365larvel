@extends('layouts.app')

@section('title', 'Housing365 | Stress-Free Property Ownership, Higher Returns across Canada and the US')
@section('meta_description', 'Full-service leasing and property management company handling marketing, screening, leases, and ongoing operations for landlords and property managers across Canada and the United States.')

@section('content')

<!-- ── SECTION 1: HERO SHOWCASE WITH INTERACTIVE PERFORMANCE DASHBOARD & 5-STAT STRIP ── -->
<section class="relative overflow-hidden bg-gradient-to-b from-[#F4F9FE] via-white to-white pt-8 pb-12 sm:pt-12 sm:pb-16 lg:pt-14 lg:pb-20">
    <!-- Glow Effects -->
    <div class="pointer-events-none absolute -left-40 top-0 h-[500px] w-[500px] rounded-full opacity-40 blur-3xl" style="background: radial-gradient(circle, rgba(0,174,239,0.2) 0%, transparent 70%)" aria-hidden="true"></div>
    <div class="pointer-events-none absolute right-0 top-20 h-[600px] w-[600px] rounded-full opacity-30 blur-3xl" style="background: radial-gradient(circle, rgba(3,35,75,0.08) 0%, transparent 70%)" aria-hidden="true"></div>

    <div class="relative mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="grid grid-cols-1 items-center gap-12 lg:grid-cols-12 lg:gap-10">

            <!-- Left Column: Copy, Proof Pill & CTAs -->
            <div class="lg:col-span-6 xl:col-span-6">
                <!-- Eyebrow + Rating Pill -->
                <div class="mb-5 flex flex-wrap items-center gap-2.5">
                    <div class="inline-flex items-center gap-2 rounded-full border border-brand-cyan/25 bg-brand-cyan/10 px-3.5 py-1.5 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                        <span class="h-2 w-2 rounded-full bg-brand-cyan animate-pulse"></span>
                        {{ $settings['hero_eyebrow'] ?? 'CANADA & UNITED STATES' }}
                    </div>
                    <a href="{{ route('reviews') }}" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-brand-navy shadow-xs hover:border-brand-cyan/40 transition">
                        <span class="flex text-amber-400 text-[11px]" aria-hidden="true">
                            <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                        </span>
                        <span>4.9/5 Verified Landlords</span>
                    </a>
                </div>

                <!-- Headline -->
                <h1 class="font-display text-4xl font-extrabold leading-[1.08] tracking-tight text-brand-navy sm:text-5xl md:text-6xl">
                    {{ $settings['hero_title_part1'] ?? 'Stress-Free Property Ownership, ' }}
                    <span class="font-display font-extrabold text-brand-cyan">{{ $settings['hero_title_part2'] ?? 'Higher Returns.' }}</span>
                </h1>

                <!-- Subheadline -->
                <p class="mt-5 max-w-xl text-base leading-relaxed text-slate-600 sm:text-lg">
                    {{ $settings['hero_subtitle'] ?? 'Full-service leasing for landlords, property managers, and rental portfolios, with $0 monthly retainers, 75-point Equifax screening, and 12 to 14 day average placement.' }}
                </p>

                <!-- Quick Value Highlights -->
                <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-2.5 max-w-xl text-xs sm:text-sm font-semibold text-slate-700">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                        <span>$0 Upfront &amp; No Monthly Retainers</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                        <span>Up to $50,000 Rent Guarantee</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                        <span>40+ Portal &amp; MLS Syndication</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                        <span>75-Point Tenant &amp; Fraud Vetting</span>
                    </div>
                </div>

                <!-- CTA Buttons -->
                <div class="mt-8 flex flex-wrap items-center gap-3.5">
                    <a href="{{ $settings['hero_cta_primary_link'] ?? url('/contact?type=owner') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan px-7 py-4 text-sm font-bold text-white shadow-lg shadow-brand-cyan/30 transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand-cyan-hover hover:shadow-brand-cyan/40">
                        <span>{{ $settings['hero_cta_primary_text'] ?? 'Get Free Rent Valuation' }}</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>

                    <a href="{{ route('properties.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-6 py-4 text-sm font-bold text-brand-navy shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-brand-cyan/40 hover:bg-slate-50">
                        <i class="fa-solid fa-building text-brand-cyan text-xs"></i>
                        <span>Browse Rentals</span>
                    </a>

                    <a href="#savings-calculator" class="inline-flex items-center gap-1.5 px-2 py-2 text-xs font-bold text-brand-cyan hover:text-brand-navy transition">
                        <i class="fa-solid fa-calculator"></i>
                        <span>Calculate Savings</span>
                    </a>
                </div>

                <!-- Contact Info Strip -->
                @php
                    $homePhone = filled($settings['contact_phone'] ?? null) ? $settings['contact_phone'] : '+14178043904';
                    $homePhoneHref = \App\Core\Models\Setting::telHref($homePhone);
                    $homeWa = filled($settings['whatsapp_number'] ?? null) ? $settings['whatsapp_number'] : $homePhone;
                    $homeWaDigits = \App\Core\Models\Setting::whatsappDigits($homeWa, $homePhone);
                    $homeWaEnabled = filter_var($settings['whatsapp_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN);
                    $homeAddress = filled($settings['office_address'] ?? null) ? $settings['office_address'] : '1108 - 250 Consumers Road, North York, ON M2J 4V6, Canada';
                @endphp
                <div class="mt-9 flex flex-wrap items-center gap-y-3 gap-x-5 border-t border-slate-200/80 pt-6 text-xs text-slate-600">
                    <a href="tel:{{ $homePhoneHref }}" class="inline-flex items-center gap-2 transition hover:text-brand-navy">
                        <div class="flex size-7 items-center justify-center rounded-full bg-brand-cyan/10 text-brand-cyan">
                            <i class="fa-solid fa-phone text-[11px]"></i>
                        </div>
                        <span class="font-semibold">{{ $homePhone }}</span>
                    </a>

                    @if($homeWaEnabled)
                    <a href="https://wa.me/{{ $homeWaDigits }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 transition hover:text-[#128C7E]">
                        <div class="flex size-7 items-center justify-center rounded-full bg-[#25D366]/10 text-[#25D366]">
                            <i class="fa-brands fa-whatsapp text-[12px]"></i>
                        </div>
                        <span class="font-semibold">WhatsApp: {{ $homeWa }}</span>
                    </a>
                    @endif

                    <a href="mailto:{{ $settings['contact_email'] ?? 'contact@housing365.ca' }}" class="inline-flex items-center gap-2 transition hover:text-brand-navy">
                        <div class="flex size-7 items-center justify-center rounded-full bg-brand-cyan/10 text-brand-cyan">
                            <i class="fa-solid fa-envelope text-[11px]"></i>
                        </div>
                        <span class="font-semibold">{{ $settings['contact_email'] ?? 'contact@housing365.ca' }}</span>
                    </a>

                    <div class="inline-flex items-center gap-2">
                        <div class="flex size-7 items-center justify-center rounded-full bg-brand-cyan/10 text-brand-cyan">
                            <i class="fa-solid fa-location-dot text-[11px]"></i>
                        </div>
                        <span class="font-medium">{{ $homeAddress }}</span>
                    </div>
                </div>
            </div>

            <!-- Right Column: Visual with Architecture Image + Interactive Property Performance Card -->
            <div class="relative lg:col-span-6 xl:col-span-6">
                <div class="relative h-[540px] sm:h-[600px] lg:h-[640px] w-full overflow-hidden rounded-3xl shadow-2xl shadow-slate-900/15 ring-1 ring-slate-200/80">
                    <img src="https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?w=1200&auto=format&fit=crop&q=75"
                         srcset="https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?w=480&auto=format&fit=crop&q=75 480w,
                                 https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?w=800&auto=format&fit=crop&q=75 800w,
                                 https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?w=1200&auto=format&fit=crop&q=75 1200w,
                                 https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?w=1600&auto=format&fit=crop&q=75 1600w"
                         sizes="(max-width: 640px) 100vw, (max-width: 1024px) 90vw, 50vw"
                         alt="Luxury residential property building managed by Housing365"
                         width="800"
                         height="640"
                         fetchpriority="high"
                         decoding="sync"
                         class="w-full h-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/65 via-slate-900/10 to-transparent"></div>

                    <!-- Top Floating Guarantee Pill -->
                    <div class="hidden sm:inline-flex absolute top-5 left-5 items-center gap-2 rounded-full border border-white/30 bg-slate-950/70 px-3.5 py-1.5 text-xs font-bold text-white backdrop-blur-md shadow-lg">
                        <i class="fa-solid fa-shield-halved text-brand-cyan"></i>
                        <span>99.4% On-Time Rent Collection Across Portfolio</span>
                    </div>

                    <!-- Floating Interactive Performance Card -->
                    <div class="absolute bottom-4 left-4 right-4 rounded-2xl border border-white/80 bg-white/95 p-4 shadow-2xl shadow-slate-900/30 backdrop-blur-md sm:bottom-6 sm:left-auto sm:right-6 sm:w-[465px] sm:p-5">
                        <!-- Card Header + Interactive Portfolio Switcher -->
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                            <div>
                                <h3 class="text-xs font-extrabold text-brand-navy sm:text-sm">
                                    Live Portfolio Benchmark
                                </h3>
                                <p class="text-[10px] text-slate-500">Select asset class to preview metrics</p>
                            </div>
                            <div class="flex items-center gap-1 rounded-lg bg-slate-100 p-0.5 text-[10px] font-bold" role="tablist" aria-label="Property portfolio type">
                                <button type="button" onclick="setHeroBenchmark('condo')" id="bench-tab-condo" class="bench-tab rounded-md bg-white px-2.5 py-1 text-brand-navy shadow-xs transition">Condo</button>
                                <button type="button" onclick="setHeroBenchmark('house')" id="bench-tab-house" class="bench-tab rounded-md px-2.5 py-1 text-slate-500 hover:text-brand-navy transition">House</button>
                                <button type="button" onclick="setHeroBenchmark('multi')" id="bench-tab-multi" class="bench-tab rounded-md px-2.5 py-1 text-slate-500 hover:text-brand-navy transition">Multi-Unit</button>
                            </div>
                        </div>

                        <!-- 3 Metric Pills Row -->
                        <div class="mt-3 grid grid-cols-3 gap-2">
                            <div class="rounded-xl bg-emerald-50/90 p-2 sm:p-2.5">
                                <div class="flex items-center gap-1.5 text-emerald-600">
                                    <i class="fa-solid fa-arrow-trend-up text-xs"></i>
                                    <span id="bench-income" class="text-xs font-extrabold sm:text-sm">{{ $settings['perf_rental_income'] ?? '$3,150/mo' }}</span>
                                </div>
                                <p class="mt-0.5 text-[10px] font-medium text-slate-500">Avg Achieved Rent</p>
                            </div>

                            <div class="rounded-xl bg-sky-50/90 p-2 sm:p-2.5">
                                <div class="flex items-center gap-1.5 text-brand-cyan">
                                    <i class="fa-solid fa-circle-check text-xs"></i>
                                    <span id="bench-occupancy" class="text-xs font-extrabold sm:text-sm">{{ $settings['perf_occupancy'] ?? '100%' }}</span>
                                </div>
                                <p class="mt-0.5 text-[10px] font-medium text-slate-500">Lease Renewal Rate</p>
                            </div>

                            <div class="rounded-xl bg-blue-50/90 p-2 sm:p-2.5">
                                <div class="flex items-center gap-1.5 text-blue-600">
                                    <i class="fa-solid fa-clock text-xs"></i>
                                    <span id="bench-velocity" class="text-xs font-extrabold sm:text-sm">{{ $settings['perf_time_to_lease'] ?? '11 Days' }}</span>
                                </div>
                                <p class="mt-0.5 text-[10px] font-medium text-slate-500">Avg Time to Lease</p>
                            </div>
                        </div>

                        <!-- SVG Area Chart -->
                        <div class="mt-3">
                            <div class="h-14 w-full">
                                <svg viewBox="0 0 300 60" class="h-full w-full overflow-visible" preserveAspectRatio="none" aria-hidden="true">
                                    <defs>
                                        <linearGradient id="chartGrad" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0%" stop-color="#00AEEF" stop-opacity="0.35" />
                                            <stop offset="100%" stop-color="#00AEEF" stop-opacity="0.0" />
                                        </linearGradient>
                                    </defs>
                                    <path id="bench-chart-area" d="M0,45 Q25,35 50,40 T100,28 T150,22 T200,30 T250,15 T300,10 L300,60 L0,60 Z" fill="url(#chartGrad)" />
                                    <path id="bench-chart-line" d="M0,45 Q25,35 50,40 T100,28 T150,22 T200,30 T250,15 T300,10" fill="none" stroke="#00AEEF" stroke-width="2.5" stroke-linecap="round" />
                                </svg>
                            </div>
                            <div class="mt-1 flex justify-between text-[9px] font-semibold text-slate-400">
                                <span>Jan</span><span>Mar</span><span>May</span><span>Jul</span><span>Sep</span><span>Nov</span><span>Dec</span>
                            </div>
                        </div>

                        <!-- Recent Activity Mini Feed -->
                        <div class="mt-3 border-t border-slate-100 pt-2.5">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                Recent Leasing Execution
                            </p>
                            <div class="mt-1.5 space-y-1.5 text-[11px]">
                                <div class="flex items-center justify-between text-slate-700">
                                    <div class="flex items-center gap-1.5">
                                        <span class="flex size-4 items-center justify-center rounded-full bg-brand-cyan/15 text-brand-cyan">
                                            <i class="fa-solid fa-shield-halved text-[8px]"></i>
                                        </span>
                                        <span id="bench-act-1">Equifax 790 applicant verified (King West)</span>
                                    </div>
                                    <span class="text-[10px] text-slate-400">2h ago</span>
                                </div>
                                <div class="flex items-center justify-between text-slate-700">
                                    <div class="flex items-center gap-1.5">
                                        <span class="flex size-4 items-center justify-center rounded-full bg-emerald-100 text-emerald-600">
                                            <i class="fa-solid fa-file-circle-check text-[8px]"></i>
                                        </span>
                                        <span id="bench-act-2">OSL Lease e-signed &amp; deposit cleared</span>
                                    </div>
                                    <span class="text-[10px] text-slate-400">1d ago</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

        <!-- 5-Metric Stats Strip -->
        <div class="mt-16 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm sm:mt-20 sm:p-8">
            <div class="grid grid-cols-2 gap-6 sm:grid-cols-3 md:grid-cols-5 lg:divide-x lg:divide-slate-100">
                <div class="flex items-center gap-3.5">
                    <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                        <i class="fa-solid fa-house text-base"></i>
                    </div>
                    <div>
                        <p class="font-display text-lg font-extrabold text-brand-navy sm:text-xl">{{ $settings['hero_stat_1_val'] ?? '10K+' }}</p>
                        <p class="text-xs text-slate-500 font-medium">{{ $settings['hero_stat_1_lbl'] ?? 'Properties Leased' }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-3.5 lg:pl-6">
                    <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                        <i class="fa-solid fa-heart text-base"></i>
                    </div>
                    <div>
                        <p class="font-display text-lg font-extrabold text-brand-navy sm:text-xl">{{ $settings['hero_stat_2_val'] ?? '98%' }}</p>
                        <p class="text-xs text-slate-500 font-medium">{{ $settings['hero_stat_2_lbl'] ?? 'Owner Satisfaction' }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-3.5 lg:pl-6">
                    <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                        <i class="fa-solid fa-city text-base"></i>
                    </div>
                    <div>
                        <p class="font-display text-lg font-extrabold text-brand-navy sm:text-xl">{{ $settings['hero_stat_3_val'] ?? '160+' }}</p>
                        <p class="text-xs text-slate-500 font-medium">{{ $settings['hero_stat_3_lbl'] ?? 'Cities Covered' }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-3.5 lg:pl-6">
                    <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                        <i class="fa-solid fa-shield-halved text-base"></i>
                    </div>
                    <div>
                        <p class="font-display text-lg font-extrabold text-brand-navy sm:text-xl">{{ $settings['hero_stat_4_val'] ?? '$0 / mo' }}</p>
                        <p class="text-xs text-slate-500 font-medium">{{ $settings['hero_stat_4_lbl'] ?? 'Monthly Retainers' }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-3.5 lg:pl-6">
                    <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                        <i class="fa-solid fa-clock text-base"></i>
                    </div>
                    <div>
                        <p class="font-display text-lg font-extrabold text-brand-navy sm:text-xl">{{ $settings['hero_stat_5_val'] ?? '12–14 Days' }}</p>
                        <p class="text-xs text-slate-500 font-medium">{{ $settings['hero_stat_5_lbl'] ?? 'Avg Placement Velocity' }}</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ── SECTION 2: COMPLIANCE & 40+ PORTAL SYNDICATION TRUST STRIP ── -->
<section class="border-y border-slate-200/80 bg-[#F8FAFD] py-7">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="flex flex-col lg:flex-row items-center justify-between gap-6">
            <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-widest text-slate-500 shrink-0">
                <i class="fa-solid fa-award text-brand-cyan"></i>
                <span>Licensed, Compliant &amp; Syndicated Across</span>
            </div>
            <div class="flex flex-wrap items-center justify-center lg:justify-end gap-x-7 gap-y-3 text-xs sm:text-sm font-extrabold tracking-tight text-brand-navy/75">
                <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-scale-balanced text-brand-cyan text-xs"></i> RECO Compliant</span>
                <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-building-columns text-brand-cyan text-xs"></i> OREA &amp; FRPO Member</span>
                <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-shield-check text-brand-cyan text-xs"></i> BBB Accredited</span>
                <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-magnifying-glass-chart text-brand-cyan text-xs"></i> Equifax Verification</span>
                <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-globe text-brand-cyan text-xs"></i> MLS Realtor.ca</span>
                <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-house-signal text-brand-cyan text-xs"></i> Zillow &amp; Rentals.ca</span>
            </div>
        </div>
    </div>
</section>

<!-- ── SECTION 3: HOW HOUSING365 WORKS (4-STEP TIMELINE) ── -->
<section class="bg-white py-16 sm:py-20 lg:py-24">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end mb-12">
            <div class="max-w-3xl">
                <div class="mb-3 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                    HOW IT WORKS
                </div>
                <h2 class="font-display text-3xl font-extrabold tracking-tight text-brand-navy sm:text-4xl lg:text-[2.6rem]">
                    From Vacant Unit to Qualified Tenant in 4 Clear Steps
                </h2>
                <p class="mt-3 text-base leading-relaxed text-slate-600 sm:text-lg">
                    Zero upfront retainers and clear updates at every stage in your owner portal.
                </p>
            </div>
            <a href="{{ route('owners') }}" class="group inline-flex shrink-0 items-center gap-1.5 text-sm font-bold text-brand-cyan hover:text-brand-cyan-hover transition">
                <span>Explore Owner Hub</span>
                <i class="fa-solid fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i>
            </a>
        </div>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-4">
            <div class="relative rounded-3xl border border-slate-200/80 bg-[#F8FAFD] p-7 transition hover:-translate-y-1 hover:border-brand-cyan/40 hover:bg-white hover:shadow-xl">
                <div class="flex items-center justify-between mb-5">
                    <span class="inline-flex size-11 items-center justify-center rounded-2xl bg-brand-navy text-white font-display font-extrabold text-sm shadow-sm">01</span>
                    <span class="rounded-full bg-sky-100 px-3 py-1 text-[11px] font-bold text-brand-cyan">Day 1</span>
                </div>
                <h3 class="font-display text-lg font-extrabold text-brand-navy">Free Rent &amp; Market Analysis</h3>
                <p class="mt-2.5 text-sm leading-relaxed text-slate-600">
                    We benchmark comparable closed leases in your building and neighbourhood so your unit launches at peak market rent without sitting vacant.
                </p>
            </div>

            <div class="relative rounded-3xl border border-slate-200/80 bg-[#F8FAFD] p-7 transition hover:-translate-y-1 hover:border-brand-cyan/40 hover:bg-white hover:shadow-xl">
                <div class="flex items-center justify-between mb-5">
                    <span class="inline-flex size-11 items-center justify-center rounded-2xl bg-brand-navy text-white font-display font-extrabold text-sm shadow-sm">02</span>
                    <span class="rounded-full bg-sky-100 px-3 py-1 text-[11px] font-bold text-brand-cyan">Day 2–3</span>
                </div>
                <h3 class="font-display text-lg font-extrabold text-brand-navy">4K HDR Media &amp; 40+ Portals</h3>
                <p class="mt-2.5 text-sm leading-relaxed text-slate-600">
                    Professional photography, 3D tour production, and instant syndication across MLS Realtor.ca, Zillow, Rentals.ca, and targeted social campaigns.
                </p>
            </div>

            <div class="relative rounded-3xl border border-slate-200/80 bg-[#F8FAFD] p-7 transition hover:-translate-y-1 hover:border-brand-cyan/40 hover:bg-white hover:shadow-xl">
                <div class="flex items-center justify-between mb-5">
                    <span class="inline-flex size-11 items-center justify-center rounded-2xl bg-brand-navy text-white font-display font-extrabold text-sm shadow-sm">03</span>
                    <span class="rounded-full bg-sky-100 px-3 py-1 text-[11px] font-bold text-brand-cyan">Day 4–10</span>
                </div>
                <h3 class="font-display text-lg font-extrabold text-brand-navy">75-Point Equifax Vetting</h3>
                <p class="mt-2.5 text-sm leading-relaxed text-slate-600">
                    Private showings paired with thorough screening: Equifax credit checks, verified payroll and income, prior landlord references, and LTB/court record checks.
                </p>
            </div>

            <div class="relative rounded-3xl border border-brand-cyan/30 bg-gradient-to-br from-sky-50 to-white p-7 shadow-sm transition hover:-translate-y-1 hover:shadow-xl">
                <div class="flex items-center justify-between mb-5">
                    <span class="inline-flex size-11 items-center justify-center rounded-2xl bg-brand-cyan text-white font-display font-extrabold text-sm shadow-md shadow-brand-cyan/25">04</span>
                    <span class="rounded-full bg-emerald-100 px-3 py-1 text-[11px] font-bold text-emerald-700">Day 10–14</span>
                </div>
                <h3 class="font-display text-lg font-extrabold text-brand-navy">Legal Lease &amp; Rent Guarantee</h3>
                <p class="mt-2.5 text-sm leading-relaxed text-slate-600">
                    Compliant Ontario Standard Lease or U.S. contract e-signing, key handover, condition report, and optional up to $50,000 Rent Protection.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- ── SECTION 4: DARK NAVY CONTRAST BAND — PROTECTION & INTERACTIVE SAVINGS CALCULATOR ── -->
<section id="savings-calculator" class="relative overflow-hidden bg-[#03234B] py-16 sm:py-20 lg:py-24 text-white">
    <!-- Subtle Background Glow -->
    <div class="pointer-events-none absolute -right-32 -top-32 h-[500px] w-[500px] rounded-full bg-[#00AEEF]/15 blur-3xl" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -left-32 bottom-0 h-[400px] w-[400px] rounded-full bg-[#38BDF8]/10 blur-3xl" aria-hidden="true"></div>

    <div class="relative mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="grid grid-cols-1 items-center gap-12 lg:grid-cols-12">

            <!-- Left Column: Protection & Comparison Pitch -->
            <div class="lg:col-span-6">
                <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-[#00AEEF]/30 bg-[#00AEEF]/10 px-3.5 py-1 text-xs font-bold uppercase tracking-wider text-[#38BDF8]">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#00AEEF]"></span>
                    TRANSPARENT PRICING &amp; PROTECTION
                </div>

                <h2 class="font-display text-3xl font-extrabold tracking-tight text-white sm:text-4xl lg:text-5xl leading-[1.12]">
                    Stop Losing 8%–10% Every Month to Ongoing Retainers.
                </h2>

                <p class="mt-5 text-base leading-relaxed text-slate-300 sm:text-lg max-w-xl">
                    Traditional property managers charge ongoing monthly percentages on top of placement fees. With Housing365, you get full marketing, verified tenant screening, and compliant lease signing for a single placement fee paid only when a qualified tenant signs.
                </p>

                <!-- 3 Side-by-Side Micro Comparison Cards -->
                <div class="mt-8 grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-rose-300">DIY Landlording</p>
                        <p class="mt-1 font-display text-lg font-extrabold text-white">High Risk</p>
                        <p class="mt-1 text-xs text-slate-400">6+ weeks vacancy, fake paystubs, LTB legal gaps</p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-white/5 p-4">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-amber-300">Traditional PM</p>
                        <p class="mt-1 font-display text-lg font-extrabold text-white">8%–10% / mo</p>
                        <p class="mt-1 text-xs text-slate-400">Recurring monthly fee + 1 month placement markup</p>
                    </div>
                    <div class="rounded-2xl border border-[#00AEEF]/60 bg-[#00AEEF]/15 p-4 shadow-lg shadow-[#00AEEF]/10">
                        <p class="text-[11px] font-bold uppercase tracking-wider text-[#38BDF8]">Housing365</p>
                        <p class="mt-1 font-display text-lg font-extrabold text-white">$0 / month</p>
                        <p class="mt-1 text-xs text-sky-100">One-time success fee + Tenant Replacement Guarantee</p>
                    </div>
                </div>

                <div class="mt-8 flex flex-wrap items-center gap-4">
                    <a href="{{ route('pricing') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/20 bg-white/10 px-6 py-3.5 text-sm font-bold text-white hover:bg-white/20 transition">
                        <span>View Full Fee Schedule</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                    <a href="{{ url('/services/rent-guarantee') }}" class="inline-flex items-center gap-2 text-sm font-bold text-[#38BDF8] hover:text-white transition">
                        <i class="fa-solid fa-umbrella"></i>
                        <span>Explore $50,000 Rent Guarantee &rarr;</span>
                    </a>
                </div>
            </div>

            <!-- Right Column: Interactive Leasing ROI & Savings Calculator -->
            <div class="lg:col-span-6">
                <div class="rounded-3xl border border-white/15 bg-white p-6 sm:p-8 text-slate-800 shadow-2xl">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-wider text-brand-cyan">Interactive Calculator</span>
                            <h3 class="font-display text-xl font-extrabold text-brand-navy">Leasing Fee &amp; Annual Savings Estimator</h3>
                        </div>
                        <div class="inline-flex rounded-xl bg-slate-100 p-1 text-xs font-bold">
                            <button type="button" onclick="setCalcYears(1)" id="calc-yr-1" class="rounded-lg bg-brand-navy px-3 py-1.5 text-white shadow-xs transition">1 Year</button>
                            <button type="button" onclick="setCalcYears(2)" id="calc-yr-2" class="rounded-lg px-3 py-1.5 text-slate-600 hover:text-brand-navy transition">2 Years</button>
                        </div>
                    </div>

                    <!-- Monthly Rent Slider -->
                    <div class="mt-6">
                        <div class="flex items-center justify-between mb-2">
                            <label for="calc-rent-slider" class="text-sm font-bold text-brand-navy">Estimated Monthly Rent</label>
                            <span id="calc-rent-display" class="font-display text-2xl font-extrabold text-brand-cyan">$2,800<span class="text-xs font-semibold text-slate-400">/mo</span></span>
                        </div>
                        <input id="calc-rent-slider" type="range" min="1200" max="8000" step="50" value="2800"
                               oninput="updateSavingsCalc(this.value)"
                               class="w-full h-2.5 bg-slate-200 rounded-lg appearance-none cursor-pointer accent-[#00AEEF]">
                        <div class="mt-1.5 flex justify-between text-[11px] font-semibold text-slate-400">
                            <span>$1,200</span>
                            <span>$3,500</span>
                            <span>$5,500</span>
                            <span>$8,000+</span>
                        </div>
                    </div>

                    <!-- Breakdown Grid -->
                    <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Traditional PM (1 mo + 8%/mo)</span>
                            <p id="calc-trad-cost" class="mt-1 font-display text-2xl font-extrabold text-slate-700">$5,488</p>
                            <p id="calc-trad-note" class="mt-0.5 text-xs text-slate-500">Over 12 months ($224/mo ongoing fee)</p>
                        </div>

                        <div class="rounded-2xl border border-brand-cyan/30 bg-sky-50/70 p-4">
                            <span class="text-[11px] font-bold uppercase tracking-wider text-brand-cyan">Housing365 Success-Fee Only</span>
                            <p id="calc-h365-cost" class="mt-1 font-display text-2xl font-extrabold text-brand-navy">$2,800</p>
                            <p class="mt-0.5 text-xs text-slate-600">$0 upfront &bull; $0 monthly management fee</p>
                        </div>
                    </div>

                    <!-- Highlighted Net Savings Box -->
                    <div class="mt-5 flex flex-col sm:flex-row items-center justify-between gap-4 rounded-2xl bg-emerald-50 border border-emerald-200 p-4 sm:p-5">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 block">Your Net Savings with Housing365</span>
                            <span id="calc-net-savings" class="font-display text-3xl font-extrabold text-emerald-600">$2,688</span>
                            <span id="calc-savings-pct" class="ml-1.5 text-xs font-bold text-emerald-700">(49% saved)</span>
                        </div>
                        <a href="{{ url('/contact?type=owner') }}" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan px-6 py-3.5 text-xs font-bold uppercase tracking-wider text-white shadow-md shadow-brand-cyan/25 hover:bg-brand-cyan-hover transition shrink-0">
                            <span>Get Free Rent Analysis</span>
                            <i class="fa-solid fa-arrow-right text-[10px]"></i>
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- ── SECTION 5: COMPLETE LEASING & PROPERTY MANAGEMENT SOLUTIONS (8 SERVICES) ── -->
<section class="bg-white py-16 sm:py-20 lg:py-24">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <!-- Section Header -->
        <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div class="max-w-3xl">
                <div class="mb-3 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                    FOR PROPERTY OWNERS
                </div>
                <h2 class="font-display text-3xl font-extrabold tracking-tight text-brand-navy sm:text-4xl lg:text-[2.6rem]">
                    Complete Leasing &amp; Property Management Solutions
                </h2>
                <p class="mt-4 text-base leading-relaxed text-slate-600 sm:text-lg">
                    We handle marketing, tenant screening, lease signing, and rent protection so you get qualified tenants, faster lease-ups, and stronger rental returns.
                </p>
            </div>

            <a href="{{ route('services') }}" class="group inline-flex shrink-0 items-center gap-1.5 text-sm font-bold text-brand-cyan transition hover:text-brand-cyan-hover">
                <span>Explore All 14 Services</span>
                <i class="fa-solid fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i>
            </a>
        </div>

        <!-- 8-Service Cards Grid -->
        <div class="mt-12 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($services as $s)
                <a href="{{ url('/services/' . $s->slug) }}" class="group relative flex flex-col justify-between rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-brand-cyan/40 hover:shadow-xl hover:shadow-brand-cyan/10">
                    <div>
                        <div class="flex size-12 items-center justify-center rounded-xl bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20 transition-colors group-hover:bg-brand-cyan group-hover:text-white">
                            @if(str_contains($s->slug, 'placement'))
                                <i class="fa-solid fa-house text-xl"></i>
                            @elseif(str_contains($s->slug, 'leasing'))
                                <i class="fa-solid fa-clipboard-check text-xl"></i>
                            @elseif(str_contains($s->slug, 'screening'))
                                <i class="fa-solid fa-shield-halved text-xl"></i>
                            @elseif(str_contains($s->slug, 'guarantee'))
                                <i class="fa-solid fa-umbrella text-xl"></i>
                            @elseif(str_contains($s->slug, 'insurance'))
                                <i class="fa-solid fa-shield text-xl"></i>
                            @elseif(str_contains($s->slug, 'guarantor'))
                                <i class="fa-solid fa-user-check text-xl"></i>
                            @elseif(str_contains($s->slug, 'preparation'))
                                <i class="fa-solid fa-wand-magic-sparkles text-xl"></i>
                            @else
                                <i class="fa-solid fa-display text-xl"></i>
                            @endif
                        </div>
                        <h3 class="mt-5 text-lg font-extrabold text-brand-navy group-hover:text-brand-cyan transition-colors">
                            {{ $s->title }}
                        </h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">
                            {{ $s->short_description }}
                        </p>
                    </div>

                    <div class="mt-6 pt-4 border-t border-slate-100/80">
                        <span class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-cyan transition group-hover:text-brand-cyan-hover">
                            <span>Explore {{ $s->title }}</span>
                            <i class="fa-solid fa-arrow-right text-[10px] transition-transform group-hover:translate-x-1"></i>
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>

<!-- ── SECTION 6: MAXIMIZE RENTAL VALUE WITH A TRUSTED PARTNER ── -->
<section class="relative overflow-hidden bg-[#F8FAFD] py-16 sm:py-20 lg:py-24 border-y border-slate-100">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-12 lg:gap-8">

            <!-- Left Column: Interactive Video Player -->
            <div class="relative lg:col-span-5">
                @include('partials.owner-video-player')
            </div>

            <!-- Center Column: Text & Checklist -->
            <div class="lg:col-span-4 lg:pl-2">
                <div class="mb-3 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                    {{ $settings['owner_val_eyebrow'] ?? 'OWNERS' }}
                </div>

                <h2 class="font-display text-3xl font-extrabold tracking-tight text-brand-navy sm:text-4xl">
                    {{ $settings['owner_val_title'] ?? 'Maximize Rental Value with a Trusted Partner' }}
                </h2>

                <p class="mt-4 text-sm leading-relaxed text-slate-600 sm:text-base">
                    {{ $settings['owner_val_desc'] ?? 'From single-family homes to multi-unit buildings, we help landlords and institutional owners achieve higher returns with less stress.' }}
                </p>

                <!-- Checklist -->
                <div class="mt-6 space-y-3">
                    <div class="flex items-center gap-3">
                        <div class="flex size-5 shrink-0 items-center justify-center rounded-full bg-brand-cyan text-white shadow-sm">
                            <i class="fa-solid fa-check text-[10px]"></i>
                        </div>
                        <span class="text-sm font-semibold text-slate-700">Data-driven pricing and market insights</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="flex size-5 shrink-0 items-center justify-center rounded-full bg-brand-cyan text-white shadow-sm">
                            <i class="fa-solid fa-check text-[10px]"></i>
                        </div>
                        <span class="text-sm font-semibold text-slate-700">Professional 4K marketing and private showings</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="flex size-5 shrink-0 items-center justify-center rounded-full bg-brand-cyan text-white shadow-sm">
                            <i class="fa-solid fa-check text-[10px]"></i>
                        </div>
                        <span class="text-sm font-semibold text-slate-700">75-point Equifax &amp; payroll tenant screening</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="flex size-5 shrink-0 items-center justify-center rounded-full bg-brand-cyan text-white shadow-sm">
                            <i class="fa-solid fa-check text-[10px]"></i>
                        </div>
                        <span class="text-sm font-semibold text-slate-700">Live showing logs and transparent reporting</span>
                    </div>
                </div>

                <!-- CTA -->
                <div class="mt-8">
                    <a href="{{ route('contact') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan px-7 py-3.5 text-sm font-bold text-white shadow-lg shadow-brand-cyan/25 transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand-cyan-hover">
                        <span>Talk to an Expert</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                </div>
            </div>

            <!-- Right Column: 3 Vertical Metric Cards -->
            <div class="space-y-4 lg:col-span-3">
                <div class="flex items-center gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:shadow-md">
                    <div class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                        <i class="fa-solid fa-rocket text-2xl"></i>
                    </div>
                    <div>
                        <p class="font-display text-2xl font-extrabold text-brand-navy sm:text-3xl">{{ $settings['owner_metric_1_val'] ?? '30%' }}</p>
                        <p class="text-xs font-semibold text-slate-500">{{ $settings['owner_metric_1_lbl'] ?? 'Faster Lease-Up' }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:shadow-md">
                    <div class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                        <i class="fa-solid fa-arrow-trend-up text-2xl"></i>
                    </div>
                    <div>
                        <p class="font-display text-2xl font-extrabold text-brand-navy sm:text-3xl">{{ $settings['owner_metric_2_val'] ?? '15%' }}</p>
                        <p class="text-xs font-semibold text-slate-500">{{ $settings['owner_metric_2_lbl'] ?? 'Higher Rental Value' }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-4 rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm transition hover:shadow-md">
                    <div class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                        <i class="fa-solid fa-award text-2xl"></i>
                    </div>
                    <div>
                        <p class="font-display text-2xl font-extrabold text-brand-navy sm:text-3xl">{{ $settings['owner_metric_3_val'] ?? '98%' }}</p>
                        <p class="text-xs font-semibold text-slate-500">{{ $settings['owner_metric_3_lbl'] ?? 'Owner Satisfaction' }}</p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- ── SECTION 7: FIND A HOME YOU'LL LOVE (FOR TENANTS WITH FUNCTIONAL SEARCH) ── -->
<section class="bg-white py-16 sm:py-20 lg:py-24">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="grid grid-cols-1 items-center gap-12 lg:grid-cols-12 lg:gap-10">

            <!-- Left Column: Copy & Actions -->
            <div class="lg:col-span-6">
                <div class="mb-3 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                    {{ $settings['tenant_eyebrow'] ?? 'FOR TENANTS' }}
                </div>

                <h2 class="font-display text-3xl font-extrabold tracking-tight text-brand-navy sm:text-4xl lg:text-5xl">
                    {{ $settings['tenant_title'] ?? "Find a Home You'll Love" }}
                </h2>

                <p class="mt-4 max-w-xl text-base leading-relaxed text-slate-600 sm:text-lg">
                    {{ $settings['tenant_desc'] ?? 'Explore verified rental apartments, condos, and homes across Canada and the United States. Zero fake listings, fast digital applications, and clear communication.' }}
                </p>

                <!-- Action Buttons -->
                <div class="mt-8 flex flex-wrap items-center gap-4">
                    <a href="{{ route('properties.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-brand-cyan/25 transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand-cyan-hover">
                        <span>Browse Rentals</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>

                    <a href="{{ route('properties.map') }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-brand-cyan/30 bg-sky-50 px-6 py-3.5 text-sm font-bold text-brand-cyan shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand-cyan hover:text-white">
                        <i class="fa-solid fa-map-location-dot text-xs"></i>
                        <span>Rental Map</span>
                    </a>

                    <a href="{{ route('tenants') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-6 py-3.5 text-sm font-bold text-brand-navy shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:bg-slate-50">
                        Tenant Hub
                    </a>
                </div>

                <!-- 3 Pillars -->
                <div class="mt-10 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="flex items-start gap-3">
                        <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                            <i class="fa-solid fa-shield-halved text-base"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-brand-navy">Verified Listings</p>
                            <p class="text-[11px] text-slate-500">100% genuine properties</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                            <i class="fa-solid fa-file-circle-check text-base"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-brand-navy">Easy Applications</p>
                            <p class="text-[11px] text-slate-500">Decisions within 24–48 hrs</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                            <i class="fa-solid fa-headset text-base"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-brand-navy">Responsive Support</p>
                            <p class="text-[11px] text-slate-500">Tour to move-in care</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Photo with Functional Rental Search Card Overlay -->
            <div class="relative lg:col-span-6">
                <div class="relative aspect-[16/11] w-full overflow-hidden rounded-3xl shadow-xl shadow-slate-900/10 sm:aspect-[16/10]">
                    <img src="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?w=1200&auto=format&fit=crop&q=80"
                         alt="Bright modern rental residence interior offered by Housing365"
                         loading="lazy"
                         decoding="async"
                         width="600"
                         height="400"
                         class="w-full h-full object-cover object-center">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/60 via-transparent to-transparent"></div>

                    <!-- Floating Property Search Box -->
                    <div class="absolute inset-x-4 bottom-4 rounded-2xl border border-white/40 bg-white/95 p-3.5 shadow-2xl backdrop-blur-md sm:inset-x-6 sm:bottom-6 sm:p-4">
                        <!-- Interactive Property Type Quick-Filter Tabs -->
                        <div class="flex flex-wrap items-center gap-1.5 pb-2.5" role="group" aria-label="Filter by property type">
                            <button type="button" onclick="setHomeSearchType('', this)" class="home-type-btn rounded-lg px-3 py-1 text-xs font-bold bg-brand-cyan text-white shadow-xs transition">
                                All Rentals
                            </button>
                            <button type="button" onclick="setHomeSearchType('Condo', this)" class="home-type-btn rounded-lg px-3 py-1 text-xs font-bold text-slate-600 hover:bg-slate-100 transition">
                                Condos
                            </button>
                            <button type="button" onclick="setHomeSearchType('Apartment', this)" class="home-type-btn rounded-lg px-3 py-1 text-xs font-bold text-slate-600 hover:bg-slate-100 transition">
                                Apartments
                            </button>
                            <button type="button" onclick="setHomeSearchType('House', this)" class="home-type-btn rounded-lg px-3 py-1 text-xs font-bold text-slate-600 hover:bg-slate-100 transition">
                                Houses
                            </button>
                        </div>

                        <!-- Search Bar Form -->
                        <form action="{{ route('properties.index') }}" method="GET" class="flex items-center gap-2">
                            <input type="hidden" name="property_type" id="home-search-type" value="">
                            <div class="relative flex-1">
                                <input type="text" name="city" aria-label="Search by city, neighbourhood or postal code" placeholder="Search city (e.g. Toronto, Vancouver, Miami)..." class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs text-brand-navy placeholder-slate-400 outline-none ring-brand-cyan transition focus:border-brand-cyan focus:ring-2 sm:text-sm">
                            </div>
                            <button type="submit" aria-label="Search properties" class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-cyan text-white shadow-md shadow-brand-cyan/25 transition hover:bg-brand-cyan-hover sm:size-11">
                                <i class="fa-solid fa-magnifying-glass text-sm"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- ── SECTION 8: EXPLORE RENTAL PROPERTIES ACROSS CANADA & THE US (4 FEATURED CARDS) ── -->
<section class="bg-[#F8FAFD] py-16 sm:py-20 lg:py-24 border-t border-slate-100">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">

        <!-- Section Header -->
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <div class="mb-2 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                    FEATURED RENTAL PROPERTIES
                </div>
                <h2 class="font-display text-3xl font-extrabold tracking-tight text-brand-navy sm:text-4xl">
                    Explore Rental Properties Across Canada &amp; the US
                </h2>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ route('properties.map') }}" class="group inline-flex items-center gap-1.5 rounded-xl border border-brand-cyan/30 bg-sky-50 px-4 py-2.5 text-xs font-bold text-brand-cyan shadow-sm transition hover:bg-brand-cyan hover:text-white">
                    <i class="fa-solid fa-map-location-dot text-xs"></i>
                    <span>Explore Map</span>
                </a>
                <a href="{{ route('properties.index') }}" class="group inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-brand-navy shadow-sm transition hover:border-brand-cyan/40 hover:bg-slate-50">
                    <span>View All Properties</span>
                    <i class="fa-solid fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i>
                </a>
            </div>
        </div>

        <!-- 4 Cards Grid -->
        <div class="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($featuredProperties as $p)
                @php
                    $photoCount = count($p->all_public_images ?? []);
                @endphp
                <div class="group flex flex-col justify-between overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-brand-cyan/30 hover:shadow-xl hover:shadow-slate-200/60">
                    <!-- Image & Badges -->
                    <div class="relative aspect-[4/3] w-full overflow-hidden bg-slate-100">
                        <a href="{{ route('properties.show', $p->slug) }}" class="block w-full h-full">
                            <img src="{{ $p->primary_image_url }}"
                                 alt="{{ $p->title }}"
                                 loading="lazy"
                                 decoding="async"
                                 width="400"
                                 height="300"
                                 onerror="this.onerror=null; this.src='/city-placeholder-c.svg';"
                                 class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                        </a>

                        <!-- Location & Type Badges -->
                        <div class="absolute left-3 top-3 flex flex-wrap gap-1.5 pointer-events-none">
                            <span class="rounded-md bg-brand-navy/90 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-white shadow-sm backdrop-blur-sm">
                                {{ $p->property_type }}
                            </span>
                            <span class="rounded-md bg-brand-cyan/95 px-2.5 py-1 text-[11px] font-bold text-white shadow-sm backdrop-blur-sm">
                                {{ $p->city }}, {{ $p->state }}
                            </span>
                        </div>

                        <!-- Working Save / Heart Button -->
                        <button type="button"
                                onclick="window.Housing365Favorites && window.Housing365Favorites.toggle({{ $p->id }})"
                                data-favorite-id="{{ $p->id }}"
                                aria-label="Save {{ $p->title }}"
                                aria-pressed="false"
                                class="absolute right-3 top-3 flex size-8 items-center justify-center rounded-full bg-black/40 text-white backdrop-blur-sm transition hover:bg-black/65">
                            <i class="fa-regular fa-heart text-xs"></i>
                        </button>

                        <!-- Photo Count Pill -->
                        @if($photoCount > 1)
                            <span class="absolute bottom-3 left-3 rounded-lg bg-slate-950/75 px-2 py-1 text-[10px] font-bold text-white backdrop-blur-sm flex items-center gap-1 pointer-events-none">
                                <i class="fa-regular fa-images text-brand-cyan"></i> {{ $photoCount }}
                            </span>
                        @endif

                        <!-- Verified Badge -->
                        <span class="absolute bottom-3 right-3 rounded-lg bg-white/95 px-2 py-1 text-[10px] font-bold text-emerald-700 backdrop-blur-sm flex items-center gap-1 shadow-xs pointer-events-none">
                            <i class="fa-solid fa-circle-check text-emerald-500"></i> Verified
                        </span>
                    </div>

                    <!-- Card Body -->
                    <div class="p-4 sm:p-5 flex-grow flex flex-col justify-between">
                        <div>
                            <div class="flex items-baseline justify-between gap-2">
                                <div class="flex items-baseline gap-1">
                                    <span class="font-display text-xl font-extrabold text-brand-navy">
                                        ${{ number_format($p->price, 0) }}
                                    </span>
                                    <span class="text-xs text-slate-500">/ {{ $p->price_frequency ?? 'month' }}</span>
                                </div>
                                <span class="text-[11px] font-bold text-emerald-600">{{ $p->status }}</span>
                            </div>

                            <h3 class="mt-1.5 text-sm font-extrabold text-brand-navy truncate group-hover:text-brand-cyan transition-colors">
                                <a href="{{ route('properties.show', $p->slug) }}">{{ $p->title }}</a>
                            </h3>
                        </div>

                        <div>
                            <!-- Specs -->
                            <div class="mt-4 flex items-center gap-3 text-xs text-slate-600 font-medium border-t border-slate-100 pt-3">
                                <span class="flex items-center gap-1">
                                    <i class="fa-solid fa-bed text-brand-cyan text-[11px]"></i>
                                    {{ $p->bedrooms }} {{ $p->bedrooms == 1 ? 'Bed' : 'Beds' }}
                                </span>
                                <span class="text-slate-300">&bull;</span>
                                <span class="flex items-center gap-1">
                                    <i class="fa-solid fa-bath text-brand-cyan text-[11px]"></i>
                                    {{ $p->bathrooms }} {{ $p->bathrooms == 1 ? 'Bath' : 'Baths' }}
                                </span>
                                <span class="text-slate-300">&bull;</span>
                                <span class="flex items-center gap-1">
                                    <i class="fa-solid fa-ruler-combined text-brand-cyan text-[11px]"></i>
                                    {{ number_format($p->sqft ?? 850) }} sqft
                                </span>
                            </div>

                            <!-- Link -->
                            <div class="mt-4">
                                <a href="{{ route('properties.show', $p->slug) }}" class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-slate-50 py-2.5 text-xs font-bold text-brand-navy transition group-hover:bg-brand-cyan group-hover:text-white">
                                    <span>View Suite Details</span>
                                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

    </div>
</section>

<!-- ── SECTION 9: RENTAL PROPERTIES IN MAJOR CITIES (6 CITY CARDS) ── -->
<section class="bg-white py-16 sm:py-20 lg:py-24">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">

        <!-- Section Header -->
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <div class="mb-2 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                    ACROSS CANADA &amp; THE UNITED STATES
                </div>
                <h2 class="font-display text-3xl font-extrabold tracking-tight text-brand-navy sm:text-4xl">
                    Rental Properties in Major Cities
                </h2>
            </div>

            <a href="{{ route('locations') }}" class="group inline-flex shrink-0 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-brand-navy shadow-sm transition hover:border-brand-cyan/40 hover:bg-slate-50">
                <span>View All Cities</span>
                <i class="fa-solid fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i>
            </a>
        </div>

        <!-- 6 City Cards Grid -->
        <div class="mt-10 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
            @foreach($cities as $c)
                <a href="{{ route('properties.index', ['city' => $c->name]) }}" class="group relative aspect-[3/4] overflow-hidden rounded-2xl bg-slate-900 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-xl">
                    <img src="{{ $c->image }}"
                         alt="{{ $c->name }} rental properties"
                         loading="lazy"
                         decoding="async"
                         width="300"
                         height="400"
                         onerror="this.onerror=null; this.src='https://images.unsplash.com/photo-1517090504586-fde19ea6066f?w=800&auto=format&fit=crop&q=80';"
                         class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 via-slate-950/20 to-transparent transition-opacity group-hover:opacity-90"></div>

                    <div class="absolute inset-x-0 bottom-0 p-4">
                        <p class="font-display text-base font-extrabold text-white transition-transform duration-300 group-hover:-translate-y-0.5 sm:text-lg">
                            {{ $c->name }}
                        </p>
                        <p class="text-xs text-white/75">
                            {{ $c->province_or_state }}
                        </p>
                        <span class="mt-2 inline-flex items-center gap-1 text-[10px] font-bold uppercase tracking-wider text-[#38BDF8] opacity-0 group-hover:opacity-100 transition-opacity">
                            Explore <i class="fa-solid fa-arrow-right text-[9px]"></i>
                        </span>
                    </div>
                </a>
            @endforeach
        </div>

    </div>
</section>

<!-- ── SECTION 10: VERIFIED LANDLORD & RESIDENT REVIEWS ── -->
@php
    $displayReviews = isset($testimonials) && $testimonials->isNotEmpty()
        ? $testimonials->map(fn ($t) => [
            'name' => $t->name,
            'role' => trim(($t->role ?? 'Property Owner') . (!empty($t->location) ? ' • ' . $t->location : '')),
            'content' => $t->content,
            'rating' => $t->rating ?? 5,
            'metric' => 'Verified Client',
        ])
        : collect([
            [
                'name' => 'David K.',
                'role' => 'Landlord of 3 Units • Downtown Toronto',
                'content' => 'My previous broker had my 2-bedroom King West condo listed for 45 days with zero signed offers. Housing365 reshot the unit with HDR media and placed a vetted tenant with a 790 Equifax score in 9 days at $3,100/mo.',
                'rating' => 5,
                'metric' => 'Leased in 9 Days',
            ],
            [
                'name' => 'Elena R.',
                'role' => 'Multi-Unit Owner • Oakville, ON',
                'content' => 'As a busy physician, I do not have time to vet dozens of random classified messages. Housing365 handles showings, payroll checks, and compliant OSL leases smoothly with zero monthly retainers.',
                'rating' => 5,
                'metric' => '100% On-Time Rent',
            ],
            [
                'name' => 'Marcus T.',
                'role' => 'Portfolio Investor • Mississauga & Calgary',
                'content' => 'Switching from a 10% monthly property manager to Housing365 saved over $4,800 across my portfolio in the first year while actually speeding up lease-up velocity.',
                'rating' => 5,
                'metric' => '$4,800+ Saved/Yr',
            ],
        ]);
@endphp
<section class="bg-[#F8FAFD] py-16 sm:py-20 lg:py-24 border-t border-slate-100">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end mb-12">
            <div class="max-w-2xl">
                <div class="mb-2 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                    CLIENT TESTIMONIALS
                </div>
                <h2 class="font-display text-3xl font-extrabold tracking-tight text-brand-navy sm:text-4xl">
                    Trusted by Landlords &amp; Investors Across North America
                </h2>
            </div>

            <div class="flex flex-wrap items-center gap-3">
                <div class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-brand-navy shadow-xs">
                    <span class="flex text-amber-400" aria-hidden="true"><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i></span>
                    <span>4.9 / 5 Google &amp; Trustpilot</span>
                </div>
                <a href="{{ route('reviews') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-brand-cyan hover:border-brand-cyan/40 transition">
                    <span>All Reviews</span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
            @foreach($displayReviews as $rev)
                <div class="flex flex-col justify-between rounded-3xl border border-slate-200/80 bg-white p-7 shadow-sm transition hover:-translate-y-1 hover:shadow-xl">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex text-amber-400 text-xs space-x-1" aria-label="{{ $rev['rating'] }} out of 5 stars">
                                @for($i = 0; $i < $rev['rating']; $i++)
                                    <i class="fa-solid fa-star"></i>
                                @endfor
                            </div>
                            <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-bold text-emerald-700">
                                {{ $rev['metric'] }}
                            </span>
                        </div>
                        <p class="text-sm leading-relaxed text-slate-700 italic">"{{ $rev['content'] }}"</p>
                    </div>
                    <div class="mt-6 flex items-center gap-3 border-t border-slate-100 pt-4">
                        <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-navy text-sm font-bold text-white">
                            {{ strtoupper(substr($rev['name'], 0, 1)) }}
                        </div>
                        <div>
                            <p class="text-sm font-extrabold text-brand-navy">{{ $rev['name'] }}</p>
                            <p class="text-xs text-slate-500">{{ $rev['role'] }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- ── SECTION 11: FREQUENTLY ASKED QUESTIONS ACCORDION ── -->
@php
    $displayFaqs = isset($faqs) && $faqs->isNotEmpty()
        ? $faqs
        : collect([
            (object)['question' => 'Do you charge a monthly management percentage?', 'answer' => 'No. Housing365 is a full-service leasing platform with zero recurring monthly retainers. You pay our one-time leasing success fee only after a qualified tenant signs the lease.'],
            (object)['question' => 'How quickly can Housing365 lease my property?', 'answer' => 'Our average time-to-lease across Toronto, the GTA, and major North American hubs is 12–14 days, driven by accurate market pricing, 4K HDR media, and syndication across 40+ rental channels.'],
            (object)['question' => 'What is included in your 75-point tenant screening?', 'answer' => 'Every applicant undergoes Equifax credit verification, bank-verified payroll and employment checks, prior landlord audits, identity fraud validation, and Landlord & Tenant Board / public court registry searches.'],
            (object)['question' => 'When do I pay the leasing success fee?', 'answer' => 'The fee is only invoiced once the lease is signed and the tenant submits first month’s rent and deposit, so you never pay out of pocket for an unleased unit.'],
        ]);
@endphp
<section class="bg-white py-16 sm:py-20 lg:py-24 border-t border-slate-100">
    <div class="mx-auto w-full max-w-5xl px-4 sm:px-8">
        <div class="text-center mb-12">
            <div class="mb-3 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                COMMON QUESTIONS
            </div>
            <h2 class="font-display text-3xl font-extrabold tracking-tight text-brand-navy sm:text-4xl">
                Frequently Asked Questions
            </h2>
            <p class="mt-3 text-sm sm:text-base text-slate-600">
                Clear answers on pricing, Equifax screening, legal leases, and rent protection.
            </p>
        </div>

        <div class="space-y-3" id="home-faq-list">
            @foreach($displayFaqs as $idx => $faq)
                <div class="rounded-2xl border border-slate-200/90 bg-[#F8FAFD] transition hover:border-brand-cyan/40">
                    <button type="button"
                            onclick="toggleHomeFaq({{ $idx }})"
                            aria-expanded="{{ $idx === 0 ? 'true' : 'false' }}"
                            aria-controls="home-faq-panel-{{ $idx }}"
                            id="home-faq-btn-{{ $idx }}"
                            class="flex w-full items-center justify-between gap-4 px-6 py-5 text-left">
                        <span class="font-display text-sm sm:text-base font-bold text-brand-navy">{{ $faq->question }}</span>
                        <span id="home-faq-icon-{{ $idx }}" class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-white text-brand-cyan shadow-xs transition-transform {{ $idx === 0 ? 'rotate-180' : '' }}">
                            <i class="fa-solid fa-chevron-down text-xs"></i>
                        </span>
                    </button>
                    <div id="home-faq-panel-{{ $idx }}" class="{{ $idx === 0 ? '' : 'hidden' }} px-6 pb-5 text-sm leading-relaxed text-slate-600">
                        {{ $faq->answer }}
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- ── SECTION 12: CALL TO ACTION BANNER (NAVY GRADIENT + CYAN ACCENT) ── -->
<section class="py-16 sm:py-20 lg:py-24 bg-[#F8FAFD] border-t border-slate-100">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#03234B] via-[#062C5C] to-[#0D3261] p-8 sm:p-14 lg:p-16 shadow-2xl flex flex-col md:flex-row items-center justify-between gap-8 text-white">
            <div class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full bg-[#00AEEF]/20 blur-3xl" aria-hidden="true"></div>

            <div class="relative max-w-2xl">
                <div class="mb-3 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-[#38BDF8]">
                    <span class="size-2 rounded-full bg-[#00AEEF] animate-pulse"></span>
                    {{ $settings['cta_banner_eyebrow'] ?? 'GET STARTED TODAY' }}
                </div>

                <h2 class="font-display text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white">
                    {{ $settings['cta_banner_title'] ?? "Let's Make Your Rental Property a Success" }}
                </h2>

                <p class="mt-4 text-base sm:text-lg text-slate-300">
                    {{ $settings['cta_banner_desc'] ?? 'Request a complimentary rent valuation or connect with our dedicated leasing team today with zero upfront obligations.' }}
                </p>
            </div>

            <div class="relative flex flex-col sm:flex-row items-center gap-3 shrink-0 w-full md:w-auto">
                <a href="{{ $settings['cta_banner_button_link'] ?? url('/contact?type=owner') }}" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan px-8 py-4 text-sm sm:text-base font-bold text-white shadow-lg shadow-brand-cyan/30 transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand-cyan-hover">
                    <span>{{ $settings['cta_banner_button_text'] ?? 'Talk to an Expert' }}</span>
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                </a>
                <a href="{{ route('properties.index') }}" class="w-full sm:w-auto inline-flex items-center justify-center rounded-xl border border-white/25 bg-white/10 px-6 py-4 text-sm font-bold text-white hover:bg-white/20 transition">
                    Browse Rentals
                </a>
            </div>
        </div>
    </div>
</section>

@push('scripts')
<script>
// 1. Hero Portfolio Benchmark Switcher
const HERO_BENCHMARKS = {
    condo: {
        income: '{{ $settings['perf_rental_income'] ?? '$3,150/mo' }}',
        occupancy: '{{ $settings['perf_occupancy'] ?? '100%' }}',
        velocity: '{{ $settings['perf_time_to_lease'] ?? '11 Days' }}',
        area: 'M0,45 Q25,35 50,40 T100,28 T150,22 T200,30 T250,15 T300,10 L300,60 L0,60 Z',
        line: 'M0,45 Q25,35 50,40 T100,28 T150,22 T200,30 T250,15 T300,10',
        act1: 'Equifax 790 applicant verified (King West)',
        act2: 'OSL Lease e-signed & deposit cleared'
    },
    house: {
        income: '$4,400/mo',
        occupancy: '99.6%',
        velocity: '13 Days',
        area: 'M0,48 Q30,38 60,34 T120,25 T180,18 T240,14 T300,8 L300,60 L0,60 Z',
        line: 'M0,48 Q30,38 60,34 T120,25 T180,18 T240,14 T300,8',
        act1: 'Family corporate relocation approved (Oakville)',
        act2: 'Rent Guarantee $50K coverage activated'
    },
    multi: {
        income: '$24,800/mo',
        occupancy: '99.1%',
        velocity: '14 Days',
        area: 'M0,50 Q40,42 80,36 T150,26 T220,16 T260,12 T300,6 L300,60 L0,60 Z',
        line: 'M0,50 Q40,42 80,36 T150,26 T220,16 T260,12 T300,6',
        act1: '8-unit lease-up completed 3 weeks early',
        act2: 'Monthly owner yield report published'
    }
};

function setHeroBenchmark(key) {
    const data = HERO_BENCHMARKS[key];
    if (!data) return;
    document.getElementById('bench-income').textContent = data.income;
    document.getElementById('bench-occupancy').textContent = data.occupancy;
    document.getElementById('bench-velocity').textContent = data.velocity;
    document.getElementById('bench-chart-area').setAttribute('d', data.area);
    document.getElementById('bench-chart-line').setAttribute('d', data.line);
    document.getElementById('bench-act-1').textContent = data.act1;
    document.getElementById('bench-act-2').textContent = data.act2;

    ['condo', 'house', 'multi'].forEach(k => {
        const el = document.getElementById('bench-tab-' + k);
        if (!el) return;
        if (k === key) {
            el.className = 'bench-tab rounded-md bg-white px-2.5 py-1 text-brand-navy shadow-xs transition';
        } else {
            el.className = 'bench-tab rounded-md px-2.5 py-1 text-slate-500 hover:text-brand-navy transition';
        }
    });
}

// 2. Interactive Savings Calculator
let calcYears = 1;
let calcRent = 2800;

function formatCurrency(num) {
    return '$' + Math.round(num).toLocaleString('en-US');
}

function renderSavingsCalc() {
    const months = calcYears * 12;
    const traditionalMonthlyFee = calcRent * 0.08 * months;
    const traditionalPlacement = calcRent;
    const traditionalTotal = traditionalPlacement + traditionalMonthlyFee;
    const h365Total = calcRent;
    const savings = Math.max(0, traditionalTotal - h365Total);
    const pct = traditionalTotal > 0 ? Math.round((savings / traditionalTotal) * 100) : 0;

    document.getElementById('calc-rent-display').innerHTML = formatCurrency(calcRent) + '<span class="text-xs font-semibold text-slate-400">/mo</span>';
    document.getElementById('calc-trad-cost').textContent = formatCurrency(traditionalTotal);
    document.getElementById('calc-trad-note').textContent = 'Over ' + months + ' months (' + formatCurrency(calcRent * 0.08) + '/mo ongoing fee)';
    document.getElementById('calc-h365-cost').textContent = formatCurrency(h365Total);
    document.getElementById('calc-net-savings').textContent = formatCurrency(savings);
    document.getElementById('calc-savings-pct').textContent = '(' + pct + '% saved)';
}

function updateSavingsCalc(val) {
    calcRent = parseInt(val, 10) || 2800;
    renderSavingsCalc();
}

function setCalcYears(yrs) {
    calcYears = yrs;
    [1, 2].forEach(y => {
        const btn = document.getElementById('calc-yr-' + y);
        if (!btn) return;
        btn.className = y === yrs
            ? 'rounded-lg bg-brand-navy px-3 py-1.5 text-white shadow-xs transition'
            : 'rounded-lg px-3 py-1.5 text-slate-600 hover:text-brand-navy transition';
    });
    renderSavingsCalc();
}

// 3. Tenant Search Property Type Filter
function setHomeSearchType(type, btn) {
    const input = document.getElementById('home-search-type');
    if (input) input.value = type;
    document.querySelectorAll('.home-type-btn').forEach(b => {
        b.className = 'home-type-btn rounded-lg px-3 py-1 text-xs font-bold text-slate-600 hover:bg-slate-100 transition';
    });
    if (btn) {
        btn.className = 'home-type-btn rounded-lg px-3 py-1 text-xs font-bold bg-brand-cyan text-white shadow-xs transition';
    }
}

// 4. Homepage FAQ Accordion
function toggleHomeFaq(index) {
    const panel = document.getElementById('home-faq-panel-' + index);
    const btn = document.getElementById('home-faq-btn-' + index);
    const icon = document.getElementById('home-faq-icon-' + index);
    if (!panel || !btn) return;
    const isHidden = panel.classList.toggle('hidden');
    btn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
    if (icon) icon.classList.toggle('rotate-180', !isHidden);
}

document.addEventListener('DOMContentLoaded', renderSavingsCalc);
</script>
@endpush

@endsection
