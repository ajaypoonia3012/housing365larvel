@extends('layouts.app')

@section('title', 'Contact MoveSmart Rentals & Advisory')
@section('meta_description', 'Contact MoveSmart Rentals support, property management advisory, and leasing specialists.')

@section('content')

<!-- Header Banner -->
<div class="bg-navy-950 text-white py-16 px-4 sm:px-6 lg:px-8 border-b border-navy-900">
    <div class="max-w-7xl mx-auto text-center">
        <span class="text-xs font-extrabold uppercase tracking-widest text-cyan block mb-2">{{ $page->hero_badge ?? 'We Are Here For You' }}</span>
        <h1 class="text-3xl sm:text-5xl font-extrabold text-white tracking-tight">{{ $page->hero_title ?? 'Get In Touch' }}</h1>
        <p class="text-slate-400 text-sm sm:text-base mt-3 max-w-2xl mx-auto">{{ $page->hero_subtitle ?? 'Have questions about a property listing, lease agreement, or property management contract? Our dedicated specialists are here to help.' }}</p>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-12">
        <!-- Contact Info Cards -->
        <div class="lg:col-span-1 space-y-6">
            <div class="bg-white rounded-3xl p-8 border border-slate-200/80 shadow-sm">
                <div class="w-12 h-12 rounded-2xl bg-cyan-muted text-cyan flex items-center justify-center text-xl mb-4">
                    <i class="fa-solid fa-headset"></i>
                </div>
                <h3 class="text-lg font-bold text-navy-900 mb-1">Direct Phone Support</h3>
                <p class="text-xs text-slate-500 mb-4">Monday – Friday: 8:00 AM – 8:00 PM EST<br>Saturday – Sunday: 9:00 AM – 5:00 PM EST</p>
                <a href="tel:{{ $settings['contact_phone'] ?? '+1 (888) 365-MOVE' }}" class="text-cyan font-extrabold text-base hover:underline flex items-center gap-2">
                    <i class="fa-solid fa-phone text-xs"></i>
                    <span>{{ $settings['contact_phone'] ?? '+1 (888) 365-MOVE' }}</span>
                </a>
            </div>

            <div class="bg-white rounded-3xl p-8 border border-slate-200/80 shadow-sm">
                <div class="w-12 h-12 rounded-2xl bg-cyan-muted text-cyan flex items-center justify-center text-xl mb-4">
                    <i class="fa-solid fa-envelope-open-text"></i>
                </div>
                <h3 class="text-lg font-bold text-navy-900 mb-1">Email Advisory</h3>
                <p class="text-xs text-slate-500 mb-4">We reply to all leasing and management inquiries within 2 hours during business hours.</p>
                <a href="mailto:{{ $settings['contact_email'] ?? 'contact@movesmartrentals.com' }}" class="text-cyan font-extrabold text-base hover:underline flex items-center gap-2">
                    <i class="fa-solid fa-envelope text-xs"></i>
                    <span>{{ $settings['contact_email'] ?? 'contact@movesmartrentals.com' }}</span>
                </a>
            </div>

            <div class="bg-white rounded-3xl p-8 border border-slate-200/80 shadow-sm">
                <div class="w-12 h-12 rounded-2xl bg-cyan-muted text-cyan flex items-center justify-center text-xl mb-4">
                    <i class="fa-solid fa-location-dot"></i>
                </div>
                <h3 class="text-lg font-bold text-navy-900 mb-1">Head Office</h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    {{ $settings['office_address'] ?? '100 King Street West, Suite 5600, Toronto, ON M5X 1C9' }}
                </p>
            </div>
        </div>

        <!-- Contact Form -->
        <div class="lg:col-span-2">
            <div class="bg-white rounded-3xl p-8 sm:p-12 border border-slate-200/80 shadow-sm">
                <h2 class="text-2xl font-extrabold text-navy-900 mb-2">Send Us a Direct Message</h2>
                <p class="text-slate-500 text-xs sm:text-sm mb-8">Fill in your inquiry details and our localized real estate advisor will connect with you.</p>

                <form action="{{ route('inquiry.store') }}" method="POST" class="space-y-6">
                    @csrf

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Your Full Name *</label>
                            <input type="text" name="name" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-cyan" placeholder="Alex Morgan">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Email Address *</label>
                            <input type="email" name="email" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-cyan" placeholder="alex@example.com">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Phone Number</label>
                            <input type="tel" name="phone" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-cyan" placeholder="+1 (555) 000-0000">
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Inquiry Type</label>
                            <select name="service_type" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-cyan">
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
                        <input type="text" name="subject" class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-cyan" placeholder="e.g. Inquiring about Toronto 2-bedroom rental">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-2">Message *</label>
                        <textarea name="message" rows="5" required class="w-full bg-slate-50 border border-slate-200 text-slate-800 rounded-xl px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-cyan" placeholder="Tell us how we can assist you..."></textarea>
                    </div>

                    <button type="submit" class="px-8 py-4 rounded-xl bg-cyan hover:bg-cyan-hover text-white font-extrabold text-xs uppercase tracking-wider shadow-md hover:shadow-cyan/30 transition transform hover:-translate-y-0.5">
                        Submit Inquiry
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection
