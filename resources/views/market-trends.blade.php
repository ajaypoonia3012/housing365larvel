@extends('layouts.app')

@section('title', $report['filters']['municipality_name'] . ' Rental Market Trends & Rent Analytics | Housing365')
@section('meta_description', 'Live Ontario & GTA rental market trends for ' . $report['filters']['municipality_name'] . ': median monthly rent, average days on market (DOM), active vs. leased inventory, absorption rate, and neighbourhood benchmarks.')
@section('canonical', route('market-trends.index'))

@section('content')

@php
    $filters = $report['filters'];
    $options = $report['options'];
    $kpis = $report['kpis'];
    $temp = $kpis['market_temperature'];
    $tempBadgeClass = match ($temp['tone']) {
        'emerald' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
        'amber' => 'bg-amber-50 text-amber-700 border-amber-200',
        default => 'bg-sky-50 text-brand-cyan border-brand-cyan/30',
    };
@endphp

<!-- Breadcrumb -->
<div class="bg-white border-b border-slate-100 py-3.5 text-sm text-slate-500">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16 flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center space-x-2">
            <a href="{{ route('home') }}" class="hover:text-brand-cyan transition font-medium">Home</a>
            <span class="text-slate-300">/</span>
            <span class="text-brand-navy font-bold">Ontario &amp; GTA Market Trends</span>
        </div>
        <div class="flex items-center gap-3 text-xs font-semibold text-slate-500">
            <span>Updated: <strong class="text-brand-navy" id="mt-period-label">{{ $kpis['period_label'] }}</strong></span>
            <span class="text-slate-300">&bull;</span>
            <a href="{{ route('properties.index', ['city' => $filters['municipality_name']]) }}" id="mt-browse-city-link" class="text-brand-cyan font-bold hover:underline">
                Browse {{ $filters['municipality_name'] }} Rentals &rarr;
            </a>
        </div>
    </div>
</div>

