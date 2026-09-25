@extends('layouts.app')

@section('title', 'Housing365 | Stress-Free Property Ownership, Higher Returns across Canada and the US')
@section('meta_description', 'Full-service leasing and property management company delivering end-to-end leasing execution for landlords, property managers, and institutional rental operators across Canada and the United States.')

@section('content')

<!-- ── SECTION 1: HERO SHOWCASE WITH FLOATING PERFORMANCE DASHBOARD & 5-STAT STRIP ── -->
<section class="relative overflow-hidden bg-gradient-to-b from-[#F7FAFD] via-white to-white pt-8 pb-12 sm:pt-12 sm:pb-16 lg:pt-16 lg:pb-20">
    <!-- Glow Effects -->
    <div class="pointer-events-none absolute -left-40 top-0 h-[500px] w-[500px] rounded-full opacity-40 blur-3xl" style="background: radial-gradient(circle, rgba(0,174,239,0.18) 0%, transparent 70%)" aria-hidden="true"></div>
    <div class="pointer-events-none absolute right-0 top-20 h-[600px] w-[600px] rounded-full opacity-30 blur-3xl" style="background: radial-gradient(circle, rgba(0,174,239,0.12) 0%, transparent 70%)" aria-hidden="true"></div>

    <div class="relative mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="grid grid-cols-1 items-center gap-12 lg:grid-cols-12 lg:gap-8">
            
            <!-- Left Column: Copy & CTAs -->
            <div class="lg:col-span-6 xl:col-span-6">
                <!-- Eyebrow Badge -->
                <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-brand-cyan/20 bg-brand-cyan/5 px-3.5 py-1 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                    {{ $settings['hero_eyebrow'] ?? 'CANADA & UNITED STATES' }}
                </div>

                <!-- Headline -->
                <h1 class="font-display text-4xl font-normal leading-[1.12] tracking-tight text-brand-navy sm:text-5xl md:text-6xl">
                    {{ $settings['hero_title_part1'] ?? 'Stress-Free Property Ownership, ' }}
                    <span class="font-display font-medium text-brand-cyan">{{ $settings['hero_title_part2'] ?? 'Higher Returns.' }}</span>
                </h1>

                <!-- Subheadline -->
                <p class="mt-5 max-w-xl text-base leading-relaxed text-slate-600 sm:text-lg">
                    {{ $settings['hero_subtitle'] ?? 'Full-service leasing and property management company delivering end-to-end leasing execution for landlords, property managers, and institutional rental operators across Canada and the United States.' }}
                </p>

                <!-- CTA Buttons -->
                <div class="mt-8 flex flex-wrap items-center gap-4">
                    <a href="{{ $settings['hero_cta_primary_link'] ?? route('contact') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan px-7 py-3.5 text-sm font-bold text-white shadow-lg shadow-brand-cyan/25 transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand-cyan-hover hover:shadow-brand-cyan/40">
                        <span>{{ $settings['hero_cta_primary_text'] ?? 'Talk to an Expert' }}</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>

                    <a href="{{ $settings['hero_cta_secondary_link'] ?? route('services') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-7 py-3.5 text-sm font-bold text-brand-navy shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:border-slate-300 hover:bg-slate-50">
                        {{ $settings['hero_cta_secondary_text'] ?? 'Explore Services' }}
                    </a>
                </div>

                <!-- Contact Info Strip -->
                <div class="mt-10 flex flex-wrap items-center gap-y-3 gap-x-6 text-xs text-slate-500">
                    <a href="tel:{{ $settings['contact_phone'] ?? '+16473356449' }}" class="inline-flex items-center gap-2 transition hover:text-brand-navy">
                        <div class="flex size-7 items-center justify-center rounded-full bg-brand-cyan/10 text-brand-cyan">
                            <i class="fa-solid fa-phone text-xs"></i>
                        </div>
                        <span class="font-medium">{{ $settings['contact_phone'] ?? '+1 (647) 335-6449' }}</span>
                    </a>

                    <a href="tel:{{ $settings['contact_phone_alt'] ?? '+16474704513' }}" class="inline-flex items-center gap-2 transition hover:text-brand-navy">
                        <div class="flex size-7 items-center justify-center rounded-full bg-brand-cyan/10 text-brand-cyan">
                            <i class="fa-solid fa-phone text-xs"></i>
                        </div>
                        <span class="font-medium">{{ $settings['contact_phone_alt'] ?? '+1 (647) 470-4513' }}</span>
                    </a>

                    <a href="mailto:{{ $settings['contact_email'] ?? 'contact@housing365.com' }}" class="inline-flex items-center gap-2 transition hover:text-brand-navy">
                        <div class="flex size-7 items-center justify-center rounded-full bg-brand-cyan/10 text-brand-cyan">
                            <i class="fa-solid fa-envelope text-xs"></i>
                        </div>
                        <span class="font-medium">{{ $settings['contact_email'] ?? 'contact@housing365.com' }}</span>
                    </a>

                    <div class="inline-flex items-center gap-2">
                        <div class="flex size-7 items-center justify-center rounded-full bg-brand-cyan/10 text-brand-cyan">
                            <i class="fa-solid fa-location-dot text-xs"></i>
                        </div>
                        <span class="font-medium">{{ $settings['office_address'] ?? '1108 - 250 Consumers Road, North York, ON M2J 4V6' }}</span>
                    </div>
                </div>
            </div>

            <!-- Right Column: Visual with Architecture Image + Floating Property Performance Card -->
            <div class="relative lg:col-span-6 xl:col-span-6">
                <div class="relative h-[540px] sm:h-[600px] lg:h-[640px] w-full overflow-hidden rounded-3xl shadow-2xl shadow-slate-900/15 ring-1 ring-slate-200/80">
                    <img src="https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?w=1600&auto=format&fit=crop&q=80" 
                         alt="Luxury residential property building managed by Housing365" 
                         class="w-full h-full object-cover">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-900/50 via-transparent to-transparent"></div>

                    <!-- Floating Glassmorphic/White Performance Card -->
                    <div class="absolute bottom-6 left-4 right-4 rounded-2xl border border-white/80 bg-white/95 p-4 shadow-2xl shadow-slate-900/30 backdrop-blur-md sm:bottom-8 sm:left-auto sm:right-8 sm:w-[460px] sm:p-5">
                        <!-- Card Header -->
                        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                            <h3 class="text-xs font-bold text-brand-navy sm:text-sm">
                                Property Performance
                            </h3>
                            <div class="flex items-center gap-1 text-[11px] font-semibold text-slate-500">
                                <span>Last 12 months</span>
                                <i class="fa-solid fa-chevron-down text-[9px]"></i>
                            </div>
                        </div>

                        <!-- 3 Metric Pills Row -->
                        <div class="mt-3 grid grid-cols-3 gap-2">
                            <div class="rounded-xl bg-emerald-50/80 p-2 sm:p-2.5">
                                <div class="flex items-center gap-1.5 text-emerald-600">
                                    <i class="fa-solid fa-arrow-trend-up text-xs"></i>
                                    <span class="text-xs font-bold sm:text-sm">{{ $settings['perf_rental_income'] ?? '$16,500' }}</span>
                                </div>
                                <p class="mt-0.5 text-[10px] text-slate-500">Rental Income</p>
                            </div>

                            <div class="rounded-xl bg-sky-50/80 p-2 sm:p-2.5">
                                <div class="flex items-center gap-1.5 text-brand-cyan">
                                    <i class="fa-solid fa-circle-check text-xs"></i>
                                    <span class="text-xs font-bold sm:text-sm">{{ $settings['perf_occupancy'] ?? '100%' }}</span>
                                </div>
                                <p class="mt-0.5 text-[10px] text-slate-500">Occupancy</p>
                            </div>

                            <div class="rounded-xl bg-blue-50/80 p-2 sm:p-2.5">
                                <div class="flex items-center gap-1.5 text-blue-600">
                                    <i class="fa-solid fa-clock text-xs"></i>
                                    <span class="text-xs font-bold sm:text-sm">{{ $settings['perf_time_to_lease'] ?? '12 Days' }}</span>
                                </div>
                                <p class="mt-0.5 text-[10px] text-slate-500">Avg Time to Lease</p>
                            </div>
                        </div>

                        <!-- SVG Area Chart -->
                        <div class="mt-3">
                            <div class="h-14 w-full">
                                <svg viewBox="0 0 300 60" class="h-full w-full overflow-visible" preserveAspectRatio="none">
                                    <defs>
                                        <linearGradient id="chartGrad" x1="0" y1="0" x2="0" y2="1">
                                            <stop offset="0%" stop-color="#00AEEF" stop-opacity="0.35" />
                                            <stop offset="100%" stop-color="#00AEEF" stop-opacity="0.0" />
                                        </linearGradient>
                                    </defs>
                                    <path d="M0,45 Q25,35 50,40 T100,28 T150,22 T200,30 T250,15 T300,10 L300,60 L0,60 Z" fill="url(#chartGrad)" />
                                    <path d="M0,45 Q25,35 50,40 T100,28 T150,22 T200,30 T250,15 T300,10" fill="none" stroke="#00AEEF" stroke-width="2.5" stroke-linecap="round" />
                                </svg>
                            </div>
                            <div class="mt-1 flex justify-between text-[9px] font-medium text-slate-400">
                                <span>Jan</span>
                                <span>Mar</span>
                                <span>May</span>
                                <span>Jul</span>
                                <span>Sep</span>
                                <span>Nov</span>
                                <span>Dec</span>
                            </div>
                        </div>

                        <!-- Recent Activity Mini Feed -->
                        <div class="mt-3 border-t border-slate-100 pt-2.5">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">
                                Recent Activity
                            </p>
                            <div class="mt-1.5 space-y-1.5 text-[11px]">
                                <div class="flex items-center justify-between text-slate-700">
                                    <div class="flex items-center gap-1.5">
                                        <span class="flex size-4 items-center justify-center rounded-full bg-brand-cyan/15 text-brand-cyan">
                                            <i class="fa-solid fa-users text-[8px]"></i>
                                        </span>
                                        <span>New tenant application</span>
                                    </div>
                                    <span class="text-[10px] text-slate-400">2 hours ago</span>
                                </div>

                                <div class="flex items-center justify-between text-slate-700">
                                    <div class="flex items-center gap-1.5">
                                        <span class="flex size-4 items-center justify-center rounded-full bg-brand-cyan/15 text-brand-cyan">
                                            <i class="fa-solid fa-file-circle-check text-[8px]"></i>
                                        </span>
                                        <span>Lease signed - Unit 2301</span>
                                    </div>
                                    <span class="text-[10px] text-slate-400">1 day ago</span>
                                </div>

                                <div class="flex items-center justify-between text-slate-700">
                                    <div class="flex items-center gap-1.5">
                                        <span class="flex size-4 items-center justify-center rounded-full bg-brand-cyan/15 text-brand-cyan">
                                            <i class="fa-solid fa-dollar-sign text-[8px]"></i>
                                        </span>
                                        <span>Rent received - Unit 1205</span>
                                    </div>
                                    <span class="text-[10px] text-slate-400">3 days ago</span>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

        </div>

        <!-- 5-Metric Stats Strip -->
        <div class="mt-20 rounded-2xl border border-slate-100 bg-white p-6 shadow-sm shadow-slate-200/50 sm:mt-24 sm:p-8">
            <div class="grid grid-cols-2 gap-6 sm:grid-cols-3 md:grid-cols-5 lg:divide-x lg:divide-slate-100">
                <div class="flex items-center gap-3.5">
                    <div class="flex size-11 shrink-0 items-center justify-center rounded-full bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/15">
                        <i class="fa-solid fa-house text-base"></i>
                    </div>
                    <div>
                        <p class="font-display text-lg font-bold text-brand-navy sm:text-xl">{{ $settings['hero_stat_1_val'] ?? '10K+' }}</p>
                        <p class="text-xs text-slate-500">{{ $settings['hero_stat_1_lbl'] ?? 'Properties Leased' }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-3.5 lg:pl-6">
                    <div class="flex size-11 shrink-0 items-center justify-center rounded-full bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/15">
                        <i class="fa-solid fa-heart text-base"></i>
                    </div>
                    <div>
                        <p class="font-display text-lg font-bold text-brand-navy sm:text-xl">{{ $settings['hero_stat_2_val'] ?? '98%' }}</p>
                        <p class="text-xs text-slate-500">{{ $settings['hero_stat_2_lbl'] ?? 'Owner Satisfaction' }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-3.5 lg:pl-6">
                    <div class="flex size-11 shrink-0 items-center justify-center rounded-full bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/15">
                        <i class="fa-solid fa-city text-base"></i>
                    </div>
                    <div>
                        <p class="font-display text-lg font-bold text-brand-navy sm:text-xl">{{ $settings['hero_stat_3_val'] ?? '50+' }}</p>
                        <p class="text-xs text-slate-500">{{ $settings['hero_stat_3_lbl'] ?? 'Major Cities' }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-3.5 lg:pl-6">
                    <div class="flex size-11 shrink-0 items-center justify-center rounded-full bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/15">
                        <i class="fa-solid fa-shield-halved text-base"></i>
                    </div>
                    <div>
                        <p class="font-display text-lg font-bold text-brand-navy sm:text-xl">{{ $settings['hero_stat_4_val'] ?? 'End-to-End' }}</p>
                        <p class="text-xs text-slate-500">{{ $settings['hero_stat_4_lbl'] ?? 'Leasing Execution' }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-3.5 lg:pl-6">
                    <div class="flex size-11 shrink-0 items-center justify-center rounded-full bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/15">
                        <i class="fa-solid fa-users text-base"></i>
                    </div>
                    <div>
                        <p class="font-display text-lg font-bold text-brand-navy sm:text-xl">{{ $settings['hero_stat_5_val'] ?? 'Trusted by' }}</p>
                        <p class="text-xs text-slate-500">{{ $settings['hero_stat_5_lbl'] ?? 'Landlords & Institutions' }}</p>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

<!-- ── SECTION 2: COMPLETE LEASING & PROPERTY MANAGEMENT SOLUTIONS (8 SERVICES) ── -->
<section class="bg-white py-16 sm:py-20 lg:py-24">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <!-- Section Header -->
        <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div class="max-w-3xl">
                <div class="mb-3 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                    FOR PROPERTY OWNERS
                </div>
                <h2 class="font-display text-3xl font-normal tracking-tight text-brand-navy sm:text-4xl lg:text-[2.6rem]">
                    Complete Leasing &amp; Property Management Solutions
                </h2>
                <p class="mt-4 text-base leading-relaxed text-slate-600 sm:text-lg">
                    We handle everything from marketing and tenant screening to lease execution and ongoing management — so you get qualified tenants, faster lease-ups, and maximum rental value.
                </p>
            </div>

            <a href="{{ route('services') }}" class="group inline-flex shrink-0 items-center gap-1.5 text-sm font-bold text-brand-cyan transition hover:text-brand-cyan-hover">
                <span>Explore All Services</span>
                <i class="fa-solid fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i>
            </a>
        </div>

        <!-- 8-Service Cards Grid -->
        <div class="mt-12 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($services as $s)
                <div class="group relative flex flex-col justify-between rounded-2xl border border-slate-100 bg-white p-6 shadow-sm transition-all duration-300 hover:-translate-y-1 hover:border-brand-cyan/30 hover:shadow-xl hover:shadow-brand-cyan/10">
                    <div>
                        <div class="flex size-12 items-center justify-center rounded-xl bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20 transition-colors group-hover:bg-brand-cyan group-hover:text-white">
                            @if(str_contains($s->slug, 'placement'))
                                <i class="fa-solid fa-house text-xl"></i>
                            @elseif(str_contains($s->slug, 'leasing'))
                                <i class="fa-solid fa-clipboard-check text-xl"></i>
                            @elseif(str_contains($s->slug, 'screening'))
                                <i class="fa-solid fa-shield-halved text-xl"></i>
                            @elseif(str_contains($s->slug, 'guarantee'))
                                <i class="fa-solid fa-badge-dollar text-xl"></i>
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
                        <h3 class="mt-5 text-lg font-bold text-brand-navy">
                            {{ $s->title }}
                        </h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">
                            {{ $s->short_description }}
                        </p>
                    </div>

                    <div class="mt-6 pt-4 border-t border-slate-100/80">
                        <a href="{{ route('services') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-brand-cyan transition group-hover:text-brand-cyan-hover">
                            <span>Learn More</span>
                            <i class="fa-solid fa-arrow-right text-[10px] transition-transform group-hover:translate-x-1"></i>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- ── SECTION 3: MAXIMIZE RENTAL VALUE WITH A TRUSTED PARTNER ── -->
<section class="relative overflow-hidden bg-[#F8FAFD] py-16 sm:py-20 lg:py-24">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="grid grid-cols-1 items-center gap-10 lg:grid-cols-12 lg:gap-8">
            
            <!-- Left Column: Video Preview & Interactive Player -->
            <div class="relative lg:col-span-5">
                <div class="relative aspect-[16/10] w-full overflow-hidden rounded-3xl bg-slate-900 shadow-2xl group border border-slate-200/50">
                    <!-- HTML5 Video Player with Sound -->
                    <video id="owner-strategy-video" 
                           class="w-full h-full object-cover rounded-3xl"
                           poster="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?w=1200&auto=format&fit=crop&q=80"
                           preload="metadata"
                           controls
                           playsinline>
                        <source src="{{ asset('videos/housing365-owner-yield.mp4') }}" type="video/mp4">
                        Your browser does not support the video tag.
                    </video>

                    <!-- Custom Play Overlay (hides when played) -->
                    <div id="video-poster-overlay" 
                         onclick="playOwnerVideo()"
                         class="absolute inset-0 flex flex-col justify-between p-5 bg-gradient-to-t from-slate-950/85 via-slate-950/30 to-transparent rounded-3xl cursor-pointer transition-all duration-300">
                        
                        <div class="flex justify-between items-center">
                            <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-slate-900/80 backdrop-blur-md text-white text-[11px] font-bold tracking-wider uppercase border border-white/10 shadow-lg">
                                <span class="size-2 rounded-full bg-brand-cyan animate-pulse"></span>
                                Watch Explainer
                            </span>

                            <button type="button" 
                                    onclick="event.stopPropagation(); openVideoModal();" 
                                    class="size-8 rounded-full bg-slate-900/70 hover:bg-brand-cyan text-white flex items-center justify-center text-xs backdrop-blur-md transition shadow"
                                    title="Open Theater Mode">
                                <i class="fa-solid fa-expand"></i>
                            </button>
                        </div>

                        <!-- Center Play Button with ripple effect -->
                        <div class="absolute inset-0 flex items-center justify-center pointer-events-none">
                            <div class="relative flex items-center justify-center">
                                <span class="absolute inline-flex h-20 w-20 rounded-full bg-brand-cyan/40 animate-ping"></span>
                                <div class="flex size-16 sm:size-20 items-center justify-center rounded-full bg-brand-cyan text-white shadow-2xl transition-transform duration-300 group-hover:scale-110">
                                    <i class="fa-solid fa-play text-xl sm:text-2xl ml-1 text-white"></i>
                                </div>
                            </div>
                        </div>

                        <!-- Bottom Meta Bar -->
                        <div class="bg-slate-950/80 backdrop-blur-md px-4 py-2.5 rounded-xl text-white text-xs flex justify-between items-center border border-white/10 shadow-lg">
                            <span class="font-medium flex items-center gap-2">
                                <i class="fa-solid fa-volume-high text-brand-cyan"></i>
                                How Housing365 Optimizes Owner Yield
                            </span>
                            <span class="text-brand-cyan font-bold tracking-wide flex items-center gap-1.5">
                                <i class="fa-solid fa-circle-play text-[10px]"></i>
                                Play Video
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Center Column: Text & Checklist -->
            <div class="lg:col-span-4 lg:pl-2">
                <div class="mb-3 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                    {{ $settings['owner_val_eyebrow'] ?? 'OWNERS' }}
                </div>

                <h2 class="font-display text-3xl font-normal tracking-tight text-brand-navy sm:text-4xl">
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
                        <span class="text-sm font-medium text-slate-700">Data-driven pricing and market insights</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="flex size-5 shrink-0 items-center justify-center rounded-full bg-brand-cyan text-white shadow-sm">
                            <i class="fa-solid fa-check text-[10px]"></i>
                        </div>
                        <span class="text-sm font-medium text-slate-700">Professional marketing and showings</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="flex size-5 shrink-0 items-center justify-center rounded-full bg-brand-cyan text-white shadow-sm">
                            <i class="fa-solid fa-check text-[10px]"></i>
                        </div>
                        <span class="text-sm font-medium text-slate-700">Thorough tenant screening</span>
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="flex size-5 shrink-0 items-center justify-center rounded-full bg-brand-cyan text-white shadow-sm">
                            <i class="fa-solid fa-check text-[10px]"></i>
                        </div>
                        <span class="text-sm font-medium text-slate-700">Ongoing support and transparent reporting</span>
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
                <div class="flex items-center gap-4 rounded-2xl border border-slate-100 bg-white p-5 shadow-sm transition hover:shadow-md">
                    <div class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                        <i class="fa-solid fa-rocket text-2xl"></i>
                    </div>
                    <div>
                        <p class="font-display text-2xl font-bold text-brand-navy sm:text-3xl">{{ $settings['owner_metric_1_val'] ?? '30%' }}</p>
                        <p class="text-xs font-semibold text-slate-500">{{ $settings['owner_metric_1_lbl'] ?? 'Faster Lease-Up' }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-4 rounded-2xl border border-slate-100 bg-white p-5 shadow-sm transition hover:shadow-md">
                    <div class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                        <i class="fa-solid fa-arrow-trend-up text-2xl"></i>
                    </div>
                    <div>
                        <p class="font-display text-2xl font-bold text-brand-navy sm:text-3xl">{{ $settings['owner_metric_2_val'] ?? '15%' }}</p>
                        <p class="text-xs font-semibold text-slate-500">{{ $settings['owner_metric_2_lbl'] ?? 'Higher Rental Value' }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-4 rounded-2xl border border-slate-100 bg-white p-5 shadow-sm transition hover:shadow-md">
                    <div class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                        <i class="fa-solid fa-award text-2xl"></i>
                    </div>
                    <div>
                        <p class="font-display text-2xl font-bold text-brand-navy sm:text-3xl">{{ $settings['owner_metric_3_val'] ?? '98%' }}</p>
                        <p class="text-xs font-semibold text-slate-500">{{ $settings['owner_metric_3_lbl'] ?? 'Owner Satisfaction' }}</p>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- ── SECTION 4: FIND A HOME YOU'LL LOVE (FOR TENANTS WITH SEARCH) ── -->
<section class="bg-white py-16 sm:py-20 lg:py-24">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="grid grid-cols-1 items-center gap-12 lg:grid-cols-12 lg:gap-10">
            
            <!-- Left Column: Copy & Actions -->
            <div class="lg:col-span-6">
                <div class="mb-3 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                    {{ $settings['tenant_eyebrow'] ?? 'FOR TENANTS' }}
                </div>

                <h2 class="font-display text-3xl font-normal tracking-tight text-brand-navy sm:text-4xl lg:text-5xl">
                    {{ $settings['tenant_title'] ?? "Find a Home You'll Love" }}
                </h2>

                <p class="mt-4 max-w-xl text-base leading-relaxed text-slate-600 sm:text-lg">
                    {{ $settings['tenant_desc'] ?? 'Explore high-quality rental properties across Canada and the United States. We make the rental process simple, transparent, and stress-free.' }}
                </p>

                <!-- Action Buttons -->
                <div class="mt-8 flex flex-wrap items-center gap-4">
                    <a href="{{ route('properties.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan px-6 py-3.5 text-sm font-bold text-white shadow-lg shadow-brand-cyan/25 transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand-cyan-hover">
                        <span>Browse Rentals</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>

                    <a href="{{ route('about') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-6 py-3.5 text-sm font-bold text-brand-navy shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:bg-slate-50">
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
                            <p class="text-[11px] text-slate-500">Quick and secure process</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-sky-50 text-brand-cyan ring-1 ring-brand-cyan/20">
                            <i class="fa-solid fa-headset text-base"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-brand-navy">Responsive Support</p>
                            <p class="text-[11px] text-slate-500">We're here to help</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Photo with Property Search Card Overlay -->
            <div class="relative lg:col-span-6">
                <div class="relative aspect-[16/11] w-full overflow-hidden rounded-3xl shadow-xl shadow-slate-900/10 sm:aspect-[16/10]">
                    <img src="https://images.unsplash.com/photo-1522071820081-009f0129c71c?w=1200&auto=format&fit=crop&q=80" 
                         alt="Happy couple looking for their dream rental home together" 
                         class="w-full h-full object-cover object-center">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-900/50 via-transparent to-transparent"></div>

                    <!-- Floating Property Search Box -->
                    <div class="absolute inset-x-4 bottom-4 rounded-2xl border border-white/40 bg-white/95 p-3.5 shadow-2xl backdrop-blur-md sm:inset-x-6 sm:bottom-6 sm:p-4">
                        <!-- Rent / Buy Tabs -->
                        <div class="flex items-center gap-1.5 pb-2.5">
                            <button type="button" class="rounded-lg px-3.5 py-1 text-xs font-bold bg-brand-cyan text-white shadow-sm">
                                Rent
                            </button>
                            <button type="button" class="rounded-lg px-3.5 py-1 text-xs font-bold text-slate-500 hover:text-slate-800">
                                Buy
                            </button>
                        </div>

                        <!-- Search Bar Form -->
                        <form action="{{ route('properties.index') }}" method="GET" class="flex items-center gap-2">
                            <div class="relative flex-1">
                                <input type="text" name="city" placeholder="City, neighbourhood or postal code" class="w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2.5 text-xs text-brand-navy placeholder-slate-400 outline-none ring-brand-cyan transition focus:border-brand-cyan focus:ring-2 sm:text-sm">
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

<!-- ── SECTION 5: EXPLORE RENTAL PROPERTIES ACROSS CANADA & THE US (4 FEATURED CARDS) ── -->
<section class="bg-[#F8FAFD] py-16 sm:py-20 lg:py-24">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        
        <!-- Section Header -->
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <div class="mb-2 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                    FEATURED RENTAL PROPERTIES
                </div>
                <h2 class="font-display text-3xl font-normal tracking-tight text-brand-navy sm:text-4xl">
                    Explore Rental Properties Across Canada &amp; the US
                </h2>
            </div>

            <a href="{{ route('properties.index') }}" class="group inline-flex shrink-0 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-brand-navy shadow-sm transition hover:border-slate-300 hover:bg-slate-50">
                <span>View All Properties</span>
                <i class="fa-solid fa-arrow-right text-xs transition-transform group-hover:translate-x-1"></i>
            </a>
        </div>

        <!-- 4 Cards Grid -->
        <div class="mt-10 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach($featuredProperties as $p)
                <div class="group overflow-hidden rounded-2xl border border-slate-100 bg-white shadow-sm transition-all duration-300 hover:-translate-y-1 hover:shadow-xl hover:shadow-slate-200/50">
                    <!-- Image & Badges -->
                    <div class="relative aspect-[4/3] w-full overflow-hidden bg-slate-100">
                        <img src="{{ $p->image }}" 
                             alt="{{ $p->title }}" 
                             class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105">
                        
                        <!-- Location Badge -->
                        <div class="absolute left-3 top-3 rounded-md bg-brand-cyan/90 px-2.5 py-1 text-[11px] font-bold text-white shadow-sm backdrop-blur-sm">
                            {{ $p->city }}, {{ $p->state }}
                        </div>

                        <!-- Heart Button -->
                        <button type="button" aria-label="Save property" class="absolute right-3 top-3 flex size-8 items-center justify-center rounded-full bg-black/30 text-white backdrop-blur-sm transition hover:bg-black/50">
                            <i class="fa-regular fa-heart text-xs"></i>
                        </button>
                    </div>

                    <!-- Card Body -->
                    <div class="p-4 sm:p-5">
                        <div class="flex items-baseline gap-1">
                            <span class="font-display text-xl font-bold text-brand-navy">
                                ${{ number_format($p->price, 0) }}
                            </span>
                            <span class="text-xs text-slate-500">/ month</span>
                        </div>

                        <h3 class="mt-1 text-sm font-bold text-brand-navy truncate">
                            {{ $p->title }}
                        </h3>

                        <!-- Specs -->
                        <div class="mt-4 flex items-center gap-3 text-xs text-slate-500 border-t border-slate-100 pt-3">
                            <span class="flex items-center gap-1">
                                <i class="fa-solid fa-bed text-brand-cyan text-[11px]"></i>
                                {{ $p->bedrooms }} Beds
                            </span>
                            <span>&bull;</span>
                            <span class="flex items-center gap-1">
                                <i class="fa-solid fa-bath text-brand-cyan text-[11px]"></i>
                                {{ $p->bathrooms }} Baths
                            </span>
                            <span>&bull;</span>
                            <span class="flex items-center gap-1">
                                <i class="fa-solid fa-ruler-combined text-brand-cyan text-[11px]"></i>
                                {{ number_format($p->sqft ?? 850) }} sqft
                            </span>
                        </div>

                        <!-- Link -->
                        <div class="mt-4">
                            <a href="{{ route('properties.show', $p->slug) }}" class="inline-flex items-center gap-1 text-xs font-bold text-brand-cyan transition group-hover:text-brand-cyan-hover">
                                <span>View Details</span>
                                <i class="fa-solid fa-arrow-right text-[10px] transition-transform group-hover:translate-x-1"></i>
                            </a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

    </div>
</section>

<!-- ── SECTION 6: RENTAL PROPERTIES IN MAJOR CITIES (6 CITY CARDS) ── -->
<section class="bg-white py-16 sm:py-20 lg:py-24">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        
        <!-- Section Header -->
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <div class="mb-2 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                    ACROSS CANADA &amp; THE UNITED STATES
                </div>
                <h2 class="font-display text-3xl font-normal tracking-tight text-brand-navy sm:text-4xl">
                    Rental Properties in Major Cities
                </h2>
            </div>

            <a href="{{ route('locations') }}" class="group inline-flex shrink-0 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-brand-navy shadow-sm transition hover:border-slate-300 hover:bg-slate-50">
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
                         class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110">
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-slate-950/20 to-transparent transition-opacity group-hover:opacity-90"></div>
                    
                    <div class="absolute inset-x-0 bottom-0 p-4">
                        <p class="font-display text-base font-bold text-white transition-transform duration-300 group-hover:-translate-y-0.5 sm:text-lg">
                            {{ $c->name }}
                        </p>
                        <p class="text-xs text-white/75">
                            {{ $c->province_or_state }}
                        </p>
                    </div>
                </a>
            @endforeach
        </div>

    </div>
</section>

<!-- ── SECTION 7: CALL TO ACTION BANNER (DARK NAVY) ── -->
<section class="relative overflow-hidden bg-brand-navy py-16 text-white sm:py-20 lg:py-24">
    <!-- Glow Effects -->
    <div class="pointer-events-none absolute -left-20 top-0 h-[400px] w-[400px] rounded-full opacity-20 blur-3xl" style="background: radial-gradient(circle, #00AEEF 0%, transparent 70%)" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -right-20 bottom-0 h-[400px] w-[400px] rounded-full opacity-20 blur-3xl" style="background: radial-gradient(circle, #00AEEF 0%, transparent 70%)" aria-hidden="true"></div>
    
    <!-- Subtle Grid -->
    <div class="absolute inset-0 opacity-[0.03]" style="background-image: radial-gradient(#00AEEF 1px, transparent 1px); background-size: 24px 24px;" aria-hidden="true"></div>

    <div class="relative mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="flex flex-col items-start justify-between gap-8 rounded-3xl border border-white/10 bg-white/5 p-8 backdrop-blur-sm sm:p-12 lg:flex-row lg:items-center">
            
            <div class="max-w-2xl">
                <div class="mb-3 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                    {{ $settings['cta_banner_eyebrow'] ?? 'GET STARTED TODAY' }}
                </div>

                <h2 class="font-display text-3xl font-normal tracking-tight text-white sm:text-4xl lg:text-5xl">
                    {{ $settings['cta_banner_title'] ?? "Let's Make Your Rental Property a Success" }}
                </h2>

                <p class="mt-4 text-base text-white/70 sm:text-lg">
                    {{ $settings['cta_banner_desc'] ?? 'Connect with our dedicated leasing and property management team today.' }}
                </p>
            </div>

            <div class="shrink-0">
                <a href="{{ $settings['cta_banner_button_link'] ?? route('contact') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan px-8 py-4 text-base font-bold text-white shadow-xl shadow-brand-cyan/25 transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand-cyan-hover hover:shadow-brand-cyan/40">
                    <span>{{ $settings['cta_banner_button_text'] ?? 'Talk to an Expert' }}</span>
                    <i class="fa-solid fa-arrow-right text-sm"></i>
                </a>
            </div>

        </div>
    </div>
</section>

<!-- ── VIDEO LIGHTBOX MODAL ── -->
<div id="video-theater-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/90 backdrop-blur-md p-4 sm:p-6 lg:p-10">
    <div class="relative w-full max-w-5xl rounded-3xl bg-slate-900 shadow-2xl border border-white/10 overflow-hidden">
        <!-- Modal Header -->
        <div class="flex items-center justify-between px-6 py-4 border-b border-white/10 bg-slate-950/60">
            <div class="flex items-center gap-3">
                <span class="size-2.5 rounded-full bg-brand-cyan animate-pulse"></span>
                <h3 class="text-sm font-bold text-white tracking-wide uppercase">Housing 365 — How We Optimize Owner Yield</h3>
            </div>
            <button onclick="closeVideoModal()" class="size-9 rounded-xl bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition focus:outline-none">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>
        <!-- Modal Video Player -->
        <div class="relative aspect-video w-full bg-black">
            <video id="modal-owner-video" class="w-full h-full" controls playsinline preload="auto">
                <source src="{{ asset('videos/housing365-owner-yield.mp4') }}" type="video/mp4">
            </video>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function playOwnerVideo() {
        const video = document.getElementById('owner-strategy-video');
        const overlay = document.getElementById('video-poster-overlay');
        if (video) {
            video.muted = false;
            video.play().then(() => {
                if (overlay) overlay.style.display = 'none';
            }).catch(e => {
                if (overlay) overlay.style.display = 'none';
                video.controls = true;
            });
        }
    }

    function openVideoModal() {
        const modal = document.getElementById('video-theater-modal');
        const modalVideo = document.getElementById('modal-owner-video');
        const inlineVideo = document.getElementById('owner-strategy-video');
        
        if (inlineVideo) inlineVideo.pause();
        
        if (modal && modalVideo) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            modalVideo.currentTime = (inlineVideo && inlineVideo.currentTime > 0) ? inlineVideo.currentTime : 0;
            modalVideo.muted = false;
            modalVideo.play().catch(e => console.log('Autoplay error:', e));
        }
    }

    function closeVideoModal() {
        const modal = document.getElementById('video-theater-modal');
        const modalVideo = document.getElementById('modal-owner-video');
        if (modal) {
            modal.classList.remove('flex');
            modal.classList.add('hidden');
        }
        if (modalVideo) {
            modalVideo.pause();
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        const inlineVideo = document.getElementById('owner-strategy-video');
        const overlay = document.getElementById('video-poster-overlay');
        
        if (inlineVideo && overlay) {
            inlineVideo.addEventListener('ended', function() {
                overlay.style.display = 'flex';
            });
            inlineVideo.addEventListener('play', function() {
                overlay.style.display = 'none';
            });
        }

        // Close modal on Escape
        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') {
                closeVideoModal();
            }
        });

        // Close on clicking backdrop
        const modal = document.getElementById('video-theater-modal');
        if (modal) {
            modal.addEventListener('click', function(e) {
                if (e.target === modal) {
                    closeVideoModal();
                }
            });
        }
    });
</script>
@endpush
@endsection
