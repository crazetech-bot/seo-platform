@extends('layouts.app')

@section('title', 'SEO Reports')

@section('content')
<style>
    .rpt-hero { position: relative; background: linear-gradient(135deg, #1e1b4b 0%, #312e81 50%, #3730a3 100%); border-radius: 1rem; padding: 2rem 2.5rem; margin-bottom: 2rem; overflow: hidden; }
    .rpt-hero::before { content: ''; position: absolute; top: -50%; right: -20%; width: 60%; height: 200%; background: radial-gradient(circle, rgba(129,140,248,0.15) 0%, transparent 60%); pointer-events: none; }
    .rpt-hero::after { content: ''; position: absolute; bottom: -30%; left: -10%; width: 40%; height: 150%; background: radial-gradient(circle, rgba(167,139,250,0.1) 0%, transparent 50%); pointer-events: none; }
    .rpt-card { background: white; border: 1px solid #e5e7eb; border-radius: 0.875rem; transition: all 0.25s cubic-bezier(0.4,0,0.2,1); position: relative; overflow: hidden; }
    .rpt-card:hover { border-color: #c7d2fe; box-shadow: 0 8px 30px rgba(79,70,229,0.08), 0 2px 8px rgba(0,0,0,0.04); transform: translateY(-2px); }
    .rpt-card::before { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 3px; background: linear-gradient(90deg, #6366f1, #8b5cf6); opacity: 0; transition: opacity 0.25s ease; }
    .rpt-card:hover::before { opacity: 1; }
    .rpt-status-indicator { width: 8px; height: 8px; border-radius: 50%; animation: statusPulse 2s ease-in-out infinite; }
    .rpt-status-draft { background: #9ca3af; }
    .rpt-status-generating { background: #6366f1; animation: statusPulse 1s ease-in-out infinite; }
    .rpt-status-ready { background: #10b981; }
    .rpt-status-failed { background: #ef4444; }
    @keyframes statusPulse { 0%, 100% { box-shadow: 0 0 0 0 currentColor; } 50% { box-shadow: 0 0 0 4px transparent; } }
    .rpt-meta-pill { display: inline-flex; align-items: center; gap: 0.375rem; padding: 0.25rem 0.625rem; border-radius: 0.375rem; font-size: 0.6875rem; font-weight: 500; background: #f8fafc; color: #64748b; border: 1px solid #f1f5f9; }
    .rpt-section-dot { width: 6px; height: 6px; border-radius: 50%; flex-shrink: 0; }
    .rpt-empty { text-align: center; padding: 5rem 2rem; }
    .rpt-empty-icon { width: 5rem; height: 5rem; margin: 0 auto 1.5rem; border-radius: 1.25rem; background: linear-gradient(135deg, #eef2ff, #e0e7ff); display: flex; align-items: center; justify-content: center; }
</style>

{{-- Hero Header --}}
<div class="rpt-hero">
    <div class="relative z-10 flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2 mb-2">
                <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-white/10 backdrop-blur-sm">
                    <svg class="h-4 w-4 text-indigo-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <span class="text-[10px] font-semibold text-indigo-300 uppercase tracking-[0.15em]">Reporting</span>
            </div>
            <h1 class="text-xl font-bold text-white tracking-tight">SEO Reports</h1>
            <p class="text-sm text-indigo-200/70 mt-1">Generate comprehensive performance reports for your projects</p>
        </div>
        <a href="{{ route('reports.create') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg bg-white text-indigo-700 font-semibold text-sm hover:bg-indigo-50 transition-all shadow-lg shadow-indigo-900/20">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            New Report
        </a>
    </div>

    @if($reports->count() > 0)
    <div class="relative z-10 grid grid-cols-3 gap-4 mt-6 pt-5 border-t border-white/10">
        <div>
            <p class="text-2xl font-bold text-white tabular-nums">{{ $reports->total() }}</p>
            <p class="text-[11px] text-indigo-300/60 font-medium uppercase tracking-wider mt-0.5">Total Reports</p>
        </div>
        <div>
            <p class="text-2xl font-bold text-emerald-400 tabular-nums">{{ $reports->where('status', 'ready')->count() }}</p>
            <p class="text-[11px] text-indigo-300/60 font-medium uppercase tracking-wider mt-0.5">Ready</p>
        </div>
        <div>
            <p class="text-2xl font-bold text-amber-400 tabular-nums">{{ $reports->where('status', 'draft')->count() }}</p>
            <p class="text-[11px] text-indigo-300/60 font-medium uppercase tracking-wider mt-0.5">Drafts</p>
        </div>
    </div>
    @endif
</div>

@if($reports->count() > 0)
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @foreach($reports as $report)
        <a href="{{ route('reports.show', $report) }}" class="rpt-card block p-5 group">
            {{-- Top row: status + actions --}}
            <div class="flex items-start justify-between mb-3">
                <div class="flex items-center gap-2">
                    <span class="rpt-status-indicator rpt-status-{{ $report->status }}"></span>
                    @php
                        $color = $report->getStatusColor();
                        $badgeClass = match($color) {
                            'green', 'emerald' => 'badge-success',
                            'yellow', 'amber' => 'badge-warning',
                            'red', 'rose' => 'badge-danger',
                            'blue' => 'badge-info',
                            default => 'badge-neutral',
                        };
                    @endphp
                    <span class="badge {{ $badgeClass }}">{{ $report->getStatusLabel() }}</span>
                </div>
                <div class="flex items-center gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
                    @if($report->status === 'ready' && $report->file_path)
                    <span class="btn btn-ghost btn-icon btn-xs text-emerald-600" title="Download available">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    </span>
                    @endif
                </div>
            </div>

            {{-- Title --}}
            <h3 class="text-sm font-semibold text-gray-900 group-hover:text-indigo-600 transition-colors leading-snug">{{ $report->title }}</h3>
            <p class="text-xs text-gray-500 mt-1">{{ $report->project->name ?? 'Cross-project' }}</p>

            {{-- Meta pills --}}
            <div class="flex flex-wrap items-center gap-2 mt-3.5">
                <span class="rpt-meta-pill">
                    <svg class="h-3 w-3 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    {{ $report->date_from->format('M d') }} — {{ $report->date_to->format('M d, Y') }}
                </span>
                @if($report->file_size)
                <span class="rpt-meta-pill">
                    <svg class="h-3 w-3 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    {{ $report->formattedFileSize() }}
                </span>
                @endif
            </div>

            {{-- Sections preview --}}
            @php $sectionTypes = is_array($report->sections) ? $report->sections : []; @endphp
            @if(count($sectionTypes) > 0)
            <div class="flex items-center gap-1.5 mt-4 pt-3.5 border-t border-gray-100">
                @php
                    $sectionColors = [
                        'overview' => '#6366f1', 'keywords' => '#8b5cf6', 'rankings' => '#06b6d4',
                        'backlinks' => '#f59e0b', 'audit' => '#ef4444', 'speed' => '#10b981',
                        'schema' => '#ec4899', 'sitemaps' => '#14b8a6', 'gsc' => '#3b82f6',
                    ];
                @endphp
                @foreach(array_slice($sectionTypes, 0, 6) as $type)
                    <span class="rpt-section-dot" style="background: {{ $sectionColors[$type] ?? '#9ca3af' }}" title="{{ ucfirst($type) }}"></span>
                @endforeach
                @if(count($sectionTypes) > 6)
                    <span class="text-[10px] text-gray-400 ml-0.5">+{{ count($sectionTypes) - 6 }}</span>
                @endif
                <span class="text-[10px] text-gray-400 ml-auto">{{ count($sectionTypes) }} sections</span>
            </div>
            @endif

            {{-- Generated timestamp --}}
            @if($report->generated_at)
            <p class="text-[10px] text-gray-400 mt-2.5">Generated {{ $report->generated_at->diffForHumans() }}</p>
            @endif
        </a>
        @endforeach
    </div>

    <div class="mt-6">
        {{ $reports->links() }}
    </div>
@else
    <div class="rpt-card rpt-empty">
        <div class="rpt-empty-icon">
            <svg class="h-8 w-8 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
        </div>
        <h3 class="text-base font-semibold text-gray-800">No reports yet</h3>
        <p class="text-sm text-gray-500 mt-1 max-w-sm mx-auto">Create your first SEO report to compile keyword rankings, backlink data, and audit results into a polished document.</p>
        <a href="{{ route('reports.create') }}" class="btn btn-primary mt-5">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            Create Your First Report
        </a>
    </div>
@endif
@endsection
