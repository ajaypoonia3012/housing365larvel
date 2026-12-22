@extends('layouts.app')

@section('title', 'Careers & Job Opportunities | Housing365 — PropTech & Property Management')
@section('meta_description', 'Explore career opportunities at Housing365. Join our growing team in property management, leasing operations, engineering, and client advisory across Canada and the US.')

@section('content')

<!-- Breadcrumb -->
<div class="bg-white border-b border-slate-100 py-3.5 text-sm text-slate-500">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16 flex items-center space-x-2">
        <a href="{{ route('home') }}" class="hover:text-brand-cyan transition font-medium">Home</a>
        <span class="text-slate-300">/</span>
        <span class="text-brand-navy font-bold">Careers</span>
    </div>
</div>

<!-- Hero Showcase -->
<section class="relative overflow-hidden bg-gradient-to-b from-[#F7FAFD] via-white to-[#F0F6FC] py-16 sm:py-20 lg:py-24 border-b border-slate-100">
    <div class="pointer-events-none absolute -left-40 top-0 h-[500px] w-[500px] rounded-full opacity-40 blur-3xl" style="background: radial-gradient(circle, rgba(0,174,239,0.18) 0%, transparent 70%)" aria-hidden="true"></div>
    <div class="pointer-events-none absolute right-0 top-20 h-[600px] w-[600px] rounded-full opacity-30 blur-3xl" style="background: radial-gradient(circle, rgba(3,35,75,0.06) 0%, transparent 70%)" aria-hidden="true"></div>

    <div class="relative mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16 text-center">
        <div class="max-w-3xl mx-auto">
            <div class="mb-5 inline-flex items-center gap-2 rounded-full border border-brand-cyan/20 bg-brand-cyan/5 px-4 py-1.5 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                <span class="h-2 w-2 rounded-full bg-brand-cyan animate-pulse"></span>
                JOIN OUR TEAM • CAREERS AT HOUSING365
            </div>

            <h1 class="font-display text-4xl font-extrabold leading-[1.12] tracking-tight text-brand-navy sm:text-5xl md:text-6xl">
                Build the Future of <br>
                <span class="text-brand-cyan">Property Management.</span>
            </h1>

            <p class="mt-6 text-base sm:text-lg leading-relaxed text-slate-600">
                Housing365 is redefining residential leasing, tenant placement, and property management across North America. We are always seeking forward-thinking leasing agents, property managers, software engineers, and client advisors.
            </p>

            <div class="mt-8 flex flex-wrap justify-center items-center gap-6 text-sm font-semibold text-slate-700">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                    <span>Competitive Base + Performance Bonuses</span>
                </div>
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                    <span>Hybrid &amp; Remote Flexibility</span>
                </div>
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                    <span>Comprehensive Health &amp; Dental Benefits</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Vacancies & Search Filter Section -->
<section class="py-16 sm:py-20 bg-slate-50/50 min-h-[600px]">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        
        <!-- Search and Filter Bar -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200/80 p-5 sm:p-6 mb-12">
            <form action="{{ route('careers.index') }}" method="GET" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
                
                <!-- Keyword Input -->
                <div class="md:col-span-5 relative">
                    <i class="fa-solid fa-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                    <input 
                        type="text" 
                        name="q" 
                        value="{{ \App\Core\Support\SqlSafe::stringInput($searchQuery ?? request('q'), 120) }}" 
                        placeholder="Search by job title, location, or keywords..."
                        class="w-full pl-11 pr-4 py-3 rounded-xl border border-slate-200 text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-brand-cyan focus:ring-1 focus:ring-brand-cyan"
                    >
                </div>

                <!-- Department Select -->
                <div class="md:col-span-3">
                    <select 
                        name="department" 
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm text-slate-700 focus:outline-none focus:border-brand-cyan focus:ring-1 focus:ring-brand-cyan bg-white"
                    >
                        <option value="">All Departments</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept }}" {{ \App\Core\Support\SqlSafe::stringInput($selectedDepartment ?? request('department'), 100) === $dept ? 'selected' : '' }}>
                                {{ $dept }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Employment Type Select -->
                <div class="md:col-span-2">
                    <select 
                        name="type" 
                        class="w-full px-4 py-3 rounded-xl border border-slate-200 text-sm text-slate-700 focus:outline-none focus:border-brand-cyan focus:ring-1 focus:ring-brand-cyan bg-white"
                    >
                        <option value="">All Types</option>
                        @foreach($employmentTypes as $type)
                            <option value="{{ $type }}" {{ \App\Core\Support\SqlSafe::stringInput($selectedType ?? request('type'), 80) === $type ? 'selected' : '' }}>
                                {{ $type }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Actions -->
                <div class="md:col-span-2 flex items-center gap-2">
                    <button 
                        type="submit" 
                        class="flex-1 inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan px-5 py-3 text-xs font-bold uppercase tracking-wider text-white shadow-md shadow-brand-cyan/20 hover:bg-brand-cyan-hover transition"
                    >
                        <span>Filter</span>
                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </button>
                    @if(request()->hasAny(['q', 'department', 'type']))
                        <a 
                            href="{{ route('careers.index') }}" 
                            class="px-3 py-3 rounded-xl border border-slate-200 text-slate-500 hover:text-brand-navy hover:bg-slate-100 transition text-xs font-semibold"
                            title="Reset filters"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Section Title & Counter -->
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between mb-8 pb-4 border-b border-slate-200">
            <div>
                <h2 class="font-heading text-2xl sm:text-3xl font-bold text-brand-navy">
                    Open Vacancies
                </h2>
                <p class="text-sm text-slate-500 mt-1">
                    {{ $jobs->total() }} {{ Str::plural('position', $jobs->total()) }} currently available across North America
                </p>
            </div>
            
            @if(request()->hasAny(['q', 'department', 'type']))
                <div class="mt-3 sm:mt-0 flex items-center gap-2">
                    <span class="text-xs text-slate-400">Filtering active:</span>
                    <a href="{{ route('careers.index') }}" class="text-xs font-bold text-brand-cyan hover:underline">
                        Clear all filters &times;
                    </a>
                </div>
            @endif
        </div>

        <!-- Job Cards Grid -->
        @if($jobs->count() > 0)
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-8">
                @foreach($jobs as $job)
                    <article class="rounded-3xl bg-white border border-slate-200/80 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col justify-between overflow-hidden group {{ $job->is_featured ? 'ring-2 ring-brand-cyan/40' : '' }}">
                        <div class="p-6 sm:p-8">
                            <!-- Header Badges -->
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                                <span class="inline-flex items-center rounded-full bg-brand-cyan/10 border border-brand-cyan/20 px-3 py-1 text-xs font-semibold uppercase tracking-wider text-brand-cyan">
                                    {{ $job->department }}
                                </span>
                                @if($job->is_featured)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 border border-amber-200 px-2.5 py-0.5 text-[11px] font-bold text-amber-700">
                                        <i class="fa-solid fa-star text-[10px]"></i>
                                        Featured
                                    </span>
                                @endif
                            </div>

                            <!-- Title -->
                            <h3 class="font-heading text-xl font-bold text-brand-navy mb-3 group-hover:text-brand-cyan transition leading-snug">
                                <a href="{{ route('careers.show', $job->slug) }}" class="focus:outline-none">
                                    {{ $job->title }}
                                </a>
                            </h3>

                            <!-- Meta Specifications -->
                            <div class="space-y-1.5 mb-4 text-xs font-medium text-slate-500">
                                <div class="flex items-center gap-2">
                                    <i class="fa-solid fa-location-dot text-brand-cyan w-3.5"></i>
                                    <span>{{ $job->location }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <i class="fa-solid fa-briefcase text-brand-cyan w-3.5"></i>
                                    <span>{{ $job->employment_type }} • {{ $job->workplace_arrangement }}</span>
                                </div>
                                @if($job->salary_range)
                                    <div class="flex items-center gap-2 text-emerald-600 font-semibold">
                                        <i class="fa-solid fa-wallet text-emerald-500 w-3.5"></i>
                                        <span>{{ $job->currency }} {{ $job->salary_range }}</span>
                                    </div>
                                @endif
                            </div>

                            <!-- Summary -->
                            @if($job->summary)
                                <p class="text-slate-600 text-sm leading-relaxed line-clamp-3">
                                    {{ $job->summary }}
                                </p>
                            @endif
                        </div>

                        <!-- Card Footer -->
                        <div class="px-6 sm:px-8 py-4 bg-slate-50/80 border-t border-slate-100 flex items-center justify-between text-xs font-medium">
                            <span class="text-slate-500">
                                @if($job->deadline_at)
                                    Deadline: <span class="text-brand-navy font-semibold">{{ $job->deadline_at->format('M j, Y') }}</span>
                                @else
                                    <span class="text-emerald-600 font-semibold">Open until filled</span>
                                @endif
                            </span>

                            <a href="{{ route('careers.show', $job->slug) }}" class="inline-flex items-center gap-1.5 font-bold text-brand-cyan hover:text-brand-cyan-hover transition">
                                <span>View Role</span>
                                <i class="fa-solid fa-arrow-right text-[11px] group-hover:translate-x-1 transition-transform"></i>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            <!-- Pagination -->
            <div class="mt-12">
                {{ $jobs->links() }}
            </div>
        @else
            <!-- Empty State -->
            <div class="max-w-xl mx-auto my-12 text-center bg-white rounded-3xl p-10 border border-slate-200/80 shadow-sm">
                <div class="w-16 h-16 rounded-2xl bg-brand-cyan/10 text-brand-cyan flex items-center justify-center mx-auto mb-5 text-2xl">
                    <i class="fa-solid fa-briefcase"></i>
                </div>
                <h3 class="font-heading text-2xl font-bold text-brand-navy mb-2">
                    No Current Openings Found
                </h3>
                <p class="text-slate-600 text-sm leading-relaxed mb-6">
                    @if(request()->hasAny(['q', 'department', 'type']))
                        We couldn't find any job vacancies matching your selected filters. Try clearing your search parameters or check back soon.
                    @else
                        We currently do not have any published vacancies matching this category. However, we are always eager to meet outstanding real estate and technology talent.
                    @endif
                </p>
                <div class="flex flex-wrap justify-center gap-3">
                    @if(request()->hasAny(['q', 'department', 'type']))
                        <a href="{{ route('careers.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white shadow-md shadow-brand-cyan/20 hover:bg-brand-cyan-hover transition">
                            Clear Filters
                        </a>
                    @endif
                    <a href="{{ route('contact') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-navy px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white hover:bg-slate-800 transition">
                        Submit General Inquiry
                    </a>
                </div>
            </div>
        @endif

    </div>
</section>

<!-- Why Work With Housing365 Section -->
<section class="py-16 sm:py-24 bg-white border-t border-slate-100">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="max-w-3xl mx-auto text-center mb-16">
            <span class="text-xs font-bold uppercase tracking-widest text-brand-cyan block mb-3">LIFE AT HOUSING365</span>
            <h2 class="font-display text-3xl sm:text-4xl font-extrabold text-brand-navy">
                Why Build Your Career With Us?
            </h2>
            <p class="mt-4 text-slate-600 leading-relaxed text-base sm:text-lg">
                We empower our team members with modern automation tools, transparent operations, and a culture that values autonomy, excellence, and shared success.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-8">
            <div class="p-8 rounded-3xl bg-slate-50/70 border border-slate-100 hover:border-brand-cyan/30 hover:bg-white hover:shadow-lg transition duration-300">
                <div class="w-12 h-12 rounded-2xl bg-brand-cyan/10 text-brand-cyan flex items-center justify-center text-xl mb-6">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
                <h3 class="font-heading text-lg font-bold text-brand-navy mb-2">Fast-Paced Growth</h3>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Operate across Canada and expanding U.S. metropolitan markets with real upward mobility and executive mentorship.
                </p>
            </div>

            <div class="p-8 rounded-3xl bg-slate-50/70 border border-slate-100 hover:border-brand-cyan/30 hover:bg-white hover:shadow-lg transition duration-300">
                <div class="w-12 h-12 rounded-2xl bg-brand-cyan/10 text-brand-cyan flex items-center justify-center text-xl mb-6">
                    <i class="fa-solid fa-laptop-code"></i>
                </div>
                <h3 class="font-heading text-lg font-bold text-brand-navy mb-2">Modern PropTech Stack</h3>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Say goodbye to legacy real estate paper workflows. Work with cutting-edge leasing software, AI screening, and digital portals.
                </p>
            </div>

            <div class="p-8 rounded-3xl bg-slate-50/70 border border-slate-100 hover:border-brand-cyan/30 hover:bg-white hover:shadow-lg transition duration-300">
                <div class="w-12 h-12 rounded-2xl bg-brand-cyan/10 text-brand-cyan flex items-center justify-center text-xl mb-6">
                    <i class="fa-solid fa-hand-holding-dollar"></i>
                </div>
                <h3 class="font-heading text-lg font-bold text-brand-navy mb-2">Top-Tier Compensation</h3>
                <p class="text-sm text-slate-600 leading-relaxed">
                    We offer competitive base salaries, generous commission/bonus upside, extended health coverage, and retirement programs.
                </p>
            </div>

            <div class="p-8 rounded-3xl bg-slate-50/70 border border-slate-100 hover:border-brand-cyan/30 hover:bg-white hover:shadow-lg transition duration-300">
                <div class="w-12 h-12 rounded-2xl bg-brand-cyan/10 text-brand-cyan flex items-center justify-center text-xl mb-6">
                    <i class="fa-solid fa-house-laptop"></i>
                </div>
                <h3 class="font-heading text-lg font-bold text-brand-navy mb-2">Flexibility &amp; Balance</h3>
                <p class="text-sm text-slate-600 leading-relaxed">
                    Empowering work arrangements tailored to your lifestyle—hybrid hub access with remote home office support.
                </p>
            </div>
        </div>
    </div>
</section>

@endsection
