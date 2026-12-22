@extends('layouts.app')

@section('title', e($job->title) . ' | Careers at Housing365')
@section('meta_description', Str::limit(strip_tags($job->summary ?: $job->description), 160))

@section('content')

@php
    $locationParts = array_map('trim', explode(',', (string) $job->location));
    $employmentMap = [
        'Full-time' => 'FULL_TIME',
        'Part-time' => 'PART_TIME',
        'Contract' => 'CONTRACTOR',
        'Internship' => 'INTERN',
    ];
    $jobSchema = [
        '@context' => 'https://schema.org/',
        '@type' => 'JobPosting',
        'title' => (string) $job->title,
        'description' => trim(strip_tags((string) ($job->summary ? $job->summary . "\n\n" . $job->description : $job->description))),
        'identifier' => [
            '@type' => 'PropertyValue',
            'name' => 'Housing365',
            'value' => 'H365-JOB-' . $job->id,
        ],
        'datePosted' => ($job->published_at ?? $job->created_at)?->toDateString(),
        'employmentType' => $employmentMap[$job->employment_type] ?? 'FULL_TIME',
        'hiringOrganization' => [
            '@type' => 'Organization',
            'name' => 'Housing365',
            'sameAs' => url('/'),
            'logo' => asset('images/housing365-internal-logo.jpg'),
        ],
        'jobLocation' => [
            '@type' => 'Place',
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => $locationParts[0] ?? 'Toronto',
                'addressRegion' => $locationParts[1] ?? 'ON',
                'addressCountry' => str_contains(strtolower((string) $job->location), 'us') || $job->currency === 'USD' ? 'US' : 'CA',
            ],
        ],
        'directApply' => true,
        'url' => route('careers.show', $job->slug),
    ];

    if ($job->deadline_at) {
        $jobSchema['validThrough'] = $job->deadline_at->toIso8601String();
    }
    if (strtolower((string) $job->workplace_arrangement) === 'remote') {
        $jobSchema['jobLocationType'] = 'TELECOMMUTE';
    }
    if (filled($job->salary_range) && preg_match_all('/[\d,]+/', (string) $job->salary_range, $nums) && ! empty($nums[0])) {
        $values = array_values(array_filter(array_map(fn ($v) => (float) str_replace(',', '', $v), $nums[0]), fn ($v) => $v > 0));
        if (! empty($values)) {
            $jobSchema['baseSalary'] = [
                '@type' => 'MonetaryAmount',
                'currency' => $job->currency ?: 'CAD',
                'value' => [
                    '@type' => 'QuantitativeValue',
                    'minValue' => $values[0],
                    'maxValue' => $values[1] ?? $values[0],
                    'unitText' => str_contains(strtolower((string) $job->salary_range), 'hour') ? 'HOUR' : 'YEAR',
                ],
            ];
        }
    }
@endphp
<script type="application/ld+json">
{!! json_encode($jobSchema, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) !!}
</script>

<!-- Breadcrumb -->
<div class="bg-white border-b border-slate-100 py-3.5 text-sm text-slate-500">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16 flex items-center space-x-2">
        <a href="{{ route('home') }}" class="hover:text-brand-cyan transition font-medium">Home</a>
        <span class="text-slate-300">/</span>
        <a href="{{ route('careers.index') }}" class="hover:text-brand-cyan transition font-medium">Careers</a>
        <span class="text-slate-300">/</span>
        <span class="text-brand-navy font-bold truncate max-w-xs sm:max-w-md">{{ $job->title }}</span>
    </div>
</div>

