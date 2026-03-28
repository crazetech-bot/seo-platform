@extends('layouts.app')
@section('title', 'New Cannibalization Analysis')

@section('content')
    <div class="max-w-2xl mx-auto">
        <div class="mb-6">
            <a href="{{ route('cannibalization.index') }}" class="text-sm text-gray-500 hover:text-gray-700 flex items-center gap-1 mb-2">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                Back to Cannibalization Detector
            </a>
            <h1 class="page-title">New Cannibalization Analysis</h1>
            <p class="page-subtitle">Detect keywords where multiple pages on your site compete for the same queries</p>
        </div>

        <div class="card p-6">
            <form method="POST" action="{{ route('cannibalization.store') }}">
                @csrf

                <div class="space-y-5">
                    <div class="form-group">
                        <label for="name" class="form-label">Project Name</label>
                        <input type="text" name="name" id="name" value="{{ old('name') }}" required
                               class="form-input"
                               placeholder="e.g., My Website Cannibalization Audit">
                        @error('name') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="form-group">
                        <label for="domain" class="form-label">Domain</label>
                        <input type="text" name="domain" id="domain" value="{{ old('domain') }}" required
                               class="form-input"
                               placeholder="https://example.com">
                        @error('domain') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="form-group">
                        <label for="gsc_property" class="form-label">GSC Property <span class="text-gray-400 font-normal normal-case">(optional)</span></label>
                        <input type="text" name="gsc_property" id="gsc_property" value="{{ old('gsc_property') }}"
                               class="form-input"
                               placeholder="e.g. https://example.com/ or sc-domain:example.com">
                        <p class="text-xs text-gray-400 mt-1">Leave blank to use the domain as the GSC property. Use the exact property URL from Google Search Console.</p>
                        @error('gsc_property') <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="mt-6 pt-5 border-t border-gray-100 flex items-center justify-end gap-3">
                    <a href="{{ route('cannibalization.index') }}" class="btn btn-ghost">Cancel</a>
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
                    <p class="font-medium">This module analyzes your Google Search Console data to find keywords where multiple pages compete against each other.</p>
                    <p>1. We fetch the last 90 days of search performance data from GSC</p>
                    <p>2. We identify keywords that rank for 2 or more pages on your site</p>
                    <p>3. Each cannibalization group is scored by severity (critical, high, medium, low)</p>
                    <p>4. AI recommendations help you resolve each conflict</p>
                </div>
            </div>
        </div>
    </div>
@endsection
