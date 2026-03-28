@extends('layouts.app')
@section('title', 'New Sitemap Analysis')

@section('content')
    <div class="max-w-2xl mx-auto">
        <div class="page-header">
            <div>
                <a href="{{ route('sitemaps.index') }}" class="text-sm text-gray-500 hover:text-gray-700 flex items-center gap-1 mb-1">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                    Back to Sitemap Analyzer
                </a>
                <h1 class="page-title">New Sitemap Analysis</h1>
                <p class="page-subtitle">Enter a domain to discover and analyze its XML sitemaps</p>
            </div>
            <div class="flex items-center gap-2.5">
            </div>
        </div>

        <div class="card p-6">
            <form method="POST" action="{{ route('sitemaps.store') }}">
                @csrf

                <div class="space-y-5">
                    <div class="form-group">
                        <label for="name" class="form-label">Project Name</label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}" required
                               class="form-input"
                               placeholder="e.g., My Website Sitemap Audit">
                        @error('name') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="form-group">
                        <label for="domain" class="form-label">Domain URL</label>
                        <input type="url" name="domain" id="domain" value="{{ old('domain') }}" required
                               class="form-input"
                               placeholder="https://example.com">
                        <p class="text-xs text-gray-400 mt-1">We'll automatically discover sitemaps from robots.txt and common locations.</p>
                        @error('domain') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="form-group">
                        <label for="sitemap_url" class="form-label">Sitemap URL <span class="text-gray-400 font-normal normal-case">(optional)</span></label>
                        <input type="url" name="sitemap_url" id="sitemap_url" value="{{ old('sitemap_url') }}"
                               class="form-input"
                               placeholder="https://example.com/sitemap.xml">
                        <p class="text-xs text-gray-400 mt-1">Leave blank to auto-discover. Specify only if you know the exact sitemap URL.</p>
                        @error('sitemap_url') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mt-6 pt-5 border-t border-gray-100 flex items-center justify-end gap-3">
                    <a href="{{ route('sitemaps.index') }}" class="btn btn-ghost">Cancel</a>
                    <button type="submit" class="btn btn-primary">
                        Start Analysis
                    </button>
                </div>
            </form>
        </div>

        <div class="mt-4 card p-4 bg-blue-50/50 border-blue-100">
            <div class="flex gap-3">
                <svg class="h-5 w-5 text-blue-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <div class="text-xs text-blue-700 space-y-1">
                    <p class="font-medium">What happens next:</p>
                    <p>1. We check robots.txt for sitemap declarations</p>
                    <p>2. We try common sitemap locations</p>
                    <p>3. Each sitemap is fetched, parsed, and validated</p>
                    <p>4. Every URL is checked for HTTP status, indexability, and canonicals</p>
                    <p>5. Results are compared with crawl data and Google Search Console</p>
                </div>
            </div>
        </div>
    </div>
@endsection
