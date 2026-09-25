@extends('layouts.app')

@section('title', 'About MoveSmart Rentals')
@section('meta_description', 'Learn about MoveSmart Rentals mission, executive team, and innovative proptech platform.')

@section('content')

<!-- Header Banner -->
<div class="bg-navy-950 text-white py-16 px-4 sm:px-6 lg:px-8 border-b border-navy-900">
    <div class="max-w-7xl mx-auto text-center">
        <span class="text-xs font-extrabold uppercase tracking-widest text-cyan block mb-2">{{ $page->hero_badge ?? 'Our Mission & Story' }}</span>
        <h1 class="text-3xl sm:text-5xl font-extrabold text-white tracking-tight">{{ $page->hero_title ?? 'Revolutionizing the Rental Experience' }}</h1>
        <p class="text-slate-400 text-sm sm:text-base mt-3 max-w-2xl mx-auto">{{ $page->hero_subtitle ?? 'We bridge the gap between quality tenants and institutional property owners through technology, transparency, and top-tier hospitality.' }}</p>
    </div>
</div>

<!-- Stats -->
<section class="py-12 bg-white border-b border-slate-200">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-8 text-center">
            <div>
                <span class="text-4xl font-extrabold text-navy-900 block">{{ $stats['properties'] }}</span>
                <span class="text-xs font-bold uppercase text-slate-500 tracking-wider">Properties Managed</span>
            </div>
            <div>
                <span class="text-4xl font-extrabold text-cyan block">{{ $stats['satisfaction'] }}</span>
                <span class="text-xs font-bold uppercase text-slate-500 tracking-wider">Satisfaction Rate</span>
            </div>
            <div>
                <span class="text-4xl font-extrabold text-navy-900 block">{{ $stats['cities'] }}</span>
                <span class="text-xs font-bold uppercase text-slate-500 tracking-wider">Metros Served</span>
            </div>
            <div>
                <span class="text-4xl font-extrabold text-cyan block">{{ $stats['volume'] }}</span>
                <span class="text-xs font-bold uppercase text-slate-500 tracking-wider">Annual Leased GMV</span>
            </div>
        </div>
    </div>
</section>

<!-- Story & Values -->
<section class="py-16 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center">
        <div>
            <span class="text-xs font-extrabold uppercase tracking-widest text-cyan block mb-2">Our Vision</span>
            <h2 class="text-3xl font-extrabold text-navy-900 mb-6">Designed For Modern Living, Engineered For Peace of Mind</h2>
            <div class="text-slate-600 text-sm sm:text-base leading-relaxed space-y-4">
                <p>MoveSmart Rentals was founded with a singular conviction: renting a home should be as seamless, transparent, and dignified as booking a 5-star hotel.</p>
                <p>For too long, the rental market was plagued by fragmented paper contracts, misleading classified listings, delayed maintenance, and distrust between owners and occupants. MoveSmart brings institution-grade operational excellence to residential communities across North America.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
            <div class="p-6 bg-slate-50 rounded-2xl border border-slate-200">
                <div class="w-10 h-10 rounded-xl bg-cyan text-white flex items-center justify-center font-bold mb-4">
                    <i class="fa-solid fa-check"></i>
                </div>
                <h4 class="font-bold text-navy-900 text-base mb-2">Radical Transparency</h4>
                <p class="text-slate-500 text-xs leading-relaxed">No hidden lease charges, zero surprise fees, and live digital tracking for all maintenance requests.</p>
            </div>

            <div class="p-6 bg-slate-50 rounded-2xl border border-slate-200">
                <div class="w-10 h-10 rounded-xl bg-cyan text-white flex items-center justify-center font-bold mb-4">
                    <i class="fa-solid fa-bolt"></i>
                </div>
                <h4 class="font-bold text-navy-900 text-base mb-2">High Velocity</h4>
                <p class="text-slate-500 text-xs leading-relaxed">Automated screening algorithms that approve vetted tenants within hours rather than weeks.</p>
            </div>

            <div class="p-6 bg-slate-50 rounded-2xl border border-slate-200">
                <div class="w-10 h-10 rounded-xl bg-cyan text-white flex items-center justify-center font-bold mb-4">
                    <i class="fa-solid fa-gem"></i>
                </div>
                <h4 class="font-bold text-navy-900 text-base mb-2">Curated Quality</h4>
                <p class="text-slate-500 text-xs leading-relaxed">Only homes that meet our 75-point physical inspection audit make it onto our platform.</p>
            </div>

            <div class="p-6 bg-slate-50 rounded-2xl border border-slate-200">
                <div class="w-10 h-10 rounded-xl bg-cyan text-white flex items-center justify-center font-bold mb-4">
                    <i class="fa-solid fa-people-roof"></i>
                </div>
                <h4 class="font-bold text-navy-900 text-base mb-2">Community First</h4>
                <p class="text-slate-500 text-xs leading-relaxed">Cultivating safe, welcoming neighbourhoods where residents feel truly respected and valued.</p>
            </div>
        </div>
    </div>
</section>

<!-- Leadership Team -->
@if(count($team) > 0)
<section class="py-16 bg-slate-50 border-t border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-2xl mx-auto mb-12">
            <span class="text-xs font-extrabold uppercase tracking-widest text-cyan block mb-2">Leadership</span>
            <h2 class="text-3xl font-extrabold text-navy-900">Meet Our Team</h2>
            <p class="text-slate-500 text-sm mt-2">Dedicated real estate technologists and hospitality leaders driving our mission.</p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            @foreach($team as $member)
                <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm text-center">
                    <div class="w-24 h-24 rounded-full bg-navy-800 text-white font-bold text-2xl flex items-center justify-center mx-auto mb-4">
                        {{ strtoupper(substr($member->name, 0, 1)) }}
                    </div>
                    <h3 class="text-lg font-bold text-navy-900">{{ $member->name }}</h3>
                    <span class="text-xs font-bold text-cyan block mb-3">{{ $member->role }}</span>
                    <p class="text-slate-500 text-xs leading-relaxed mb-4">{{ $member->bio }}</p>
                    <div class="flex justify-center space-x-3 text-slate-400">
                        @if($member->email)
                            <a href="mailto:{{ $member->email }}" class="hover:text-cyan"><i class="fa-solid fa-envelope"></i></a>
                        @endif
                        @if($member->linkedin)
                            <a href="{{ $member->linkedin }}" target="_blank" class="hover:text-cyan"><i class="fa-brands fa-linkedin"></i></a>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

@endsection
