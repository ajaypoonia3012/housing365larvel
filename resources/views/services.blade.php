@extends('layouts.app')

@section('title', 'Property Management & Rental Services | Housing 365')
@section('meta_description', 'Full-service residential property management, tenant placement, corporate relocation housing, and institutional lease-up services across Canada and the US.')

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
                FULL-SERVICE CAPABILITIES
            </div>

            <!-- Headline -->
            <h1 class="font-display text-4xl font-normal leading-[1.12] tracking-tight text-brand-navy sm:text-5xl md:text-6xl">
                Comprehensive Property Management & 
                <span class="font-display font-medium text-brand-cyan">Leasing Execution.</span>
            </h1>

            <!-- Subheadline -->
            <p class="mt-5 text-base leading-relaxed text-slate-600 sm:text-lg">
                From individual condo investors to institutional multi-family portfolios, we deliver end-to-end leasing operations with zero upfront costs and guaranteed returns.
            </p>

            <!-- Value Highlights -->
            <div class="mt-8 flex flex-wrap justify-center items-center gap-6 text-xs font-semibold text-slate-700">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                    <span>Success-Fee Only</span>
                </div>
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                    <span>Licensed Trade Partners</span>
                </div>
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                    <span>24/7 Dedicated Care</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ── SECTION 2: SERVICES LIST ── -->
<section class="py-12 sm:py-16 lg:py-20 bg-[#F8FAFD]">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="space-y-12">
            @foreach($services as $idx => $srv)
                <div class="bg-white rounded-3xl p-8 sm:p-12 border border-slate-200/80 shadow-sm flex flex-col lg:flex-row items-center gap-10 transition-all duration-300 hover:shadow-xl {{ $idx % 2 == 1 ? 'lg:flex-row-reverse' : '' }}">
                    
                    <!-- Details Column -->
                    <div class="w-full lg:w-3/5">
                        <div class="flex items-center gap-3 mb-4">
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-brand-cyan/10 text-brand-cyan">
                                Solution #0{{ $idx + 1 }}
                            </span>
                            @if($srv->pricing_info)
                                <span class="text-xs font-bold text-slate-500">
                                    <i class="fa-solid fa-tag text-brand-cyan mr-1"></i> {{ $srv->pricing_info }}
                                </span>
                            @endif
                        </div>

                        <h2 class="font-display text-2xl sm:text-3xl font-normal text-brand-navy mb-4 tracking-tight">
                            {{ $srv->title }}
                        </h2>

                        <p class="text-slate-600 text-sm sm:text-base leading-relaxed mb-6">
                            {{ $srv->full_description ?? $srv->short_description }}
                        </p>

                        @if($srv->features && is_array($srv->features))
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 mb-8">
                                @foreach($srv->features as $feat)
                                    <div class="flex items-start text-xs sm:text-sm text-slate-700 font-medium gap-2.5">
                                        <div class="flex size-5 shrink-0 items-center justify-center rounded-full bg-brand-cyan/10 text-brand-cyan mt-0.5">
                                            <i class="fa-solid fa-check text-[10px]"></i>
                                        </div>
                                        <span>{{ $feat }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center gap-4">
                            <a href="{{ route('contact') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan px-6 py-3 text-xs font-bold uppercase tracking-wider text-white shadow-md shadow-brand-cyan/20 hover:bg-brand-cyan-hover transition">
                                <span>Inquire For This Service</span>
                                <i class="fa-solid fa-arrow-right text-[10px]"></i>
                            </a>
                            <a href="{{ route('pricing') }}" class="inline-flex items-center justify-center rounded-xl border border-slate-200 bg-white px-5 py-3 text-xs font-bold text-brand-navy hover:bg-slate-50 transition">
                                View Pricing Plans
                            </a>
                        </div>
                    </div>

                    <!-- Assurance Card Column -->
                    <div class="w-full lg:w-2/5 bg-gradient-to-br from-[#F8FAFD] to-slate-100 rounded-3xl p-8 sm:p-10 border border-slate-200/60 flex flex-col justify-center items-center text-center">
                        <div class="w-16 h-16 rounded-2xl bg-brand-cyan text-white flex items-center justify-center text-2xl mb-5 shadow-lg shadow-brand-cyan/25">
                            <i class="fa-solid fa-shield-halved"></i>
                        </div>
                        <h3 class="font-heading font-bold text-lg text-brand-navy mb-2">Housing 365 Managed Assurance</h3>
                        <p class="text-slate-500 text-xs sm:text-sm leading-relaxed max-w-sm mb-6">
                            Every single contract is backed by rigorous operational standards, licensed trades partnerships, and legal tenancy board compliance.
                        </p>
                        <div class="w-full pt-4 border-t border-slate-200/80 flex items-center justify-around text-xs font-semibold text-slate-600">
                            <span class="flex items-center gap-1.5"><i class="fa-solid fa-check text-brand-cyan"></i> 100% Vetted</span>
                            <span class="flex items-center gap-1.5"><i class="fa-solid fa-check text-brand-cyan"></i> 24/7 Portal</span>
                        </div>
                    </div>

                </div>
            @endforeach
        </div>
    </div>
</section>

<!-- ── SECTION 3: FREQUENTLY ASKED QUESTIONS ── -->
@if(count($faqs) > 0)
<section class="py-16 sm:py-20 lg:py-24 bg-white border-t border-slate-200/80">
    <div class="mx-auto w-full max-w-4xl px-4 sm:px-8">
        <div class="text-center mb-12">
            <div class="mb-3 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                <span class="h-1.5 w-1.5 rounded-full bg-brand-cyan"></span>
                CLARITY & TRANSPARENCY
            </div>
            <h2 class="font-display text-3xl font-normal tracking-tight text-brand-navy sm:text-4xl">
                Service Inquiries & FAQs
            </h2>
            <p class="mt-3 text-sm text-slate-600">Have questions about our fee structures, tenant vetting, or maintenance workflows?</p>
        </div>

        <div class="space-y-4">
            @foreach($faqs as $f)
                <div class="rounded-2xl border border-slate-200/80 bg-[#F8FAFD] p-6 transition hover:border-brand-cyan/40 hover:shadow-sm">
                    <h3 class="font-heading font-bold text-brand-navy text-sm sm:text-base mb-2 flex items-start gap-3">
                        <i class="fa-solid fa-circle-question text-brand-cyan mt-1 shrink-0"></i>
                        <span>{{ $f->question }}</span>
                    </h3>
                    <p class="text-slate-600 text-xs sm:text-sm leading-relaxed pl-7">{{ $f->answer }}</p>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<!-- ── SECTION 4: CALL TO ACTION BANNER ── -->
<section class="py-16 sm:py-20 lg:py-24 bg-[#F8FAFD]">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="relative overflow-hidden rounded-3xl bg-brand-navy px-8 py-12 text-white shadow-2xl sm:px-14 sm:py-16 lg:px-20 lg:py-20">
            <div class="pointer-events-none absolute -right-20 -top-20 size-96 rounded-full bg-brand-cyan/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -left-20 -bottom-20 size-96 rounded-full bg-brand-cyan/15 blur-3xl"></div>

            <div class="relative z-10 flex flex-col items-start justify-between gap-8 lg:flex-row lg:items-center">
                <div class="max-w-2xl">
                    <div class="mb-3 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                        <span class="size-2 rounded-full bg-brand-cyan animate-pulse"></span>
                        CUSTOM LEASING PROPOSALS
                    </div>
                    <h2 class="font-display text-3xl font-normal tracking-tight text-white sm:text-4xl lg:text-5xl">
                        Ready to Maximize Your Rental Portfolio?
                    </h2>
                    <p class="mt-4 text-base text-white/70 sm:text-lg">
                        Speak with a licensed Housing 365 property specialist for a free rental yield assessment today.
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
