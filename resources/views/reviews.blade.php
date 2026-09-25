@extends('layouts.app')

@section('title', 'Client Reviews & Resident Testimonials')
@section('meta_description', 'Read real feedback from property owners and verified tenants across Housing 365 residential communities.')

@section('content')

<!-- Header Banner -->
<div class="bg-navy-950 text-white py-16 px-4 sm:px-6 lg:px-8 border-b border-navy-900">
    <div class="max-w-7xl mx-auto text-center">
        <span class="text-xs font-extrabold uppercase tracking-widest text-cyan block mb-2">Verified Testimonials</span>
        <h1 class="text-3xl sm:text-5xl font-extrabold text-white tracking-tight">Resident & Owner Feedback</h1>
        <p class="text-slate-400 text-sm sm:text-base mt-3 max-w-2xl mx-auto">We measure our success by the satisfaction of the residents who call our suites home and the property owners who entrust us with their investments.</p>
    </div>
</div>

<!-- Score Card -->
<div class="max-w-4xl mx-auto px-4 -mt-8 relative z-20">
    <div class="bg-white rounded-2xl shadow-xl border border-slate-100 p-8 flex flex-col sm:flex-row items-center justify-around text-center gap-6">
        <div>
            <span class="text-5xl font-black text-navy-900 block">4.9</span>
            <div class="flex text-amber-400 text-sm mt-1 justify-center space-x-1">
                <i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i><i class="fa-solid fa-star"></i>
            </div>
            <span class="text-xs text-slate-400 mt-1 block">Google & Trustpilot Verified</span>
        </div>
        <div class="h-12 w-px bg-slate-200 hidden sm:block"></div>
        <div>
            <span class="text-3xl font-extrabold text-cyan block">99.4%</span>
            <span class="text-xs text-slate-500 font-semibold mt-1 block">On-Time Rent Collection</span>
        </div>
        <div class="h-12 w-px bg-slate-200 hidden sm:block"></div>
        <div>
            <span class="text-3xl font-extrabold text-navy-900 block">14 Days</span>
            <span class="text-xs text-slate-500 font-semibold mt-1 block">Average Tenant Placement</span>
        </div>
    </div>
</div>

<!-- Reviews Grid -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        @foreach($testimonials as $t)
            <div class="bg-white rounded-2xl p-8 border border-slate-200/80 shadow-sm hover:shadow-md transition flex flex-col justify-between">
                <div>
                    <div class="flex text-amber-400 text-xs mb-4 space-x-1">
                        @for($i = 0; $i < $t->rating; $i++)
                            <i class="fa-solid fa-star"></i>
                        @endfor
                    </div>
                    <p class="text-slate-700 text-sm leading-relaxed italic mb-6">"{{ $t->content }}"</p>
                </div>
                <div class="pt-4 border-t border-slate-100 flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-navy-800 text-white flex items-center justify-center font-bold text-sm">
                        {{ strtoupper(substr($t->name, 0, 1)) }}
                    </div>
                    <div>
                        <h4 class="font-extrabold text-navy-900 text-sm">{{ $t->name }}</h4>
                        <span class="text-xs text-slate-400 font-medium">{{ $t->role }} &bull; {{ $t->location }}</span>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Pagination -->
    <div class="mt-12">
        {{ $testimonials->links() }}
    </div>
</div>

@endsection
