<!DOCTYPE html>
<html lang="en-CA" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Housing365 | Stress-Free Property Ownership, Higher Returns across Canada and the US')</title>
    <meta name="description" content="@yield('meta_description', 'Full-service leasing and property management company delivering end-to-end leasing execution for landlords, property managers, and institutional rental operators across Canada and the United States.')">

    {{-- Google Search Console Site Verification --}}
    @php
        $gscCode = \App\Core\Models\Setting::get('google_search_console_code');
        $gaId = \App\Core\Models\Setting::get('google_analytics_id');
        $customScript = \App\Core\Models\Setting::get('google_analytics_script');
    @endphp
    @if(!empty($gscCode))
        @if(str_contains($gscCode, '<meta'))
            {!! $gscCode !!}
        @else
            <meta name="google-site-verification" content="{{ trim($gscCode) }}">
        @endif
    @endif

    {{-- Google Analytics (GA4) --}}
    @if(!empty($gaId))
        <!-- Google tag (gtag.js) -->
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ trim($gaId) }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());
            gtag('config', '{{ trim($gaId) }}');
        </script>
    @endif

    {{-- Custom Header / Analytics Scripts --}}
    @if(!empty($customScript))
        {!! $customScript !!}
    @endif

    <!-- Favicon and App Icons -->
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('favicon-32x32.png') }}">
    <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('favicon-16x16.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <meta name="theme-color" content="#03234B">

    <!-- Canonical & SEO Meta -->
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:url" content="@yield('canonical', url()->current())">
    <meta property="og:title" content="@yield('title', 'Housing365 | Stress-Free Property Ownership, Higher Returns across Canada and the US')">
    <meta property="og:description" content="@yield('meta_description', 'Full-service leasing and property management company delivering end-to-end leasing execution for landlords, property managers, and institutional rental operators across Canada and the United States.')">
    <meta property="og:image" content="@yield('og_image', asset('og-share.png'))">
    <meta property="og:site_name" content="Housing365">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', 'Housing365 | Stress-Free Property Ownership, Higher Returns across Canada and the US')">
    <meta name="twitter:description" content="@yield('meta_description', 'Full-service leasing and property management company delivering end-to-end leasing execution for landlords, property managers, and institutional rental operators across Canada and the United States.')">
    <meta name="twitter:image" content="@yield('og_image', asset('og-share.png'))">

    <!-- Font: DM Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,100..1000;1,9..40,100..1000&display=swap" rel="stylesheet">

    <!-- Font Awesome 6 Icons (Non-blocking with print media switch + fallback) -->
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" as="style">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" media="print" onload="this.media='all'">
    <noscript><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"></noscript>

    <!-- Compiled Production Vite CSS & JS -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="flex flex-col min-h-screen antialiased text-slate-800">

    <!-- Header (Exact Housing365 Navbar) -->
    <header class="sticky top-0 z-50 w-full bg-white/95 backdrop-blur-md border-b border-slate-100 transition-[border-color,box-shadow] duration-300">
        <div class="mx-auto flex h-16 w-full max-w-[1720px] items-center justify-between px-4 sm:px-8 lg:px-12 xl:h-[72px] xl:px-16">
            
            <!-- Housing365 Brand Logo SVG -->
            <a href="{{ route('home') }}" class="inline-flex shrink-0 items-center select-none" aria-label="Housing365 - Home">
                <svg viewBox="0 0 335 64" width="220" height="42" fill="none" role="img" aria-label="Housing365" class="block h-auto w-auto object-contain">
                    <title>Housing365</title>
                    <image href="/logo-icon.png" x="2" y="4" width="56" height="56" preserveAspectRatio="xMidYMid meet" onerror="this.style.display='none'" />
                    <circle cx="30" cy="32" r="24" fill="#00AEEF" fill-opacity="0.1" stroke="#00AEEF" stroke-width="2" />
                    <path d="M20 34 L30 24 L40 34 V42 H20 Z" fill="#03234B" />
                    <text x="68" y="34" font-family="-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Plus Jakarta Sans', sans-serif" font-size="28" font-weight="900" letter-spacing="0.3px" fill="#03234B">
                        HOUSING<tspan dx="6" fill="#00AEEF" font-weight="900">365</tspan>
                    </text>
                    <text x="69" y="52" font-family="-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif" font-size="13.5" font-weight="800" letter-spacing="0.3px" fill="#03234B">
                        LEASING &amp; PROPERTY MANAGEMENT
                    </text>
                </svg>
            </a>

            <!-- Desktop Nav Groups (xl+ only) — Clean 6-item Nav -->
            <nav class="hidden xl:flex items-center space-x-1 text-sm font-semibold" aria-label="Main navigation">
                <!-- Owners Dropdown -->
                <div class="relative group">
                    <button type="button" class="flex items-center gap-1.5 px-3 py-2 rounded-lg {{ request()->routeIs('owners','property-managers','portal-and-technology','services*') ? 'text-brand-cyan bg-brand-cyan/5' : 'text-brand-navy/80 hover:text-brand-navy hover:bg-slate-100/80' }} transition">
                        <span>Owners</span>
                        <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 group-hover:rotate-180 transition-transform"></i>
                    </button>
                    <div class="absolute left-0 top-full pt-2 hidden group-hover:block z-50">
                        <div class="min-w-[290px] bg-white rounded-2xl shadow-2xl shadow-slate-900/10 border border-slate-100 p-2 space-y-1">
                            <a href="{{ route('owners') }}" class="block px-3.5 py-2.5 rounded-xl hover:bg-brand-cyan/5 transition">
                                <span class="font-bold text-sm text-brand-navy block">Landlord &amp; Owner Hub</span>
                                <span class="text-xs text-slate-500 block font-normal">Command centre for property owners</span>
                            </a>
                            <a href="{{ route('services') }}" class="block px-3.5 py-2.5 rounded-xl hover:bg-brand-cyan/5 transition">
                                <span class="font-bold text-sm text-brand-navy block">All 14 Leasing Services</span>
                                <span class="text-xs text-slate-500 block font-normal">Placement, screening, leases &amp; protection</span>
                            </a>
                            <a href="{{ route('property-managers') }}" class="block px-3.5 py-2.5 rounded-xl hover:bg-brand-cyan/5 transition">
                                <span class="font-bold text-sm text-brand-navy block">Property Managers</span>
                                <span class="text-xs text-slate-500 block font-normal">Dedicated partner leasing team</span>
                            </a>
                            <a href="{{ route('portal-and-technology') }}" class="block px-3.5 py-2.5 rounded-xl hover:bg-brand-cyan/5 transition">
                                <span class="font-bold text-sm text-brand-navy block">Portal &amp; Technology</span>
                                <span class="text-xs text-slate-500 block font-normal">Owner analytics and reporting dashboard</span>
                            </a>
                            <a href="{{ url('/contact?type=owner') }}" class="block px-3.5 py-2.5 rounded-xl bg-sky-50 hover:bg-brand-cyan/15 transition">
                                <span class="font-bold text-sm text-brand-cyan block">List a Property &rarr;</span>
                                <span class="text-xs text-slate-500 block font-normal">Request a complimentary rental appraisal</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Tenants Dropdown -->
                <div class="relative group">
                    <button type="button" class="flex items-center gap-1.5 px-3.5 py-2 rounded-lg {{ request()->routeIs('tenants') ? 'text-brand-cyan bg-brand-cyan/5' : 'text-brand-navy/80 hover:text-brand-navy hover:bg-slate-100/80' }} transition">
                        <span>Tenants</span>
                        <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 group-hover:rotate-180 transition-transform"></i>
                    </button>
                    <div class="absolute left-0 top-full pt-2 hidden group-hover:block z-50">
                        <div class="min-w-[280px] bg-white rounded-2xl shadow-2xl shadow-slate-900/10 border border-slate-100 p-2 space-y-1">
                            <a href="{{ route('tenants') }}" class="block px-3.5 py-2.5 rounded-xl hover:bg-brand-cyan/5 transition">
                                <span class="font-bold text-sm text-brand-navy block">Tenant Hub</span>
                                <span class="text-xs text-slate-500 block font-normal">Everything renters need in one place</span>
                            </a>
                            <a href="{{ route('properties.index') }}" class="block px-3.5 py-2.5 rounded-xl hover:bg-brand-cyan/5 transition">
                                <span class="font-bold text-sm text-brand-navy block">Browse Properties</span>
                                <span class="text-xs text-slate-500 block font-normal">Current verified rental listings</span>
                            </a>
                            <a href="{{ route('properties.map') }}" class="block px-3.5 py-2.5 rounded-xl hover:bg-brand-cyan/5 transition">
                                <span class="font-bold text-sm text-brand-navy block">Interactive Rental Map</span>
                                <span class="text-xs text-slate-500 block font-normal">Explore suites across Canada &amp; US on map</span>
                            </a>
                            <a href="{{ url('/services/tenant-insurance') }}" class="block px-3.5 py-2.5 rounded-xl hover:bg-brand-cyan/5 transition">
                                <span class="font-bold text-sm text-brand-navy block">Tenant Insurance</span>
                                <span class="text-xs text-slate-500 block font-normal">Mandatory and contents coverage</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Services Dropdown -->
                <div class="relative group">
                    <button type="button" class="flex items-center gap-1.5 px-3.5 py-2 rounded-lg {{ request()->routeIs('services*') ? 'text-brand-cyan bg-brand-cyan/5' : 'text-brand-navy/80 hover:text-brand-navy hover:bg-slate-100/80' }} transition">
                        <span>Services</span>
                        <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 group-hover:rotate-180 transition-transform"></i>
                    </button>
                    <div class="absolute left-0 top-full pt-2 hidden group-hover:block z-50">
                        <div class="min-w-[320px] bg-white rounded-2xl shadow-2xl shadow-slate-900/10 border border-slate-100 p-2 space-y-1">
                            <a href="{{ url('/services/tenant-placement') }}" class="block px-3.5 py-2.5 rounded-xl hover:bg-brand-cyan/5 transition">
                                <span class="font-bold text-sm text-brand-navy block">Tenant Placement</span>
                                <span class="text-xs text-slate-500 block font-normal">Marketing, showings, and lease signing</span>
                            </a>
                            <a href="{{ url('/services/leasing-services') }}" class="block px-3.5 py-2.5 rounded-xl hover:bg-brand-cyan/5 transition">
                                <span class="font-bold text-sm text-brand-navy block">Leasing Services</span>
                                <span class="text-xs text-slate-500 block font-normal">Full-service leasing for owners</span>
                            </a>
                            <a href="{{ url('/services/tenant-screening') }}" class="block px-3.5 py-2.5 rounded-xl hover:bg-brand-cyan/5 transition">
                                <span class="font-bold text-sm text-brand-navy block">Tenant Screening</span>
                                <span class="text-xs text-slate-500 block font-normal">75-point applicant verification</span>
                            </a>
                            <a href="{{ url('/services/rent-guarantee') }}" class="block px-3.5 py-2.5 rounded-xl hover:bg-brand-cyan/5 transition">
                                <span class="font-bold text-sm text-brand-navy block">Rent Guarantee</span>
                                <span class="text-xs text-slate-500 block font-normal">Protection against missed payments</span>
                            </a>
                            <a href="{{ url('/services/institutional-lease-up') }}" class="block px-3.5 py-2.5 rounded-xl hover:bg-brand-cyan/5 transition">
                                <span class="font-bold text-sm text-brand-navy block">Institutional Lease-Up</span>
                                <span class="text-xs text-slate-500 block font-normal">Rapid multi-family lease-up teams</span>
                            </a>
                            <a href="{{ route('services') }}" class="block px-3.5 py-2.5 rounded-xl bg-slate-50 hover:bg-brand-cyan/10 transition mt-1 text-center">
                                <span class="font-bold text-xs uppercase tracking-wider text-brand-cyan block">View All 14 Services &rarr;</span>
                            </a>
                        </div>
                    </div>
                </div>

                <a href="{{ route('properties.index') }}" class="px-3.5 py-2 rounded-lg {{ request()->routeIs('properties.*') ? 'text-brand-cyan bg-brand-cyan/5' : 'text-brand-navy/80 hover:text-brand-navy hover:bg-slate-100/80' }} transition">Properties</a>
                <a href="{{ route('market-trends.index') }}" class="px-3.5 py-2 rounded-lg {{ request()->routeIs('market-trends.*') ? 'text-brand-cyan bg-brand-cyan/5' : 'text-brand-navy/80 hover:text-brand-navy hover:bg-slate-100/80' }} transition">Market Trends</a>
                <a href="{{ route('pricing') }}" class="px-3.5 py-2 rounded-lg {{ request()->routeIs('pricing') ? 'text-brand-cyan bg-brand-cyan/5' : 'text-brand-navy/80 hover:text-brand-navy hover:bg-slate-100/80' }} transition">Pricing</a>

                <!-- Markets & Company Dropdown -->
                <div class="relative group">
                    <button type="button" class="flex items-center gap-1.5 px-3.5 py-2 rounded-lg {{ request()->routeIs('locations*','about','reviews','blog.*','contact') ? 'text-brand-cyan bg-brand-cyan/5' : 'text-brand-navy/80 hover:text-brand-navy hover:bg-slate-100/80' }} transition">
                        <span>Company</span>
                        <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 group-hover:rotate-180 transition-transform"></i>
                    </button>
                    <div class="absolute right-0 top-full pt-2 hidden group-hover:block z-50">
                        <div class="min-w-[270px] bg-white rounded-2xl shadow-2xl shadow-slate-900/10 border border-slate-100 p-2 space-y-1">
                            <a href="{{ route('market-trends.index') }}" class="block px-3.5 py-2.5 rounded-xl hover:bg-brand-cyan/5 transition">
                                <span class="font-bold text-sm text-brand-navy block">Ontario &amp; GTA Market Trends</span>
                                <span class="text-xs text-slate-500 block font-normal">Median rent, DOM &amp; absorption analytics</span>
                            </a>
                            <a href="{{ route('locations') }}" class="block px-3.5 py-2.5 rounded-xl hover:bg-brand-cyan/5 transition">
                                <span class="font-bold text-sm text-brand-navy block">Canada &amp; U.S. Markets</span>
                                <span class="text-xs text-slate-500 block font-normal">Regional coverage &amp; local hubs</span>
                            </a>
                            <a href="{{ route('about') }}" class="block px-3.5 py-2.5 rounded-xl hover:bg-brand-cyan/5 transition">
                                <span class="font-bold text-sm text-brand-navy block">About Housing365</span>
                                <span class="text-xs text-slate-500 block font-normal">Leadership, mission &amp; leasing standards</span>
                            </a>
                            <a href="{{ route('reviews') }}" class="block px-3.5 py-2.5 rounded-xl hover:bg-brand-cyan/5 transition">
                                <span class="font-bold text-sm text-brand-navy block">Reviews &amp; Case Studies</span>
                                <span class="text-xs text-slate-500 block font-normal">Landlord &amp; resident client feedback</span>
                            </a>
                            <a href="{{ route('blog.index') }}" class="block px-3.5 py-2.5 rounded-xl hover:bg-brand-cyan/5 transition">
                                <span class="font-bold text-sm text-brand-navy block">Market Insights &amp; Blog</span>
                                <span class="text-xs text-slate-500 block font-normal">Rental guides, LTB updates &amp; market data</span>
                            </a>
                            <a href="{{ route('contact') }}" class="block px-3.5 py-2.5 rounded-xl hover:bg-brand-cyan/5 transition">
                                <span class="font-bold text-sm text-brand-navy block">Contact Advisory</span>
                                <span class="text-xs text-slate-500 block font-normal">Speak with a local leasing specialist</span>
                            </a>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Right CTAs (Clean 2-button hierarchy) -->
            <div class="hidden xl:flex items-center space-x-2.5 shrink-0">
                <a href="{{ route('filament.portal.auth.login') }}" rel="nofollow" class="inline-flex items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-brand-navy hover:border-brand-cyan hover:text-brand-cyan transition">
                    <i class="fa-regular fa-user text-[11px] text-brand-cyan"></i>
                    <span>Portal Login</span>
                </a>
                <a href="{{ route('contact') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white shadow-md shadow-brand-cyan/20 hover:bg-brand-cyan-hover transition">
                    <span>Talk to an Expert</span>
                    <i class="fa-solid fa-arrow-right text-[10px]"></i>
                </a>
            </div>

            <!-- Mobile Hamburger Button -->
            <div class="xl:hidden flex items-center space-x-2">
                <button id="mobile-toggle-btn" class="p-2 text-slate-700 hover:text-brand-cyan focus:outline-none focus-visible:ring-2 focus-visible:ring-brand-cyan rounded-lg transition" aria-label="Toggle mobile navigation menu" aria-expanded="false" aria-controls="mobile-drawer">
                    <i class="fa-solid fa-bars text-xl" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <!-- Mobile Drawer -->
        <div id="mobile-drawer" class="hidden xl:hidden border-t border-slate-100 bg-white px-4 py-4 space-y-2 text-sm font-medium">
            <a href="{{ route('home') }}" class="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-50">Home</a>
            <a href="{{ route('owners') }}" class="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-50 font-bold text-brand-navy">Landlords &amp; Owners</a>
            <a href="{{ route('tenants') }}" class="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-50 font-bold text-brand-navy">Tenants &amp; Renters</a>
            <a href="{{ route('property-managers') }}" class="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-50 font-bold text-brand-navy">Property Managers</a>
            <a href="{{ route('portal-and-technology') }}" class="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-50">Portal &amp; Technology</a>
            <a href="{{ route('services') }}" class="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-50">Services (14 Sub-Services)</a>
            <a href="{{ route('properties.index') }}" class="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-50">Properties &amp; Rentals</a>
            <a href="{{ route('properties.map') }}" class="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-50">Interactive Rental Map</a>
            <a href="{{ route('market-trends.index') }}" class="block px-3 py-2 rounded-lg text-brand-cyan font-bold hover:bg-slate-50">Ontario &amp; GTA Market Trends</a>
            <a href="{{ route('locations') }}" class="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-50">Locations</a>
            <a href="{{ url('/us') }}" class="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-50">U.S. Expansion Markets</a>
            <a href="{{ route('pricing') }}" class="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-50">Pricing</a>
            <a href="{{ route('about') }}" class="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-50">About</a>
            <a href="{{ route('reviews') }}" class="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-50">Reviews</a>
            <a href="{{ route('blog.index') }}" class="block px-3 py-2 rounded-lg text-slate-700 hover:bg-slate-50">Blog</a>
            <a href="{{ route('filament.portal.auth.login') }}" rel="nofollow" class="block px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-brand-navy text-center font-bold mt-2">Owner &amp; Tenant Portal Login</a>
            <a href="{{ route('contact') }}" class="block px-3 py-2.5 rounded-xl bg-brand-cyan text-white text-center font-bold mt-2">Talk to an Expert</a>
        </div>
    </header>

    <!-- Notification Toast -->
    @if(session('success'))
        <div class="bg-emerald-50 border-l-4 border-emerald-500 p-4 text-emerald-800 text-sm max-w-7xl mx-auto my-4 rounded-r-lg shadow-sm flex items-center justify-between w-full">
            <div class="flex items-center">
                <i class="fa-solid fa-circle-check text-emerald-500 text-lg mr-3"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button onclick="this.parentElement.remove()" class="text-emerald-700 hover:text-emerald-900 font-bold">&times;</button>
        </div>
    @endif

    <!-- Main Content -->
    <main class="flex-grow">
        @yield('content')
    </main>

    <!-- Wave Separator SVG -->
    <div class="relative -mb-px overflow-hidden leading-[0]">
        <svg viewBox="0 0 1200 80" preserveAspectRatio="none" class="block h-12 w-full sm:h-16 md:h-20" aria-hidden="true">
            <path d="M0,40 C200,80 400,0 600,40 C800,80 1000,0 1200,40 L1200,80 L0,80 Z" fill="#0B1D3A" />
        </svg>
    </div>

    <!-- Footer (Exact Housing365 Footer) -->
    <footer class="bg-[#0B1D3A] text-white" role="contentinfo">
        <div class="mx-auto w-full max-w-[1720px] px-4 pb-28 pt-12 sm:px-8 lg:px-12 xl:px-16 lg:pb-8 lg:pt-16">
            <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-8">
                
                <!-- Brand Column -->
                <div class="lg:col-span-4">
                    <!-- Logo in crisp White -->
                    <a href="{{ route('home') }}" class="inline-flex shrink-0 items-center select-none" aria-label="Housing365">
                        <svg viewBox="0 0 335 64" width="220" height="42" fill="none" role="img" class="block h-auto w-auto object-contain">
                            <title>Housing365</title>
                            <image href="/logo-icon-white.png" x="2" y="4" width="56" height="56" preserveAspectRatio="xMidYMid meet" onerror="this.style.display='none'" />
                            <circle cx="30" cy="32" r="24" fill="#FFFFFF" fill-opacity="0.1" stroke="#00AEEF" stroke-width="2" />
                            <path d="M20 34 L30 24 L40 34 V42 H20 Z" fill="#FFFFFF" />
                            <text x="68" y="34" font-family="-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Plus Jakarta Sans', sans-serif" font-size="28" font-weight="900" letter-spacing="0.3px" fill="#FFFFFF">
                                HOUSING<tspan dx="6" fill="#00AEEF" font-weight="900">365</tspan>
                            </text>
                            <text x="69" y="52" font-family="-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif" font-size="13.5" font-weight="800" letter-spacing="0.3px" fill="#38BDF8">
                                LEASING &amp; PROPERTY MANAGEMENT
                            </text>
                        </svg>
                    </a>

                    <p class="mt-4 max-w-xs text-sm leading-relaxed text-slate-400">
                        {{ $settings['site_tagline'] ?? 'Full-service leasing and property management company handling marketing, screening, leases, and ongoing operations for landlords and property managers across Canada and the United States.' }}
                    </p>

                    <!-- Contact Info -->
                    @php
                        $contactPhoneDisplay = \App\Core\Models\Setting::formatPhoneDisplay($settings['contact_phone'] ?? null);
                        $contactPhoneHref = \App\Core\Models\Setting::telHref($contactPhoneDisplay);
                        $whatsappDisplay = \App\Core\Models\Setting::formatPhoneDisplay($settings['whatsapp_number'] ?? null, $contactPhoneDisplay);
                        $whatsappHrefDigits = \App\Core\Models\Setting::whatsappDigits($whatsappDisplay, $contactPhoneDisplay);
                        $whatsappActive = filter_var($settings['whatsapp_enabled'] ?? '1', FILTER_VALIDATE_BOOLEAN);
                        $officeAddressDisplay = filled($settings['office_address'] ?? null) ? $settings['office_address'] : '1108 - 250 Consumers Road, North York, ON M2J 4V6, Canada';
                    @endphp
                    <div class="mt-5 space-y-1.5">
                        <a href="tel:{{ $contactPhoneHref }}" class="flex items-center gap-2 text-sm text-slate-400 transition-colors hover:text-brand-cyan">
                            <i class="fa-solid fa-phone text-xs text-brand-cyan"></i>
                            <span>{{ $contactPhoneDisplay }}</span>
                        </a>
                        @if(!empty($settings['contact_phone_alt']))
                        <a href="tel:{{ \App\Core\Models\Setting::telHref($settings['contact_phone_alt']) }}" class="flex items-center gap-2 text-sm text-slate-400 transition-colors hover:text-brand-cyan">
                            <i class="fa-solid fa-phone text-xs text-brand-cyan"></i>
                            <span>{{ $settings['contact_phone_alt'] }}</span>
                        </a>
                        @endif
                        @if($whatsappActive)
                        <a href="https://wa.me/{{ $whatsappHrefDigits }}" target="_blank" rel="noopener noreferrer" class="flex items-center gap-2 text-sm text-slate-400 transition-colors hover:text-[#25D366]">
                            <i class="fa-brands fa-whatsapp text-xs text-[#25D366]"></i>
                            <span>WhatsApp: {{ $whatsappDisplay }}</span>
                        </a>
                        @endif
                        <a href="mailto:{{ $settings['contact_email'] ?? 'contact@housing365.ca' }}" class="flex items-center gap-2 text-sm text-slate-400 transition-colors hover:text-brand-cyan">
                            <i class="fa-solid fa-envelope text-xs text-brand-cyan"></i>
                            <span>{{ $settings['contact_email'] ?? 'contact@housing365.ca' }}</span>
                        </a>
                        <address class="flex items-start gap-2 text-sm not-italic text-slate-400">
                            <i class="fa-solid fa-location-dot text-xs text-brand-cyan mt-1"></i>
                            <span>{{ $officeAddressDisplay }}</span>
                        </address>
                    </div>

                    <!-- Social Icons -->
                    <div class="mt-6 flex items-center gap-4 text-slate-400">
                        <a href="{{ $settings['facebook_url'] ?? 'https://facebook.com/housing365' }}" target="_blank" rel="noopener noreferrer" aria-label="Facebook" title="Facebook" class="hover:text-brand-cyan transition"><i class="fa-brands fa-facebook-f text-base"></i></a>
                        <a href="{{ $settings['instagram_url'] ?? 'https://instagram.com/housing365' }}" target="_blank" rel="noopener noreferrer" aria-label="Instagram" title="Instagram" class="hover:text-brand-cyan transition"><i class="fa-brands fa-instagram text-base"></i></a>
                        <a href="{{ $settings['linkedin_url'] ?? 'https://www.linkedin.com/company/housing365/' }}" target="_blank" rel="noopener noreferrer" aria-label="LinkedIn" title="LinkedIn" class="hover:text-brand-cyan transition"><i class="fa-brands fa-linkedin-in text-base"></i></a>
                        <a href="{{ $settings['tiktok_url'] ?? 'https://www.tiktok.com/@housing365' }}" target="_blank" rel="noopener noreferrer" aria-label="TikTok" title="TikTok" class="hover:text-brand-cyan transition"><i class="fa-brands fa-tiktok text-base"></i></a>
                        <a href="{{ $settings['x_url'] ?? 'https://x.com/housing365' }}" target="_blank" rel="noopener noreferrer" aria-label="X (Twitter)" title="X (Twitter)" class="hover:text-brand-cyan transition"><i class="fa-brands fa-x-twitter text-base"></i></a>
                        <a href="{{ $settings['nextdoor_url'] ?? 'https://nextdoor.com/agency-detail/ca/ontario/city-of-ontario/' }}" target="_blank" rel="noopener noreferrer" aria-label="Nextdoor" title="Nextdoor" class="hover:text-brand-cyan transition inline-flex items-center">
                            <svg class="w-4 h-4 fill-current" viewBox="0 0 34 30" aria-hidden="true" role="img">
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M4 10.2C4 8 4.2 6.5 4.8 5.7C5.4 4.9 6.6 4.6 8.5 4.6C10.2 4.6 11 5.3 11.4 7.2C12.8 5.4 15.6 4 19.8 4C26.5 4 30 7.8 30 14V26H24.5V14.6C24.5 10.8 22.8 8.6 19.2 8.6C15.2 8.6 13.5 11.2 13.5 15.4V26H8V13.8C8 12.2 7.4 10.8 5.8 11.2C4.7 11.5 4 11 4 10.2Z"/>
                            </svg>
                        </a>
                    </div>
                </div>

                <!-- 6 Link Columns -->
                <div class="grid grid-cols-2 gap-8 sm:grid-cols-3 lg:col-span-8 lg:grid-cols-6">
                    <div>
                        <h3 class="mb-4 text-xs font-semibold uppercase tracking-widest text-brand-cyan">Core Services</h3>
                        <ul class="space-y-2.5 text-sm text-slate-400">
                            <li><a href="{{ url('/services/tenant-placement') }}" class="hover:text-white transition">Tenant Placement</a></li>
                            <li><a href="{{ url('/services/leasing-services') }}" class="hover:text-white transition">Leasing Services</a></li>
                            <li><a href="{{ url('/services/tenant-screening') }}" class="hover:text-white transition">Tenant Screening</a></li>
                            <li><a href="{{ url('/services/rent-guarantee') }}" class="hover:text-white transition">Rent Guarantee</a></li>
                            <li><a href="{{ url('/services/tenant-insurance') }}" class="hover:text-white transition">Tenant Insurance</a></li>
                            <li><a href="{{ url('/services/tenant-guarantor') }}" class="hover:text-white transition">Tenant Guarantor</a></li>
                            <li><a href="{{ url('/services/rental-preparation') }}" class="hover:text-white transition">Rental Preparation</a></li>
                            <li><a href="{{ url('/services/institutional-lease-up') }}" class="hover:text-white transition">Institutional Lease-Up</a></li>
                        </ul>
                    </div>

                    <div>
                        <h3 class="mb-4 text-xs font-semibold uppercase tracking-widest text-brand-cyan">Canada</h3>
                        <ul class="space-y-2.5 text-sm text-slate-400">
                            <li><a href="{{ route('locations') }}" class="hover:text-white transition">Ontario</a></li>
                            <li><a href="{{ route('locations') }}" class="hover:text-white transition">Quebec</a></li>
                            <li><a href="{{ route('locations') }}" class="hover:text-white transition">British Columbia</a></li>
                            <li><a href="{{ route('locations') }}" class="hover:text-white transition">Alberta</a></li>
                            <li><a href="{{ route('locations') }}" class="hover:text-white transition">Manitoba</a></li>
                            <li><a href="{{ route('locations') }}" class="hover:text-white transition">Nova Scotia</a></li>
                        </ul>
                    </div>

                    <div>
                        <h3 class="mb-4 text-xs font-semibold uppercase tracking-widest text-brand-cyan">United States</h3>
                        <ul class="space-y-2.5 text-sm text-slate-400">
                            <li><a href="{{ url('/us/florida') }}" class="hover:text-white transition">Florida</a></li>
                            <li><a href="{{ url('/us/texas') }}" class="hover:text-white transition">Texas</a></li>
                            <li><a href="{{ url('/us/california') }}" class="hover:text-white transition">California</a></li>
                            <li><a href="{{ url('/us/new-york') }}" class="hover:text-white transition">New York</a></li>
                            <li><a href="{{ url('/us/illinois') }}" class="hover:text-white transition">Illinois</a></li>
                            <li><a href="{{ url('/us') }}" class="hover:text-brand-cyan transition font-semibold">View All U.S. States &rarr;</a></li>
                        </ul>
                    </div>

                    <div>
                        <h3 class="mb-4 text-xs font-semibold uppercase tracking-widest text-brand-cyan">Owner Resources</h3>
                        <ul class="space-y-2.5 text-sm text-slate-400">
                            <li><a href="{{ route('owners') }}" class="hover:text-white transition">Owner Hub</a></li>
                            <li><a href="{{ route('market-trends.index') }}" class="hover:text-white transition">Ontario Market Trends</a></li>
                            <li><a href="{{ route('property-managers') }}" class="hover:text-white transition">Property Managers</a></li>
                            <li><a href="{{ route('portal-and-technology') }}" class="hover:text-white transition">Portal &amp; Technology</a></li>
                            <li><a href="{{ route('pricing') }}" class="hover:text-white transition">Pricing Guide</a></li>
                            <li><a href="{{ route('contact') }}" class="hover:text-white transition">Contact Us</a></li>
                        </ul>
                    </div>

                    <div>
                        <h3 class="mb-4 text-xs font-semibold uppercase tracking-widest text-brand-cyan">Tenant Resources</h3>
                        <ul class="space-y-2.5 text-sm text-slate-400">
                            <li><a href="{{ route('tenants') }}" class="hover:text-white transition">Tenant Hub</a></li>
                            <li><a href="{{ route('properties.index') }}" class="hover:text-white transition">Browse Rentals</a></li>
                            <li><a href="{{ route('properties.map') }}" class="hover:text-white transition">Interactive Rental Map</a></li>
                            <li><a href="{{ url('/services/tenant-insurance') }}" class="hover:text-white transition">Tenant Insurance</a></li>
                            <li><a href="{{ url('/services/tenant-guarantor') }}" class="hover:text-white transition">Tenant Guarantor</a></li>
                        </ul>
                    </div>

                    <div>
                        <h3 class="mb-4 text-xs font-semibold uppercase tracking-widest text-brand-cyan">Company</h3>
                        <ul class="space-y-2.5 text-sm text-slate-400">
                            <li><a href="{{ route('about') }}" class="hover:text-white transition">About Us</a></li>
                            <li><a href="{{ route('careers.index') }}" class="hover:text-white transition">Careers</a></li>
                            <li><a href="{{ route('blog.index') }}" class="hover:text-white transition">Blog & News</a></li>
                            <li><a href="{{ route('reviews') }}" class="hover:text-white transition">Reviews</a></li>
                            <li><a href="{{ route('contact') }}" class="hover:text-white transition">Contact</a></li>
                        </ul>
                    </div>
                </div>

            </div>

            <!-- Bottom Bar -->
            <div class="mt-12 flex flex-col items-center justify-between gap-4 border-t border-white/10 pt-8 sm:flex-row text-sm text-slate-500">
                <p>{{ $settings['footer_copyright'] ?? '© 2026 Housing365 Inc. All rights reserved.' }}</p>
                <div class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2 sm:justify-end">
                    <a href="{{ route('sitemap.html') }}" class="hover:text-slate-300">Sitemap</a>
                    <a href="{{ route('contact') }}" class="hover:text-slate-300">Privacy Policy</a>
                    <a href="{{ route('contact') }}" class="hover:text-slate-300">Terms of Service</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Mobile Sticky Bottom CTA Bar -->
    <div class="fixed bottom-0 left-0 right-0 z-50 lg:hidden p-3 bg-white/90 backdrop-blur-lg border-t border-slate-200">
        <div class="flex gap-3">
            <a href="tel:{{ \App\Core\Models\Setting::telHref($settings['contact_phone'] ?? null) }}" class="flex items-center justify-center w-12 h-12 rounded-xl bg-white text-brand-cyan ring-1 ring-slate-200" aria-label="Call Housing365">
                <i class="fa-solid fa-phone text-base"></i>
            </a>
            <a href="{{ route('contact') }}" class="flex-1 flex items-center justify-center h-12 rounded-xl bg-brand-cyan text-white font-heading font-semibold text-sm hover:bg-brand-cyan-hover transition">
                Talk to an Expert
            </a>
        </div>
    </div>

    <!-- Slide-out Saved Favorites Drawer -->
    <div id="h365-saved-drawer-backdrop" class="hidden fixed inset-0 z-50 bg-slate-950/50 backdrop-blur-xs" onclick="window.Housing365Favorites.closeDrawer()"></div>
    <aside id="h365-saved-drawer" class="hidden fixed top-0 right-0 z-50 h-full w-full max-w-md bg-white shadow-2xl border-l border-slate-200 flex flex-col" aria-label="Saved Rental Properties">
        <div class="flex items-center justify-between px-6 py-5 border-b border-slate-100 bg-[#03234B] text-white">
            <div>
                <h3 class="font-display text-lg font-extrabold flex items-center gap-2">
                    <i class="fa-solid fa-heart text-rose-400"></i>
                    <span>Saved Rentals (<span data-saved-count>0</span>)</span>
                </h3>
                <p class="text-xs text-slate-300 mt-0.5">Compare saved suites and apply directly online</p>
            </div>
            <button type="button" onclick="window.Housing365Favorites.closeDrawer()" class="size-9 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition" aria-label="Close saved drawer">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div id="h365-saved-drawer-body" class="flex-1 overflow-y-auto p-5 space-y-3 bg-[#F8FAFD]"></div>
        <div class="p-4 border-t border-slate-200 bg-white flex items-center justify-between gap-3">
            <a href="{{ route('properties.index') }}" class="flex-1 text-center rounded-xl border border-slate-200 py-2.5 text-xs font-bold text-brand-navy hover:border-brand-cyan transition">Browse Rentals</a>
            <a href="{{ route('properties.map') }}" class="flex-1 text-center rounded-xl bg-brand-cyan py-2.5 text-xs font-bold text-white hover:bg-brand-cyan-hover transition">Open Map</a>
        </div>
    </aside>

    <!-- Mobile Drawer & Global Saved Favorites JS -->
    <script>
        (function() {
            var btn = document.getElementById('mobile-toggle-btn');
            var drawer = document.getElementById('mobile-drawer');
            if (btn && drawer) {
                btn.addEventListener('click', function() {
                    var isHidden = drawer.classList.toggle('hidden');
                    btn.setAttribute('aria-expanded', isHidden ? 'false' : 'true');
                });
            }
        })();

        window.Housing365Favorites = (function() {
            var KEY = 'housing365_saved_properties';
            var META_KEY = 'housing365_saved_property_meta';

            function getSaved() {
                try {
                    var raw = localStorage.getItem(KEY);
                    var parsed = raw ? JSON.parse(raw) : [];
                    return Array.isArray(parsed) ? parsed.map(String) : [];
                } catch (e) {
                    return [];
                }
            }

            function setSaved(list) {
                try {
                    localStorage.setItem(KEY, JSON.stringify(list));
                } catch (e) {}
            }

            function getMeta() {
                try {
                    var raw = localStorage.getItem(META_KEY);
                    var parsed = raw ? JSON.parse(raw) : {};
                    return parsed && typeof parsed === 'object' ? parsed : {};
                } catch (e) {
                    return {};
                }
            }

            function registerMeta(id, info) {
                if (!id || !info) return;
                try {
                    var meta = getMeta();
                    meta[String(id)] = info;
                    localStorage.setItem(META_KEY, JSON.stringify(meta));
                } catch (e) {}
            }

            function syncButton(btn, isSaved) {
                var icon = btn.querySelector('i');
                btn.setAttribute('aria-pressed', isSaved ? 'true' : 'false');
                if (isSaved) {
                    btn.classList.add('!bg-rose-500', '!text-white');
                    if (icon) {
                        icon.classList.remove('fa-regular');
                        icon.classList.add('fa-solid');
                    }
                } else {
                    btn.classList.remove('!bg-rose-500', '!text-white');
                    if (icon) {
                        icon.classList.remove('fa-solid');
                        icon.classList.add('fa-regular');
                    }
                }
            }

            function escapeH(s) {
                return String(s || '').replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
            }

            function renderDrawer() {
                var body = document.getElementById('h365-saved-drawer-body');
                if (!body) return;
                var saved = getSaved();
                var meta = getMeta();
                if (saved.length === 0) {
                    body.innerHTML = '<div class="rounded-2xl border border-slate-200 bg-white p-8 text-center"><i class="fa-regular fa-heart text-2xl text-slate-300 mb-2"></i><p class="text-sm font-bold text-brand-navy">No saved rentals yet</p><p class="text-xs text-slate-500 mt-1">Click the heart icon on any listing to bookmark and compare suites here.</p></div>';
                    return;
                }
                body.innerHTML = saved.map(function(id) {
                    var item = meta[id] || {};
                    var title = escapeH(item.title || ('Saved Suite #' + id));
                    var city = escapeH(item.location || 'Ontario / GTA');
                    var price = item.price ? ('$' + Number(item.price).toLocaleString() + '/mo') : '';
                    var url = item.url ? escapeH(item.url) : ('/properties');
                    return '<div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs flex items-start justify-between gap-3">' +
                        '<div class="min-w-0">' +
                            (price ? '<p class="font-display text-sm font-extrabold text-brand-cyan">' + price + '</p>' : '') +
                            '<a href="' + url + '" class="font-bold text-sm text-brand-navy hover:text-brand-cyan block truncate">' + title + '</a>' +
                            '<p class="text-xs text-slate-500 mt-0.5">' + city + '</p>' +
                        '</div>' +
                        '<div class="flex items-center gap-2 shrink-0">' +
                            '<a href="' + url + '" class="rounded-lg bg-sky-50 px-2.5 py-1.5 text-[11px] font-bold text-brand-cyan hover:bg-brand-cyan hover:text-white transition">View</a>' +
                            '<button type="button" onclick="window.Housing365Favorites.toggle(\'' + escapeH(id) + '\')" class="size-7 rounded-lg bg-rose-50 text-rose-500 hover:bg-rose-500 hover:text-white flex items-center justify-center text-xs transition" aria-label="Remove saved listing"><i class="fa-solid fa-trash"></i></button>' +
                        '</div>' +
                    '</div>';
                }).join('');
            }

            function openDrawer() {
                renderDrawer();
                var b = document.getElementById('h365-saved-drawer-backdrop');
                var d = document.getElementById('h365-saved-drawer');
                if (b) b.classList.remove('hidden');
                if (d) d.classList.remove('hidden');
            }

            function closeDrawer() {
                var b = document.getElementById('h365-saved-drawer-backdrop');
                var d = document.getElementById('h365-saved-drawer');
                if (b) b.classList.add('hidden');
                if (d) d.classList.add('hidden');
            }

            function refreshAll() {
                var saved = getSaved();
                document.querySelectorAll('[data-favorite-id]').forEach(function(btn) {
                    var id = String(btn.getAttribute('data-favorite-id'));
                    syncButton(btn, saved.indexOf(id) !== -1);
                });
                document.querySelectorAll('[data-saved-count]').forEach(function(el) {
                    el.textContent = saved.length;
                });
                renderDrawer();
            }

            function toggle(id, info) {
                var key = String(id);
                if (info) registerMeta(key, info);
                var saved = getSaved();
                var idx = saved.indexOf(key);
                if (idx === -1) {
                    saved.push(key);
                } else {
                    saved.splice(idx, 1);
                }
                setSaved(saved);
                refreshAll();
                document.dispatchEvent(new CustomEvent('housing365:favorites-updated', { detail: { saved: saved } }));
            }

            document.addEventListener('DOMContentLoaded', refreshAll);

            return {
                getSaved: getSaved,
                registerMeta: registerMeta,
                toggle: toggle,
                refreshAll: refreshAll,
                openDrawer: openDrawer,
                closeDrawer: closeDrawer
            };
        })();
    </script>
    
    {{-- WhatsApp Interactive Chatbot Widget --}}
    @include('partials.whatsapp-chatbot')

    @stack('scripts')
</body>
</html>
