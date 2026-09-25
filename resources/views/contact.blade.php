@extends('layouts.app')

@section('title', 'Contact Us | Housing 365 — Real Estate Leasing & Property Management')
@section('meta_description', 'Contact Housing 365 property management advisory, localized leasing specialists, and landlord client support.')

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
                WE ARE HERE FOR YOU
            </div>

            <!-- Headline -->
            <h1 class="font-display text-4xl font-normal leading-[1.12] tracking-tight text-brand-navy sm:text-5xl md:text-6xl">
                Get in Touch with 
                <span class="font-display font-medium text-brand-cyan">Housing 365.</span>
            </h1>

            <!-- Subheadline -->
            <p class="mt-5 text-base leading-relaxed text-slate-600 sm:text-lg">
                Have questions about a property listing, lease agreement, or property management contract? Our dedicated specialists reply within 2 hours during business hours.
            </p>

            <!-- Value Highlights -->
            <div class="mt-8 flex flex-wrap justify-center items-center gap-6 text-xs font-semibold text-slate-700">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                    <span>2-Hour Advisory Response</span>
                </div>
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                    <span>24/7 Emergency Dispatch</span>
                </div>
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-brand-cyan"></i>
                    <span>Zero Obligation Consultation</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- ── SECTION 2: CONTACT CARDS & FORM ── -->
