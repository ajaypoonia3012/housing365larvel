@extends('layouts.app')

@section('title', 'Rental Guides & Real Estate Insights')
@section('meta_description', 'Expert articles, tenant rights checklists, and rental market analyses across North America.')

@section('content')

<!-- Header Banner -->
<div class="bg-navy-950 text-white py-16 px-4 sm:px-6 lg:px-8 border-b border-navy-900">
    <div class="max-w-7xl mx-auto text-center">
        <span class="text-xs font-extrabold uppercase tracking-widest text-cyan block mb-2">Resource Hub</span>
        <h1 class="text-3xl sm:text-5xl font-extrabold text-white tracking-tight">Rental Guides & Market Updates</h1>
        <p class="text-slate-400 text-sm sm:text-base mt-3 max-w-2xl mx-auto">Stay informed with expert advice on tenancy rights, landlord tips, and macroeconomic rental trends.</p>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        @foreach($posts as $post)
            <div class="bg-white rounded-3xl border border-slate-200/80 overflow-hidden shadow-sm hover:shadow-xl transition-all duration-300 flex flex-col justify-between group">
                <div class="p-8">
                    <div class="flex items-center justify-between mb-4">
                        <span class="px-3 py-1 rounded-full text-xs font-bold bg-cyan-muted text-cyan">{{ $post->category }}</span>
                        <span class="text-xs text-slate-400 font-semibold">{{ $post->read_time }}</span>
                    </div>
                    <h3 class="text-xl font-bold text-navy-900 mb-3 group-hover:text-cyan transition">
                        <a href="{{ route('blog.show', $post->slug) }}">{{ $post->title }}</a>
                    </h3>
                    <p class="text-slate-600 text-xs sm:text-sm leading-relaxed line-clamp-3 mb-6">{{ $post->excerpt }}</p>
                </div>

                <div class="px-8 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500 font-medium">
                    <span class="flex items-center gap-1.5"><i class="fa-solid fa-user-pen text-slate-400"></i> {{ $post->author_name }}</span>
                    <a href="{{ route('blog.show', $post->slug) }}" class="font-bold text-navy-900 hover:text-cyan flex items-center gap-1">
                        <span>Read Full</span>
                        <i class="fa-solid fa-chevron-right text-[10px]"></i>
                    </a>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Pagination -->
    <div class="mt-12">
        {{ $posts->links() }}
    </div>
</div>

@endsection
