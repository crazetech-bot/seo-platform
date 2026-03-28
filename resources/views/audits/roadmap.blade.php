@extends('layouts.app')

@section('title', 'Fix Roadmap — ' . $project->name)

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Prioritized Fix Roadmap</h1>
        <p class="page-subtitle">{{ $project->domain }} — actionable steps to improve your site</p>
    </div>
    <a href="{{ route('projects.audits.index', $project) }}" class="btn btn-secondary">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Dashboard
    </a>
</div>

@if(isset($noBatch) && $noBatch)
<div class="card">
    <div class="empty-state">
        <div class="empty-state-icon">
            <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
        </div>
        <p class="empty-state-title">No completed crawls yet</p>
        <p class="empty-state-text">Run a site crawl to generate your fix roadmap.</p>
        <a href="{{ route('projects.audits.crawls', $project) }}" class="btn btn-primary">Start Crawl</a>
    </div>
</div>
@else

{{-- Impact Summary --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <div class="stat-card text-center">
        <div class="text-2xl font-bold text-gray-800 tabular-nums">{{ $impactSummary['total_issues'] }}</div>
        <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-1">Total Issues</div>
    </div>
    <div class="stat-card text-center">
        <div class="text-2xl font-bold text-rose-600 tabular-nums">{{ $impactSummary['critical'] }}</div>
        <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-1">Critical</div>
    </div>
    <div class="stat-card text-center">
        <div class="text-2xl font-bold text-amber-600 tabular-nums">{{ $impactSummary['warning'] }}</div>
        <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-1">Warnings</div>
    </div>
    <div class="stat-card text-center">
        <div class="text-2xl font-bold text-emerald-600 tabular-nums">+{{ number_format($impactSummary['estimated_improvement'], 0) }}</div>
        <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-1">Est. Score Improvement</div>
    </div>
</div>

{{-- Quick Wins --}}
@if($quickWins->isNotEmpty())
<div class="card p-5 mb-6 bg-gradient-to-r from-emerald-50 to-teal-50 border-emerald-200">
    <div class="flex items-center gap-2.5 mb-4">
        <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-emerald-100">
            <svg class="h-[18px] w-[18px] text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
        </div>
        <div>
            <h2 class="text-base font-semibold text-emerald-900">Quick Wins</h2>
            <p class="text-xs text-emerald-700">High-impact fixes affecting multiple pages — fix once, improve many</p>
        </div>
    </div>
    <div class="space-y-2.5">
        @foreach($quickWins as $win)
        <div class="flex items-center justify-between p-3 bg-white/70 rounded-lg border border-emerald-100">
            <div class="flex items-center gap-2.5 flex-1 min-w-0">
                <span class="w-2 h-2 rounded-full flex-shrink-0 {{ $win['severity'] === 'critical' ? 'bg-rose-500' : ($win['severity'] === 'warning' ? 'bg-amber-500' : 'bg-blue-500') }}"></span>
                <div class="min-w-0">
                    <span class="text-sm font-medium text-gray-900 block truncate">{{ $win['title'] }}</span>
                    <span class="text-[11px] text-gray-500">{{ $win['recommendation'] }}</span>
                </div>
            </div>
            <div class="flex items-center gap-3 flex-shrink-0 ml-4">
                <span class="badge bg-gray-100 text-gray-600">{{ $win['affected_pages'] }} pages</span>
                <span class="text-xs font-semibold text-emerald-700 tabular-nums">Impact {{ number_format($win['impact_score'], 0) }}</span>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endif

{{-- AI Readiness Issues --}}
@php
    $aiIssues = collect(array_merge(
        $priorityGroups['critical'] ?? [],
        $priorityGroups['warning'] ?? [],
        $priorityGroups['info'] ?? []
    ))->filter(fn($item) => ($item['category'] ?? '') === 'ai_readiness')->values();
@endphp
@if($aiIssues->isNotEmpty())
<div class="card p-5 mb-6 bg-gradient-to-r from-violet-50 to-purple-50 border-violet-200">
    <div class="flex items-center gap-2.5 mb-4">
        <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-violet-100">
            <svg class="h-[18px] w-[18px] text-violet-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714a2.25 2.25 0 00.659 1.591L19 14.5M14.25 3.104c.251.023.501.05.75.082M19 14.5l-2.47 2.47a2.25 2.25 0 01-1.59.659H9.06a2.25 2.25 0 01-1.591-.659L5 14.5m14 0V17a2 2 0 01-2 2H7a2 2 0 01-2-2v-2.5"/></svg>
        </div>
        <div>
            <h2 class="text-base font-semibold text-violet-900">AI Readiness Issues</h2>
            <p class="text-xs text-violet-700">Make your content discoverable by AI assistants, LLMs, and AI-powered search</p>
        </div>
    </div>
    <div class="space-y-2.5">
        @foreach($aiIssues as $item)
        <div class="flex items-center justify-between p-3 bg-white/70 rounded-lg border border-violet-100">
            <div class="flex items-center gap-2.5 flex-1 min-w-0">
                <span class="w-2 h-2 rounded-full flex-shrink-0 {{ ($item['severity'] ?? 'info') === 'critical' ? 'bg-rose-500' : (($item['severity'] ?? 'info') === 'warning' ? 'bg-amber-500' : 'bg-blue-500') }}"></span>
                <div class="min-w-0">
                    <span class="text-sm font-medium text-gray-900 block truncate">{{ $item['title'] }}</span>
                    <span class="text-[11px] text-gray-500">{{ $item['recommendation'] }}</span>
                </div>
            </div>
            <div class="flex items-center gap-3 flex-shrink-0 ml-4">
                <span class="badge bg-violet-100 text-violet-700">{{ $item['affected_pages'] }} pages</span>
                <span class="text-xs font-semibold text-violet-700 tabular-nums">Impact {{ number_format($item['impact_score'], 0) }}</span>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endif

{{-- Priority Sections --}}
@foreach(['critical' => 'Critical Fixes', 'warning' => 'Warnings', 'info' => 'Improvements'] as $severity => $label)
    @php
        $items = $priorityGroups[$severity] ?? [];
        $colorMap = [
            'critical' => ['bg' => 'bg-rose-50', 'border' => 'border-rose-200', 'text' => 'text-rose-700', 'badge' => 'bg-rose-100 text-rose-700', 'dot' => 'bg-rose-500'],
            'warning' => ['bg' => 'bg-amber-50', 'border' => 'border-amber-200', 'text' => 'text-amber-700', 'badge' => 'bg-amber-100 text-amber-700', 'dot' => 'bg-amber-500'],
            'info' => ['bg' => 'bg-blue-50', 'border' => 'border-blue-200', 'text' => 'text-blue-700', 'badge' => 'bg-blue-100 text-blue-700', 'dot' => 'bg-blue-500'],
        ];
        $colors = $colorMap[$severity];
    @endphp

    @if(!empty($items))
    <div class="card overflow-hidden mb-5" x-data="{ open: {{ $severity === 'critical' ? 'true' : 'false' }} }">
        <button @click="open = !open" class="w-full px-5 py-4 flex items-center justify-between {{ $colors['bg'] }} border-b {{ $colors['border'] }} hover:opacity-90 transition-opacity">
            <div class="flex items-center gap-2.5">
                <span class="w-3 h-3 rounded-full {{ $colors['dot'] }}"></span>
                <h2 class="text-sm font-semibold {{ $colors['text'] }}">{{ $label }}</h2>
                <span class="badge {{ $colors['badge'] }}">{{ count($items) }} issue types</span>
            </div>
            <svg class="h-4 w-4 text-gray-400 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
        </button>

        <div x-show="open" x-transition class="divide-y divide-gray-100">
            @foreach($items as $item)
            <div class="px-5 py-4">
                <div class="flex items-center justify-between mb-2">
                    <h3 class="text-sm font-medium text-gray-900">{{ $item['title'] }}</h3>
                    <div class="flex items-center gap-2.5">
                        <span class="badge bg-gray-100 text-gray-600">{{ $item['affected_pages'] }} pages</span>
                        <span class="badge {{ ($item['category'] ?? '') === 'ai_readiness' ? 'bg-violet-100 text-violet-700' : $colors['badge'] }}">{{ ucfirst(str_replace('_', ' ', $item['category'])) }}</span>
                    </div>
                </div>
                <div class="flex items-center gap-2 mb-2">
                    <span class="text-[11px] text-gray-500">Impact:</span>
                    <div class="progress-bar" style="flex: 1; max-width: 200px">
                        <div class="progress-bar-fill {{ $item['impact_score'] >= 70 ? 'bg-rose-500' : ($item['impact_score'] >= 40 ? 'bg-amber-500' : 'bg-blue-400') }}" style="width: {{ $item['impact_score'] }}%"></div>
                    </div>
                    <span class="text-[11px] font-semibold text-gray-600 tabular-nums">{{ number_format($item['impact_score'], 0) }}/100</span>
                </div>
                <div class="p-3 bg-emerald-50/70 rounded-lg text-xs text-emerald-800 border border-emerald-100">
                    <span class="font-semibold">Fix:</span> {{ $item['recommendation'] }}
                </div>
            </div>
            @endforeach
        </div>
    </div>
    @endif
@endforeach

{{-- Export --}}
@if($latestBatch)
<div class="text-center mt-6">
    <a href="{{ route('projects.audits.export', [$project, $latestBatch]) }}" class="btn btn-secondary">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        Export Full Roadmap (CSV)
    </a>
</div>
@endif

@endif
@endsection
