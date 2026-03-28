@extends('layouts.app')

@section('title', 'Preview — ' . $report->title)

@section('content')
<style>
    .rpt-preview-doc { background: white; border: 1px solid #e5e7eb; border-radius: 1rem; overflow: hidden; box-shadow: 0 4px 24px rgba(0,0,0,0.06); }
    .rpt-preview-header { background: linear-gradient(135deg, #1e1b4b 0%, #312e81 60%, #4338ca 100%); padding: 2.5rem 3rem; position: relative; overflow: hidden; }
    .rpt-preview-header::before { content: ''; position: absolute; top: -50%; right: -10%; width: 40%; height: 200%; background: radial-gradient(circle, rgba(129,140,248,0.15) 0%, transparent 60%); pointer-events: none; }
    .rpt-preview-section { padding: 2rem 3rem; }
    .rpt-preview-section + .rpt-preview-section { border-top: 1px solid #f1f5f9; }
    .rpt-preview-section-header { display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1.5rem; padding-bottom: 0.75rem; border-bottom: 2px solid #f1f5f9; }
    .rpt-preview-section-num { width: 32px; height: 32px; border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; font-weight: 700; color: white; flex-shrink: 0; }
    .rpt-preview-footer { background: linear-gradient(135deg, #f8fafc, #f1f5f9); padding: 1.25rem 3rem; border-top: 1px solid #e5e7eb; }
    .rpt-preview-stat { background: #f8fafc; border: 1px solid #f1f5f9; border-radius: 0.75rem; padding: 1rem; text-align: center; }
    .rpt-preview-stat p:first-child { font-size: 0.625rem; font-weight: 600; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 0.375rem; }
    .rpt-preview-stat p:last-child { font-size: 1.125rem; font-weight: 700; color: #1e293b; font-variant-numeric: tabular-nums; }
</style>

<div class="page-header">
    <div>
        <h1 class="page-title">Report Preview</h1>
        <p class="page-subtitle">{{ $report->title }}</p>
    </div>
    <div class="flex items-center gap-2.5">
        <a href="{{ route('reports.show', $report) }}" class="btn btn-secondary">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            Back to Report
        </a>
        @if($report->status === 'ready' && $report->file_path)
        <a href="{{ route('reports.download', $report) }}" class="btn btn-primary">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
            Download
        </a>
        @endif
    </div>
</div>

@if(!$hasData)
<div class="card p-16 text-center">
    <div class="flex items-center justify-center w-16 h-16 mx-auto rounded-2xl bg-gradient-to-br from-indigo-50 to-violet-50 mb-4">
        <svg class="h-7 w-7 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
    </div>
    <h3 class="text-base font-semibold text-gray-800">No report data yet</h3>
    <p class="text-sm text-gray-500 mt-1 max-w-sm mx-auto">Generate the report first to compile data from all sections.</p>
    <form method="POST" action="{{ route('reports.generate', $report) }}" class="inline mt-5">
        @csrf
        <button type="submit" class="btn btn-primary">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            Generate Report
        </button>
    </form>
</div>
@else
<div class="rpt-preview-doc">
    {{-- Document Header --}}
    <div class="rpt-preview-header">
        <div class="relative z-10">
            <div class="flex items-center gap-2 mb-3">
                <div class="w-8 h-8 rounded-lg bg-white/10 backdrop-blur-sm flex items-center justify-center">
                    <svg class="h-4 w-4 text-indigo-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                </div>
                <span class="text-[10px] font-semibold text-indigo-300/70 uppercase tracking-[0.15em]">SEO Report</span>
            </div>
            <h2 class="text-xl font-bold text-white tracking-tight">{{ $report->title }}</h2>
            <p class="text-sm text-indigo-200/60 mt-1.5">{{ $report->project->name ?? 'Cross-project Report' }} &middot; {{ $report->date_from->format('M d, Y') }} — {{ $report->date_to->format('M d, Y') }}</p>
            @if($report->description)
                <p class="text-sm text-indigo-200/40 mt-3 max-w-2xl leading-relaxed">{{ $report->description }}</p>
            @endif
        </div>
    </div>

    {{-- Sections --}}
    @php
        $sectionColors = [
            'overview' => '#6366f1', 'keywords' => '#8b5cf6', 'rankings' => '#06b6d4',
            'backlinks' => '#f59e0b', 'audit' => '#ef4444', 'speed' => '#10b981',
            'schema' => '#ec4899', 'sitemaps' => '#14b8a6', 'gsc' => '#3b82f6',
        ];
    @endphp
    @foreach($sections as $section)
    <div class="rpt-preview-section">
        <div class="rpt-preview-section-header">
            <div class="rpt-preview-section-num" style="background: {{ $sectionColors[$section['type']] ?? '#6b7280' }}">{{ $loop->iteration }}</div>
            <h3 class="text-base font-bold text-gray-800">{{ $section['title'] }}</h3>
        </div>

        @if(isset($section['data']['error']))
            <div class="flex items-center gap-2 p-3 rounded-lg bg-rose-50 border border-rose-100">
                <svg class="h-4 w-4 text-rose-500 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01"/></svg>
                <p class="text-sm text-rose-600">{{ $section['data']['error'] }}</p>
            </div>
        @elseif(isset($section['data']['message']))
            <div class="flex items-center gap-2 p-3 rounded-lg bg-gray-50 border border-gray-100">
                <svg class="h-4 w-4 text-gray-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <p class="text-sm text-gray-500">{{ $section['data']['message'] }}</p>
            </div>
        @else
            @include('reports._section_preview', ['type' => $section['type'], 'data' => $section['data']])
        @endif
    </div>
    @endforeach

    {{-- Footer --}}
    <div class="rpt-preview-footer flex items-center justify-between">
        <div class="flex items-center gap-2">
            <svg class="h-3.5 w-3.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
            <span class="text-xs text-gray-500 font-medium">SEO Platform Report</span>
        </div>
        <p class="text-xs text-gray-400">Generated {{ $report->generated_at ? $report->generated_at->format('M d, Y \a\t H:i') : now()->format('M d, Y \a\t H:i') }}</p>
    </div>
</div>
@endif
@endsection
