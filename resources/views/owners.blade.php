@extends('layouts.app')

@section('title', $page->meta_title ?? 'Full-Service Leasing for Landlords & Property Owners | Housing 365')
@section('meta_description', $page->meta_description ?? 'Strategic pricing, professional 4K marketing, structured tenant screening, and legal lease execution for Canadian and US rental property owners. Zero upfront cost.')

@section('content')

<!-- ── BREADCRUMB ── -->
<div class="bg-white border-b border-slate-100 py-3.5 text-xs text-slate-500">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16 flex items-center space-x-2">
        <a href="{{ route('home') }}" class="hover:text-brand-cyan transition font-medium">Home</a>
        <span class="text-slate-300">/</span>
        <span class="text-brand-navy font-bold">Property Owners</span>
    </div>
</div>

<!-- ── SECTION 1: HERO SHOWCASE (DARK EDITORIAL) ── -->
<section class="relative overflow-hidden bg-slate-950 py-16 sm:py-20 lg:py-28 text-white">
    <div class="absolute inset-0 overflow-hidden">
        <img src="https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?auto=format&fit=crop&w=2400&q=80" 
             alt="Luxury residential property managed by Housing365" 
             class="w-full h-full object-cover opacity-25 scale-105">
        <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/80 to-slate-950/50"></div>
        <div class="absolute inset-0 bg-brand-navy/30 mix-blend-multiply"></div>
    </div>

    <!-- Ambient Glow Effects -->
    <div class="pointer-events-none absolute -left-40 top-0 h-[500px] w-[500px] rounded-full opacity-30 blur-3xl" style="background: radial-gradient(circle, rgba(0,174,239,0.3) 0%, transparent 70%)" aria-hidden="true"></div>
    <div class="pointer-events-none absolute right-0 top-20 h-[600px] w-[600px] rounded-full opacity-20 blur-3xl" style="background: radial-gradient(circle, rgba(0,174,239,0.2) 0%, transparent 70%)" aria-hidden="true"></div>

    <div class="relative mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="grid grid-cols-1 lg:grid-cols-12 items-center gap-12">
            <div class="lg:col-span-7">
                <!-- Eyebrow Badge -->
                <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-brand-cyan/30 bg-brand-cyan/10 px-3.5 py-1 text-xs font-bold uppercase tracking-wider text-brand-cyan backdrop-blur-md">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan animate-pulse"></span>
                    {{ $page->hero_badge ?? 'FOR PROPERTY OWNERS & LANDLORDS' }}
                </div>

                <!-- Headline -->
                <h1 class="font-display text-4xl font-normal leading-[1.15] tracking-tight text-white sm:text-5xl lg:text-6xl">
                    {!! $page->hero_title ?? 'Stress-Free Ownership. <br class="hidden sm:inline"><span class="font-display font-medium text-brand-cyan">Maximized Rental Yield.</span>' !!}
                </h1>

                <!-- Subheadline -->
                <p class="mt-6 text-base sm:text-lg leading-relaxed text-slate-300 max-w-2xl">
                    {{ $page->hero_subtitle ?? 'Full-service leasing execution built for landlords who value their time. We handle pricing analysis, 4K marketing, showings, 20-point tenant qualification, and legal lease execution across Ontario and major US hubs.' }}
                </p>

                <!-- Value Highlights -->
                <div class="mt-6 flex flex-wrap gap-4 text-xs font-semibold text-slate-300">
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                        <span>Zero Upfront Fees</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                        <span>14-Day Avg Placement</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                        <span>Rent Guarantee Available</span>
                    </div>
                </div>

                <!-- CTAs -->
                <div class="mt-8 flex flex-wrap items-center gap-4">
                    <a href="{{ route('contact') }}" 
                       class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan px-7 py-3.5 text-sm font-bold text-white shadow-xl shadow-brand-cyan/30 transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand-cyan-hover">
                        <span>Get Free Rental Evaluation</span>
                        <i class="fa-solid fa-arrow-right text-xs"></i>
                    </a>

                    <a href="{{ route('services') }}" 
                       class="inline-flex items-center justify-center rounded-xl border border-white/20 bg-white/10 px-7 py-3.5 text-sm font-bold text-white backdrop-blur-md transition-all duration-200 hover:-translate-y-0.5 hover:bg-white/20">
                        <span>Explore Owner Services</span>
                    </a>
                </div>
            </div>

            <!-- Right Column: Interactive Video Motion Component -->
            <div class="lg:col-span-5">
                @include('partials.owner-video-player')
            </div>
        </div>
    </div>
</section>

<!-- ── SECTION 2: THE LANDLORD'S DILEMMA (PAIN POINTS) ── -->
<section class="bg-white py-16 sm:py-20 lg:py-24 border-b border-slate-100">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="max-w-3xl mb-12">
            <div class="mb-3 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-rose-500">
                <i class="fa-solid fa-triangle-exclamation text-xs"></i>
                THE COST OF DIY LEASING
            </div>
            <h2 class="font-display text-3xl font-normal tracking-tight text-brand-navy sm:text-4xl">
                Why Self-Managing Leasing Carries Hidden Risks
            </h2>
            <p class="mt-3 text-slate-600 text-sm sm:text-base">
                Finding the wrong tenant costs thousands in unpaid rent, LTB delays, and property damage.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm hover:shadow-md transition">
                <div class="size-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center mb-4">
                    <i class="fa-solid fa-clock text-lg"></i>
                </div>
                <h3 class="text-base font-bold text-brand-navy mb-2">Weeks of Lost Rent</h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                    Overpricing or weak syndication causes listings to sit on the market for 6–8 weeks, costing an entire month of revenue.
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm hover:shadow-md transition">
                <div class="size-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center mb-4">
                    <i class="fa-solid fa-user-xmark text-lg"></i>
                </div>
                <h3 class="text-base font-bold text-brand-navy mb-2">Fabricated Applications</h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                    Sophisticated fraudulent paystubs and fake references slip right past basic credit checks without forensic verification.
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm hover:shadow-md transition">
                <div class="size-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center mb-4">
                    <i class="fa-solid fa-gavel text-lg"></i>
                </div>
                <h3 class="text-base font-bold text-brand-navy mb-2">Tenancy Board Disputes</h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                    Missing addenda or non-standard riders can invalidate your legal position before the Landlord & Tenant Board.
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-sm hover:shadow-md transition">
                <div class="size-11 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center mb-4">
                    <i class="fa-solid fa-calendar-xmark text-lg"></i>
                </div>
                <h3 class="text-base font-bold text-brand-navy mb-2">Endless Unqualified Tours</h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                    Hours spent rushing to evening showings only to have unvetted prospects fail to show or fail basic income criteria.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- ── SECTION 3: COMPARISON TABLE (HOUSING365 VS DIY VS TRADITIONAL BROKER) ── -->
