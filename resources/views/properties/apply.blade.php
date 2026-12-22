@extends('layouts.app')

@section('title', 'Apply for ' . $property->title . ' | Housing365')

@section('content')
<section class="pt-28 pb-20 bg-[#F8FAFD] min-h-screen">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="mb-6">
            <a href="{{ route('properties.show', $property->slug) }}" class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-brand-cyan hover:underline">
                <i class="fa-solid fa-arrow-left"></i> Back to {{ $property->title }}
            </a>
        </div>

        <div class="bg-white rounded-3xl border border-slate-200/80 shadow-xl p-6 sm:p-10">
            <div class="border-b border-slate-100 pb-6 mb-6">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-brand-cyan/10 text-brand-cyan mb-2">
                    Digital Leasing Application
                </span>
                <h1 class="font-display text-2xl sm:text-3xl font-bold text-brand-navy">{{ $property->title }}</h1>
                <p class="text-sm text-slate-500 mt-1">
                    {{ $property->address ? $property->address . ', ' : '' }}{{ $property->city }}
                    &bull; ${{ number_format((float) $property->price, 0) }}/{{ $property->price_frequency }}
                </p>
            </div>

            @if(session('success'))
                <div class="mb-6 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold">
                    <i class="fa-solid fa-circle-check mr-2"></i>{{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-6 p-4 rounded-2xl bg-red-50 border border-red-200 text-red-700 text-xs space-y-1">
                    @foreach($errors->all() as $error)
                        <div>&bull; {{ $error }}</div>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('properties.apply.store', $property->slug) }}" method="POST" enctype="multipart/form-data" class="space-y-5">
                @csrf
                <div class="hidden" aria-hidden="true">
                    <input type="text" name="website_url_hp" tabindex="-1" autocomplete="off">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">First Name *</label>
                        <input type="text" name="first_name" value="{{ old('first_name') }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Last Name *</label>
                        <input type="text" name="last_name" value="{{ old('last_name') }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Email Address *</label>
                        <input type="email" name="email" value="{{ old('email') }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Phone Number *</label>
                        <input type="tel" name="phone" value="{{ old('phone') }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm">
                    </div>
                </div>

                @if($property->units->isNotEmpty())
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Select Vacant Unit</label>
                        <select name="unit_id" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm">
                            <option value="">Any available suite</option>
                            @foreach($property->units as $unit)
                                <option value="{{ $unit->id }}" @selected(old('unit_id') == $unit->id)>
                                    Unit {{ $unit->unit_number }} ({{ $unit->bedrooms }} Bed &bull; ${{ number_format((float) $unit->market_rent, 0) }}/mo)
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Desired Move-In *</label>
                        <input type="date" name="desired_move_in_date" value="{{ old('desired_move_in_date', now()->startOfMonth()->addMonth()->toDateString()) }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Monthly Income ($) *</label>
                        <input type="number" step="0.01" name="monthly_income" value="{{ old('monthly_income') }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Occupants *</label>
                        <input type="number" min="1" max="15" name="occupants_count" value="{{ old('occupants_count', 1) }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Co-Applicants / Roommates (Optional, comma-separated)</label>
                    <input type="text" name="co_applicants_text" value="{{ old('co_applicants_text') }}" placeholder="e.g. Madison Ringham, Hannah Reilly" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm">
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Employer / Income Source *</label>
                        <input type="text" name="employer_name" value="{{ old('employer_name') }}" required class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Credit Score Range</label>
                        <select name="credit_score_band" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm">
                            <option value="">Prefer not to estimate</option>
                            <option value="760+">Excellent (760+)</option>
                            <option value="700-759">Good (700-759)</option>
                            <option value="650-699">Fair (650-699)</option>
                            <option value="Newcomer / Student">Newcomer / Guarantor</option>
                        </select>
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                    <div class="flex items-center gap-3">
                        <input type="checkbox" id="has_pets" name="has_pets" value="1" @checked(old('has_pets')) class="rounded border-slate-300 text-brand-cyan">
                        <label for="has_pets" class="text-sm text-slate-700 font-bold">I will be moving in with pet(s)</label>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input type="text" name="pet_type" value="{{ old('pet_type') }}" placeholder="Pet Type (e.g. Dog / Cat)" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs">
                        <input type="text" name="pet_breed" value="{{ old('pet_breed') }}" placeholder="Breed / Weight" class="w-full bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs">
                    </div>
                </div>

                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-2.5">
                    <div class="text-xs font-bold uppercase tracking-wider text-slate-700">Primary Vehicle (Optional)</div>
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-2">
                        <input type="text" name="vehicle_make" value="{{ old('vehicle_make') }}" placeholder="Make" class="bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs">
                        <input type="text" name="vehicle_model" value="{{ old('vehicle_model') }}" placeholder="Model" class="bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs">
                        <input type="text" name="vehicle_color" value="{{ old('vehicle_color') }}" placeholder="Color" class="bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs">
                        <input type="text" name="vehicle_state" value="{{ old('vehicle_state') }}" placeholder="State/Prov" class="bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs">
                        <input type="text" name="vehicle_plate" value="{{ old('vehicle_plate') }}" placeholder="Plate #" class="bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Upload Proof of Income / Photo ID (Optional, Private Vault)</label>
                    <input type="file" name="supporting_document" accept=".pdf,.jpg,.jpeg,.png" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2 text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">Additional Notes</label>
                    <textarea name="screening_notes" rows="2" class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm" placeholder="Parking needs, guarantor details, or move-in flexibility...">{{ old('screening_notes') }}</textarea>
                </div>

                <!-- E-Sign Screening Authorization Consent -->
                <div class="p-5 rounded-2xl bg-sky-50 border border-brand-cyan/30 space-y-3">
                    <div class="text-xs font-bold uppercase tracking-wider text-brand-navy">Applicant E-Signature &amp; Screening Authorization *</div>
                    <div class="flex items-start gap-2.5">
                        <input type="checkbox" id="consent_screening" name="consent_screening" value="1" required class="mt-1 rounded border-slate-300 text-brand-cyan">
                        <label for="consent_screening" class="text-xs text-slate-700 leading-relaxed">
                            I certify that all information provided in this application is accurate and authorize Housing365 to verify employment, rental history, and credit/background eligibility.
                        </label>
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1">Type Full Legal Name as Electronic Signature *</label>
                        <input type="text" name="applicant_signature_text" value="{{ old('applicant_signature_text') }}" required placeholder="Type your full legal name" class="w-full bg-white border border-slate-300 rounded-xl px-4 py-2.5 text-sm font-semibold italic">
                    </div>
                </div>

                <button type="submit" class="w-full py-3.5 px-6 rounded-xl bg-brand-cyan hover:bg-brand-cyan-hover text-white font-bold text-xs uppercase tracking-wider shadow-lg transition">
                    Sign &amp; Submit Rental Application
                </button>
            </form>
        </div>
    </div>
</section>
@endsection
