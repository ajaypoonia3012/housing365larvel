@extends('layouts.app')

@section('title', 'Property Management Pricing & Plans | Housing 365')
@section('meta_description', 'Clear, transparent property management pricing for residential landlords, condo owners, and multi-family investors across Canada and the US.')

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
                TRANSPARENT & PREDICTABLE
            </div>

            <!-- Headline -->
            <h1 class="font-display text-4xl font-normal leading-[1.12] tracking-tight text-brand-navy sm:text-5xl md:text-6xl">
                Clear Pricing Plans, 
                <span class="font-display font-medium text-brand-cyan">Maximum Returns.</span>
            </h1>

            <!-- Subheadline -->
            <p class="mt-5 text-base leading-relaxed text-slate-600 sm:text-lg">
                No hidden retainer fees, zero markups on routine repairs, and never any charges during vacancy. We only succeed when your suites generate top-tier rental cash flow.
            </p>

            <!-- Value Highlights -->
            <div class="mt-8 flex flex-wrap justify-center items-center gap-6 text-xs font-semibold text-slate-700">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                    <span>$0 Onboarding Fee</span>
                </div>
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                    <span>Cancel Anytime</span>
                </div>
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                    <span>Guaranteed Rent Coverage</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ── SECTION 2: 3-TIER PRICING CARDS ── -->
<section class="py-12 sm:py-16 lg:py-20 bg-[#F8FAFD]">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-stretch">
            
            <!-- Plan 1: Tenant Placement -->
            <div class="bg-white rounded-3xl p-8 sm:p-10 border border-slate-200/80 shadow-sm flex flex-col justify-between transition-all duration-300 hover:shadow-xl hover:-translate-y-1">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block mb-2">Self-Managers</span>
                    <h3 class="font-display text-2xl font-normal text-brand-navy mb-2">Tenant Placement</h3>
                    <p class="text-slate-500 text-xs sm:text-sm mb-6 leading-relaxed">Ideal for landlords who enjoy managing day-to-day operations but want vetted, certified tenants placed rapidly.</p>

                    <div class="mb-6 pb-6 border-b border-slate-100">
                        <span class="font-display text-4xl sm:text-5xl font-normal text-brand-navy">50%</span>
                        <span class="text-xs font-semibold text-slate-500 block mt-1">of first month rent (one-time fee)</span>
                    </div>

                    <ul class="space-y-3.5 text-xs sm:text-sm text-slate-600 mb-8">
                        <li class="flex items-center gap-3"><i class="fa-solid fa-check text-brand-cyan text-sm"></i> <span>Professional HDR Photography & 3D Tour</span></li>
                        <li class="flex items-center gap-3"><i class="fa-solid fa-check text-brand-cyan text-sm"></i> <span>Multi-channel Syndication across 15+ Portals</span></li>
                        <li class="flex items-center gap-3"><i class="fa-solid fa-check text-brand-cyan text-sm"></i> <span>Exhaustive Equifax Credit & Fraud Checks</span></li>
                        <li class="flex items-center gap-3"><i class="fa-solid fa-check text-brand-cyan text-sm"></i> <span>Income, Employment & Landlord References</span></li>
                        <li class="flex items-center gap-3"><i class="fa-solid fa-check text-brand-cyan text-sm"></i> <span>Provincial / State Legal Tenancy Lease Execution</span></li>
                    </ul>
                </div>

                <a href="{{ route('contact') }}" class="w-full text-center py-3.5 rounded-xl bg-slate-100 hover:bg-brand-navy hover:text-white text-brand-navy font-bold text-xs uppercase tracking-wider transition shadow-sm">
                    Choose Placement
                </a>
            </div>

            <!-- Plan 2: Most Popular (Full Management) -->
            <div class="bg-brand-navy text-white rounded-3xl p-8 sm:p-10 border-2 border-brand-cyan shadow-2xl flex flex-col justify-between relative transform md:-translate-y-3 transition-all duration-300 hover:shadow-brand-cyan/20">
                <div class="absolute -top-3.5 left-1/2 -translate-x-1/2 bg-brand-cyan text-white px-4 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider shadow-lg shadow-brand-cyan/30 flex items-center gap-1.5">
                    <i class="fa-solid fa-star text-[10px]"></i>
                    Most Popular Choice
                </div>

                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-brand-cyan block mb-2">Hands-Off Landlords</span>
                    <h3 class="font-display text-2xl font-normal text-white mb-2">Full Management</h3>
                    <p class="text-slate-300 text-xs sm:text-sm mb-6 leading-relaxed">Complete peace of mind. We handle automated rent collection, repairs, 24/7 emergencies, audits, and payouts.</p>

                    <div class="mb-6 pb-6 border-b border-white/10">
                        <span class="font-display text-4xl sm:text-5xl font-normal text-brand-cyan">7%</span>
                        <span class="text-xs font-semibold text-slate-300 block mt-1">of monthly collected rent</span>
                    </div>

                    <ul class="space-y-3.5 text-xs sm:text-sm text-slate-200 mb-8">
                        <li class="flex items-center gap-3"><i class="fa-solid fa-check text-brand-cyan text-sm"></i> <span>Everything in Tenant Placement Included</span></li>
                        <li class="flex items-center gap-3"><i class="fa-solid fa-check text-brand-cyan text-sm"></i> <span>Automated Rent Collection & Direct Deposit</span></li>
                        <li class="flex items-center gap-3"><i class="fa-solid fa-check text-brand-cyan text-sm"></i> <span>24/7 Emergency Response Line for Residents</span></li>
                        <li class="flex items-center gap-3"><i class="fa-solid fa-check text-brand-cyan text-sm"></i> <span>Licensed Trades at Pre-Negotiated Wholesale Rates</span></li>
                        <li class="flex items-center gap-3"><i class="fa-solid fa-check text-brand-cyan text-sm"></i> <span>Bi-Annual Photographic Inspection Audits</span></li>
                        <li class="flex items-center gap-3"><i class="fa-solid fa-check text-brand-cyan text-sm"></i> <span>Real-Time Owner Portal & Monthly Statements</span></li>
                    </ul>
                </div>

                <a href="{{ route('contact') }}" class="w-full text-center py-4 rounded-xl bg-brand-cyan hover:bg-brand-cyan-hover text-white font-bold text-xs uppercase tracking-wider transition shadow-lg shadow-brand-cyan/30">
                    Get Started Today
                </a>
            </div>

            <!-- Plan 3: Institutional Lease-Up -->
            <div class="bg-white rounded-3xl p-8 sm:p-10 border border-slate-200/80 shadow-sm flex flex-col justify-between transition-all duration-300 hover:shadow-xl hover:-translate-y-1">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block mb-2">Portfolios & Developers</span>
                    <h3 class="font-display text-2xl font-normal text-brand-navy mb-2">Institutional Lease-Up</h3>
                    <p class="text-slate-500 text-xs sm:text-sm mb-6 leading-relaxed">For multi-family properties, corporate blocks, and purpose-built rental communities requiring fast absorption.</p>

                    <div class="mb-6 pb-6 border-b border-slate-100">
                        <span class="font-display text-4xl sm:text-5xl font-normal text-brand-navy">Custom</span>
                        <span class="text-xs font-semibold text-slate-500 block mt-1">volume-based tiered rate matrix</span>
                    </div>

                    <ul class="space-y-3.5 text-xs sm:text-sm text-slate-600 mb-8">
                        <li class="flex items-center gap-3"><i class="fa-solid fa-check text-brand-cyan text-sm"></i> <span>Dedicated On-Site Leasing Specialists</span></li>
                        <li class="flex items-center gap-3"><i class="fa-solid fa-check text-brand-cyan text-sm"></i> <span>Pre-Development Unit Mix & Pricing Modeling</span></li>
                        <li class="flex items-center gap-3"><i class="fa-solid fa-check text-brand-cyan text-sm"></i> <span>Dynamic Yield & Market Absorption Algorithms</span></li>
                        <li class="flex items-center gap-3"><i class="fa-solid fa-check text-brand-cyan text-sm"></i> <span>Targeted Multi-Channel Digital Ads & Campaigns</span></li>
                        <li class="flex items-center gap-3"><i class="fa-solid fa-check text-brand-cyan text-sm"></i> <span>95%+ Occupancy Stabilization Commitment</span></li>
                    </ul>
                </div>

                <a href="{{ route('contact') }}" class="w-full text-center py-3.5 rounded-xl bg-slate-100 hover:bg-brand-navy hover:text-white text-brand-navy font-bold text-xs uppercase tracking-wider transition shadow-sm">
                    Request Proposal
                </a>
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
                        FREE PROPERTY APPRAISAL
                    </div>
                    <h2 class="font-display text-3xl font-normal tracking-tight text-white sm:text-4xl lg:text-5xl">
                        Find Out What Your Rental Should Be Earning
                    </h2>
                    <p class="mt-4 text-base text-white/70 sm:text-lg">
                        Get a detailed rental market valuation analysis with zero obligation from our local brokerage experts.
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
