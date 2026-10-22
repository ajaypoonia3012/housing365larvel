@extends('layouts.app')

@section('title', 'MLS® Property Discovery | Coming Soon | Housing 365')
@section('meta_description', 'Our authorized Canadian Real Estate Association (CREA) Data Distribution Facility (DDF®) property discovery portal is preparing for launch.')

@section('content')
<meta name="robots" content="noindex, nofollow">

<section class="relative overflow-hidden bg-gradient-to-b from-[#F7FAFD] via-white to-white py-16 sm:py-24">
    <div class="pointer-events-none absolute -left-40 top-0 h-[500px] w-[500px] rounded-full opacity-40 blur-3xl" style="background: radial-gradient(circle, rgba(0,174,239,0.18) 0%, transparent 70%)" aria-hidden="true"></div>

    <div class="relative mx-auto w-full max-w-4xl px-4 sm:px-6 lg:px-8 text-center">
        <!-- Badge -->
        <div class="mb-6 inline-flex items-center gap-2 rounded-full border border-amber-300 bg-amber-50 px-4 py-1.5 text-xs font-bold uppercase tracking-wider text-amber-800">
            <i class="fa-solid fa-clock-rotate-left text-amber-600"></i>
            Integration Module Pre-Approval Status
        </div>

        <h1 class="font-display text-3xl font-bold tracking-tight text-brand-navy sm:text-5xl">
            MLS® & DDF® Property Discovery
            <span class="block mt-2 text-brand-cyan">Preparing for Authorized Launch</span>
        </h1>

        <p class="mt-6 text-base leading-relaxed text-slate-600 sm:text-lg max-w-2xl mx-auto">
            The Canadian Real Estate Association (CREA) Data Distribution Facility (DDF®) module is built in isolated pre-approval mode. Direct feed synchronization and listing publication will be activated once official CREA licensing and access verification are completed.
        </p>

        <div class="mt-10 rounded-2xl border border-slate-200 bg-white p-6 sm:p-8 text-left shadow-sm">
            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500 mb-4 flex items-center gap-2">
                <i class="fa-solid fa-shield-halved text-brand-cyan"></i>
                Compliance & Isolation Safeguards Active
            </h2>
            <ul class="space-y-3 text-sm text-slate-600">
                <li class="flex items-start gap-3">
                    <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5"></i>
                    <span><strong>Pre-Approval Gating:</strong> Public listing publication is disabled until all legal, feed, and attribution requirements are verified.</span>
                </li>
                <li class="flex items-start gap-3">
                    <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5"></i>
                    <span><strong>Full Database Isolation:</strong> The DDF® module operates on independent tables without modifying existing Housing365 rental properties.</span>
                </li>
                <li class="flex items-start gap-3">
                    <i class="fa-solid fa-circle-check text-emerald-500 mt-0.5"></i>
                    <span><strong>Attribution & Trademark Protections:</strong> Full adherence to CREA and REALTOR.ca branding guidelines is prepared for deployment.</span>
                </li>
            </ul>
        </div>

        <div class="mt-10 flex flex-wrap justify-center items-center gap-4">
            <a href="{{ route('properties.index') }}" class="inline-flex items-center gap-2 rounded-xl bg-brand-cyan px-6 py-3.5 text-sm font-bold text-white shadow-md hover:bg-brand-cyan/90 transition">
                <i class="fa-solid fa-building"></i>
                Browse Verified Housing365 Rentals
            </a>
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-6 py-3.5 text-sm font-bold text-slate-700 hover:bg-slate-50 transition">
                Return to Homepage
            </a>
        </div>
    </div>
</section>
@endsection
