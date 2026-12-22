@extends('layouts.app')

@section('title', 'Sitemap | Housing 365')
@section('meta_description', 'Browse all public Housing365 pages, rental listings, property management services, Canada and U.S. markets, blog guides, and open careers.')

@section('content')
<div class="bg-white border-b border-slate-100 py-3.5 text-sm text-slate-500">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16 flex items-center space-x-2">
        <a href="{{ route('home') }}" class="hover:text-brand-cyan transition font-medium">Home</a>
        <span class="text-slate-300">/</span>
        <span class="text-brand-navy font-bold">Sitemap</span>
    </div>
</div>

<section class="bg-gradient-to-b from-[#F7FAFD] via-white to-[#F8FAFD] py-12 sm:py-16">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10 pb-6 border-b border-slate-200">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full border border-brand-cyan/20 bg-brand-cyan/5 px-3.5 py-1 text-xs font-bold uppercase tracking-wider text-brand-cyan mb-3">
                    Public Directory
                </span>
                <h1 class="font-display text-3xl sm:text-4xl font-extrabold text-brand-navy tracking-tight">
                    Housing365 Website Sitemap
                </h1>
                <p class="mt-2 text-sm sm:text-base text-slate-600">
                    Complete navigation index of Housing365 pages, available rentals, service hubs, markets, guides, and open roles.
                </p>
            </div>
            <a href="{{ route('sitemap') }}"
               class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold uppercase tracking-wider text-brand-navy hover:border-brand-cyan hover:text-brand-cyan transition shadow-sm self-start md:self-auto">
                <i class="fa-solid fa-code text-brand-cyan"></i>
                <span>XML Sitemap</span>
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            {{-- Core Pages & Hubs --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
                <h2 class="font-display text-lg font-bold text-brand-navy mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-compass text-brand-cyan text-sm"></i>
                    Core Pages &amp; Hubs
                </h2>
                <ul class="space-y-2.5 text-sm text-slate-600">
                    @foreach($staticPages as $page)
                        <li>
                            <a href="{{ $page['loc'] }}" class="hover:text-brand-cyan transition font-medium">
                                {{ $page['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Services --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
                <h2 class="font-display text-lg font-bold text-brand-navy mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-briefcase text-brand-cyan text-sm"></i>
                    Property &amp; Leasing Services
                </h2>
                <ul class="space-y-2.5 text-sm text-slate-600">
                    <li>
                        <a href="{{ route('services') }}" class="font-semibold text-brand-navy hover:text-brand-cyan transition">
                            All Property Management Services &rarr;
                        </a>
                    </li>
                    @foreach($services as $service)
                        <li>
                            <a href="{{ route('services.show', $service->slug) }}" class="hover:text-brand-cyan transition">
                                {{ $service->title }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Markets & Locations --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm">
                <h2 class="font-display text-lg font-bold text-brand-navy mb-4 flex items-center gap-2">
                    <i class="fa-solid fa-location-dot text-brand-cyan text-sm"></i>
                    Canada &amp; U.S. Markets
                </h2>
                <ul class="space-y-2 text-sm text-slate-600 mb-5">
                    <li>
                        <a href="{{ route('locations') }}" class="font-semibold text-brand-navy hover:text-brand-cyan transition">
                            All Featured Cities &rarr;
                        </a>
                    </li>
                    @foreach($cities as $city)
                        @php $citySlug = ! empty($city->slug) ? $city->slug : $city->name; @endphp
                        <li>
                            <a href="{{ route('locations.show', $citySlug) }}" class="hover:text-brand-cyan transition">
                                {{ $city->name }}
                            </a>
                        </li>
                    @endforeach
                </ul>

                @if(! empty($usStates))
                    <div class="pt-4 border-t border-slate-100">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2.5">United States</h3>
                        <ul class="grid grid-cols-2 gap-x-4 gap-y-2 text-sm text-slate-600 mb-4">
                            @foreach($usStates as $state)
                                @if(! empty($state['slug']))
                                    <li>
                                        <a href="{{ route('us.state', $state['slug']) }}" class="hover:text-brand-cyan transition font-medium">
                                            {{ $state['title'] ?? $state['name'] ?? ucfirst($state['slug']) }}
                                        </a>
                                    </li>
                                @endif
                            @endforeach
                        </ul>

                        @if(! empty($usCities))
                            <h4 class="text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-2">Featured U.S. Cities</h4>
                            <ul class="grid grid-cols-2 gap-x-4 gap-y-1.5 text-xs text-slate-600">
                                @foreach($usCities as $usCity)
                                    @if(! empty($usCity['stateSlug']) && ! empty($usCity['slug']))
                                        <li class="truncate">
                                            <a href="{{ route('us.city', ['state' => $usCity['stateSlug'], 'city' => $usCity['slug']]) }}" class="hover:text-brand-cyan transition">
                                                {{ $usCity['title'] ?? $usCity['name'] ?? ucfirst($usCity['slug']) }}
                                            </a>
                                        </li>
                                    @endif
                                @endforeach
                            </ul>
                        @endif
                    </div>
                @endif
            </div>

            {{-- Available Properties --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm md:col-span-2 lg:col-span-2">
                <div class="flex items-center justify-between gap-4 mb-4">
                    <h2 class="font-display text-lg font-bold text-brand-navy flex items-center gap-2">
                        <i class="fa-solid fa-building text-brand-cyan text-sm"></i>
                        Available Rental Properties ({{ $properties->count() }})
                    </h2>
                    <a href="{{ route('properties.index') }}" class="text-xs font-bold text-brand-cyan hover:underline">
                        Browse All &rarr;
                    </a>
                </div>
                @if($properties->isEmpty())
                    <p class="text-sm text-slate-500">No active public listings right now.</p>
                @else
                    <ul class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-2.5 text-sm text-slate-600">
                        @foreach($properties as $property)
                            <li class="truncate">
                                <a href="{{ route('properties.show', $property->slug) }}" class="hover:text-brand-cyan transition">
                                    {{ $property->title }}
                                    @if(filled($property->city))
                                        <span class="text-xs text-slate-400">({{ $property->city }})</span>
                                    @endif
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            {{-- Blog & Careers --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 p-6 shadow-sm space-y-6">
                <div>
                    <h2 class="font-display text-lg font-bold text-brand-navy mb-3 flex items-center gap-2">
                        <i class="fa-solid fa-newspaper text-brand-cyan text-sm"></i>
                        Blog &amp; Guides
                    </h2>
                    @if($posts->isEmpty())
                        <p class="text-sm text-slate-500">No published articles yet.</p>
                    @else
                        <ul class="space-y-2 text-sm text-slate-600">
                            @foreach($posts->take(15) as $post)
                                <li class="truncate">
                                    <a href="{{ route('blog.show', $post->slug) }}" class="hover:text-brand-cyan transition">
                                        {{ $post->title }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                <div class="pt-5 border-t border-slate-100">
                    <h2 class="font-display text-lg font-bold text-brand-navy mb-3 flex items-center gap-2">
                        <i class="fa-solid fa-user-tie text-brand-cyan text-sm"></i>
                        Open Careers
                    </h2>
                    @if($jobs->isEmpty())
                        <p class="text-sm text-slate-500">No active openings at this time.</p>
                    @else
                        <ul class="space-y-2 text-sm text-slate-600">
                            @foreach($jobs as $job)
                                <li>
                                    <a href="{{ route('careers.show', $job->slug) }}" class="hover:text-brand-cyan transition">
                                        {{ $job->title }}
                                        @if(filled($job->location))
                                            <span class="text-xs text-slate-400">({{ $job->location }})</span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>
@endsection
