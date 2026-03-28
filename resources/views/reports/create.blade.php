@extends('layouts.app')

@section('title', 'Create Report')

@section('content')
<style>
    .rpt-section-card { position: relative; border: 1.5px solid #e5e7eb; border-radius: 0.75rem; padding: 1rem 1.25rem; transition: all 0.2s cubic-bezier(0.4,0,0.2,1); cursor: pointer; background: white; }
    .rpt-section-card:hover { border-color: #c7d2fe; background: #fafafe; }
    .rpt-section-card.selected { border-color: #818cf8; background: linear-gradient(135deg, #eef2ff 0%, #f5f3ff 100%); box-shadow: 0 0 0 3px rgba(129,140,248,0.15); }
    .rpt-section-card .rpt-check { width: 20px; height: 20px; border-radius: 6px; border: 2px solid #d1d5db; display: flex; align-items: center; justify-content: center; transition: all 0.2s ease; flex-shrink: 0; }
    .rpt-section-card.selected .rpt-check { background: #6366f1; border-color: #6366f1; }
    .rpt-section-icon { width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .rpt-sidebar-sticky { position: sticky; top: 2rem; }
    .rpt-counter { display: inline-flex; align-items: center; justify-content: center; width: 2.5rem; height: 2.5rem; border-radius: 0.75rem; font-size: 1.125rem; font-weight: 700; transition: all 0.3s ease; }
</style>

<div class="page-header">
    <div>
        <h1 class="page-title">Create SEO Report</h1>
        <p class="page-subtitle">Configure sections and date range for your report</p>
    </div>
    <a href="{{ route('reports.index') }}" class="btn btn-secondary">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back
    </a>
</div>

<form method="POST" action="{{ route('reports.store') }}" x-data="{
    sections: {{ json_encode(old('sections', [])) }},
    toggle(type) { this.sections.includes(type) ? this.sections = this.sections.filter(s => s !== type) : this.sections.push(type); },
    selectAll() {
        const all = ['overview','keywords','rankings','backlinks','audit','speed','schema','sitemaps','gsc'];
        this.sections = this.sections.length === all.length ? [] : [...all];
    }
}">
    @csrf

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Main Form --}}
        <div class="lg:col-span-2 space-y-5">
            {{-- Report Details --}}
            <div class="card p-6">
                <div class="flex items-center gap-2.5 mb-5">
                    <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-indigo-50">
                        <svg class="h-4 w-4 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </div>
                    <h3 class="text-sm font-semibold text-gray-800">Report Details</h3>
                </div>

                <div class="space-y-4">
                    <div class="form-group">
                        <label for="title" class="form-label">Title <span class="text-rose-500">*</span></label>
                        <input type="text" name="title" id="title" value="{{ old('title') }}" required
                               class="form-input" placeholder="e.g., Monthly SEO Performance Report">
                        @error('title') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="form-group">
                        <label for="description" class="form-label">Description</label>
                        <textarea name="description" id="description" rows="2" class="form-input"
                                  placeholder="Optional notes about this report...">{{ old('description') }}</textarea>
                        @error('description') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="form-group">
                            <label for="project_id" class="form-label">Project</label>
                            <select name="project_id" id="project_id" class="form-select">
                                <option value="">All projects</option>
                                @foreach($projects as $project)
                                    <option value="{{ $project->id }}" {{ old('project_id') == $project->id ? 'selected' : '' }}>
                                        {{ $project->name }}
                                    </option>
                                @endforeach
                            </select>
                            @error('project_id') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="form-group">
                            <label for="date_from" class="form-label">From <span class="text-rose-500">*</span></label>
                            <input type="date" name="date_from" id="date_from" value="{{ old('date_from', now()->subMonth()->format('Y-m-d')) }}" required class="form-input">
                            @error('date_from') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div class="form-group">
                            <label for="date_to" class="form-label">To <span class="text-rose-500">*</span></label>
                            <input type="date" name="date_to" id="date_to" value="{{ old('date_to', now()->format('Y-m-d')) }}" required class="form-input">
                            @error('date_to') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Section Selection --}}
            <div class="card p-6">
                <div class="flex items-center justify-between mb-5">
                    <div class="flex items-center gap-2.5">
                        <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-violet-50">
                            <svg class="h-4 w-4 text-violet-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-semibold text-gray-800">Report Sections <span class="text-rose-500">*</span></h3>
                            <p class="text-[11px] text-gray-400 mt-0.5">Choose which data to include</p>
                        </div>
                    </div>
                    <button type="button" @click="selectAll()" class="btn btn-ghost btn-xs text-indigo-600">
                        <span x-text="sections.length === 9 ? 'Deselect All' : 'Select All'">Select All</span>
                    </button>
                </div>
                @error('sections') <p class="text-xs text-rose-600 mb-3">{{ $message }}</p> @enderror

                @php
                    $availableSections = [
                        ['type' => 'overview', 'title' => 'Overview', 'desc' => 'Key metrics summary', 'color' => '#6366f1', 'bg' => 'bg-indigo-50', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>'],
                        ['type' => 'keywords', 'title' => 'Keywords', 'desc' => 'Top keywords & search data', 'color' => '#8b5cf6', 'bg' => 'bg-violet-50', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/>'],
                        ['type' => 'rankings', 'title' => 'Rankings', 'desc' => 'Position distribution', 'color' => '#06b6d4', 'bg' => 'bg-cyan-50', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/>'],
                        ['type' => 'backlinks', 'title' => 'Backlinks', 'desc' => 'Link profile & anchors', 'color' => '#f59e0b', 'bg' => 'bg-amber-50', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/>'],
                        ['type' => 'audit', 'title' => 'Site Audit', 'desc' => 'Technical health check', 'color' => '#ef4444', 'bg' => 'bg-red-50', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>'],
                        ['type' => 'speed', 'title' => 'Site Speed', 'desc' => 'Core Web Vitals', 'color' => '#10b981', 'bg' => 'bg-emerald-50', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/>'],
                        ['type' => 'schema', 'title' => 'Schema', 'desc' => 'Structured data status', 'color' => '#ec4899', 'bg' => 'bg-pink-50', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M10 20l4-16m4 4l4 4-4 4M6 16l-4-4 4-4"/>'],
                        ['type' => 'sitemaps', 'title' => 'Sitemaps', 'desc' => 'Health & URL coverage', 'color' => '#14b8a6', 'bg' => 'bg-teal-50', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>'],
                        ['type' => 'gsc', 'title' => 'GSC Performance', 'desc' => 'Clicks, impressions & CTR', 'color' => '#3b82f6', 'bg' => 'bg-blue-50', 'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>'],
                    ];
                @endphp

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    @foreach($availableSections as $section)
                    <label class="rpt-section-card flex items-center gap-3"
                           :class="sections.includes('{{ $section['type'] }}') ? 'selected' : ''"
                           @click.prevent="toggle('{{ $section['type'] }}')">
                        <input type="checkbox" name="sections[]" value="{{ $section['type'] }}" x-model="sections" class="hidden"
                               {{ in_array($section['type'], old('sections', [])) ? 'checked' : '' }}>
                        <div class="rpt-check">
                            <svg x-show="sections.includes('{{ $section['type'] }}')" class="h-3 w-3 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <div class="rpt-section-icon {{ $section['bg'] }}">
                            <svg class="h-[18px] w-[18px]" style="color: {{ $section['color'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">{!! $section['icon'] !!}</svg>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-medium text-gray-800">{{ $section['title'] }}</p>
                            <p class="text-[11px] text-gray-400 leading-tight">{{ $section['desc'] }}</p>
                        </div>
                    </label>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Sidebar --}}
        <div>
            <div class="rpt-sidebar-sticky space-y-4">
                <div class="card p-5">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-sm font-semibold text-gray-700">Summary</h3>
                        <div class="rpt-counter" :class="sections.length > 0 ? 'bg-indigo-50 text-indigo-600' : 'bg-gray-50 text-gray-400'" x-text="sections.length">0</div>
                    </div>

                    <div class="space-y-2 mb-5">
                        <template x-for="section in sections" :key="section">
                            <div class="flex items-center gap-2 text-xs text-gray-600 py-1 animate-fade">
                                <svg class="h-3 w-3 text-emerald-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                <span x-text="section.charAt(0).toUpperCase() + section.slice(1)"></span>
                            </div>
                        </template>
                        <p x-show="sections.length === 0" class="text-xs text-gray-400 italic">No sections selected</p>
                    </div>

                    <button type="submit" class="btn btn-primary w-full justify-center" :disabled="sections.length === 0"
                            :class="sections.length === 0 ? 'opacity-50 cursor-not-allowed' : ''">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        Create Report
                    </button>
                    <a href="{{ route('reports.index') }}" class="btn btn-ghost w-full justify-center mt-2">
                        Cancel
                    </a>
                </div>

                <div class="rounded-xl bg-gradient-to-br from-slate-50 to-gray-50 border border-gray-200/60 p-4">
                    <div class="flex items-start gap-2.5">
                        <svg class="h-4 w-4 text-gray-400 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        <p class="text-[11px] text-gray-500 leading-relaxed">Reports are created as drafts. After creation, click <strong class="text-gray-700">Generate</strong> to compile data from each section into a downloadable file.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
