@extends('layouts.app')

@section('title', $page->meta_title ?? 'Platform & Technology | Cloud Leasing Intelligence | Housing 365')
@section('meta_description', $page->meta_description ?? 'Experience the Housing 365 owner command center. 24/7 real-time showing updates, tenant application tracking, digital lease agreements, and transparent financial reporting.')

@section('content')

<!-- ── BREADCRUMB ── -->
<div class="bg-white border-b border-slate-100 py-3.5 text-xs text-slate-500">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16 flex items-center space-x-2">
        <a href="{{ route('home') }}" class="hover:text-brand-cyan transition font-medium">Home</a>
        <span class="text-slate-300">/</span>
        <span class="text-brand-navy font-bold">Portal &amp; Technology</span>
    </div>
</div>

<!-- ── HERO SHOWCASE ── -->
<section class="relative overflow-hidden bg-slate-950 py-16 sm:py-20 lg:py-28 text-white">
    <div class="pointer-events-none absolute -left-40 top-0 h-[500px] w-[500px] rounded-full opacity-30 blur-3xl" style="background: radial-gradient(circle, rgba(0,174,239,0.3) 0%, transparent 70%)" aria-hidden="true"></div>

    <div class="relative mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="max-w-3xl mx-auto text-center">
            <!-- Eyebrow Badge -->
            <div class="mb-4 inline-flex items-center gap-2 rounded-full border border-brand-cyan/30 bg-brand-cyan/10 px-3.5 py-1 text-xs font-bold uppercase tracking-wider text-brand-cyan backdrop-blur-md">
                <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan animate-pulse"></span>
                {{ $page->hero_badge ?? 'PROPRIETARY LEASING INTELLIGENCE' }}
            </div>

            <!-- Headline -->
            <h1 class="font-display text-4xl font-normal leading-[1.15] tracking-tight text-white sm:text-5xl lg:text-6xl">
                {!! $page->hero_title ?? 'Real-Time Transparency. <br><span class="font-display font-medium text-brand-cyan">Zero Black-Box Management.</span>' !!}
            </h1>

            <!-- Subheadline -->
            <p class="mt-6 text-base sm:text-lg leading-relaxed text-slate-300 max-w-2xl mx-auto">
                {{ $page->hero_subtitle ?? 'No more chasing down agents for email updates. Watch showings booked in real time, inspect applicant credit dossiers, and countersign legal leases directly from your smartphone or desktop.' }}
            </p>

            <!-- CTAs -->
            <div class="mt-8 flex flex-wrap justify-center items-center gap-4">
                <a href="{{ route('contact') }}" 
                   class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan px-7 py-3.5 text-sm font-bold text-white shadow-xl shadow-brand-cyan/30 transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand-cyan-hover">
                    <span>Request Portal Access</span>
                    <i class="fa-solid fa-arrow-right text-xs"></i>
                </a>
            </div>
        </div>

        <!-- Floating Browser Mockup Preview -->
        <div class="mt-14 max-w-5xl mx-auto rounded-3xl border border-white/20 bg-slate-900/90 shadow-2xl overflow-hidden backdrop-blur-md">
            <!-- Browser Header -->
            <div class="flex items-center justify-between px-6 py-3.5 border-b border-white/10 bg-slate-950/60">
                <div class="flex items-center gap-2">
                    <span class="size-3 rounded-full bg-rose-500"></span>
                    <span class="size-3 rounded-full bg-amber-500"></span>
                    <span class="size-3 rounded-full bg-emerald-500"></span>
                </div>
                <div class="px-6 py-1 rounded-lg bg-slate-800/80 text-[11px] font-mono text-slate-400">
                    https://app.housing365.com/owner/dashboard
                </div>
                <div class="flex items-center gap-2 text-slate-400 text-xs">
                    <i class="fa-solid fa-shield-halved text-emerald-400"></i>
                    <span>256-Bit Encrypted</span>
                </div>
            </div>

            <!-- Tabbed Portal View Content -->
            <div class="p-6 sm:p-8">
                <!-- Navigation Tabs -->
                <div class="flex flex-wrap gap-2 border-b border-white/10 pb-4 mb-6">
                    <button type="button" onclick="switchPortalTab(0)" id="portal-tab-0" class="portal-tab-btn active px-4 py-2 rounded-xl text-xs font-bold bg-brand-cyan text-white shadow">
                        Owner Dashboard
                    </button>
                    <button type="button" onclick="switchPortalTab(1)" id="portal-tab-1" class="portal-tab-btn px-4 py-2 rounded-xl text-xs font-bold text-slate-400 hover:text-white transition">
                        Showings &amp; Offers
                    </button>
                    <button type="button" onclick="switchPortalTab(2)" id="portal-tab-2" class="portal-tab-btn px-4 py-2 rounded-xl text-xs font-bold text-slate-400 hover:text-white transition">
                        Lead Analytics
                    </button>
                    <button type="button" onclick="switchPortalTab(3)" id="portal-tab-3" class="portal-tab-btn px-4 py-2 rounded-xl text-xs font-bold text-slate-400 hover:text-white transition">
                        Wallet &amp; Direct Deposit
                    </button>
                </div>

                <!-- Tab 0: Owner Dashboard -->
                <div id="portal-screen-0" class="portal-screen-content">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                        <div class="p-5 rounded-2xl bg-white/5 border border-white/10">
                            <span class="text-xs text-slate-400 block mb-1">Total Monthly Rent Collected</span>
                            <span class="font-display text-2xl sm:text-3xl font-bold text-emerald-400">$18,450.00</span>
                            <span class="text-[11px] text-emerald-500 font-semibold block mt-1"><i class="fa-solid fa-arrow-trend-up mr-1"></i> 100% on-time collection</span>
                        </div>
                        <div class="p-5 rounded-2xl bg-white/5 border border-white/10">
                            <span class="text-xs text-slate-400 block mb-1">Portfolio Occupancy</span>
                            <span class="font-display text-2xl sm:text-3xl font-bold text-brand-cyan">100%</span>
                            <span class="text-[11px] text-slate-400 block mt-1">6 Active Units &bull; 0 Vacancies</span>
                        </div>
                        <div class="p-5 rounded-2xl bg-white/5 border border-white/10">
                            <span class="text-xs text-slate-400 block mb-1">Upcoming Tour Appointments</span>
                            <span class="font-display text-2xl sm:text-3xl font-bold text-white">4 Booked</span>
                            <span class="text-[11px] text-brand-cyan block mt-1">Next: Unit 1402 &bull; Today 3:00 PM</span>
                        </div>
                    </div>

                    <div class="p-5 rounded-2xl bg-white/5 border border-white/10">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-4">Recent Portfolio Activity</h4>
                        <div class="space-y-3 text-xs">
                            <div class="flex items-center justify-between pb-3 border-b border-white/5">
                                <div class="flex items-center gap-3">
                                    <span class="size-2 rounded-full bg-emerald-400"></span>
                                    <span>Deposit confirmed for Unit 2204 ($2,750.00)</span>
                                </div>
                                <span class="text-slate-400 font-mono">10 mins ago</span>
                            </div>
                            <div class="flex items-center justify-between pb-3 border-b border-white/5">
                                <div class="flex items-center gap-3">
                                    <span class="size-2 rounded-full bg-brand-cyan"></span>
                                    <span>Equifax 780 score applicant dossier ready for review</span>
                                </div>
                                <span class="text-slate-400 font-mono">1 hour ago</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <span class="size-2 rounded-full bg-blue-400"></span>
                                    <span>MLS listing refreshed across Realtor.ca and Rentals.ca</span>
                                </div>
                                <span class="text-slate-400 font-mono">4 hours ago</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tab 1: Showings & Offers -->
                <div id="portal-screen-1" class="portal-screen-content hidden">
                    <div class="space-y-3 text-xs">
                        <div class="p-4 rounded-xl bg-white/5 border border-white/10 flex items-center justify-between">
                            <div>
                                <span class="font-bold text-white block text-sm">Unit 1402 — 2 Bed Luxury Condo</span>
                                <span class="text-slate-400">In-Person Showing &bull; Lead: Michael R. &bull; Verified ID</span>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-400 text-[11px] font-bold">Confirmed</span>
                        </div>
                        <div class="p-4 rounded-xl bg-white/5 border border-white/10 flex items-center justify-between">
                            <div>
                                <span class="font-bold text-white block text-sm">Unit 805 — Downtown Toronto Loft</span>
                                <span class="text-slate-400">Formal Tenancy Offer: $2,450/mo &bull; Move-in: 1st of month</span>
                            </div>
                            <span class="px-3 py-1 rounded-full bg-brand-cyan/20 text-brand-cyan text-[11px] font-bold">Under Review</span>
                        </div>
                    </div>
                </div>

                <!-- Tab 2: Lead Analytics -->
                <div id="portal-screen-2" class="portal-screen-content hidden">
                    <div class="p-6 rounded-2xl bg-white/5 border border-white/10 text-center">
                        <span class="font-display text-4xl font-bold text-brand-cyan">148</span>
                        <p class="text-xs text-slate-400 mt-1">Unique prospective tenant views across syndicated feeds this week</p>
                    </div>
                </div>

                <!-- Tab 3: Wallet & Direct Deposit -->
                <div id="portal-screen-3" class="portal-screen-content hidden">
                    <div class="p-6 rounded-2xl bg-white/5 border border-white/10">
                        <span class="text-xs text-slate-400 block mb-2">Automated Payout Schedule</span>
                        <p class="text-sm text-slate-200">Pre-authorized ACH / EFT direct deposits sent directly to your institutional bank account on the 1st of each month with automated year-end tax reconciliations.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ── CTA BANNER ── -->