<section class="py-12 sm:py-16 lg:py-20 bg-[#F8FAFD]">
    <div class="mx-auto w-full max-w-[1720px] px-4 sm:px-8 lg:px-12 xl:px-16">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12">
            
            <!-- Left Info Column -->
            <div class="lg:col-span-4 space-y-6">
                <!-- Phone -->
                <div class="bg-white rounded-3xl p-8 border border-slate-200/80 shadow-sm transition hover:shadow-md">
                    <div class="w-12 h-12 rounded-2xl bg-brand-cyan/10 text-brand-cyan flex items-center justify-center text-xl mb-4">
                        <i class="fa-solid fa-phone"></i>
                    </div>
                    <h3 class="font-heading font-bold text-lg text-brand-navy mb-1">Direct Phone Support</h3>
                    <p class="text-xs text-slate-500 mb-4">Monday – Friday: 8:00 AM – 8:00 PM EST<br>Saturday – Sunday: 9:00 AM – 5:00 PM EST</p>
                    <div class="space-y-2.5">
                        <a href="tel:{{ $settings['contact_phone'] ?? '+16473356449' }}" class="text-brand-cyan font-bold text-sm hover:underline flex items-center gap-2 transition">
                            <i class="fa-solid fa-phone text-xs"></i>
                            <span>{{ $settings['contact_phone'] ?? '+1 (647) 335-6449' }}</span>
                        </a>
                        <a href="tel:{{ $settings['contact_phone_alt'] ?? '+16474704513' }}" class="text-brand-cyan font-bold text-sm hover:underline flex items-center gap-2 transition">
                            <i class="fa-solid fa-phone text-xs"></i>
                            <span>{{ $settings['contact_phone_alt'] ?? '+1 (647) 470-4513' }}</span>
                        </a>
                    </div>
                </div>

                <!-- Email -->
                <div class="bg-white rounded-3xl p-8 border border-slate-200/80 shadow-sm transition hover:shadow-md">
                    <div class="w-12 h-12 rounded-2xl bg-brand-cyan/10 text-brand-cyan flex items-center justify-center text-xl mb-4">
                        <i class="fa-solid fa-envelope-open-text"></i>
                    </div>
                    <h3 class="font-heading font-bold text-lg text-brand-navy mb-1">Email Advisory</h3>
                    <p class="text-xs text-slate-500 mb-4">We reply to all leasing and management inquiries within 2 hours during active business hours.</p>
                    <a href="mailto:{{ $settings['contact_email'] ?? 'contact@housing365.com' }}" class="text-brand-cyan font-bold text-sm hover:underline flex items-center gap-2">
                        <i class="fa-solid fa-envelope text-xs"></i>
                        <span>{{ $settings['contact_email'] ?? 'contact@housing365.com' }}</span>
                    </a>
                </div>

                <!-- Head Office -->
                <div class="bg-white rounded-3xl p-8 border border-slate-200/80 shadow-sm transition hover:shadow-md">
                    <div class="w-12 h-12 rounded-2xl bg-brand-cyan/10 text-brand-cyan flex items-center justify-center text-xl mb-4">
                        <i class="fa-solid fa-location-dot"></i>
                    </div>
                    <h3 class="font-heading font-bold text-lg text-brand-navy mb-1">Head Office</h3>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        {{ $settings['office_address'] ?? '1108 - 250 Consumers Road, North York, ON M2J 4V6, Canada' }}
                    </p>
                </div>

                <!-- Community & Social Channels -->
                <div class="bg-white rounded-3xl p-8 border border-slate-200/80 shadow-sm transition hover:shadow-md">
                    <div class="w-12 h-12 rounded-2xl bg-brand-cyan/10 text-brand-cyan flex items-center justify-center text-xl mb-4">
                        <i class="fa-solid fa-share-nodes"></i>
                    </div>
                    <h3 class="font-heading font-bold text-lg text-brand-navy mb-1">Connect on Social &amp; Community</h3>
                    <p class="text-xs text-slate-500 mb-5 leading-relaxed">Follow our latest rental updates, tenant advisory bulletins, and community notices across networks.</p>
                    
                    <div class="flex flex-wrap items-center gap-3">
                        <a href="{{ $settings['nextdoor_url'] ?? 'https://nextdoor.com/agency-detail/ca/ontario/city-of-ontario/' }}" target="_blank" rel="noopener noreferrer" title="Nextdoor" class="inline-flex items-center gap-2 rounded-xl bg-slate-50 hover:bg-emerald-50 border border-slate-200 hover:border-emerald-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:text-emerald-700 transition">
                            <svg class="w-4 h-4 fill-emerald-600" viewBox="0 0 34 30" aria-hidden="true" role="img">
                                <path fill-rule="evenodd" clip-rule="evenodd" d="M4 10.2C4 8 4.2 6.5 4.8 5.7C5.4 4.9 6.6 4.6 8.5 4.6C10.2 4.6 11 5.3 11.4 7.2C12.8 5.4 15.6 4 19.8 4C26.5 4 30 7.8 30 14V26H24.5V14.6C24.5 10.8 22.8 8.6 19.2 8.6C15.2 8.6 13.5 11.2 13.5 15.4V26H8V13.8C8 12.2 7.4 10.8 5.8 11.2C4.7 11.5 4 11 4 10.2Z"/>
                            </svg>
                            <span>Nextdoor</span>
                        </a>
                        <a href="{{ $settings['linkedin_url'] ?? 'https://www.linkedin.com/company/housing365/' }}" target="_blank" rel="noopener noreferrer" title="LinkedIn" class="inline-flex items-center gap-2 rounded-xl bg-slate-50 hover:bg-sky-50 border border-slate-200 hover:border-sky-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:text-sky-700 transition">
                            <i class="fa-brands fa-linkedin-in text-[#0A66C2]"></i>
                            <span>LinkedIn</span>
                        </a>
                        <a href="{{ $settings['instagram_url'] ?? 'https://instagram.com/housing365' }}" target="_blank" rel="noopener noreferrer" title="Instagram" class="inline-flex items-center gap-2 rounded-xl bg-slate-50 hover:bg-rose-50 border border-slate-200 hover:border-rose-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:text-rose-700 transition">
                            <i class="fa-brands fa-instagram text-[#E4405F]"></i>
                            <span>Instagram</span>
                        </a>
                        <a href="{{ $settings['facebook_url'] ?? 'https://facebook.com/housing365' }}" target="_blank" rel="noopener noreferrer" title="Facebook" class="inline-flex items-center gap-2 rounded-xl bg-slate-50 hover:bg-blue-50 border border-slate-200 hover:border-blue-300 px-3 py-2 text-xs font-semibold text-slate-700 hover:text-blue-700 transition">
                            <i class="fa-brands fa-facebook-f text-[#1877F2]"></i>
                            <span>Facebook</span>
                        </a>
                        <a href="{{ $settings['x_url'] ?? 'https://x.com/housing365' }}" target="_blank" rel="noopener noreferrer" title="X (Twitter)" class="inline-flex items-center gap-2 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 hover:border-slate-400 px-3 py-2 text-xs font-semibold text-slate-700 hover:text-slate-900 transition">
                            <i class="fa-brands fa-x-twitter text-slate-900"></i>
                            <span>X</span>
                        </a>
                        <a href="{{ $settings['tiktok_url'] ?? 'https://www.tiktok.com/@housing365' }}" target="_blank" rel="noopener noreferrer" title="TikTok" class="inline-flex items-center gap-2 rounded-xl bg-slate-50 hover:bg-slate-100 border border-slate-200 hover:border-slate-400 px-3 py-2 text-xs font-semibold text-slate-700 hover:text-slate-900 transition">
                            <i class="fa-brands fa-tiktok text-slate-900"></i>
                            <span>TikTok</span>
                        </a>
                    </div>
                </div>
            </div>

            <!-- Right Form Column -->
            <div class="lg:col-span-8">
                <div class="bg-white rounded-3xl p-8 sm:p-12 border border-slate-200/80 shadow-xl">
                    <div class="mb-8">
                        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-brand-cyan/10 text-brand-cyan mb-3">
                            <span class="size-1.5 rounded-full bg-brand-cyan"></span> Direct Inquiry
                        </span>
                        <h2 class="font-display text-2xl sm:text-3xl font-normal text-brand-navy">Send Us a Direct Message</h2>
                        <p class="text-slate-500 text-xs sm:text-sm mt-1">Fill in your inquiry details and our localized real estate advisor will connect with you.</p>
                    </div>

                    <form action="{{ route('inquiry.store') }}" method="POST" class="space-y-6">
                        @csrf

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Your Full Name *</label>
                                <input type="text" name="name" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-brand-cyan focus:border-brand-cyan transition" placeholder="Alex Morgan">
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Email Address *</label>
                                <input type="email" name="email" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-brand-cyan focus:border-brand-cyan transition" placeholder="alex@example.com">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Phone Number</label>
                                <input type="tel" name="phone" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-brand-cyan focus:border-brand-cyan transition" placeholder="+1 (555) 000-0000">
                            </div>

                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Inquiry Type</label>
                                <select name="service_type" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-brand-cyan focus:border-brand-cyan transition">
                                    <option value="General">General Inquiry</option>
                                    <option value="Tenant Application">Tenant Application / Showing</option>
                                    <option value="Owner Management">Property Management (Owner)</option>
                                    <option value="Corporate Housing">Corporate Relocation</option>
                                    <option value="Institutional">Institutional Lease-Up</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Subject</label>
                            <input type="text" name="subject" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-brand-cyan focus:border-brand-cyan transition" placeholder="e.g. Inquiring about Toronto 2-bedroom rental">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Message *</label>
                            <textarea name="message" rows="5" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-brand-cyan focus:border-brand-cyan transition" placeholder="Tell us how we can assist you..."></textarea>
                        </div>

                        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-brand-cyan px-8 py-4 text-xs font-bold uppercase tracking-wider text-white shadow-lg shadow-brand-cyan/25 transition-all duration-200 hover:-translate-y-0.5 hover:bg-brand-cyan-hover hover:shadow-brand-cyan/40">
                            <span>Submit Inquiry</span>
                            <i class="fa-solid fa-arrow-right text-xs"></i>
                        </button>
                    </form>
                </div>
            </div>

        </div>
    </div>
</section>

@endsection
