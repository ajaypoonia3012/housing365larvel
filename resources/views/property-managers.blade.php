@extends('layouts.app')

@section('title', $page->meta_title ?? 'Outsourced Leasing for Property Managers & PMCs | Housing 365')
@section('meta_description', $page->meta_description ?? 'Outsource the leasing operation and keep the management contract. White-label leasing-as-a-service for PM firms with rapid 14-day lease-up, structured screening, and PMS-integrated handoff.')

@section('content')

<!-- ── BREADCRUMB ── -->
<div class="bg-white border-b border-slate-100 py-3.5 text-xs text-slate-500">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16 flex items-center space-x-2">
        <a href="{{ route('home') }}" class="hover:text-brand-cyan transition font-medium">Home</a>
        <span class="text-slate-300">/</span>
        <span class="text-brand-navy font-bold">Property Managers</span>
    </div>
</div>

<!-- ── HERO SHOWCASE (DARK EDITORIAL) ── -->
<section class="relative overflow-hidden bg-slate-950 py-16 sm:py-20 lg:py-28 text-white">
    <div class="absolute inset-0 overflow-hidden">
        <img src="https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=2400&q=80" 
             alt="High-density multi-family properties" 
             class="w-full h-full object-cover opacity-20 scale-105">
        <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/80 to-slate-950/50"></div>
    </div>

    <div class="relative mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="max-w-3xl">
            <!-- Eyebrow Badge -->
            <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-brand-cyan/30 bg-brand-cyan/10 px-3.5 py-1 text-xs font-bold uppercase tracking-wider text-brand-cyan backdrop-blur-md">
                <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan animate-pulse"></span>
                {{ $page->hero_badge ?? 'WHITE-LABEL LEASING-AS-A-SERVICE' }}
            </div>

            <!-- Headline -->
            <h1 class="font-display text-4xl font-normal leading-[1.15] tracking-tight text-white sm:text-5xl lg:text-6xl">
                {!! $page->hero_title ?? 'Outsource the Leasing. <br><span class="font-display font-medium text-brand-cyan">Keep the Management Contract.</span>' !!}
            </h1>

            <!-- Subheadline -->
            <p class="mt-6 text-base sm:text-lg leading-relaxed text-slate-300 max-w-2xl">
                {{ $page->hero_subtitle ?? 'End-to-end leasing execution designed specifically for property management companies and asset managers. We absorb the marketing, showing, and screening overhead while you retain long-term property management fees.' }}
            </p>

            <!-- CTAs -->
            <div class="mt-8 flex flex-wrap items-center gap-4">
                <a href="{{ route('contact', ['type' => 'pmc']) }}" 
                   class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan px-7 py-3.5 text-sm font-bold text-white shadow-xl shadow-brand-cyan/30 transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand-cyan-hover">
                    <span>Discuss Partnership</span>
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                </a>

                <a href="{{ route('services') }}" 
                   class="inline-flex items-center justify-center rounded-xl border border-white/20 bg-white/10 px-7 py-3.5 text-sm font-bold text-white backdrop-blur-md transition-all duration-200 hover:-translate-y-0.5 hover:bg-white/20">
                    <span>How It Integrates</span>
                </a>
            </div>
        </div>

        <!-- 4-Stat Strip -->
        <div class="mt-16 sm:mt-20 grid grid-cols-2 sm:grid-cols-4 gap-4 pt-10 border-t border-white/10">
            <div>
                <span class="font-display text-3xl sm:text-4xl font-bold text-brand-cyan">100%</span>
                <p class="text-xs sm:text-sm text-slate-400 mt-1">Management Retention</p>
            </div>
            <div>
                <span class="font-display text-3xl sm:text-4xl font-bold text-white">12 Days</span>
                <p class="text-xs sm:text-sm text-slate-400 mt-1">Average Lease-Up Time</p>
            </div>
            <div>
                <span class="font-display text-3xl sm:text-4xl font-bold text-white">$0</span>
                <p class="text-xs sm:text-sm text-slate-400 mt-1">Fixed Payroll Overhead</p>
            </div>
            <div>
                <span class="font-display text-3xl sm:text-4xl font-bold text-emerald-400">Yardi &bull; AppFolio</span>
                <p class="text-xs sm:text-sm text-slate-400 mt-1">PMS Seamless Handoff</p>
            </div>
        </div>
    </div>
</section>

<!-- ── THREE PILLARS ── -->
<section class="bg-white py-16 sm:py-20 lg:py-24 border-b border-slate-100">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="max-w-3xl mb-12">
            <div class="mb-3 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                CORE ADVANTAGES
            </div>
            <h2 class="font-display text-3xl font-normal tracking-tight text-brand-navy sm:text-4xl">
                Scale Your Portfolio Without Adding Overhead
            </h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="rounded-3xl border border-slate-200/80 bg-[#F8FAFD] p-8 flex flex-col justify-between">
                <div>
                    <div class="size-12 rounded-2xl bg-sky-50 text-brand-cyan flex items-center justify-center text-xl mb-6">
                        <i class="fa-solid fa-layer-group"></i>
                    </div>
                    <h3 class="text-xl font-bold text-brand-navy mb-3">One Accountable Operator</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Listing photography, syndication across 40+ platforms, tour management, screening, lease execution, and deposit collection executed by a single dedicated team.
                    </p>
                </div>
            </div>

            <div class="rounded-3xl border border-slate-200/80 bg-[#F8FAFD] p-8 flex flex-col justify-between">
                <div>
                    <div class="size-12 rounded-2xl bg-sky-50 text-brand-cyan flex items-center justify-center text-xl mb-6">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                    <h3 class="text-xl font-bold text-brand-navy mb-3">Strict Underwriting Protocol</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Cross-border Equifax credit evaluation, payroll verification, previous landlord audits, and public registry screening protecting your management reputation.
                    </p>
                </div>
            </div>

            <div class="rounded-3xl border border-slate-200/80 bg-[#F8FAFD] p-8 flex flex-col justify-between">
                <div>
                    <div class="size-12 rounded-2xl bg-sky-50 text-brand-cyan flex items-center justify-center text-xl mb-6">
                        <i class="fa-solid fa-arrows-split-up-and-left"></i>
                    </div>
                    <h3 class="text-xl font-bold text-brand-navy mb-3">PMS-Integrated Handoff</h3>
                    <p class="text-slate-600 text-sm leading-relaxed">
                        Once the lease is signed and funds are received, completed tenant files and compliance addenda are exported straight into your Yardi, AppFolio, or Buildium workflow.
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
            <h2 class="font-display text-3xl sm:text-4xl font-normal">Ready to Streamline Your Leasing Operations?</h2>
            <p class="text-white/70 text-sm mt-2">Partner with Housing365 for flexible, on-demand leasing execution.</p>
        </div>
        <a href="{{ route('contact', ['type' => 'pmc']) }}" class="inline-flex items-center gap-2 rounded-xl bg-brand-cyan px-7 py-3.5 text-sm font-bold text-white shadow-xl hover:bg-brand-cyan-hover transition">
            <span>Schedule Partner Discovery</span>
            <i class="fa-solid fa-arrow-right text-xs"></i>
        </a>
    </div>
</section>

@endsection