<section class="bg-white py-16 sm:py-20 border-t border-slate-100">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16 text-center">
        <h2 class="font-display text-3xl sm:text-4xl text-brand-navy">Experience Modern Property Management</h2>
        <p class="text-slate-600 text-sm sm:text-base mt-3 max-w-xl mx-auto">Get connected to the Housing365 portal today with your first property listing.</p>
        <div class="mt-8">
            <a href="{{ route('contact') }}" class="inline-flex items-center gap-2 rounded-xl bg-brand-cyan px-7 py-3.5 text-sm font-bold text-white shadow-xl hover:bg-brand-cyan-hover transition">
                <span>Talk to an Expert</span>
                <i class="fa-solid fa-arrow-right text-xs"></i>
            </a>
        </div>
    </div>
</section>

@push('scripts')
<script>
    function switchPortalTab(idx) {
        document.querySelectorAll('.portal-screen-content').forEach((screen, i) => {
            if (i === idx) {
                screen.classList.remove('hidden');
            } else {
                screen.classList.add('hidden');
            }
        });

        document.querySelectorAll('.portal-tab-btn').forEach((btn, i) => {
            if (i === idx) {
                btn.className = 'portal-tab-btn active px-4 py-2 rounded-xl text-xs font-bold bg-brand-cyan text-white shadow';
            } else {
                btn.className = 'portal-tab-btn px-4 py-2 rounded-xl text-xs font-bold text-slate-400 hover:text-white transition';
            }
        });
    }
</script>
@endpush

@endsection
