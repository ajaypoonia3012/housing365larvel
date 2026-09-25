@extends('layouts.app')

@section('title', 'Client Reviews & Resident Testimonials | Housing 365')
@section('meta_description', 'Read real verified feedback from property owners, institutional landlords, and tenants across Housing 365 communities.')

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
                VERIFIED TESTIMONIALS
            </div>

            <!-- Headline -->
            <h1 class="font-display text-4xl font-normal leading-[1.12] tracking-tight text-brand-navy sm:text-5xl md:text-6xl">
                Trusted by Owners, 
                <span class="font-display font-medium text-brand-cyan">Loved by Residents.</span>
            </h1>

            <!-- Subheadline -->
            <p class="mt-5 text-base leading-relaxed text-slate-600 sm:text-lg">
                We measure our success by the long-term yields of the property owners who partner with us and the quality of life enjoyed by the residents who call our suites home.
            </p>

            <!-- Score Pill -->
            <div class="mt-8 inline-flex items-center gap-4 px-6 py-3 rounded-2xl bg-white border border-slate-200 shadow-md">
                <div class="flex text-amber-400 text-sm space-x-1">
                    <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
                </div>
                <div class="h-4 w-px bg-slate-200"></div>
                <span class="text-xs font-bold text-brand-navy">4.9 / 5.0 Average Rating</span>
                <span class="text-xs text-slate-400 font-medium">Google & Trustpilot Verified</span>
            </div>
        </div>
    </div>
</section>

<!-- ── SECTION 2: 3-METRIC BENCHMARKS ── -->
<section class="border-y border-slate-200/80 bg-white py-8 sm:py-10">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 text-center">
            <div class="p-4">
                <span class="font-display text-4xl font-normal text-brand-navy block">4.9 / 5</span>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 mt-1 block">Verified Rating Average</span>
            </div>
            <div class="p-4 md:border-x md:border-slate-200">
                <span class="font-display text-4xl font-normal text-brand-cyan block">99.4%</span>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 mt-1 block">On-Time Monthly Rent Collection</span>
            </div>
            <div class="p-4">
                <span class="font-display text-4xl font-normal text-brand-navy block">14 Days</span>
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500 mt-1 block">Average Tenant Placement Velocity</span>
            </div>
        </div>
    </div>
</section>

<!-- ── SECTION 3: REVIEWS DIRECTORY ── -->
<section class="py-12 sm:py-16 lg:py-20 bg-[#F8FAFD]">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            @foreach($testimonials as $t)
                <div class="bg-white rounded-3xl p-8 border border-slate-200/80 shadow-sm transition-all duration-300 hover:shadow-xl hover:-translate-y-1 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex text-amber-400 text-xs space-x-1">
                                @for($i = 0; $i < $t->rating; $i++)
                                    <i class="fa-solid fa-star"></i>
                                @endfor
                            </div>
                            <span class="inline-flex items-center gap-1 text-[11px] font-bold text-emerald-600 bg-emerald-50 px-2.5 py-0.5 rounded-full">
                                <i class="fa-solid fa-circle-check text-[9px]"></i> Verified
                            </span>
                        </div>
                        <p class="text-slate-700 text-sm leading-relaxed italic mb-8">"{{ $t->content }}"</p>
                    </div>

                    <div class="pt-5 border-t border-slate-100 flex items-center gap-3.5">
                        <div class="size-11 rounded-2xl bg-gradient-to-tr from-brand-navy to-brand-navy-light text-white flex items-center justify-center font-bold text-sm shadow-md">
                            {{ strtoupper(substr($t->name, 0, 1)) }}
                        </div>
                        <div>
                            <h4 class="font-heading font-bold text-brand-navy text-sm">{{ $t->name }}</h4>
                            <span class="text-xs text-slate-400 font-medium">{{ $t->role }} &bull; {{ $t->location }}</span>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        @if(method_exists($testimonials, 'links'))
            <div class="mt-12">
                {{ $testimonials->links() }}
            </div>
        @endif
    </div>
</section>

<!-- ── SECTION 4: CALL TO ACTION BANNER ── -->
<section class="py-16 sm:py-20 lg:py-24 bg-white border-t border-slate-200/80">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="relative overflow-hidden rounded-3xl bg-brand-navy px-8 py-12 text-white shadow-2xl sm:px-14 sm:py-16 lg:px-20 lg:py-20">
            <div class="pointer-events-none absolute -right-20 -top-20 size-96 rounded-full bg-brand-cyan/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -left-20 -bottom-20 size-96 rounded-full bg-brand-cyan/15 blur-3xl"></div>

            <div class="relative z-10 flex flex-col items-start justify-between gap-8 lg:flex-row lg:items-center">
                <div class="max-w-2xl">
                    <div class="mb-3 inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                        <span class="size-2 rounded-full bg-brand-cyan animate-pulse"></span>
                        START EXPERIENCING BETTER YIELD
                    </div>
                    <h2 class="font-display text-3xl font-normal tracking-tight text-white sm:text-4xl lg:text-5xl">
                        Join Thousands of Satisfied Property Owners
                    </h2>
                    <p class="mt-4 text-base text-white/70 sm:text-lg">
                        Discover how Housing 365 eliminates leasing headaches while maximizing monthly cash flow.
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
