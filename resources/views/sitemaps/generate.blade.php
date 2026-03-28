@extends('layouts.app')
@section('title', 'Generate Sitemap — ' . $sitemap->name)

@section('content')
<div class="max-w-4xl mx-auto" x-data="{ tab: 'generate' }">
    <div class="page-header">
        <div>
            <a href="{{ route('sitemaps.show', $sitemap) }}" class="text-sm text-gray-500 hover:text-gray-700 flex items-center gap-1 mb-1">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                {{ $sitemap->name }}
            </a>
            <h1 class="page-title">Generate Sitemap</h1>
            <p class="page-subtitle">Create a new sitemap or fix your existing one</p>
        </div>
        <div class="flex items-center gap-2.5">
        </div>
    </div>

    {{-- Tab switcher --}}
    <div class="tab-nav mb-4">
        <button @click="tab = 'generate'" :class="tab === 'generate' ? 'active' : ''" class="tab-link">Generate New</button>
        <button @click="tab = 'fix'" :class="tab === 'fix' ? 'active' : ''" class="tab-link">Fix Existing</button>
    </div>

    {{-- Generate New --}}
    <div x-show="tab === 'generate'" x-transition>
        <div class="card p-6">
            <form method="POST" action="{{ route('sitemaps.generate.run', $sitemap) }}">
                @csrf
                <h3 class="text-sm font-semibold text-gray-900 mb-4">Generate from Crawl Data</h3>

                <div class="space-y-4">
                    <label class="flex items-center gap-3">
                        <input type="checkbox" name="auto_priority" value="1" checked class="rounded border-gray-300 text-indigo-600">
                        <span class="text-sm text-gray-700">Auto-set priority by page depth</span>
                    </label>
                    <label class="flex items-center gap-3">
                        <input type="checkbox" name="auto_changefreq" value="1" checked class="rounded border-gray-300 text-indigo-600">
                        <span class="text-sm text-gray-700">Auto-set changefreq by content type</span>
                    </label>
                    <label class="flex items-center gap-3">
                        <input type="checkbox" name="include_lastmod" value="1" checked class="rounded border-gray-300 text-indigo-600">
                        <span class="text-sm text-gray-700">Include lastmod dates</span>
                    </label>

                    <div class="form-group">
                        <label class="form-label">Exclude URL Patterns <span class="text-gray-400 font-normal normal-case">(one per line)</span></label>
                        <textarea name="exclude_patterns" rows="3" class="form-input" placeholder="/admin&#10;/wp-json&#10;/feed"></textarea>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3">
                    <button type="submit" class="btn btn-primary">
                        Generate Sitemap
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Fix Existing --}}
    <div x-show="tab === 'fix'" x-transition>
        <div class="card p-6">
            <form method="POST" action="{{ route('sitemaps.fix', $sitemap) }}">
                @csrf
                <h3 class="text-sm font-semibold text-gray-900 mb-4">Fix Existing Sitemap</h3>
                <p class="text-sm text-gray-500 mb-4">Select which issues to fix automatically:</p>

                <div class="space-y-3">
                    <label class="flex items-center justify-between p-3 rounded-lg border border-gray-200 hover:bg-gray-50">
                        <div class="flex items-center gap-3">
                            <input type="checkbox" name="remove_broken" value="1" checked class="rounded border-gray-300 text-indigo-600">
                            <span class="text-sm text-gray-700">Remove broken URLs (4xx/5xx)</span>
                        </div>
                        <span class="badge badge-danger">{{ $brokenCount }}</span>
                    </label>
                    <label class="flex items-center justify-between p-3 rounded-lg border border-gray-200 hover:bg-gray-50">
                        <div class="flex items-center gap-3">
                            <input type="checkbox" name="remove_noindex" value="1" checked class="rounded border-gray-300 text-indigo-600">
                            <span class="text-sm text-gray-700">Remove noindex URLs</span>
                        </div>
                        <span class="badge badge-warning">{{ $noindexCount }}</span>
                    </label>
                    <label class="flex items-center justify-between p-3 rounded-lg border border-gray-200 hover:bg-gray-50">
                        <div class="flex items-center gap-3">
                            <input type="checkbox" name="remove_blocked" value="1" checked class="rounded border-gray-300 text-indigo-600">
                            <span class="text-sm text-gray-700">Remove robots-blocked URLs</span>
                        </div>
                        <span class="badge badge-neutral">{{ $blockedCount }}</span>
                    </label>
                    <label class="flex items-center justify-between p-3 rounded-lg border border-gray-200 hover:bg-gray-50">
                        <div class="flex items-center gap-3">
                            <input type="checkbox" name="fix_http" value="1" checked class="rounded border-gray-300 text-indigo-600">
                            <span class="text-sm text-gray-700">Fix HTTP to HTTPS URLs</span>
                        </div>
                        <span class="badge badge-warning">{{ $httpCount }}</span>
                    </label>
                    <label class="flex items-center justify-between p-3 rounded-lg border border-gray-200 hover:bg-gray-50">
                        <div class="flex items-center gap-3">
                            <input type="checkbox" name="remove_duplicates" value="1" checked class="rounded border-gray-300 text-indigo-600">
                            <span class="text-sm text-gray-700">Remove duplicate URLs</span>
                        </div>
                        <span class="badge bg-purple-100 text-purple-700">{{ $duplicateCount }}</span>
                    </label>
                    <label class="flex items-center justify-between p-3 rounded-lg border border-gray-200 hover:bg-gray-50">
                        <div class="flex items-center gap-3">
                            <input type="checkbox" name="remove_redirects" value="1" class="rounded border-gray-300 text-indigo-600">
                            <span class="text-sm text-gray-700">Remove redirected URLs</span>
                        </div>
                        <span class="badge badge-warning">{{ $redirectCount }}</span>
                    </label>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3">
                    <button type="submit" class="btn btn-primary">
                        Generate Fixed Sitemap
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Download section --}}
    @if(session('generated_xml') || session('success'))
        <div class="card p-5 mt-4">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-sm font-semibold text-gray-900">Generated Sitemap Ready</h3>
                    <p class="text-xs text-gray-500 mt-0.5">Download your sitemap file</p>
                </div>
                <a href="{{ route('sitemaps.download', $sitemap) }}" class="btn btn-primary" style="background: #059669;">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    Download sitemap.xml
                </a>
            </div>
        </div>
    @endif
</div>
@endsection
