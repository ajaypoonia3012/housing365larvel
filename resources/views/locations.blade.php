@extends('layouts.app')

@section('title', 'Metros & City Locations')
@section('meta_description', 'Explore residential and corporate rental locations across Canada and the United States.')

@section('content')

<!-- Header Banner -->
<div class="bg-navy-950 text-white py-16 px-4 sm:px-6 lg:px-8 border-b border-navy-900">
    <div class="max-w-7xl mx-auto text-center">
        <span class="text-xs font-extrabold uppercase tracking-widest text-cyan block mb-2">Regional Coverage</span>
        <h1 class="text-3xl sm:text-5xl font-extrabold text-white tracking-tight">Our Active Markets</h1>
        <p class="text-slate-400 text-sm sm:text-base mt-3 max-w-2xl mx-auto">Discover certified rental properties and full-service local management across Canada and the United States.</p>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 space-y-16">
    <!-- Canada Section -->
    <div>
        <div class="flex items-center gap-3 mb-8">
            <span class="text-2xl">🇨🇦</span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-navy-900">Canadian Metros</h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            @foreach($canadaCities as $city)
                <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm hover:shadow-md transition flex flex-col justify-between">
                    <div>
                        <div class="flex justify-between items-start mb-3">
                            <div>
                                <h3 class="text-xl font-bold text-navy-900">{{ $city->name }}</h3>
                                <span class="text-xs text-slate-500 font-semibold">{{ $city->province_or_state }}</span>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-cyan-muted text-cyan">
                                Tier {{ $city->tier }} Metro
                            </span>
                        </div>
                        <p class="text-slate-600 text-xs leading-relaxed mb-6">{{ $city->description }}</p>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                        <div>
                            <span class="text-[11px] text-slate-400 block font-semibold">Average Rent</span>
                            <span class="text-sm font-extrabold text-navy-900">{{ $city->avg_rent ?? 'Market Rate' }}</span>
                        </div>
                        <a href="{{ route('properties.index', ['city' => $city->name]) }}" class="px-4 py-2 rounded-xl bg-navy-800 hover:bg-cyan text-white font-bold text-xs transition">
                            Explore ({{ $city->available_units_count ?? 15 }}+)
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <!-- US Section -->
    <div>
        <div class="flex items-center gap-3 mb-8">
            <span class="text-2xl">🇺🇸</span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-navy-900">United States Metros</h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            @foreach($usCities as $city)
                <div class="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-sm hover:shadow-md transition flex flex-col justify-between">
                    <div>
                        <div class="flex justify-between items-start mb-3">
                            <div>
                                <h3 class="text-xl font-bold text-navy-900">{{ $city->name }}</h3>
                                <span class="text-xs text-slate-500 font-semibold">{{ $city->province_or_state }}</span>
                            </div>
                            <span class="px-2.5 py-1 rounded-full text-xs font-bold bg-cyan-muted text-cyan">
                                Tier {{ $city->tier }} Metro
                            </span>
                        </div>
                        <p class="text-slate-600 text-xs leading-relaxed mb-6">{{ $city->description }}</p>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                        <div>
                            <span class="text-[11px] text-slate-400 block font-semibold">Average Rent</span>
                            <span class="text-sm font-extrabold text-navy-900">{{ $city->avg_rent ?? 'Market Rate' }}</span>
                        </div>
                        <a href="{{ route('properties.index', ['city' => $city->name]) }}" class="px-4 py-2 rounded-xl bg-navy-800 hover:bg-cyan text-white font-bold text-xs transition">
                            Explore ({{ $city->available_units_count ?? 10 }}+)
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>

@endsection