<!-- Header & Interactive Filter Bar -->
<section class="relative overflow-hidden bg-gradient-to-b from-[#F4F9FE] via-white to-[#F8FAFD] pt-10 pb-8 border-b border-slate-200/80">
    <div class="pointer-events-none absolute -right-32 top-0 h-96 w-96 rounded-full opacity-35 blur-3xl" style="background: radial-gradient(circle, rgba(0,174,239,0.22) 0%, transparent 70%)" aria-hidden="true"></div>

    <div class="relative mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
            <div class="max-w-3xl">
                <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-brand-cyan/25 bg-brand-cyan/10 px-3.5 py-1 text-xs font-bold uppercase tracking-wider text-brand-cyan">
                    <span class="h-2 w-2 rounded-full bg-brand-cyan animate-pulse"></span>
                    ONTARIO &amp; GTA RENTAL INTELLIGENCE
                </div>
                <h1 class="font-display text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-brand-navy">
                    <span id="mt-heading-muni">{{ $filters['municipality_name'] }}</span> Market Trends
                    <span class="text-brand-cyan" id="mt-heading-comm">{{ $filters['community'] !== 'all' ? '· ' . $filters['community_name'] : '' }}</span>
                </h1>
                <p class="mt-3 text-sm sm:text-base text-slate-600 max-w-2xl leading-relaxed">
                    Track median monthly rent, leasing velocity (Days on Market), active-to-leased absorption rates, and neighbourhood benchmarks across Toronto and Greater Toronto Area municipalities.
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="{{ url('/contact?type=owner') }}" class="inline-flex items-center gap-2 rounded-xl bg-brand-cyan px-5 py-3 text-xs font-bold uppercase tracking-wider text-white shadow-md shadow-brand-cyan/25 hover:bg-brand-cyan-hover transition">
                    <i class="fa-solid fa-chart-line"></i>
                    <span>Get Custom Rent Appraisal</span>
                </a>
                <a href="{{ route('properties.map', ['city' => $filters['municipality_name']]) }}" id="mt-map-link" class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-3 text-xs font-bold uppercase tracking-wider text-brand-navy hover:border-brand-cyan transition">
                    <i class="fa-solid fa-map-location-dot text-brand-cyan"></i>
                    <span>Explore Map</span>
                </a>
            </div>
        </div>

        <!-- Sticky / Crisp Filter Toolbar -->
        <form id="mt-filter-form" action="{{ route('market-trends.index') }}" method="GET" class="mt-8 rounded-2xl border border-slate-200/90 bg-white p-4 sm:p-5 shadow-md">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3.5 items-end">
                <div class="lg:col-span-3">
                    <label for="mt-municipality" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Municipality (Ontario / GTA)</label>
                    <select id="mt-municipality" name="municipality" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-bold text-brand-navy focus:border-brand-cyan focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-cyan/20">
                        @foreach($options['municipalities'] as $m)
                            <option value="{{ $m['slug'] }}" {{ $filters['municipality'] === $m['slug'] ? 'selected' : '' }}>
                                {{ $m['name'] }} ({{ $m['region'] }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label for="mt-community" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Neighbourhood / Community</label>
                    <select id="mt-community" name="community" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-bold text-brand-navy focus:border-brand-cyan focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-cyan/20">
                        @foreach($options['communities'] as $c)
                            <option value="{{ $c['slug'] }}" {{ $filters['community'] === $c['slug'] ? 'selected' : '' }}>
                                {{ $c['name'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <label for="mt-property-type" class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Property Type</label>
                    <select id="mt-property-type" name="property_type" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-bold text-brand-navy focus:border-brand-cyan focus:bg-white focus:outline-none focus:ring-2 focus:ring-brand-cyan/20">
                        @foreach($options['property_types'] as $t)
                            <option value="{{ $t['key'] }}" {{ $filters['property_type'] === $t['key'] ? 'selected' : '' }}>
                                {{ $t['label'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="lg:col-span-3">
                    <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1.5">Time Horizon</span>
                    <input type="hidden" id="mt-range-input" name="range" value="{{ $filters['range'] }}">
                    <div class="grid grid-cols-3 gap-1.5 rounded-xl bg-slate-100 p-1">
                        @foreach($options['ranges'] as $r)
                            <button type="button"
                                    data-mt-range="{{ $r['key'] }}"
                                    class="mt-range-btn rounded-lg py-2 text-xs font-extrabold transition {{ $filters['range'] === $r['key'] ? 'bg-brand-navy text-white shadow-xs' : 'text-slate-600 hover:text-brand-navy' }}">
                                {{ $r['label'] }}
                            </button>
                        @endforeach
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>

<!-- KPI Cards + Charts Dashboard -->
<section class="bg-[#F8FAFD] py-10 sm:py-12">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16 space-y-8">

        <!-- 5 KPI Summary Strip -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider text-slate-400">
                    <span>Median Monthly Rent</span>
                    <i class="fa-solid fa-dollar-sign text-brand-cyan"></i>
                </div>
                <p class="mt-2 font-display text-2xl sm:text-3xl font-extrabold text-brand-navy" id="kpi-median-rent">${{ number_format($kpis['median_rent']) }}</p>
                <p class="mt-1 text-xs font-bold {{ $kpis['yoy_change_pct'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}" id="kpi-yoy">
                    {{ $kpis['yoy_change_pct'] >= 0 ? '+' : '' }}{{ number_format($kpis['yoy_change_pct'], 1) }}% YoY trend
                </p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider text-slate-400">
                    <span>Avg Days on Market</span>
                    <i class="fa-solid fa-clock text-brand-cyan"></i>
                </div>
                <p class="mt-2 font-display text-2xl sm:text-3xl font-extrabold text-brand-navy" id="kpi-avg-dom">{{ number_format($kpis['avg_dom'], 1) }} Days</p>
                <p class="mt-1 text-xs text-slate-500 font-medium">Average lease placement speed</p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider text-slate-400">
                    <span>Active Inventory</span>
                    <i class="fa-solid fa-building text-brand-cyan"></i>
                </div>
                <p class="mt-2 font-display text-2xl sm:text-3xl font-extrabold text-brand-navy" id="kpi-active">{{ number_format($kpis['active_listings']) }}</p>
                <p class="mt-1 text-xs text-slate-500 font-medium"><span id="kpi-new">{{ number_format($kpis['new_listings']) }}</span> new &bull; <span id="kpi-leased">{{ number_format($kpis['leased_listings']) }}</span> leased</p>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
                <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider text-slate-400">
                    <span>Absorption Rate</span>
                    <i class="fa-solid fa-fire text-brand-cyan"></i>
                </div>
                <p class="mt-2 font-display text-2xl sm:text-3xl font-extrabold text-brand-navy" id="kpi-absorption">{{ number_format($kpis['absorption_rate_pct'], 1) }}%</p>
                <span id="kpi-temp-badge" class="mt-1.5 inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-bold {{ $tempBadgeClass }}">
                    {{ $temp['label'] }}
                </span>
            </div>

            <div class="rounded-2xl border border-slate-200/80 bg-[#03234B] p-5 text-white shadow-sm">
                <div class="flex items-center justify-between text-xs font-bold uppercase tracking-wider text-sky-300">
                    <span>Est. Gross Yield</span>
                    <i class="fa-solid fa-percent text-brand-cyan"></i>
                </div>
                <p class="mt-2 font-display text-2xl sm:text-3xl font-extrabold text-white" id="kpi-yield">{{ number_format($kpis['gross_yield_pct'], 2) }}%</p>
                <p class="mt-1 text-xs text-slate-300">Price-to-Rent: <strong id="kpi-ptr" class="text-white">{{ number_format($kpis['price_to_rent_ratio'], 1) }}x</strong></p>
            </div>
        </div>

        <!-- Main Dual Charts Row -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Chart 1: Median Rent & Avg DOM -->
            <div class="lg:col-span-7 rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-7 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-5">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-brand-cyan">Historical Price &amp; Velocity</span>
                        <h2 class="font-display text-xl font-extrabold text-brand-navy">Median Monthly Rent &amp; Avg Days on Market</h2>
                    </div>
                    <span class="rounded-lg bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600" id="chart1-range-badge">{{ strtoupper($filters['range']) }} Window</span>
                </div>
                <div class="relative h-[320px] w-full">
                    <canvas id="mtRentDomChart" aria-label="Median Monthly Rent and Average Days on Market Chart"></canvas>
                </div>
            </div>

            <!-- Chart 2: Supply vs Demand (New / Active / Leased) -->
            <div class="lg:col-span-5 rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-7 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-2 mb-5">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-brand-cyan">Supply &amp; Absorption</span>
                        <h2 class="font-display text-xl font-extrabold text-brand-navy">Active, New &amp; Leased Inventory</h2>
                    </div>
                </div>
                <div class="relative h-[320px] w-full">
                    <canvas id="mtInventoryChart" aria-label="Active, New, and Leased Inventory Chart"></canvas>
                </div>
            </div>
        </div>

        <!-- Secondary Analytics Row: Rent Distribution + Temperature & Custom Report CTA -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Chart 3: Rent Distribution Brackets -->
            <div class="lg:col-span-7 rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-7 shadow-sm">
                <div class="mb-5">
                    <span class="text-[11px] font-bold uppercase tracking-wider text-brand-cyan">Lease Bracket Distribution</span>
                    <h2 class="font-display text-xl font-extrabold text-brand-navy">Estimated Active Lease Price Distribution</h2>
                </div>
                <div class="relative h-[260px] w-full">
                    <canvas id="mtDistributionChart" aria-label="Lease Price Distribution Chart"></canvas>
                </div>
            </div>

            <!-- Custom Rent Comp & Market Report CRM Lead Capture -->
            <div class="lg:col-span-5 rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-7 shadow-sm flex flex-col justify-between">
                <div>
                    <div class="inline-flex items-center gap-2 rounded-full bg-brand-cyan/10 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-brand-cyan mb-3">
                        <span>Free Neighbourhood Rent Comp</span>
                    </div>
                    <h2 class="font-display text-xl font-extrabold text-brand-navy">Request a Unit-Specific Rent &amp; Yield Report</h2>
                    <p class="mt-2 text-xs sm:text-sm text-slate-600 leading-relaxed" id="mt-temp-summary">
                        {{ $temp['summary'] }} Want building-specific comparable closed leases in <strong id="mt-cta-muni">{{ $filters['municipality_name'] }}</strong>?
                    </p>
                </div>

                <form action="{{ route('inquiry.store') }}" method="POST" class="mt-5 space-y-3">
                    @csrf
                    <div class="hidden" style="display:none !important;" aria-hidden="true">
                        <input type="text" name="website_url_hp" tabindex="-1" autocomplete="off">
                    </div>
                    <input type="hidden" name="lead_type" value="owner">
                    <input type="hidden" name="source" value="Market Trends Hub">
                    <input type="hidden" name="service_type" value="Market Trends Rent Comp">
                    <input type="hidden" name="city" id="mt-form-city" value="{{ $filters['municipality_name'] }}">
                    <input type="hidden" name="subject" id="mt-form-subject" value="Market Trends Rent Comp — {{ $filters['municipality_name'] }}">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input type="text" name="name" required placeholder="Your Name *" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-brand-navy focus:border-brand-cyan focus:bg-white focus:outline-none">
                        <input type="email" name="email" required placeholder="Email Address *" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-brand-navy focus:border-brand-cyan focus:bg-white focus:outline-none">
                    </div>
                    <input type="text" name="message" placeholder="Building address / bedrooms (optional)" class="w-full rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm text-brand-navy focus:border-brand-cyan focus:bg-white focus:outline-none">
                    <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-brand-navy hover:bg-brand-cyan text-white font-bold py-3 px-5 text-xs uppercase tracking-wider transition shadow-sm">
                        <span>Send Me the Custom Report</span>
                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                    </button>
                </form>
            </div>
        </div>

        <!-- Neighbourhood & GTA Municipality Leaderboard -->
        <div class="rounded-3xl border border-slate-200/80 bg-white p-6 sm:p-8 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-6">
                <div>
                    <span class="text-[11px] font-bold uppercase tracking-wider text-brand-cyan">Compare Local Sub-Markets</span>
                    <h2 class="font-display text-2xl font-extrabold text-brand-navy">Ontario &amp; GTA Neighbourhood Leaderboard</h2>
                </div>
                <p class="text-xs text-slate-500">Click any row to filter charts or browse live suites.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse">
                    <thead>
                        <tr class="border-b border-slate-200 text-[11px] font-extrabold uppercase tracking-wider text-slate-400">
                            <th class="py-3 pr-4">Area / Municipality</th>
                            <th class="py-3 px-4">Median Rent</th>
                            <th class="py-3 px-4">YoY Trend</th>
                            <th class="py-3 px-4">Avg DOM</th>
                            <th class="py-3 px-4">Active</th>
                            <th class="py-3 px-4">Absorption</th>
                            <th class="py-3 px-4">Est. Yield</th>
                            <th class="py-3 pl-4 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody id="mt-leaderboard-body" class="divide-y divide-slate-100 text-sm">
                        @foreach($report['leaderboard'] as $row)
                            <tr class="hover:bg-slate-50/80 transition">
                                <td class="py-3.5 pr-4">
                                    <a href="{{ $row['drill_url'] }}" class="font-bold text-brand-navy hover:text-brand-cyan transition block">{{ $row['label'] }}</a>
                                    <span class="text-xs text-slate-500">{{ $row['sublabel'] }}</span>
                                </td>
                                <td class="py-3.5 px-4 font-extrabold text-brand-navy">${{ number_format($row['median_rent']) }}/mo</td>
                                <td class="py-3.5 px-4 font-bold {{ $row['yoy_pct'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                    {{ $row['yoy_pct'] >= 0 ? '+' : '' }}{{ number_format($row['yoy_pct'], 1) }}%
                                </td>
                                <td class="py-3.5 px-4 font-semibold text-slate-700">{{ number_format($row['avg_dom'], 1) }} d</td>
                                <td class="py-3.5 px-4 font-semibold text-slate-700">{{ number_format($row['active_listings']) }}</td>
                                <td class="py-3.5 px-4 font-semibold text-slate-700">{{ number_format($row['absorption_pct'], 1) }}%</td>
                                <td class="py-3.5 px-4 font-semibold text-slate-700">{{ number_format($row['yield_pct'], 2) }}%</td>
                                <td class="py-3.5 pl-4 text-right whitespace-nowrap space-x-2">
                                    <a href="{{ $row['drill_url'] }}" class="inline-flex items-center rounded-lg bg-sky-50 px-2.5 py-1 text-xs font-bold text-brand-cyan hover:bg-brand-cyan hover:text-white transition">View Trends</a>
                                    <a href="{{ $row['listings_url'] }}" class="inline-flex items-center rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-bold text-brand-navy hover:border-brand-cyan transition">Rentals</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Matching Active Listings in Selected Municipality -->
        @if(collect($report['matching_properties'])->isNotEmpty())
            <div>
                <div class="flex items-center justify-between gap-4 mb-6">
                    <div>
                        <span class="text-[11px] font-bold uppercase tracking-wider text-brand-cyan">Live Housing365 Inventory</span>
                        <h2 class="font-display text-2xl font-extrabold text-brand-navy">Available Rentals in {{ $filters['municipality_name'] }}</h2>
                    </div>
                    <a href="{{ route('properties.index', ['city' => $filters['municipality_name']]) }}" class="text-xs font-bold text-brand-cyan hover:underline">View All &rarr;</a>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    @foreach($report['matching_properties'] as $prop)
                        <div class="rounded-2xl border border-slate-200/80 bg-white overflow-hidden shadow-xs hover:shadow-md transition flex flex-col justify-between">
                            <a href="{{ route('properties.show', $prop->slug) }}" class="block aspect-[16/10] bg-slate-100 overflow-hidden">
                                <img src="{{ $prop->primary_image_url }}" alt="{{ $prop->title }}" class="w-full h-full object-cover" loading="lazy">
                            </a>
                            <div class="p-5">
                                <div class="flex items-baseline justify-between gap-2">
                                    <span class="font-display text-lg font-extrabold text-brand-navy">${{ number_format($prop->price, 0) }}/mo</span>
                                    <span class="text-xs font-bold text-brand-cyan">{{ $prop->property_type }}</span>
                                </div>
                                <a href="{{ route('properties.show', $prop->slug) }}" class="mt-1 block font-bold text-sm text-brand-navy hover:text-brand-cyan truncate">{{ $prop->title }}</a>
                                <p class="text-xs text-slate-500 mt-1">{{ $prop->city }}, {{ $prop->state }} &bull; {{ $prop->bedrooms }} Bed &bull; {{ $prop->bathrooms }} Bath</p>
                                <div class="mt-4 flex gap-2">
                                    <a href="{{ route('properties.show', $prop->slug) }}" class="flex-1 text-center rounded-xl bg-slate-100 hover:bg-brand-navy hover:text-white py-2 text-xs font-bold text-brand-navy transition">Book Tour</a>
                                    <a href="{{ route('properties.apply', $prop->slug) }}" class="flex-1 text-center rounded-xl bg-brand-cyan hover:bg-brand-cyan-hover py-2 text-xs font-bold text-white transition">Apply Online</a>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

    </div>
</section>

@push('scripts')
<!-- Lazy-loaded Chart.js strictly on /market-trends (excluded from global app.js bundle) -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js" defer></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    let reportData = @json($report);
    let rentDomChart = null;
    let inventoryChart = null;
    let distChart = null;

    function formatMoney(val) {
        return '$' + Math.round(Number(val) || 0).toLocaleString('en-US');
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }

    function renderCharts(data) {
        if (typeof window.Chart === 'undefined') {
            setTimeout(() => renderCharts(data), 120);
            return;
        }

        const charts = data.charts || {};
        const ctx1 = document.getElementById('mtRentDomChart');
        const ctx2 = document.getElementById('mtInventoryChart');
        const ctx3 = document.getElementById('mtDistributionChart');

        if (rentDomChart) rentDomChart.destroy();
        if (inventoryChart) inventoryChart.destroy();
        if (distChart) distChart.destroy();

        if (ctx1) {
            rentDomChart = new Chart(ctx1, {
                type: 'line',
                data: {
                    labels: charts.labels || [],
                    datasets: [
                        {
                            label: 'Median Monthly Rent ($)',
                            data: charts.median_rent || [],
                            borderColor: '#00AEEF',
                            backgroundColor: 'rgba(0, 174, 239, 0.12)',
                            borderWidth: 3,
                            tension: 0.35,
                            fill: true,
                            yAxisID: 'yRent',
                        },
                        {
                            label: 'Avg Days on Market (DOM)',
                            data: charts.avg_dom || [],
                            borderColor: '#03234B',
                            backgroundColor: 'rgba(3, 35, 75, 0.08)',
                            borderWidth: 2,
                            borderDash: [5, 5],
                            tension: 0.3,
                            fill: false,
                            yAxisID: 'yDom',
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    scales: {
                        yRent: {
                            type: 'linear',
                            position: 'left',
                            ticks: { callback: v => '$' + Number(v).toLocaleString() },
                            grid: { color: '#F1F5F9' },
                        },
                        yDom: {
                            type: 'linear',
                            position: 'right',
                            grid: { drawOnChartArea: false },
                            ticks: { callback: v => v + ' d' },
                        }
                    }
                }
            });
        }

        if (ctx2) {
            inventoryChart = new Chart(ctx2, {
                type: 'bar',
                data: {
                    labels: charts.labels || [],
                    datasets: [
                        {
                            label: 'Active Listings',
                            data: charts.active_listings || [],
                            backgroundColor: 'rgba(3, 35, 75, 0.78)',
                            borderRadius: 4,
                        },
                        {
                            label: 'New Listings',
                            data: charts.new_listings || [],
                            backgroundColor: 'rgba(0, 174, 239, 0.65)',
                            borderRadius: 4,
                        },
                        {
                            label: 'Leased',
                            data: charts.leased_listings || [],
                            type: 'line',
                            borderColor: '#10B981',
                            backgroundColor: '#10B981',
                            borderWidth: 2.5,
                            tension: 0.3,
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    scales: {
                        x: { grid: { display: false } },
                        y: { grid: { color: '#F1F5F9' } }
                    }
                }
            });
        }

        if (ctx3) {
            const dist = charts.rent_distribution || { labels: [], counts: [] };
            distChart = new Chart(ctx3, {
                type: 'bar',
                data: {
                    labels: dist.labels || [],
                    datasets: [{
                        label: 'Estimated Leased Units',
                        data: dist.counts || [],
                        backgroundColor: ['#94A3B8', '#38BDF8', '#00AEEF', '#03234B', '#0F172A'],
                        borderRadius: 8,
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { grid: { display: false } },
                        y: { grid: { color: '#F1F5F9' } }
                    }
                }
            });
        }
    }

    function updateDomFromReport(data) {
        const f = data.filters || {};
        const k = data.kpis || {};
        const opts = data.options || {};

        document.getElementById('mt-heading-muni').textContent = f.municipality_name || '';
        document.getElementById('mt-heading-comm').textContent = f.community && f.community !== 'all' ? '· ' + f.community_name : '';
        document.getElementById('mt-period-label').textContent = k.period_label || '';
        document.getElementById('kpi-median-rent').textContent = formatMoney(k.median_rent);
        const yoy = Number(k.yoy_change_pct || 0);
        const yoyEl = document.getElementById('kpi-yoy');
        yoyEl.textContent = (yoy >= 0 ? '+' : '') + yoy.toFixed(1) + '% YoY trend';
        yoyEl.className = 'mt-1 text-xs font-bold ' + (yoy >= 0 ? 'text-emerald-600' : 'text-rose-600');

        document.getElementById('kpi-avg-dom').textContent = Number(k.avg_dom || 0).toFixed(1) + ' Days';
        document.getElementById('kpi-active').textContent = Number(k.active_listings || 0).toLocaleString();
        document.getElementById('kpi-new').textContent = Number(k.new_listings || 0).toLocaleString();
        document.getElementById('kpi-leased').textContent = Number(k.leased_listings || 0).toLocaleString();
        document.getElementById('kpi-absorption').textContent = Number(k.absorption_rate_pct || 0).toFixed(1) + '%';
        document.getElementById('kpi-yield').textContent = Number(k.gross_yield_pct || 0).toFixed(2) + '%';
        document.getElementById('kpi-ptr').textContent = Number(k.price_to_rent_ratio || 0).toFixed(1) + 'x';
        document.getElementById('chart1-range-badge').textContent = String(f.range || '1y').toUpperCase() + ' Window';
        document.getElementById('mt-cta-muni').textContent = f.municipality_name || '';
        document.getElementById('mt-form-city').value = f.municipality_name || '';
        document.getElementById('mt-form-subject').value = 'Market Trends Rent Comp — ' + (f.municipality_name || '');

        const temp = k.market_temperature || {};
        const badge = document.getElementById('kpi-temp-badge');
        badge.textContent = temp.label || '';
        badge.className = 'mt-1.5 inline-flex items-center rounded-full border px-2.5 py-0.5 text-[11px] font-bold ' + (
            temp.tone === 'emerald' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' :
            temp.tone === 'amber' ? 'bg-amber-50 text-amber-700 border-amber-200' :
            'bg-sky-50 text-brand-cyan border-brand-cyan/30'
        );

        const commSelect = document.getElementById('mt-community');
        if (commSelect && Array.isArray(opts.communities)) {
            commSelect.innerHTML = opts.communities.map(c =>
                `<option value="${escapeHtml(c.slug)}" ${c.slug === f.community ? 'selected' : ''}>${escapeHtml(c.name)}</option>`
            ).join('');
        }

        const lbBody = document.getElementById('mt-leaderboard-body');
        if (lbBody && Array.isArray(data.leaderboard)) {
            lbBody.innerHTML = data.leaderboard.map(row => `
                <tr class="hover:bg-slate-50/80 transition">
                    <td class="py-3.5 pr-4">
                        <a href="${escapeHtml(row.drill_url)}" class="font-bold text-brand-navy hover:text-brand-cyan transition block">${escapeHtml(row.label)}</a>
                        <span class="text-xs text-slate-500">${escapeHtml(row.sublabel)}</span>
                    </td>
                    <td class="py-3.5 px-4 font-extrabold text-brand-navy">${formatMoney(row.median_rent)}/mo</td>
                    <td class="py-3.5 px-4 font-bold ${row.yoy_pct >= 0 ? 'text-emerald-600' : 'text-rose-600'}">${row.yoy_pct >= 0 ? '+' : ''}${Number(row.yoy_pct).toFixed(1)}%</td>
                    <td class="py-3.5 px-4 font-semibold text-slate-700">${Number(row.avg_dom).toFixed(1)} d</td>
                    <td class="py-3.5 px-4 font-semibold text-slate-700">${Number(row.active_listings).toLocaleString()}</td>
                    <td class="py-3.5 px-4 font-semibold text-slate-700">${Number(row.absorption_pct).toFixed(1)}%</td>
                    <td class="py-3.5 px-4 font-semibold text-slate-700">${Number(row.yield_pct).toFixed(2)}%</td>
                    <td class="py-3.5 pl-4 text-right whitespace-nowrap space-x-2">
                        <a href="${escapeHtml(row.drill_url)}" class="inline-flex items-center rounded-lg bg-sky-50 px-2.5 py-1 text-xs font-bold text-brand-cyan hover:bg-brand-cyan hover:text-white transition">View Trends</a>
                        <a href="${escapeHtml(row.listings_url)}" class="inline-flex items-center rounded-lg border border-slate-200 px-2.5 py-1 text-xs font-bold text-brand-navy hover:border-brand-cyan transition">Rentals</a>
                    </td>
                </tr>
            `).join('');
        }

        renderCharts(data);
    }

    async function fetchAndUpdate(resetCommunity = false) {
        const muni = document.getElementById('mt-municipality').value;
        const comm = resetCommunity ? 'all' : document.getElementById('mt-community').value;
        const propType = document.getElementById('mt-property-type').value;
        const range = document.getElementById('mt-range-input').value;

        const params = new URLSearchParams({
            municipality: muni,
            community: comm,
            property_type: propType,
            range: range
        });

        try {
            const resp = await fetch('{{ route("market-trends.data") }}?' + params.toString(), {
                headers: { 'Accept': 'application/json' }
            });
            if (!resp.ok) return;
            reportData = await resp.json();
            updateDomFromReport(reportData);
            window.history.replaceState({}, '', '{{ route("market-trends.index") }}?' + params.toString());
        } catch (err) {
            console.error('Failed to refresh market trends:', err);
        }
    }

    document.getElementById('mt-municipality')?.addEventListener('change', () => fetchAndUpdate(true));
    document.getElementById('mt-community')?.addEventListener('change', () => fetchAndUpdate(false));
    document.getElementById('mt-property-type')?.addEventListener('change', () => fetchAndUpdate(false));

    document.querySelectorAll('.mt-range-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            const range = this.getAttribute('data-mt-range');
            document.getElementById('mt-range-input').value = range;
            document.querySelectorAll('.mt-range-btn').forEach(b => {
                b.className = b.getAttribute('data-mt-range') === range
                    ? 'mt-range-btn rounded-lg py-2 text-xs font-extrabold transition bg-brand-navy text-white shadow-xs'
                    : 'mt-range-btn rounded-lg py-2 text-xs font-extrabold transition text-slate-600 hover:text-brand-navy';
            });
            fetchAndUpdate(false);
        });
    });

    renderCharts(reportData);
});
</script>
@endpush

@endsection
