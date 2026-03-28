@extends('layouts.app')
@section('title', 'Coverage Comparison — ' . $sitemap->name)

@section('content')
<div x-data="{ activeSection: null }">
    <div class="page-header">
        <div>
            <a href="{{ route('sitemaps.show', $sitemap) }}" class="text-sm text-gray-500 hover:text-gray-700 flex items-center gap-1 mb-1">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                {{ $sitemap->name }}
            </a>
            <h1 class="page-title">Coverage Comparison</h1>
            <p class="page-subtitle">Sitemap vs Crawl vs Google Search Console</p>
        </div>
        <div class="flex items-center gap-2.5">
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        {{-- Venn Diagram --}}
        <div class="card p-6">
            <h3 class="text-sm font-semibold text-gray-900 mb-4 text-center">URL Distribution</h3>
            <div class="flex justify-center">
                <svg viewBox="0 0 400 300" class="w-full max-w-md" xmlns="http://www.w3.org/2000/svg">
                    {{-- Sitemap circle --}}
                    <circle cx="160" cy="140" r="100" fill="rgba(99,102,241,0.15)" stroke="#6366f1" stroke-width="2" class="cursor-pointer hover:fill-indigo-200/50" @click="activeSection = activeSection === 'sitemap' ? null : 'sitemap'"/>
                    {{-- Crawl circle --}}
                    <circle cx="240" cy="140" r="100" fill="rgba(16,185,129,0.15)" stroke="#10b981" stroke-width="2" class="cursor-pointer hover:fill-emerald-200/50" @click="activeSection = activeSection === 'crawl' ? null : 'crawl'"/>
                    {{-- GSC circle --}}
                    <circle cx="200" cy="210" r="100" fill="rgba(245,158,11,0.15)" stroke="#f59e0b" stroke-width="2" class="cursor-pointer hover:fill-amber-200/50" @click="activeSection = activeSection === 'gsc' ? null : 'gsc'"/>

                    {{-- Labels --}}
                    <text x="110" y="100" text-anchor="middle" class="text-xs fill-indigo-700 font-semibold">Sitemap</text>
                    <text x="110" y="115" text-anchor="middle" class="text-[10px] fill-indigo-500">{{ $vennData['sitemap_only'] ?? 0 }}</text>

                    <text x="290" y="100" text-anchor="middle" class="text-xs fill-emerald-700 font-semibold">Crawl</text>
                    <text x="290" y="115" text-anchor="middle" class="text-[10px] fill-emerald-500">{{ $vennData['crawl_only'] ?? 0 }}</text>

                    <text x="200" y="280" text-anchor="middle" class="text-xs fill-amber-700 font-semibold">GSC</text>
                    <text x="200" y="295" text-anchor="middle" class="text-[10px] fill-amber-500">{{ $vennData['gsc_only'] ?? 0 }}</text>

                    {{-- Intersections --}}
                    <text x="200" y="120" text-anchor="middle" class="text-xs fill-gray-700 font-bold">{{ $vennData['sitemap_crawl'] ?? 0 }}</text>
                    <text x="160" y="190" text-anchor="middle" class="text-xs fill-gray-700 font-bold">{{ $vennData['sitemap_gsc'] ?? 0 }}</text>
                    <text x="240" y="190" text-anchor="middle" class="text-xs fill-gray-700 font-bold">{{ $vennData['crawl_gsc'] ?? 0 }}</text>

                    {{-- Center --}}
                    <text x="200" y="160" text-anchor="middle" class="text-sm fill-gray-900 font-bold">{{ $vennData['all_three'] ?? 0 }}</text>
                </svg>
            </div>
        </div>

        {{-- Classification Table --}}
        <div class="card p-5">
            <h3 class="text-sm font-semibold text-gray-900 mb-4">Classification Breakdown</h3>
            <div class="space-y-2">
                @php
                    $classificationLabels = [
                        'all_three' => ['Sitemap + Crawl + GSC', 'badge-success', 'Healthy — fully covered'],
                        'sitemap_crawl' => ['Sitemap + Crawl', 'badge-info', 'Not indexed yet by Google'],
                        'sitemap_gsc' => ['Sitemap + GSC', 'bg-indigo-100 text-indigo-700', 'Indexed but not found in crawl'],
                        'crawl_gsc' => ['Crawl + GSC', 'bg-purple-100 text-purple-700', 'Missing from sitemap — add it!'],
                        'sitemap_only' => ['Sitemap Only', 'badge-warning', 'Only in sitemap — verify it exists'],
                        'crawl_only' => ['Crawl Only', 'bg-cyan-100 text-cyan-700', 'Missing from sitemap'],
                        'gsc_only' => ['GSC Only', 'bg-yellow-100 text-yellow-700', 'Indexed but not in sitemap or crawl'],
                    ];
                @endphp
                @foreach($classificationLabels as $key => [$label, $badgeClass, $description])
                    <div class="flex items-center justify-between py-2 {{ !$loop->last ? 'border-b border-gray-100' : '' }}">
                        <div>
                            <span class="badge {{ $badgeClass }}">{{ $label }}</span>
                            <p class="text-xs text-gray-400 mt-0.5">{{ $description }}</p>
                        </div>
                        <span class="text-sm font-semibold text-gray-900">{{ $classifications[$key] ?? 0 }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Quick links --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <a href="{{ route('sitemaps.missing', $sitemap) }}" class="card p-4 hover:border-indigo-200 text-center">
            <p class="text-lg font-bold text-blue-600">{{ ($classifications['crawl_only'] ?? 0) + ($classifications['gsc_only'] ?? 0) + ($classifications['crawl_gsc'] ?? 0) }}</p>
            <p class="text-sm font-medium text-gray-900 mt-1">Missing from Sitemap</p>
            <p class="text-xs text-gray-500">Pages to consider adding</p>
        </a>
        <a href="{{ route('sitemaps.orphaned', $sitemap) }}" class="card p-4 hover:border-indigo-200 text-center">
            <p class="text-lg font-bold text-amber-600">{{ $classifications['sitemap_only'] ?? 0 }}</p>
            <p class="text-sm font-medium text-gray-900 mt-1">Sitemap Only</p>
            <p class="text-xs text-gray-500">Review these URLs</p>
        </a>
        <a href="{{ route('sitemaps.gsc', $sitemap) }}" class="card p-4 hover:border-indigo-200 text-center">
            <p class="text-lg font-bold text-emerald-600">{{ $classifications['all_three'] ?? 0 }}</p>
            <p class="text-sm font-medium text-gray-900 mt-1">Fully Covered</p>
            <p class="text-xs text-gray-500">In sitemap, crawl, and GSC</p>
        </a>
    </div>
</div>
@endsection
