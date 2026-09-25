@extends('layouts.app')

@section('title', 'Property Management Pricing & Plans')
@section('meta_description', 'Clear, transparent property management pricing for residential owners and multi-family investors.')

@section('content')

<!-- Header Banner -->
<div class="bg-navy-950 text-white py-16 px-4 sm:px-6 lg:px-8 border-b border-navy-900">
    <div class="max-w-7xl mx-auto text-center">
        <span class="text-xs font-extrabold uppercase tracking-widest text-cyan block mb-2">{{ $page->hero_badge ?? 'Simple & Predictable' }}</span>
        <h1 class="text-3xl sm:text-5xl font-extrabold text-white tracking-tight">{{ $page->hero_title ?? 'Transparent Pricing, Maximum Return' }}</h1>
        <p class="text-slate-400 text-sm sm:text-base mt-3 max-w-2xl mx-auto">{{ $page->hero_subtitle ?? 'No upfront setup fees, no markups on routine maintenance, and zero charges during unit vacancies.' }}</p>
    </div>
</div>

<!-- Pricing Cards -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-stretch">
        <!-- Plan 1 -->
        <div class="bg-white rounded-3xl p-8 border border-slate-200/80 shadow-sm flex flex-col justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block mb-2">Self-Managers</span>
                <h3 class="text-2xl font-extrabold text-navy-900 mb-2">Tenant Placement</h3>
                <p class="text-slate-500 text-xs mb-6">Ideal for landlords who like managing day-to-day operations but want vetted, certified tenants.</p>

                <div class="mb-6 pb-6 border-b border-slate-100">
                    <span class="text-4xl font-black text-navy-900">50%</span>
                    <span class="text-xs font-semibold text-slate-500 block mt-1">of first month rent (one-time)</span>
                </div>

                <ul class="space-y-3 text-xs sm:text-sm text-slate-600 mb-8">
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-cyan"></i> <span>Professional HDR Photography</span></li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-cyan"></i> <span>Syndication to 15+ Portals</span></li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-cyan"></i> <span>Full Equifax Credit Checks</span></li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-cyan"></i> <span>Income & Landlord References</span></li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-cyan"></i> <span>Standard Legal Lease Execution</span></li>
                </ul>
            </div>

            <a href="{{ route('contact') }}" class="w-full text-center py-3 rounded-xl bg-slate-100 hover:bg-navy-800 hover:text-white text-navy-900 font-bold text-xs uppercase tracking-wider transition">
                Choose Placement
            </a>
        </div>

        <!-- Plan 2: Most Popular -->
        <div class="bg-navy-900 text-white rounded-3xl p-8 border-2 border-cyan shadow-xl flex flex-col justify-between relative transform md:-translate-y-2">
            <div class="absolute -top-3.5 left-1/2 -translate-x-1/2 bg-cyan text-white px-4 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider shadow-md">
                Most Popular
            </div>

            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-cyan block mb-2">Hands-Off Landlords</span>
                <h3 class="text-2xl font-extrabold text-white mb-2">Full Management</h3>
                <p class="text-slate-300 text-xs mb-6">Complete peace-of-mind. We take care of rent deposits, maintenance, 24/7 emergencies, and inspections.</p>

                <div class="mb-6 pb-6 border-b border-navy-800">
                    <span class="text-4xl font-black text-white">7%</span>
                    <span class="text-xs font-semibold text-cyan block mt-1">of monthly collected rent</span>
                </div>

                <ul class="space-y-3 text-xs sm:text-sm text-slate-200 mb-8">
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-cyan"></i> <span>Everything in Tenant Placement</span></li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-cyan"></i> <span>Automated Rent Collection & PAD</span></li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-cyan"></i> <span>24/7 Emergency Line for Residents</span></li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-cyan"></i> <span>Pre-screened Licensed Trades</span></li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-cyan"></i> <span>Bi-Annual Video Property Audits</span></li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-cyan"></i> <span>Monthly Financial Owner Statements</span></li>
                </ul>
            </div>

            <a href="{{ route('contact') }}" class="w-full text-center py-3.5 rounded-xl bg-cyan hover:bg-cyan-hover text-white font-bold text-xs uppercase tracking-wider transition shadow-lg">
                Get Started Today
            </a>
        </div>

        <!-- Plan 3 -->
        <div class="bg-white rounded-3xl p-8 border border-slate-200/80 shadow-sm flex flex-col justify-between">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block mb-2">Portfolios & Developers</span>
                <h3 class="text-2xl font-extrabold text-navy-900 mb-2">Institutional Lease-Up</h3>
                <p class="text-slate-500 text-xs mb-6">For multi-family properties, corporate blocks, and purpose-built rental communities requiring rapid absorption.</p>

                <div class="mb-6 pb-6 border-b border-slate-100">
                    <span class="text-3xl font-black text-navy-900">Custom</span>
                    <span class="text-xs font-semibold text-slate-500 block mt-1">volume-based rate matrix</span>
                </div>

                <ul class="space-y-3 text-xs sm:text-sm text-slate-600 mb-8">
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-cyan"></i> <span>Dedicated On-Site Leasing Specialists</span></li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-cyan"></i> <span>Pre-Development Unit Mix Modeling</span></li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-cyan"></i> <span>Dynamic Yield & Pricing Algorithms</span></li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-cyan"></i> <span>Targeted Digital Ads & SEO Silos</span></li>
                    <li class="flex items-center gap-2"><i class="fa-solid fa-check text-cyan"></i> <span>95%+ Occupancy Stabilization</span></li>
                </ul>
            </div>

            <a href="{{ route('contact') }}" class="w-full text-center py-3 rounded-xl bg-slate-100 hover:bg-navy-800 hover:text-white text-navy-900 font-bold text-xs uppercase tracking-wider transition">
                Request Proposal
            </a>
        </div>
    </div>
</div>

<!-- FAQs -->
@if(count($faqs) > 0)
<div class="bg-slate-50 py-16 border-t border-slate-200">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <h3 class="text-2xl font-extrabold text-navy-900 text-center mb-8">Pricing Frequently Asked Questions</h3>
        <div class="space-y-4">
            @foreach($faqs as $f)
                <div class="bg-white p-6 rounded-2xl border border-slate-200">
                    <h4 class="font-bold text-navy-900 text-sm sm:text-base mb-2">{{ $f->question }}</h4>
                    <p class="text-slate-600 text-xs sm:text-sm leading-relaxed">{{ $f->answer }}</p>
                </div>
            @endforeach
        </div>
    </div>
</div>
@endif

@endsection