<!-- Vacancy Header / Hero -->
<section class="relative overflow-hidden bg-gradient-to-b from-[#F7FAFD] via-white to-white py-12 sm:py-16 border-b border-slate-100">
    <div class="pointer-events-none absolute -left-40 top-0 h-[400px] w-[400px] rounded-full opacity-30 blur-3xl" style="background: radial-gradient(circle, rgba(0,174,239,0.18) 0%, transparent 70%)" aria-hidden="true"></div>

    <div class="relative mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="max-w-4xl">
            <!-- Badges -->
            <div class="flex flex-wrap items-center gap-2 mb-4">
                <span class="inline-flex items-center rounded-full bg-brand-cyan/10 border border-brand-cyan/20 px-3.5 py-1 text-xs font-semibold uppercase tracking-wider text-brand-cyan">
                    {{ $job->department }}
                </span>
                <span class="inline-flex items-center rounded-full bg-slate-100 border border-slate-200 px-3 py-1 text-xs font-medium text-slate-700">
                    {{ $job->employment_type }}
                </span>
                <span class="inline-flex items-center rounded-full bg-slate-100 border border-slate-200 px-3 py-1 text-xs font-medium text-slate-700">
                    {{ $job->workplace_arrangement }}
                </span>
                @if($job->is_featured)
                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 border border-amber-200 px-3 py-1 text-xs font-bold text-amber-700">
                        <i class="fa-solid fa-star text-[10px]"></i>
                        Featured Role
                    </span>
                @endif
                @if($job->isExpired())
                    <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 border border-rose-200 px-3 py-1 text-xs font-bold text-rose-700">
                        <i class="fa-solid fa-clock-rotate-left text-[10px]"></i>
                        Applications Closed
                    </span>
                @endif
            </div>

            <!-- Title -->
            <h1 class="font-display text-3xl sm:text-4xl lg:text-5xl font-extrabold tracking-tight text-brand-navy leading-tight">
                {{ $job->title }}
            </h1>

            <!-- Meta Quick Specs -->
            <div class="mt-6 flex flex-wrap items-center gap-y-3 gap-x-6 text-sm text-slate-600 font-medium">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-location-dot text-brand-cyan"></i>
                    <span>{{ $job->location }}</span>
                </div>
                @if($job->salary_range)
                    <div class="flex items-center gap-2 text-emerald-600 font-semibold">
                        <i class="fa-solid fa-wallet text-emerald-500"></i>
                        <span>{{ $job->currency }} {{ $job->salary_range }}</span>
                    </div>
                @endif
                <div class="flex items-center gap-2">
                    <i class="fa-regular fa-calendar-check text-brand-cyan"></i>
                    @if($job->deadline_at)
                        <span>Application Deadline: <strong class="text-brand-navy">{{ $job->deadline_at->format('F j, Y') }}</strong></span>
                    @else
                        <span>Reviewing Applications: <strong class="text-emerald-600">Open until filled</strong></span>
                    @endif
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Main Details & Application Section -->
<section class="py-12 sm:py-16 bg-slate-50/50">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        
        <!-- Flash Messages -->
        @if(session('info'))
            <div class="mb-8 p-4 rounded-2xl bg-blue-50 border border-blue-200 text-blue-800 text-sm flex items-start gap-3">
                <i class="fa-solid fa-circle-info text-blue-500 mt-0.5 text-base"></i>
                <div>
                    <h4 class="font-bold">Notice</h4>
                    <p class="mt-0.5">{{ session('info') }}</p>
                </div>
            </div>
        @endif

        @if(session('success'))
            <div class="mb-8 p-6 rounded-3xl bg-emerald-50 border border-emerald-200 text-emerald-900 flex items-start gap-4 shadow-sm">
                <div class="w-10 h-10 rounded-2xl bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0 text-xl">
                    <i class="fa-solid fa-check"></i>
                </div>
                <div>
                    <h3 class="font-heading text-lg font-bold text-emerald-900">Application Submitted Successfully</h3>
                    <p class="mt-1 text-sm text-emerald-800 leading-relaxed">{{ session('success') }}</p>
                </div>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-start">
            
            <!-- Left Column: Role Details (7 cols) -->
            <div class="lg:col-span-7 space-y-10">
                
                <!-- Role Description -->
                <div class="bg-white rounded-3xl p-8 sm:p-10 border border-slate-200/80 shadow-sm space-y-6">
                    <h2 class="font-heading text-2xl font-bold text-brand-navy pb-3 border-b border-slate-100">
                        About the Opportunity
                    </h2>
                    
                    @if($job->summary)
                        <div class="p-4 rounded-2xl bg-brand-cyan/5 border border-brand-cyan/15 text-slate-700 text-sm leading-relaxed font-medium">
                            {{ $job->summary }}
                        </div>
                    @endif

                    <div class="prose max-w-none text-slate-700 text-sm sm:text-base leading-relaxed whitespace-pre-line">
                        {{ $job->description }}
                    </div>
                </div>

                <!-- Responsibilities -->
                @if($job->responsibilities)
                    <div class="bg-white rounded-3xl p-8 sm:p-10 border border-slate-200/80 shadow-sm space-y-4">
                        <h2 class="font-heading text-2xl font-bold text-brand-navy pb-3 border-b border-slate-100 flex items-center gap-3">
                            <i class="fa-solid fa-list-check text-brand-cyan text-xl"></i>
                            <span>Key Responsibilities</span>
                        </h2>
                        <div class="text-slate-700 text-sm sm:text-base leading-relaxed whitespace-pre-line">
                            {{ $job->responsibilities }}
                        </div>
                    </div>
                @endif

                <!-- Requirements -->
                @if($job->requirements)
                    <div class="bg-white rounded-3xl p-8 sm:p-10 border border-slate-200/80 shadow-sm space-y-4">
                        <h2 class="font-heading text-2xl font-bold text-brand-navy pb-3 border-b border-slate-100 flex items-center gap-3">
                            <i class="fa-solid fa-certificate text-brand-cyan text-xl"></i>
                            <span>Qualifications &amp; Requirements</span>
                        </h2>
                        <div class="text-slate-700 text-sm sm:text-base leading-relaxed whitespace-pre-line">
                            {{ $job->requirements }}
                        </div>
                    </div>
                @endif

                <!-- Benefits -->
                @if($job->benefits)
                    <div class="bg-white rounded-3xl p-8 sm:p-10 border border-slate-200/80 shadow-sm space-y-4">
                        <h2 class="font-heading text-2xl font-bold text-brand-navy pb-3 border-b border-slate-100 flex items-center gap-3">
                            <i class="fa-solid fa-gift text-brand-cyan text-xl"></i>
                            <span>What We Offer</span>
                        </h2>
                        <div class="text-slate-700 text-sm sm:text-base leading-relaxed whitespace-pre-line">
                            {{ $job->benefits }}
                        </div>
                    </div>
                @endif

                <!-- Housing365 Overview Card -->
                <div class="bg-brand-navy rounded-3xl p-8 sm:p-10 text-white shadow-xl">
                    <span class="text-xs font-bold uppercase tracking-widest text-brand-cyan block mb-2">ABOUT HOUSING365</span>
                    <h3 class="font-display text-2xl font-bold mb-4">North America's Complete Leasing &amp; Property Platform</h3>
                    <p class="text-slate-300 text-sm leading-relaxed mb-6">
                        We streamline the residential rental ecosystem for property owners, institutional landlords, and tenants. Our culture is fast-paced, customer-obsessed, and focused on operational excellence.
                    </p>
                    <div class="flex flex-wrap gap-4 text-xs font-semibold text-slate-300">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-check text-brand-cyan"></i>
                            <span>Equal Opportunity Employer</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-check text-brand-cyan"></i>
                            <span>Continuous Professional Development</span>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Right Column: Application Form (5 cols) -->
            <div class="lg:col-span-5 sticky top-24">
                
                <div class="bg-white rounded-3xl p-8 sm:p-10 border border-slate-200/80 shadow-lg" id="apply-now">
                    
                    @if($job->isExpired())
                        <div class="text-center py-8">
                            <div class="w-16 h-16 rounded-2xl bg-rose-50 text-rose-500 flex items-center justify-center mx-auto mb-4 text-2xl">
                                <i class="fa-solid fa-clock-rotate-left"></i>
                            </div>
                            <h3 class="font-heading text-xl font-bold text-brand-navy mb-2">Applications Are Closed</h3>
                            <p class="text-slate-600 text-sm leading-relaxed mb-6">
                                The application deadline for this position has passed ({{ $job->deadline_at->format('M j, Y') }}). Please check our Careers index for other active opportunities.
                            </p>
                            <a href="{{ route('careers.index') }}" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan px-5 py-2.5 text-xs font-bold uppercase tracking-wider text-white shadow-md shadow-brand-cyan/20 hover:bg-brand-cyan-hover transition">
                                <span>Browse Other Openings</span>
                                <i class="fa-solid fa-arrow-right text-[10px]"></i>
                            </a>
                        </div>
                    @else
                        <!-- Form Header -->
                        <div class="mb-6 pb-4 border-b border-slate-100">
                            <span class="text-xs font-bold uppercase tracking-widest text-brand-cyan block mb-1">CANDIDATE APPLICATION</span>
                            <h3 class="font-heading text-2xl font-bold text-brand-navy">Apply for this Role</h3>
                            <p class="text-xs text-slate-500 mt-1">Submit your details and resume. Our hiring team reviews submissions within 48 business hours.</p>
                        </div>

                        <!-- Form Error Summary -->
                        @if($errors->any())
                            <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs">
                                <div class="font-bold mb-1 flex items-center gap-1.5 text-rose-900">
                                    <i class="fa-solid fa-triangle-exclamation"></i>
                                    <span>Please correct the errors below:</span>
                                </div>
                                <ul class="list-disc pl-5 space-y-0.5">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <!-- Form -->
                        <form action="{{ route('careers.apply', $job->slug) }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                            @csrf

                            <!-- Anti-spam Honeypot (invisible to humans) -->
                            <div style="display:none !important;" aria-hidden="true">
                                <label for="website_url_hp">Leave this field blank</label>
                                <input type="text" name="website_url_hp" id="website_url_hp" tabindex="-1" autocomplete="off">
                            </div>

                            <!-- Name Grid -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="first_name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                        First Name <span class="text-rose-500">*</span>
                                    </label>
                                    <input 
                                        type="text" 
                                        name="first_name" 
                                        id="first_name" 
                                        value="{{ old('first_name') }}" 
                                        required 
                                        placeholder="Jane"
                                        class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('first_name') ? 'border-rose-300 ring-1 ring-rose-300' : 'border-slate-200' }} text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-brand-cyan focus:ring-1 focus:ring-brand-cyan"
                                    >
                                </div>

                                <div>
                                    <label for="last_name" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                        Last Name <span class="text-rose-500">*</span>
                                    </label>
                                    <input 
                                        type="text" 
                                        name="last_name" 
                                        id="last_name" 
                                        value="{{ old('last_name') }}" 
                                        required 
                                        placeholder="Doe"
                                        class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('last_name') ? 'border-rose-300 ring-1 ring-rose-300' : 'border-slate-200' }} text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-brand-cyan focus:ring-1 focus:ring-brand-cyan"
                                    >
                                </div>
                            </div>

                            <!-- Contact Grid -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                        Email Address <span class="text-rose-500">*</span>
                                    </label>
                                    <input 
                                        type="email" 
                                        name="email" 
                                        id="email" 
                                        value="{{ old('email') }}" 
                                        required 
                                        placeholder="jane.doe@example.com"
                                        class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('email') ? 'border-rose-300 ring-1 ring-rose-300' : 'border-slate-200' }} text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-brand-cyan focus:ring-1 focus:ring-brand-cyan"
                                    >
                                </div>

                                <div>
                                    <label for="phone" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                        Phone Number
                                    </label>
                                    <input 
                                        type="tel" 
                                        name="phone" 
                                        id="phone" 
                                        value="{{ old('phone') }}" 
                                        placeholder="+1 (555) 012-3456"
                                        class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('phone') ? 'border-rose-300 ring-1 ring-rose-300' : 'border-slate-200' }} text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-brand-cyan focus:ring-1 focus:ring-brand-cyan"
                                    >
                                </div>
                            </div>

                            <!-- Profile Links -->
                            <div>
                                <label for="linkedin_url" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                    LinkedIn Profile URL
                                </label>
                                <input 
                                    type="url" 
                                    name="linkedin_url" 
                                    id="linkedin_url" 
                                    value="{{ old('linkedin_url') }}" 
                                    placeholder="https://www.linkedin.com/in/janedoe"
                                    class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('linkedin_url') ? 'border-rose-300 ring-1 ring-rose-300' : 'border-slate-200' }} text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-brand-cyan focus:ring-1 focus:ring-brand-cyan"
                                >
                            </div>

                            <div>
                                <label for="portfolio_url" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                    Portfolio / Website (Optional)
                                </label>
                                <input 
                                    type="url" 
                                    name="portfolio_url" 
                                    id="portfolio_url" 
                                    value="{{ old('portfolio_url') }}" 
                                    placeholder="https://janedoe.com"
                                    class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('portfolio_url') ? 'border-rose-300 ring-1 ring-rose-300' : 'border-slate-200' }} text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-brand-cyan focus:ring-1 focus:ring-brand-cyan"
                                >
                            </div>

                            <!-- Resume Upload (Private Disk) -->
                            <div>
                                <label for="resume" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                    Resume / CV <span class="text-rose-500">*</span>
                                </label>
                                <div class="mt-1 flex justify-center px-4 pt-4 pb-4 border-2 border-slate-200 border-dashed rounded-xl hover:border-brand-cyan/50 transition bg-slate-50/50">
                                    <div class="space-y-1 text-center">
                                        <i class="fa-solid fa-file-arrow-up text-brand-cyan text-2xl mb-1"></i>
                                        <div class="flex text-xs text-slate-600 justify-center">
                                            <label for="resume" class="relative cursor-pointer font-bold text-brand-cyan hover:underline">
                                                <span>Upload a file</span>
                                                <input 
                                                    id="resume" 
                                                    name="resume" 
                                                    type="file" 
                                                    accept=".pdf,.docx,.doc" 
                                                    required 
                                                    class="sr-only" 
                                                    onchange="document.getElementById('file-chosen-text').textContent = this.files[0] ? this.files[0].name : 'PDF, DOCX, DOC up to 10MB';"
                                                >
                                            </label>
                                            <p class="pl-1">or drag and drop</p>
                                        </div>
                                        <p id="file-chosen-text" class="text-[11px] text-slate-400">PDF, DOCX, DOC up to 10MB</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Cover Letter -->
                            <div>
                                <label for="cover_letter" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">
                                    Cover Letter / Note to Hiring Team
                                </label>
                                <textarea 
                                    name="cover_letter" 
                                    id="cover_letter" 
                                    rows="4" 
                                    placeholder="Tell us briefly why you are interested in Housing365 and how your experience aligns with this role..."
                                    class="w-full px-4 py-2.5 rounded-xl border {{ $errors->has('cover_letter') ? 'border-rose-300 ring-1 ring-rose-300' : 'border-slate-200' }} text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:border-brand-cyan focus:ring-1 focus:ring-brand-cyan"
                                >{{ old('cover_letter') }}</textarea>
                            </div>

                            <!-- Submit Button -->
                            <button 
                                type="submit" 
                                class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan py-3.5 px-6 text-xs font-bold uppercase tracking-wider text-white shadow-md shadow-brand-cyan/20 hover:bg-brand-cyan-hover transition duration-200"
                            >
                                <span>Submit Application</span>
                                <i class="fa-solid fa-paper-plane text-[11px]"></i>
                            </button>

                            <!-- Privacy Note -->
                            <div class="pt-2 text-center">
                                <p class="text-[11px] text-slate-400 leading-normal">
                                    <i class="fa-solid fa-lock text-brand-cyan mr-1"></i>
                                    Your application and resume documents are transmitted securely and stored in a private, encrypted environment accessible solely to authorized Housing365 recruitment administrators.
                                </p>
                            </div>
                        </form>
                    @endif

                </div>

            </div>

        </div>

    </div>
</section>

@endsection