<section class="bg-[#F8FAFD] py-16 sm:py-20 lg:py-24">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="max-w-3xl mb-12">
            <div class="mb-3 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                THE PROVEN DIFFERENCE
            </div>
            <h2 class="font-display text-3xl font-normal tracking-tight text-brand-navy sm:text-4xl">
                How Housing365 Compares
            </h2>
        </div>

        <div class="overflow-x-auto rounded-3xl border border-slate-200/80 bg-white shadow-sm">
            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                <thead>
                    <tr class="border-b border-slate-200 bg-slate-50/70 text-slate-700">
                        <th class="p-5 font-bold">Execution Feature</th>
                        <th class="p-5 font-bold text-brand-cyan bg-brand-cyan/5 border-x border-brand-cyan/20">Housing365 Managed</th>
                        <th class="p-5 font-bold text-slate-500">DIY Landlord</th>
                        <th class="p-5 font-bold text-slate-500">Traditional Broker</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700">
                    <tr>
                        <td class="p-5 font-semibold text-brand-navy">Upfront Fees</td>
                        <td class="p-5 bg-brand-cyan/5 border-x border-brand-cyan/20 font-bold text-emerald-600"><i class="fa-solid fa-check mr-2"></i> $0 Upfront</td>
                        <td class="p-5 text-slate-500">Free, but unpaid hours</td>
                        <td class="p-5 text-slate-500">Retainer or listing fee</td>
                    </tr>
                    <tr>
                        <td class="p-5 font-semibold text-brand-navy">Syndication Reach</td>
                        <td class="p-5 bg-brand-cyan/5 border-x border-brand-cyan/20 font-bold text-emerald-600"><i class="fa-solid fa-check mr-2"></i> 40+ Portals &amp; MLS</td>
                        <td class="p-5 text-slate-500">Kijiji &amp; FB Marketplace</td>
                        <td class="p-5 text-slate-500">Realtor.ca MLS only</td>
                    </tr>
                    <tr>
                        <td class="p-5 font-semibold text-brand-navy">Screening Depth</td>
                        <td class="p-5 bg-brand-cyan/5 border-x border-brand-cyan/20 font-bold text-emerald-600"><i class="fa-solid fa-check mr-2"></i> 20-Point Equifax &amp; Income</td>
                        <td class="p-5 text-slate-500">Basic credit score</td>
                        <td class="p-5 text-slate-500">Basic credit check</td>
                    </tr>
                    <tr>
                        <td class="p-5 font-semibold text-brand-navy">Rent Guarantee Option</td>
                        <td class="p-5 bg-brand-cyan/5 border-x border-brand-cyan/20 font-bold text-emerald-600"><i class="fa-solid fa-check mr-2"></i> Available</td>
                        <td class="p-5 text-slate-500">None</td>
                        <td class="p-5 text-slate-500">None</td>
                    </tr>
                    <tr>
                        <td class="p-5 font-semibold text-brand-navy">Digital Owner Portal</td>
                        <td class="p-5 bg-brand-cyan/5 border-x border-brand-cyan/20 font-bold text-emerald-600"><i class="fa-solid fa-check mr-2"></i> 24/7 Live Status</td>
                        <td class="p-5 text-slate-500">Spreadsheets</td>
                        <td class="p-5 text-slate-500">Periodic phone calls</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</section>

<!-- ── SECTION 4: CALL TO ACTION BANNER ── -->
<section class="relative overflow-hidden bg-brand-navy py-16 text-white sm:py-20 lg:py-24">
    <div class="relative mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="flex flex-col items-start justify-between gap-8 rounded-3xl border border-white/10 bg-white/5 p-8 backdrop-blur-sm sm:p-12 lg:flex-row lg:items-center">
            <div class="max-w-2xl">
                <div class="mb-3 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                    <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                    START IN 60 SECONDS
                </div>
                <h2 class="font-display text-3xl font-normal tracking-tight text-white sm:text-4xl lg:text-5xl">
                    Get Your Unit Leased with Total Peace of Mind
                </h2>
                <p class="mt-4 text-base text-white/70 sm:text-lg">
                    Speak with an Ontario leasing expert today. Receive an in-depth rental comparative market analysis within one business day.
                </p>
            </div>

            <div class="shrink-0">
                <a href="{{ route('contact') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan px-8 py-4 text-base font-bold text-white shadow-xl shadow-brand-cyan/25 transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand-cyan-hover">
                    <span>Talk to an Expert</span>
                    <i class="fa-solid fa-arrow-right text-sm"></i>
                </a>
            </div>
        </div>
    </div>
</section>

@endsection
