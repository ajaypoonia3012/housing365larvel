@extends('layouts.app')

@section('title', 'Property Management & Rental Services')
@section('meta_description', 'Full-service residential property management, tenant placement, corporate relocation housing, and institutional lease-up services.')

@section('content')

<!-- Header Banner -->
<div class="bg-navy-950 text-white py-16 px-4 sm:px-6 lg:px-8 border-b border-navy-900">
    <div class="max-w-7xl mx-auto text-center">
        <span class="text-xs font-extrabold uppercase tracking-widest text-cyan block mb-2">Our Solutions</span>
        <h1 class="text-3xl sm:text-5xl font-extrabold text-white tracking-tight">Comprehensive Rental Services</h1>
        <p class="text-slate-400 text-sm sm:text-base mt-3 max-w-2xl mx-auto">From single investor suites to large-scale purpose-built residential portfolios, we deliver premium performance and zero friction.</p>
    </div>
</div>

<!-- Services Grid -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="space-y-12">
        @foreach($services as $idx => $srv)
            <div class="bg-white rounded-3xl p-8 sm:p-12 border border-slate-200/80 shadow-sm flex flex-col lg:flex-row items-center gap-10 {{ $idx % 2 == 1 ? 'lg:flex-row-reverse' : '' }}">
                <div class="w-full lg:w-1/2">
                    <span class="inline-block px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-cyan-muted text-cyan mb-3">Service #0{{ $idx + 1 }}</span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-navy-900 mb-4">{{ $srv->title }}</h2>
                    <p class="text-slate-600 text-sm sm:text-base leading-relaxed mb-6">{{ $srv->full_description ?? $srv->short_description }}</p>

                    @if($srv->features && is_array($srv->features))
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-8">
                            @foreach($srv->features as $feat)
                                <div class="flex items-center text-xs sm:text-sm text-slate-700 font-medium gap-2.5">
                                    <i class="fa-solid fa-circle-check text-cyan text-sm"></i>
                                    <span>{{ $feat }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="flex items-center gap-4">
                        <a href="{{ route('contact') }}" class="px-6 py-3 rounded-xl bg-navy-800 hover:bg-navy-900 text-white font-bold text-xs uppercase tracking-wider transition shadow-md">
                            Inquire For This Service
                        </a>
                        <span class="text-xs font-bold text-cyan">{{ $srv->pricing_info }}</span>
                    </div>
                </div>

                <div class="w-full lg:w-1/2 bg-slate-50 rounded-2xl p-8 sm:p-12 border border-slate-100 flex flex-col justify-center items-center text-center">
                    <div class="w-20 h-20 rounded-2xl bg-cyan-muted text-cyan flex items-center justify-center text-3xl mb-6 shadow-sm">
                        <i class="fa-solid fa-building-circle-check"></i>
                    </div>
                    <h4 class="text-xl font-extrabold text-navy-900 mb-2">Housing 365 Managed Assurance</h4>
                    <p class="text-slate-500 text-xs sm:text-sm max-w-sm">Every contract is backed by rigorous operational standards, licensed trades partnerships, and legal tenancy board compliance.</p>
                </div>
            </div>
        @endforeach
    </div>
</div>

<!-- FAQs -->
@if(count($faqs) > 0)
<div class="bg-slate-50 py-16 border-t border-slate-200">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <h3 class="text-2xl font-extrabold text-navy-900 text-center mb-8">Service Inquiries & FAQ</h3>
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
