@extends('layouts.app')

@section('title', $post->title)
@section('meta_description', Str::limit(strip_tags($post->excerpt ?? $post->content), 150))

@section('content')

<!-- Breadcrumb -->
<div class="bg-slate-100 border-b border-slate-200 py-3 text-xs text-slate-500">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center space-x-2">
        <a href="{{ route('home') }}" class="hover:text-cyan">Home</a>
        <span>/</span>
        <a href="{{ route('blog.index') }}" class="hover:text-cyan">Guides</a>
        <span>/</span>
        <span class="text-navy-900 font-bold truncate max-w-xs">{{ $post->title }}</span>
    </div>
</div>

<article class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-16">
    <!-- Header -->
    <div class="mb-10 text-center">
        <span class="inline-block px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-cyan-muted text-cyan mb-4">{{ $post->category }}</span>
        <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-navy-900 tracking-tight leading-tight mb-6">
            {{ $post->title }}
        </h1>
        <div class="flex items-center justify-center space-x-4 text-xs text-slate-500 font-medium">
            <span>By <strong class="text-navy-900">{{ $post->author_name }}</strong></span>
            <span>&bull;</span>
            <span>{{ $post->published_at ? $post->published_at->format('M d, Y') : now()->format('M d, Y') }}</span>
            <span>&bull;</span>
            <span>{{ $post->read_time }}</span>
        </div>
    </div>

    <!-- Article Content -->
    <div class="bg-white rounded-3xl p-8 sm:p-12 border border-slate-200/80 shadow-sm prose max-w-none text-slate-700 leading-relaxed text-base space-y-6">
        <div class="text-lg font-medium text-slate-800 leading-relaxed border-l-4 border-cyan pl-4 italic">
            {{ $post->excerpt }}
        </div>
        <div class="space-y-4">
            {!! nl2br(e($post->content)) !!}
        </div>
    </div>

    <!-- Bottom Navigation -->
    <div class="mt-12 flex justify-between items-center pt-8 border-t border-slate-200">
        <a href="{{ route('blog.index') }}" class="inline-flex items-center gap-2 text-sm font-bold text-navy-900 hover:text-cyan transition">
            <i class="fa-solid fa-arrow-left text-xs"></i>
            <span>Back to All Guides</span>
        </a>
        <a href="{{ route('contact') }}" class="inline-flex items-center gap-2 text-sm font-bold text-cyan hover:underline">
            <span>Need Personal Advisory? Contact Us</span>
            <i class="fa-solid fa-arrow-right text-xs"></i>
        </a>
    </div>
</article>

@endsection
