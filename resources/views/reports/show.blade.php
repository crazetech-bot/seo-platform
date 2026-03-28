@extends('layouts.app')

@section('title', $report->title . ' — Report')

@section('content')
<style>
    .rpt-show-hero { position: relative; background: linear-gradient(135deg, #1e1b4b 0%, #312e81 50%, #3730a3 100%); border-radius: 1rem; padding: 2rem 2.5rem; margin-bottom: 1.5rem; overflow: hidden; }
    .rpt-show-hero::before { content: ''; position: absolute; top: -40%; right: -15%; width: 50%; height: 180%; background: radial-gradient(circle, rgba(129,140,248,0.12) 0%, transparent 60%); pointer-events: none; }
    .rpt-metric-card { background: white; border: 1px solid #e5e7eb; border-radius: 0.875rem; padding: 1.25rem; position: relative; overflow: hidden; transition: all 0.2s ease; }
    .rpt-metric-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.05); }
    .rpt-metric-card .rpt-metric-accent { position: absolute; top: 0; left: 0; width: 3px; height: 100%; border-radius: 3px 0 0 3px; }
    .rpt-section-row { display: flex; align-items: center; gap: 1rem; padding: 1rem 1.5rem; transition: background 0.15s ease; }
    .rpt-section-row:hover { background: #f8fafc; }
    .rpt-section-num { width: 28px; height: 28px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 0.6875rem; font-weight: 700; flex-shrink: 0; }
    .rpt-section-icon { width: 32px; height: 32px; border-radius: 8px; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
    .rpt-progress-ring { transform: rotate(-90deg); }
    .rpt-timeline { position: relative; padding-left: 1.5rem; }
    .rpt-timeline::before { content: ''; position: absolute; left: 5px; top: 4px; bottom: 4px; width: 2px; background: #e5e7eb; border-radius: 1px; }
    .rpt-timeline-dot { position: absolute; left: 0; width: 12px; height: 12px; border-radius: 50%; border: 2px solid white; box-shadow: 0 0 0 2px #e5e7eb; }
</style>

{{-- Hero Header --}}
<div class="rpt-show-hero">
    <div class="relative z-10">
        <div class="flex items-center gap-2 mb-3">
            <a href="{{ route('reports.index') }}" class="flex items-center gap-1.5 text-xs text-indigo-300/70 hover:text-indigo-200 transition-colors">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                Reports
            </a>
            <span class="text-indigo-400/30">/</span>
            <span class="text-xs text-indigo-300/50">{{ Str::limit($report->title, 40) }}</span>
        </div>

        <div class="flex items-start justify-between">
            <div>
                <h1 class="text-xl font-bold text-white tracking-tight">{{ $report->title }}</h1>
                <div class="flex items-center gap-3 mt-2">
                    <span class="inline-flex items-center gap-1.5 text-sm text-indigo-200/70">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
                        {{ $report->project->name ?? 'Cross-project' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 text-sm text-indigo-200/70">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        {{ $report->date_from->format('M d') }} — {{ $report->date_to->format('M d, Y') }}
                    </span>
                </div>
            </div>

            <div class="flex items-center gap-2">
                @if($report->status !== 'generating')
                <form method="POST" action="{{ route('reports.generate', $report) }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-white text-indigo-700 font-semibold text-sm hover:bg-indigo-50 transition-all shadow-lg shadow-indigo-900/20">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        {{ $report->status === 'ready' ? 'Regenerate' : 'Generate' }}
                    </button>
                </form>
                @endif

                @if($report->status === 'ready' && $report->file_path)
                <a href="{{ route('reports.preview', $report) }}" class="btn btn-secondary" style="background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.2); color: white;">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                    Preview
                </a>
                <a href="{{ route('reports.download', $report) }}" class="btn btn-secondary" style="background: rgba(255,255,255,0.1); border-color: rgba(255,255,255,0.2); color: white;">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                    Download
                </a>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- Status & Metrics --}}
<div class="grid grid-cols-1 md:grid-cols-4 gap-3.5 mb-6">
    @php
        $statusConfig = match($report->status) {
            'draft' => ['color' => '#6b7280', 'bg' => '#f9fafb', 'label' => 'Draft'],
            'generating' => ['color' => '#6366f1', 'bg' => '#eef2ff', 'label' => 'Generating...'],
            'ready' => ['color' => '#10b981', 'bg' => '#ecfdf5', 'label' => 'Ready'],
            'failed' => ['color' => '#ef4444', 'bg' => '#fef2f2', 'label' => 'Failed'],
            default => ['color' => '#6b7280', 'bg' => '#f9fafb', 'label' => ucfirst($report->status)],
        };
    @endphp
    <div class="rpt-metric-card">
        <div class="rpt-metric-accent" style="background: {{ $statusConfig['color'] }}"></div>
        <div class="pl-2">
            <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider mb-1">Status</p>
            <div class="flex items-center gap-2">
                @if($report->status === 'generating')
                    <svg class="h-4 w-4 animate-spin" style="color: {{ $statusConfig['color'] }}" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                @endif
                <span class="text-sm font-bold" style="color: {{ $statusConfig['color'] }}">{{ $statusConfig['label'] }}</span>
            </div>
        </div>
    </div>
    <div class="rpt-metric-card">
        <div class="rpt-metric-accent" style="background: #6366f1"></div>
        <div class="pl-2">
            <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider mb-1">Sections</p>
            <p class="text-2xl font-bold text-gray-900 tabular-nums">{{ $report->reportSections->count() }}</p>
        </div>
    </div>
    <div class="rpt-metric-card">
        <div class="rpt-metric-accent" style="background: #f59e0b"></div>
        <div class="pl-2">
            <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider mb-1">File Size</p>
            <p class="text-2xl font-bold text-gray-900 tabular-nums">{{ $report->formattedFileSize() }}</p>
        </div>
    </div>
    <div class="rpt-metric-card">
        <div class="rpt-metric-accent" style="background: #10b981"></div>
        <div class="pl-2">
            <p class="text-[10px] font-semibold text-gray-400 uppercase tracking-wider mb-1">Generated</p>
            <p class="text-sm font-bold text-gray-900">{{ $report->generated_at ? $report->generated_at->format('M d, Y H:i') : '—' }}</p>
        </div>
    </div>
</div>

@if($report->description)
<div class="card p-5 mb-5">
    <div class="flex items-start gap-3">
        <svg class="h-4 w-4 text-gray-400 mt-0.5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h7"/></svg>
        <p class="text-sm text-gray-600 leading-relaxed">{{ $report->description }}</p>
    </div>
</div>
@endif

@if($report->status === 'failed' && $report->error_message)
<div class="mb-5 rounded-xl bg-rose-50 p-4 border border-rose-200/60">
    <div class="flex items-start gap-3">
        <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-rose-100 flex-shrink-0">
            <svg class="h-4 w-4 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L3.34 16.5c-.77.833.192 2.5 1.732 2.5z"/></svg>
        </div>
        <div>
            <h4 class="text-sm font-semibold text-rose-800">Generation Failed</h4>
            <p class="text-xs text-rose-600 mt-1 leading-relaxed">{{ $report->error_message }}</p>
        </div>
    </div>
</div>
@endif

{{-- Schedule Banner --}}
@if($report->schedule)
<div class="card p-4 mb-5 border-l-4 border-l-indigo-400">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="flex items-center justify-center w-9 h-9 rounded-lg bg-indigo-50">
                <svg class="h-4.5 w-4.5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="text-sm font-semibold text-gray-800">Scheduled: {{ ucfirst($report->schedule->frequency) }}</h3>
                    <span class="badge {{ $report->schedule->is_active ? 'badge-success' : 'badge-neutral' }}">{{ $report->schedule->is_active ? 'Active' : 'Paused' }}</span>
                </div>
                <p class="text-xs text-gray-500 mt-0.5">
                    @if($report->schedule->next_send_at)
                        Next: {{ $report->schedule->next_send_at->format('M d, Y H:i') }} &middot;
                    @endif
                    {{ count($report->schedule->email_recipients ?? []) }} recipient(s)
                </p>
            </div>
        </div>
        <a href="{{ route('reports.schedule', $report) }}" class="btn btn-ghost btn-sm">Edit Schedule</a>
    </div>
</div>
@else
<div class="card p-4 mb-5 bg-gray-50/50">
    <div class="flex items-center justify-between">
        <div class="flex items-center gap-3">
            <div class="flex items-center justify-center w-9 h-9 rounded-lg bg-gray-100">
                <svg class="h-4.5 w-4.5 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <div>
                <p class="text-sm text-gray-600">Set up automated delivery for this report</p>
            </div>
        </div>
        <a href="{{ route('reports.schedule', $report) }}" class="btn btn-secondary btn-sm">
            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            Add Schedule
        </a>
    </div>
</div>
@endif

{{-- Sections --}}
<div class="card overflow-hidden">
    <div class="px-6 py-4 border-b border-gray-100 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
            <svg class="h-4 w-4 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>
            <h2 class="text-sm font-semibold text-gray-700">Report Sections</h2>
        </div>
        @php
            $readyCount = $report->reportSections->filter(fn($s) => $s->data_snapshot)->count();
            $totalCount = $report->reportSections->count();
        @endphp
        <span class="text-xs text-gray-400 tabular-nums">{{ $readyCount }}/{{ $totalCount }} ready</span>
    </div>
    <div class="divide-y divide-gray-50">
        @php
            $sectionMeta = [
                'overview' => ['color' => '#6366f1', 'bg' => 'bg-indigo-50'],
                'keywords' => ['color' => '#8b5cf6', 'bg' => 'bg-violet-50'],
                'rankings' => ['color' => '#06b6d4', 'bg' => 'bg-cyan-50'],
                'backlinks' => ['color' => '#f59e0b', 'bg' => 'bg-amber-50'],
                'audit' => ['color' => '#ef4444', 'bg' => 'bg-red-50'],
                'speed' => ['color' => '#10b981', 'bg' => 'bg-emerald-50'],
                'schema' => ['color' => '#ec4899', 'bg' => 'bg-pink-50'],
                'sitemaps' => ['color' => '#14b8a6', 'bg' => 'bg-teal-50'],
                'gsc' => ['color' => '#3b82f6', 'bg' => 'bg-blue-50'],
            ];
        @endphp
        @foreach($report->reportSections->sortBy('sort_order') as $section)
        @php $meta = $sectionMeta[$section->type] ?? ['color' => '#6b7280', 'bg' => 'bg-gray-50']; @endphp
        <div class="rpt-section-row">
            <div class="rpt-section-num" style="background: {{ $meta['color'] }}10; color: {{ $meta['color'] }}">
                {{ $section->sort_order + 1 }}
            </div>
            <div class="rpt-section-icon {{ $meta['bg'] }}">
                <svg class="h-4 w-4" style="color: {{ $meta['color'] }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/></svg>
            </div>
            <div class="flex-1 min-w-0">
                <p class="text-sm font-medium text-gray-800">{{ $section->title }}</p>
                <p class="text-[11px] text-gray-400">{{ $section->type }}</p>
            </div>
            @if($section->data_snapshot)
                <span class="badge badge-success">
                    <svg class="h-3 w-3 mr-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    Ready
                </span>
            @else
                <span class="badge badge-neutral">Pending</span>
            @endif
        </div>
        @endforeach
    </div>
</div>

{{-- Danger Zone --}}
<div class="mt-8 pt-6 border-t border-gray-200/60">
    <div class="flex items-center justify-between">
        <div>
            <h3 class="text-sm font-medium text-gray-600">Danger Zone</h3>
            <p class="text-xs text-gray-400 mt-0.5">Permanently delete this report and all its data</p>
        </div>
        <form method="POST" action="{{ route('reports.destroy', $report) }}" onsubmit="return confirm('Are you sure you want to delete this report? This cannot be undone.');">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger btn-sm">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                Delete Report
            </button>
        </form>
    </div>
</div>
@endsection
