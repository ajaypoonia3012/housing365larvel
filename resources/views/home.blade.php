@extends('layouts.app')

@section('title', 'Housing365 | Stress-Free Property Ownership, Higher Returns across Canada and the US')
@section('meta_description', 'Full-service leasing and property management company handling marketing, screening, leases, and ongoing operations for landlords and property managers across Canada and the United States.')

@section('content')

<!-- ── SECTION 1: HERO SHOWCASE WITH INTERACTIVE PERFORMANCE DASHBOARD & 5-STAT STRIP ── -->
<section class="relative overflow-hidden bg-gradient-to-b from-[#F4F9FE] via-white to-white pt-8 pb-10 sm:pt-10 sm:pb-12 lg:pt-12 lg:pb-14">
    <!-- Glow Effects -->
    <div class="pointer-events-none absolute -left-40 top-0 h-[500px] w-[500px] rounded-full opacity-40 blur-3xl" style="background: radial-gradient(circle, rgba(0,174,239,0.2) 0%, transparent 70%)" aria-hidden="true"></div>
    <div class="pointer-events-none absolute right-0 top-20 h-[600px] w-[600px] rounded-full opacity-30 blur-3xl" style="background: radial-gradient(circle, rgba(3,35,75,0.08) 0%, transparent 70%)" aria-hidden="true"></div>

    <div class="relative mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="grid grid-cols-1 items-center gap-12 lg:grid-cols-12 lg:gap-10">

            <!-- Left Column: Two-Sided Copy, Trust Pill & Dual Action Bar -->
            <div class="lg:col-span-6 xl:col-span-6">
                <!-- Eyebrow + Market Trends Pill -->
                <div class="mb-5 flex flex-wrap items-center gap-2.5">
                    <div class="inline-flex items-center gap-2 rounded-full border border-brand-cyan/25 bg-brand-cyan/10 px-3.5 py-1.5 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                        <span class="h-2 w-2 rounded-full bg-brand-cyan animate-pulse"></span>
                        ONTARIO &amp; GTA LEASING SPECIALISTS
                    </div>
                    <a href="{{ route('market-trends.index') }}" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-brand-navy shadow-xs hover:border-brand-cyan/40 hover:text-brand-cyan transition">
                        <i class="fa-solid fa-chart-line text-brand-cyan text-[11px]"></i>
                        <span>Live GTA Market Trends</span>
                    </a>
                </div>

                <!-- Headline -->
                <h1 class="font-display text-4xl font-extrabold leading-[1.08] tracking-tight text-brand-navy sm:text-5xl md:text-6xl">
                    {{ $settings['hero_title_part1'] ?? 'Stress-Free Property Ownership, ' }}
                    <span class="font-display font-extrabold text-brand-cyan">{{ $settings['hero_title_part2'] ?? 'Higher Returns.' }}</span>
                </h1>

                <!-- Subheadline -->
                <p class="mt-4 max-w-xl text-base leading-relaxed text-slate-600 sm:text-lg">
                    End-to-end leasing for landlords, investors, and renters across Toronto and the GTA — featuring $0 monthly management retainers, 75-point Equifax applicant screening, and direct digital lease applications.
                </p>

                <!-- Two-Sided Hero Quick Action Bar (Renters & Owners) -->
                <div class="mt-7 rounded-2xl border border-slate-200/90 bg-white p-4 shadow-xl shadow-slate-900/5 max-w-2xl">
                    <div class="flex items-center gap-2 border-b border-slate-100 pb-3 mb-3.5" role="tablist" aria-label="Choose renter or owner quick action">
                        <button type="button" id="hero-tab-renter" onclick="switchHeroMode('renter')" role="tab" aria-selected="true"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-brand-navy px-4 py-2 text-xs font-bold text-white shadow-xs transition">
                            <i class="fa-solid fa-key text-brand-cyan text-[11px]"></i>
                            <span>Find a Rental</span>
                        </button>
                        <button type="button" id="hero-tab-owner" onclick="switchHeroMode('owner')" role="tab" aria-selected="false"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-slate-100 px-4 py-2 text-xs font-bold text-slate-600 hover:text-brand-navy transition">
                            <i class="fa-solid fa-building-user text-brand-cyan text-[11px]"></i>
                            <span>Owner Rent &amp; Yield Appraisal</span>
                        </button>
                    </div>

                    <!-- Renter Quick Search Panel -->
                    <form id="hero-panel-renter" action="{{ route('properties.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center">
                        <div class="sm:col-span-5">
                            <input type="text" name="city" aria-label="Search rental city" placeholder="City (e.g. Toronto, Mississauga)" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs sm:text-sm text-brand-navy placeholder-slate-400 focus:border-brand-cyan focus:bg-white focus:outline-none">
                        </div>
                        <div class="sm:col-span-3">
                            <select name="bedrooms" aria-label="Minimum bedrooms" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs sm:text-sm font-semibold text-brand-navy focus:border-brand-cyan focus:bg-white focus:outline-none">
                                <option value="">Any Beds</option>
                                <option value="1">1+ Bed</option>
                                <option value="2">2+ Beds</option>
                                <option value="3">3+ Beds</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <select name="max_price" aria-label="Maximum monthly rent" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-2.5 py-2.5 text-xs sm:text-sm font-semibold text-brand-navy focus:border-brand-cyan focus:bg-white focus:outline-none">
                                <option value="">Max $</option>
                                <option value="2200">$2,200</option>
                                <option value="2800">$2,800</option>
                                <option value="3500">$3,500</option>
                                <option value="4500">$4,500</option>
                            </select>
                        </div>
                        <div class="sm:col-span-2">
                            <button type="submit" class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-brand-cyan hover:bg-brand-cyan-hover py-2.5 px-4 text-xs font-extrabold uppercase tracking-wider text-white shadow-md shadow-brand-cyan/25 transition">
                                <i class="fa-solid fa-magnifying-glass"></i>
                                <span>Search</span>
                            </button>
                        </div>
                    </form>

                    <!-- Owner Rent & Yield Appraisal Quick Panel -->
                    <div id="hero-panel-owner" class="hidden grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center">
                        <div class="sm:col-span-4">
                            <select id="hero-owner-city" aria-label="Select Ontario municipality" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs sm:text-sm font-semibold text-brand-navy focus:border-brand-cyan focus:bg-white focus:outline-none">
                                <option value="Toronto" data-rent="2780" data-price="765000">Toronto</option>
                                <option value="North York" data-rent="2620" data-price="720000">North York</option>
                                <option value="Mississauga" data-rent="2590" data-price="710000">Mississauga</option>
                                <option value="Markham" data-rent="2690" data-price="845000">Markham</option>
                                <option value="Vaughan" data-rent="2650" data-price="825000">Vaughan</option>
                                <option value="Oakville" data-rent="2890" data-price="940000">Oakville</option>
                                <option value="Ottawa" data-rent="2240" data-price="580000">Ottawa</option>
                            </select>
                        </div>
                        <div class="sm:col-span-4">
                            <select id="hero-owner-type" aria-label="Select property type" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 text-xs sm:text-sm font-semibold text-brand-navy focus:border-brand-cyan focus:bg-white focus:outline-none">
                                <option value="Condo" data-mult="0.93">Condo Apartment</option>
                                <option value="Townhouse" data-mult="1.12">Townhouse</option>
                                <option value="Detached" data-mult="1.32">Detached Home</option>
                                <option value="Multi-Unit" data-mult="1.24">Multi-Unit</option>
                            </select>
                        </div>
                        <div class="sm:col-span-4">
                            <button type="button" onclick="launchHeroYieldEstimator()" class="w-full inline-flex items-center justify-center gap-1.5 rounded-xl bg-brand-cyan hover:bg-brand-cyan-hover py-2.5 px-4 text-xs font-extrabold uppercase tracking-wider text-white shadow-md shadow-brand-cyan/25 transition">
                                <i class="fa-solid fa-calculator"></i>
                                <span>Estimate Rent &amp; Yield</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Secondary Quick Links -->
                <div class="mt-4 flex flex-wrap items-center gap-3.5 text-xs font-bold">
                    <a href="{{ url('/contact?type=owner') }}" class="inline-flex items-center gap-1.5 text-brand-navy hover:text-brand-cyan transition">
                        <i class="fa-solid fa-plus-circle text-brand-cyan"></i>
                        <span>List a Property</span>
                    </a>
                    <span class="text-slate-300">&bull;</span>
                    <a href="{{ route('properties.map') }}" class="inline-flex items-center gap-1.5 text-brand-navy hover:text-brand-cyan transition">
                        <i class="fa-solid fa-map-location-dot text-brand-cyan"></i>
                        <span>Interactive Rental Map</span>
                    </a>
                    <span class="text-slate-300">&bull;</span>
                    <button type="button" onclick="openYieldModal()" class="inline-flex items-center gap-1.5 text-brand-cyan hover:text-brand-navy transition cursor-pointer">
                        <i class="fa-solid fa-percent"></i>
                        <span>Yield &amp; Cap-Rate Calculator</span>
                    </button>
                </div>

                <!-- Contact Info Strip (Compact Single Row) -->
                @php
                    $homePhone = \App\Core\Models\Setting::formatPhoneDisplay($settings['contact_phone'] ?? null);
                    $homePhoneHref = \App\Core\Models\Setting::telHref($homePhone);
                    $homeWa = \App\Core\Models\Setting::formatPhoneDisplay($settings['whatsapp_number'] ?? null, $homePhone);
                    $homeWaDigits = \App\Core\Models\Setting::whatsappDigits($homeWa, $homePhone);
                    $homeWaEnabled = filter_var($settings['whatsapp_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN);
                    $homeAddress = filled($settings['office_address'] ?? null) ? $settings['office_address'] : '1108 - 250 Consumers Road, North York, ON M2J 4V6, Canada';
                @endphp
                <div class="mt-6 flex flex-wrap items-center gap-2 border-t border-slate-200/80 pt-4 text-xs text-slate-600">
                    <a href="tel:{{ $homePhoneHref }}" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1.5 font-semibold hover:border-brand-cyan hover:text-brand-navy transition">
                        <i class="fa-solid fa-phone text-brand-cyan text-[11px]"></i>
                        <span>{{ $homePhone }}</span>
                    </a>
                    @if($homeWaEnabled)
                    <a href="https://wa.me/{{ $homeWaDigits }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1.5 font-semibold hover:border-[#25D366] hover:text-[#128C7E] transition">
                        <i class="fa-brands fa-whatsapp text-[#25D366] text-[12px]"></i>
                        <span>WhatsApp</span>
                    </a>
                    @endif
                    <a href="mailto:{{ $settings['contact_email'] ?? 'contact@housing365.ca' }}" class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3 py-1.5 font-semibold hover:border-brand-cyan hover:text-brand-navy transition">
                        <i class="fa-solid fa-envelope text-brand-cyan text-[11px]"></i>
                        <span>{{ $settings['contact_email'] ?? 'contact@housing365.ca' }}</span>
                    </a>
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-slate-200 bg-slate-50 px-3 py-1.5 font-medium text-slate-600">
                        <i class="fa-solid fa-location-dot text-brand-cyan text-[11px]"></i>
                        <span>{{ $homeAddress }}</span>
                    </span>
                </div>
            </div>

            <!-- Right Column: Visual with Architecture Image + Inset Benchmark Preview Card -->
            <div class="relative lg:col-span-6 xl:col-span-6">
                <div class="relative h-[460px] sm:h-[510px] lg:h-[540px] w-full overflow-hidden rounded-3xl shadow-2xl shadow-slate-900/15 ring-1 ring-slate-200/80">
                    <img src="https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?w=1200&auto=format&fit=crop&q=75"
                         srcset="https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?w=480&auto=format&fit=crop&q=75 480w,
                                 https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?w=800&auto=format&fit=crop&q=75 800w,
                                 https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?w=1200&auto=format&fit=crop&q=75 1200w,
                                 https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?w=1600&auto=format&fit=crop&q=75 1600w"
                         sizes="(max-width: 640px) 100vw, (max-width: 1024px) 90vw, 50vw"
                         alt="Luxury residential property building managed by Housing365"
                         width="800"
                         height="540"
                         fetchpriority="high"
                         decoding="sync"
                         class="w-full h-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-slate-900/15 to-transparent"></div>

                    <!-- Top Floating Process Pill -->
                    <div class="hidden sm:inline-flex absolute top-5 left-5 items-center gap-2 rounded-full border border-white/30 bg-slate-950/75 px-3.5 py-1.5 text-xs font-bold text-white backdrop-blur-md shadow-lg">
                        <i class="fa-solid fa-shield-halved text-brand-cyan"></i>
                        <span>75-Point Equifax Vetting &amp; Digital Leases</span>
                    </div>

                    <!-- Inset Interactive Performance Card (Zero Overflow) -->
                    <div class="absolute inset-x-4 bottom-4 sm:inset-x-5 sm:bottom-5 rounded-2xl border border-white/85 bg-white/95 p-4 shadow-2xl shadow-slate-900/30 backdrop-blur-md">
                        <!-- Card Header + Interactive Portfolio Switcher -->
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 pb-3">
                            <div>
                                <h3 class="text-xs font-extrabold text-brand-navy sm:text-sm">
                                    GTA Benchmark Preview
                                </h3>
                                <p class="text-[10px] text-slate-500">Illustrative model by Ontario asset class</p>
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

        <!-- 5-Metric Operational Standards Strip (Real & Neutral) -->
        <div class="mt-14 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm sm:mt-16 sm:p-7">
            <div class="grid grid-cols-2 gap-6 sm:grid-cols-3 md:grid-cols-5 lg:divide-x lg:divide-slate-100">
                <div class="flex items-center gap-3.5">
                    <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                        <i class="fa-solid fa-dollar-sign text-base"></i>
                    </div>
                    <div>
                        <p class="font-display text-lg font-extrabold text-brand-navy sm:text-xl">$0 / mo</p>
                        <p class="text-xs text-slate-500 font-medium">Monthly Retainers</p>
                    </div>
                </div>

                <div class="flex items-center gap-3.5 lg:pl-6">
                    <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                        <i class="fa-solid fa-shield-halved text-base"></i>
                    </div>
                    <div>
                        <p class="font-display text-lg font-extrabold text-brand-navy sm:text-xl">75-Point</p>
                        <p class="text-xs text-slate-500 font-medium">Equifax &amp; ID Vetting</p>
                    </div>
                </div>

                <div class="flex items-center gap-3.5 lg:pl-6">
                    <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                        <i class="fa-solid fa-globe text-base"></i>
                    </div>
                    <div>
                        <p class="font-display text-lg font-extrabold text-brand-navy sm:text-xl">40+ Portals</p>
                        <p class="text-xs text-slate-500 font-medium">MLS® &amp; Rental Reach</p>
                    </div>
                </div>

                <div class="flex items-center gap-3.5 lg:pl-6">
                    <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                        <i class="fa-solid fa-file-signature text-base"></i>
                    </div>
                    <div>
                        <p class="font-display text-lg font-extrabold text-brand-navy sm:text-xl">100% Digital</p>
                        <p class="text-xs text-slate-500 font-medium">OSL Leases &amp; Vault</p>
                    </div>
                </div>

                <div class="flex items-center gap-3.5 lg:pl-6">
                    <div class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                        <i class="fa-solid fa-city text-base"></i>
                    </div>
                    <div>
                        <p class="font-display text-lg font-extrabold text-brand-navy sm:text-xl">Ontario &amp; GTA</p>
                        <p class="text-xs text-slate-500 font-medium">Core Leasing Markets</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ── SECTION 2: PLATFORM STANDARDS & SYNDICATION TRUST STRIP (REAL / NEUTRAL) ── -->
<section class="border-y border-slate-200/80 bg-[#F8FAFD] py-7">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="flex flex-col lg:flex-row items-center justify-between gap-6">
            <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-widest text-slate-500 shrink-0">
                <i class="fa-solid fa-shield-halved text-brand-cyan"></i>
                <span>Built on Transparent Operations</span>
            </div>
            <div class="flex flex-wrap items-center justify-center lg:justify-end gap-x-7 gap-y-3 text-xs sm:text-sm font-extrabold tracking-tight text-brand-navy/80">
                <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-file-contract text-brand-cyan text-xs"></i> Ontario Standard Lease (OSL)</span>
                <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-magnifying-glass-chart text-brand-cyan text-xs"></i> Equifax Applicant Screening</span>
                <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-globe text-brand-cyan text-xs"></i> MLS® Realtor.ca &amp; Rentals.ca</span>
                <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-pen-nib text-brand-cyan text-xs"></i> Native DigiSign Studio</span>
                <span class="inline-flex items-center gap-1.5"><i class="fa-solid fa-lock text-brand-cyan text-xs"></i> Owner &amp; Tenant Portals</span>
            </div>
        </div>
    </div>
</section>

<!-- ── SECTION 2B: ONTARIO & GTA MARKET TRENDS SNAPSHOT ── -->
@if(!empty($marketSnapshots))
<section class="bg-white py-12 sm:py-14 border-b border-slate-100">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8">
            <div>
                <div class="mb-2 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                    ONTARIO &amp; GTA RENTAL SNAPSHOT
                </div>
                <h2 class="font-display text-2xl sm:text-3xl font-extrabold tracking-tight text-brand-navy">
                    Explore Local Rental Benchmarks Before You Price or Apply
                </h2>
            </div>
            <a href="{{ route('market-trends.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-brand-navy hover:bg-brand-cyan px-5 py-3 text-xs font-bold uppercase tracking-wider text-white transition shrink-0">
                <i class="fa-solid fa-chart-area"></i>
                <span>Open Full Market Trends</span>
                <i class="fa-solid fa-arrow-right text-[10px]"></i>
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @foreach($marketSnapshots as $snap)
                <a href="{{ $snap['url'] }}" class="group rounded-2xl border border-slate-200/80 bg-[#F8FAFD] p-5 hover:bg-white hover:border-brand-cyan/40 hover:shadow-lg transition">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h3 class="font-display text-lg font-extrabold text-brand-navy group-hover:text-brand-cyan transition">{{ $snap['name'] }}</h3>
                            <p class="text-xs text-slate-500">{{ $snap['region'] }}</p>
                        </div>
                        <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold {{ $snap['yoy_change_pct'] >= 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                            {{ $snap['yoy_change_pct'] >= 0 ? '+' : '' }}{{ number_format($snap['yoy_change_pct'], 1) }}% YoY
                        </span>
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-200/70 grid grid-cols-2 gap-3">
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Median Rent</span>
                            <span class="font-display text-xl font-extrabold text-brand-navy">${{ number_format($snap['median_rent']) }}<span class="text-xs font-medium text-slate-400">/mo</span></span>
                        </div>
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Avg DOM</span>
                            <span class="font-display text-xl font-extrabold text-brand-cyan">{{ number_format($snap['avg_dom'], 1) }} <span class="text-xs font-medium text-slate-500">days</span></span>
                        </div>
                    </div>
                </a>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- ── SECTION 3: HOW HOUSING365 WORKS (4-STEP TIMELINE) ── -->
<section class="bg-white py-12 sm:py-16">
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
<section id="savings-calculator" class="relative overflow-hidden bg-[#03234B] py-12 sm:py-16 text-white">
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
                    <button type="button" onclick="openYieldModal()" class="inline-flex items-center gap-2 text-sm font-bold text-[#38BDF8] hover:text-white transition cursor-pointer">
                        <i class="fa-solid fa-percent"></i>
                        <span>Open Yield &amp; Cap-Rate Estimator &rarr;</span>
                    </button>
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
<section class="bg-white py-12 sm:py-16">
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

<!-- ── SECTION 6: MAXIMIZE RENTAL VALUE WITH A TRUSTED PARTNER (BALANCED 2-COLUMN) ── -->
<section class="relative overflow-hidden bg-[#F8FAFD] py-12 sm:py-16 border-y border-slate-100">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-12 lg:gap-12">

            <!-- Left Column: Interactive Video Player -->
            <div class="relative lg:col-span-5">
                @include('partials.owner-video-player')
            </div>

            <!-- Right Column: Copy, Checklist & 3-Pillar Operational Row -->
            <div class="lg:col-span-7">
                <div class="mb-3 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                    {{ $settings['owner_val_eyebrow'] ?? 'OWNERS' }}
                </div>

                <h2 class="font-display text-3xl font-extrabold tracking-tight text-brand-navy sm:text-4xl">
                    {{ $settings['owner_val_title'] ?? 'Maximize Rental Value with a Trusted Partner' }}
                </h2>

                <p class="mt-3 text-sm leading-relaxed text-slate-600 sm:text-base max-w-2xl">
                    {{ $settings['owner_val_desc'] ?? 'From single-family homes to multi-unit buildings, we help landlords and institutional owners achieve stronger rental performance with transparent execution.' }}
                </p>

                <!-- Checklist (2 columns on desktop) -->
                <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div class="flex items-center gap-3">
                        <div class="flex size-5 shrink-0 items-center justify-center rounded-full bg-brand-cyan text-white shadow-sm">
                            <i class="fa-solid fa-check text-[10px]"></i>
                        </div>
                        <span class="text-sm font-semibold text-slate-700">Data-driven rent pricing &amp; GTA comps</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="flex size-5 shrink-0 items-center justify-center rounded-full bg-brand-cyan text-white shadow-sm">
                            <i class="fa-solid fa-check text-[10px]"></i>
                        </div>
                        <span class="text-sm font-semibold text-slate-700">Professional 4K marketing &amp; showings</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="flex size-5 shrink-0 items-center justify-center rounded-full bg-brand-cyan text-white shadow-sm">
                            <i class="fa-solid fa-check text-[10px]"></i>
                        </div>
                        <span class="text-sm font-semibold text-slate-700">75-point Equifax &amp; payroll screening</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="flex size-5 shrink-0 items-center justify-center rounded-full bg-brand-cyan text-white shadow-sm">
                            <i class="fa-solid fa-check text-[10px]"></i>
                        </div>
                        <span class="text-sm font-semibold text-slate-700">Live showing logs &amp; Owner Portal access</span>
                    </div>
                </div>

                <!-- 3 Horizontal Neutral Pillars -->
                <div class="mt-7 grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                        <p class="font-display text-lg font-extrabold text-brand-navy">$0 Upfront</p>
                        <p class="text-xs font-semibold text-slate-500 mt-0.5">Success-fee only at signing</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                        <p class="font-display text-lg font-extrabold text-brand-navy">75-Point</p>
                        <p class="text-xs font-semibold text-slate-500 mt-0.5">Equifax &amp; income vetting</p>
                    </div>
                    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-xs">
                        <p class="font-display text-lg font-extrabold text-brand-navy">24/7 Portal</p>
                        <p class="text-xs font-semibold text-slate-500 mt-0.5">Statements &amp; digital vault</p>
                    </div>
                </div>

                <div class="mt-7 flex flex-wrap items-center gap-3">
                    <a href="{{ route('contact') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan px-7 py-3.5 text-sm font-bold text-white shadow-lg shadow-brand-cyan/25 transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand-cyan-hover">
                        <span>Talk to an Expert</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>
                    <button type="button" onclick="openYieldModal()" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-6 py-3.5 text-sm font-bold text-brand-navy hover:border-brand-cyan transition cursor-pointer">
                        <span>Calculate Rental Yield</span>
                    </button>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- ── SECTION 7: FOR RENTERS SHOWCASE (CLEAN VISUAL WITHOUT DUPLICATE SEARCH) ── -->
<section class="bg-white py-12 sm:py-16">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-12 lg:gap-12">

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
                    Explore verified rental apartments, condos, and homes with clear pricing, instant online tour booking, and a streamlined digital lease application experience.
                </p>

                <!-- Action Buttons -->
                <div class="mt-7 flex flex-wrap items-center gap-3.5">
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
                <div class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="flex items-start gap-3">
                        <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                            <i class="fa-solid fa-shield-halved text-base"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-brand-navy">Verified Suites</p>
                            <p class="text-[11px] text-slate-500">Directly managed &amp; vetted</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                            <i class="fa-solid fa-file-circle-check text-base"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-brand-navy">Online Apply</p>
                            <p class="text-[11px] text-slate-500">Fast digital lease workflow</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                            <i class="fa-solid fa-headset text-base"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-brand-navy">Portal Support</p>
                            <p class="text-[11px] text-slate-500">Rent, docs &amp; tickets online</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Crisp Lifestyle Card with Portal Highlight (No Duplicate Search) -->
            <div class="relative lg:col-span-6">
                <div class="relative aspect-[16/10] w-full overflow-hidden rounded-3xl shadow-xl shadow-slate-900/10">
                    <img src="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?w=1200&auto=format&fit=crop&q=80"
                         alt="Bright modern rental residence interior offered by Housing365"
                         loading="lazy"
                         decoding="async"
                         width="600"
                         height="400"
                         class="w-full h-full object-cover object-center">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-transparent to-transparent"></div>
                    <div class="absolute inset-x-5 bottom-5 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-white/25 bg-slate-950/70 p-4 text-white backdrop-blur-md">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-brand-cyan">Resident Self-Service</p>
                            <p class="text-sm font-extrabold">Tour, Apply, Sign OSL &amp; Manage Your Lease Online</p>
                        </div>
                        <a href="{{ route('properties.index') }}" class="rounded-xl bg-brand-cyan hover:bg-brand-cyan-hover px-4 py-2 text-xs font-bold text-white transition shrink-0">
                            Find a Suite &rarr;
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- ── SECTION 8: EXPLORE FEATURED RENTAL PROPERTIES ── -->
<section class="bg-[#F8FAFD] py-12 sm:py-16 border-t border-slate-100">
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
                                onclick="window.Housing365Favorites && window.Housing365Favorites.toggle({{ $p->id }}, { title: @js($p->title), location: @js($p->city . ', ' . $p->state), price: {{ (float) $p->price }}, url: @js(route('properties.show', $p->slug)) })"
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

                            <!-- Dual Tour/Apply Actions -->
                            <div class="mt-4 grid grid-cols-2 gap-2">
                                <a href="{{ route('properties.show', $p->slug) }}" class="inline-flex items-center justify-center rounded-xl bg-slate-100 py-2.5 text-xs font-bold text-brand-navy transition hover:bg-brand-navy hover:text-white">
                                    Book Tour
                                </a>
                                <a href="{{ route('properties.apply', $p->slug) }}" class="inline-flex items-center justify-center rounded-xl bg-brand-cyan py-2.5 text-xs font-bold text-white transition hover:bg-brand-cyan-hover">
                                    Apply Online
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
<section class="bg-white py-12 sm:py-16">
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

<!-- ── SECTION 10: CLIENT TESTIMONIALS (DB-BACKED) OR OPERATIONAL SERVICE COMMITMENTS ── -->
<section class="bg-[#F8FAFD] py-12 sm:py-16 border-t border-slate-100">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        @if(isset($testimonials) && $testimonials->isNotEmpty())
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end mb-12">
                <div class="max-w-2xl">
                    <div class="mb-2 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                        <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                        CLIENT FEEDBACK
                    </div>
                    <h2 class="font-display text-3xl font-extrabold tracking-tight text-brand-navy sm:text-4xl">
                        What Owners &amp; Residents Share About Working With Us
                    </h2>
                </div>

                <a href="{{ route('reviews') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-brand-cyan hover:border-brand-cyan/40 transition shrink-0">
                    <span>View Client Stories</span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                @foreach($testimonials as $t)
                    <div class="flex flex-col justify-between rounded-3xl border border-slate-200/80 bg-white p-7 shadow-sm transition hover:-translate-y-1 hover:shadow-xl">
                        <div>
                            @if(!empty($t->rating))
                                <div class="flex text-amber-400 text-xs space-x-1 mb-4" aria-label="{{ $t->rating }} out of 5 stars">
                                    @for($i = 0; $i < (int) $t->rating; $i++)
                                        <i class="fa-solid fa-star"></i>
                                    @endfor
                                </div>
                            @endif
                            <p class="text-sm leading-relaxed text-slate-700 italic">"{{ $t->content }}"</p>
                        </div>
                        <div class="mt-6 flex items-center gap-3 border-t border-slate-100 pt-4">
                            <div class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-navy text-sm font-bold text-white">
                                {{ strtoupper(substr($t->name, 0, 1)) }}
                            </div>
                            <div>
                                <p class="text-sm font-extrabold text-brand-navy">{{ $t->name }}</p>
                                <p class="text-xs text-slate-500">{{ trim(($t->role ?? 'Client') . (!empty($t->location) ? ' • ' . $t->location : '')) }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end mb-12">
                <div class="max-w-2xl">
                    <div class="mb-2 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                        <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                        TWO-SIDED SERVICE STANDARDS
                    </div>
                    <h2 class="font-display text-3xl font-extrabold tracking-tight text-brand-navy sm:text-4xl">
                        Clear Commitments for Both Owners &amp; Renters
                    </h2>
                </div>

                <a href="{{ route('portal-and-technology') }}" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-brand-cyan hover:border-brand-cyan/40 transition shrink-0">
                    <span>Explore Portal &amp; Technology</span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            <div class="grid grid-cols-1 gap-6 md:grid-cols-3">
                <div class="rounded-3xl border border-slate-200/80 bg-white p-7 shadow-sm">
                    <div class="flex size-11 items-center justify-center rounded-xl bg-sky-50 text-brand-cyan mb-4">
                        <i class="fa-solid fa-file-signature text-lg"></i>
                    </div>
                    <h3 class="font-display text-lg font-extrabold text-brand-navy">Transparent Fee Alignment</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">
                        Owners pay zero upfront marketing fees and zero recurring monthly management percentages on placement engagements.
                    </p>
                </div>
                <div class="rounded-3xl border border-slate-200/80 bg-white p-7 shadow-sm">
                    <div class="flex size-11 items-center justify-center rounded-xl bg-sky-50 text-brand-cyan mb-4">
                        <i class="fa-solid fa-user-shield text-lg"></i>
                    </div>
                    <h3 class="font-display text-lg font-extrabold text-brand-navy">Verified Applicant Packages</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">
                        Every rental package includes Equifax credit verification, income/employment review, prior landlord checks, and OSL compliance.
                    </p>
                </div>
                <div class="rounded-3xl border border-slate-200/80 bg-white p-7 shadow-sm">
                    <div class="flex size-11 items-center justify-center rounded-xl bg-sky-50 text-brand-cyan mb-4">
                        <i class="fa-solid fa-laptop-house text-lg"></i>
                    </div>
                    <h3 class="font-display text-lg font-extrabold text-brand-navy">Self-Service Portal &amp; E-Sign</h3>
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">
                        Tenants and owners get direct access to digital applications, native e-signatures, statements, and maintenance tracking inside <code class="text-xs font-bold text-brand-cyan">/portal</code>.
                    </p>
                </div>
            </div>
        @endif
    </div>
</section>

<!-- ── SECTION 11: FREQUENTLY ASKED QUESTIONS ACCORDION ── -->
@php
    $displayFaqs = isset($faqs) && $faqs->isNotEmpty()
        ? $faqs
        : collect([
            (object)['question' => 'Do you charge a monthly management percentage?', 'answer' => 'No. Housing365 is a full-service leasing platform with zero recurring monthly retainers. You pay our one-time leasing success fee only after a qualified tenant signs the lease.'],
            (object)['question' => 'How quickly can Housing365 lease my property?', 'answer' => 'Time-to-lease varies by unit, price point, and season; our Ontario & GTA Market Trends tool tracks live Average Days on Market across your municipality.'],
            (object)['question' => 'What is included in your 75-point tenant screening?', 'answer' => 'Every applicant undergoes Equifax credit verification, bank-verified payroll and employment checks, prior landlord audits, identity fraud validation, and Landlord & Tenant Board / public court registry searches.'],
            (object)['question' => 'When do I pay the leasing success fee?', 'answer' => 'The fee is only invoiced once the lease is signed and the tenant submits first month’s rent and deposit, so you never pay out of pocket for an unleased unit.'],
        ]);
@endphp
<section class="bg-white py-12 sm:py-16 border-t border-slate-100">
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

<!-- Interactive Yield, Cap-Rate & Instant Rent Estimate Modal -->
<div id="h365-yield-modal" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 backdrop-blur-xs p-4" role="dialog" aria-modal="true" aria-labelledby="yield-modal-title">
    <div class="relative w-full max-w-2xl rounded-3xl bg-white shadow-2xl border border-slate-200 overflow-hidden max-h-[92vh] overflow-y-auto">
        <div class="bg-[#03234B] px-6 py-5 text-white flex items-center justify-between">
            <div>
                <span class="text-[10px] font-extrabold uppercase tracking-widest text-brand-cyan block">Housing365 Owner Calculator</span>
                <h3 id="yield-modal-title" class="font-display text-xl font-extrabold">Rental Yield, Cap-Rate &amp; Rent Estimate</h3>
            </div>
            <button type="button" onclick="closeYieldModal()" class="size-9 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition" aria-label="Close modal">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="p-6 space-y-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="ym-city" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Municipality</label>
                    <select id="ym-city" onchange="recomputeYieldModal()" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-bold text-brand-navy focus:border-brand-cyan focus:bg-white focus:outline-none">
                        <option value="Toronto">Toronto</option>
                        <option value="North York">North York</option>
                        <option value="Mississauga">Mississauga</option>
                        <option value="Markham">Markham</option>
                        <option value="Vaughan">Vaughan</option>
                        <option value="Oakville">Oakville</option>
                        <option value="Ottawa">Ottawa</option>
                    </select>
                </div>
                <div>
                    <label for="ym-type" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Property Type</label>
                    <select id="ym-type" onchange="recomputeYieldModal()" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-bold text-brand-navy focus:border-brand-cyan focus:bg-white focus:outline-none">
                        <option value="Condo">Condo Apartment</option>
                        <option value="Townhouse">Townhouse</option>
                        <option value="Detached">Detached Home</option>
                        <option value="Multi-Unit">Multi-Unit</option>
                    </select>
                </div>
                <div>
                    <label for="ym-value" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Estimated Property Value ($)</label>
                    <input id="ym-value" type="number" min="150000" step="10000" value="750000" oninput="recomputeYieldModal()" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-bold text-brand-navy focus:border-brand-cyan focus:bg-white focus:outline-none">
                </div>
                <div>
                    <label for="ym-rent" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Expected Monthly Rent ($)</label>
                    <input id="ym-rent" type="number" min="800" step="50" value="2850" oninput="recomputeYieldModal()" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-bold text-brand-navy focus:border-brand-cyan focus:bg-white focus:outline-none">
                </div>
            </div>

            <div>
                <label for="ym-expenses" class="block text-xs font-bold uppercase tracking-wider text-slate-500 mb-1">Annual Tax, Condo Fees &amp; Insurance ($)</label>
                <input id="ym-expenses" type="number" min="0" step="500" value="9600" oninput="recomputeYieldModal()" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-bold text-brand-navy focus:border-brand-cyan focus:bg-white focus:outline-none">
            </div>

            <div class="grid grid-cols-3 gap-3">
                <div class="rounded-2xl bg-sky-50 border border-brand-cyan/25 p-3.5 text-center">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Gross Yield</span>
                    <span id="ym-gross-yield" class="font-display text-xl font-extrabold text-brand-navy">4.56%</span>
                </div>
                <div class="rounded-2xl bg-emerald-50 border border-emerald-200 p-3.5 text-center">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">Est. Net Cap Rate</span>
                    <span id="ym-cap-rate" class="font-display text-xl font-extrabold text-emerald-700">3.28%</span>
                </div>
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-3.5 text-center">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-500 block">1-Yr Savings vs 8% PM</span>
                    <span id="ym-pm-savings" class="font-display text-xl font-extrabold text-brand-cyan">$2,736</span>
                </div>
            </div>

            <!-- Save & Request Custom Comp -> CRM Inquiry -->
            <form action="{{ route('inquiry.store') }}" method="POST" class="border-t border-slate-100 pt-4 space-y-3">
                @csrf
                <div class="hidden" style="display:none !important;" aria-hidden="true">
                    <input type="text" name="website_url_hp" tabindex="-1" autocomplete="off">
                </div>
                <input type="hidden" name="lead_type" value="owner">
                <input type="hidden" name="source" value="Yield & Cap-Rate Estimator">
                <input type="hidden" name="service_type" value="Owner Rent Appraisal">
                <input type="hidden" name="city" id="ym-form-city" value="Toronto">
                <input type="hidden" name="subject" id="ym-form-subject" value="Owner Yield & Rent Appraisal — Toronto">
                <input type="hidden" name="message" id="ym-form-message" value="">

                <p class="text-xs font-bold text-brand-navy">Want a unit-specific comparable lease packet sent to your inbox?</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <input type="text" name="name" required placeholder="Your Full Name *" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-brand-navy focus:border-brand-cyan focus:bg-white focus:outline-none">
                    <input type="email" name="email" required placeholder="Email Address *" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-brand-navy focus:border-brand-cyan focus:bg-white focus:outline-none">
                </div>
                <button type="submit" class="w-full rounded-xl bg-brand-cyan hover:bg-brand-cyan-hover text-white font-bold py-3 px-6 text-xs uppercase tracking-wider shadow-md shadow-brand-cyan/25 transition">
                    Email My Rent &amp; Yield Report
                </button>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
// 0. Two-Sided Hero Tabs & Yield Estimator Modal
function switchHeroMode(mode) {
    const renterBtn = document.getElementById('hero-tab-renter');
    const ownerBtn = document.getElementById('hero-tab-owner');
    const renterPanel = document.getElementById('hero-panel-renter');
    const ownerPanel = document.getElementById('hero-panel-owner');
    if (!renterBtn || !ownerBtn || !renterPanel || !ownerPanel) return;

    const isOwner = mode === 'owner';
    renterPanel.classList.toggle('hidden', isOwner);
    ownerPanel.classList.toggle('hidden', !isOwner);
    renterBtn.setAttribute('aria-selected', isOwner ? 'false' : 'true');
    ownerBtn.setAttribute('aria-selected', isOwner ? 'true' : 'false');

    renterBtn.className = !isOwner
        ? 'inline-flex items-center gap-1.5 rounded-xl bg-brand-navy px-4 py-2 text-xs font-bold text-white shadow-xs transition'
        : 'inline-flex items-center gap-1.5 rounded-xl bg-slate-100 px-4 py-2 text-xs font-bold text-slate-600 hover:text-brand-navy transition';
    ownerBtn.className = isOwner
        ? 'inline-flex items-center gap-1.5 rounded-xl bg-brand-navy px-4 py-2 text-xs font-bold text-white shadow-xs transition'
        : 'inline-flex items-center gap-1.5 rounded-xl bg-slate-100 px-4 py-2 text-xs font-bold text-slate-600 hover:text-brand-navy transition';
}

function launchHeroYieldEstimator() {
    const citySel = document.getElementById('hero-owner-city');
    const typeSel = document.getElementById('hero-owner-type');
    const cityOpt = citySel?.options[citySel.selectedIndex];
    const typeOpt = typeSel?.options[typeSel.selectedIndex];

    const baseRent = parseFloat(cityOpt?.getAttribute('data-rent') || '2780');
    const basePrice = parseFloat(cityOpt?.getAttribute('data-price') || '765000');
    const mult = parseFloat(typeOpt?.getAttribute('data-mult') || '1.0');

    document.getElementById('ym-city').value = citySel?.value || 'Toronto';
    document.getElementById('ym-type').value = typeSel?.value || 'Condo';
    document.getElementById('ym-rent').value = Math.round((baseRent * mult) / 10) * 10;
    document.getElementById('ym-value').value = Math.round((basePrice * mult) / 5000) * 5000;
    openYieldModal();
}

function openYieldModal() {
    recomputeYieldModal();
    document.getElementById('h365-yield-modal')?.classList.remove('hidden');
}

function closeYieldModal() {
    document.getElementById('h365-yield-modal')?.classList.add('hidden');
}

function recomputeYieldModal() {
    const city = document.getElementById('ym-city')?.value || 'Toronto';
    const type = document.getElementById('ym-type')?.value || 'Condo';
    const val = Math.max(1, parseFloat(document.getElementById('ym-value')?.value || '750000'));
    const rent = Math.max(0, parseFloat(document.getElementById('ym-rent')?.value || '2850'));
    const exp = Math.max(0, parseFloat(document.getElementById('ym-expenses')?.value || '9600'));

    const annualGross = rent * 12;
    const annualNoi = Math.max(0, annualGross - exp);
    const grossYield = (annualGross / val) * 100;
    const capRate = (annualNoi / val) * 100;
    const pmSavings = annualGross * 0.08;

    document.getElementById('ym-gross-yield').textContent = grossYield.toFixed(2) + '%';
    document.getElementById('ym-cap-rate').textContent = capRate.toFixed(2) + '%';
    document.getElementById('ym-pm-savings').textContent = '$' + Math.round(pmSavings).toLocaleString('en-US');

    document.getElementById('ym-form-city').value = city;
    document.getElementById('ym-form-subject').value = `Owner Yield & Rent Appraisal — ${city} (${type})`;
    document.getElementById('ym-form-message').value = `Requested appraisal for ${type} in ${city}: Est. Value $${Math.round(val).toLocaleString()}, Expected Rent $${Math.round(rent).toLocaleString()}/mo, Gross Yield ${grossYield.toFixed(2)}%, Est. Net Cap Rate ${capRate.toFixed(2)}%.`;
}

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
