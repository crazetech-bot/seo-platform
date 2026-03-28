@extends('layouts.app')

@section('title', 'Audit Results — ' . $project->name)

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Audit Results</h1>
        <p class="page-subtitle">{{ $project->domain }} — page-level SEO analysis</p>
    </div>
    <div class="flex items-center gap-2.5">
        <a href="{{ route('projects.audits.issues', $project) }}" class="btn btn-secondary">
            <svg class="h-4 w-4 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            All Issues ({{ $summary['total_issues'] }})
        </a>
        <a href="{{ route('projects.audits.crawls', $project) }}" class="btn btn-primary">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            New Crawl
        </a>
    </div>
</div>

{{-- Health Score + AI Readiness Row --}}
@if($healthScore !== null)
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    {{-- Health Score Gauge --}}
    <div class="card p-5 text-center">
        <div class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider mb-3">Site Health Score</div>
        <div class="relative w-24 h-24 mx-auto mb-3">
            <svg class="w-24 h-24 transform -rotate-90" viewBox="0 0 100 100">
                <circle cx="50" cy="50" r="42" fill="none" stroke="#e5e7eb" stroke-width="8"/>
                <circle cx="50" cy="50" r="42" fill="none"
                    stroke="{{ $healthScore >= 80 ? '#10b981' : ($healthScore >= 50 ? '#f59e0b' : '#ef4444') }}"
                    stroke-width="8" stroke-linecap="round"
                    stroke-dasharray="{{ 2 * 3.14159 * 42 }}"
                    stroke-dashoffset="{{ 2 * 3.14159 * 42 * (1 - ($healthScore / 100)) }}"/>
            </svg>
            <div class="absolute inset-0 flex items-center justify-center">
                <span class="text-2xl font-bold {{ $healthScore >= 80 ? 'text-emerald-600' : ($healthScore >= 50 ? 'text-amber-600' : 'text-rose-600') }}">{{ number_format($healthScore, 0) }}</span>
            </div>
        </div>
    </div>

    {{-- Health Breakdown --}}
    <div class="card p-5">
        <div class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider mb-3">Health Breakdown</div>
        <div class="space-y-2.5">
            @foreach($healthBreakdown as $key => $cat)
            <div>
                <div class="flex items-center justify-between mb-1">
                    <span class="text-xs font-medium text-gray-600">{{ $cat['label'] }}</span>
                    <span class="text-xs font-semibold tabular-nums {{ $cat['score'] >= 80 ? 'text-emerald-600' : ($cat['score'] >= 50 ? 'text-amber-600' : 'text-rose-600') }}">{{ number_format($cat['score'], 0) }}</span>
                </div>
                <div class="progress-bar">
                    <div class="progress-bar-fill {{ $cat['score'] >= 80 ? 'bg-emerald-500' : ($cat['score'] >= 50 ? 'bg-amber-500' : 'bg-rose-500') }}" style="width: {{ min(100, $cat['score']) }}%"></div>
                </div>
            </div>
            @endforeach
        </div>
    </div>

    {{-- AI Readiness --}}
    <div class="card p-5 text-center">
        <div class="text-[11px] font-semibold text-gray-500 uppercase tracking-wider mb-3">AI Readiness</div>
        <div class="text-3xl font-bold tabular-nums mb-1 {{ ($avgAiReadiness ?? 0) >= 75 ? 'text-emerald-600' : (($avgAiReadiness ?? 0) >= 50 ? 'text-amber-600' : 'text-rose-600') }}">
            {{ $avgAiReadiness ? number_format($avgAiReadiness, 0) : '—' }}
        </div>
        <div class="text-xs text-gray-500">
            @if($avgAiReadiness >= 75) Good — well optimized for AI
            @elseif($avgAiReadiness >= 50) Needs improvement
            @elseif($avgAiReadiness) Poor — missing AI signals
            @else Not yet scored
            @endif
        </div>
        <p class="text-[10px] text-gray-400 mt-2">Schema, OG, headings, content depth, Q&A patterns</p>
    </div>
</div>
@endif

{{-- Summary Cards --}}
<div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
    <div class="stat-card text-center">
        <div class="text-2xl font-bold tabular-nums {{ ($distribution->avg_score ?? 0) >= 80 ? 'text-emerald-600' : (($distribution->avg_score ?? 0) >= 60 ? 'text-amber-600' : 'text-rose-600') }}">
            {{ $distribution->avg_score ? number_format($distribution->avg_score, 1) : '—' }}
        </div>
        <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-1">Avg SEO Score</div>
    </div>
    <div class="stat-card text-center">
        <div class="text-2xl font-bold text-rose-600 tabular-nums">{{ $summary['critical'] }}</div>
        <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-1">Critical</div>
    </div>
    <div class="stat-card text-center">
        <div class="text-2xl font-bold text-amber-600 tabular-nums">{{ $summary['warnings'] }}</div>
        <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-1">Warnings</div>
    </div>
    <div class="stat-card text-center">
        <div class="text-2xl font-bold text-blue-600 tabular-nums">{{ $summary['info'] }}</div>
        <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-1">Info</div>
    </div>
    <div class="stat-card text-center">
        <div class="text-2xl font-bold text-gray-800 tabular-nums">{{ $audits->total() }}</div>
        <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-1">Pages Audited</div>
    </div>
</div>

{{-- Score Distribution --}}
<div class="card p-5 mb-6">
    <h2 class="text-sm font-semibold text-gray-700 mb-4">Score Distribution</h2>
    <div class="flex items-end gap-3 h-24">
        @php
            $grades = [
                ['label' => 'A', 'range' => '90+', 'count' => $distribution->grade_a ?? 0, 'color' => 'bg-emerald-500'],
                ['label' => 'B', 'range' => '80-89', 'count' => $distribution->grade_b ?? 0, 'color' => 'bg-blue-500'],
                ['label' => 'C', 'range' => '60-79', 'count' => $distribution->grade_c ?? 0, 'color' => 'bg-amber-400'],
                ['label' => 'D', 'range' => '40-59', 'count' => $distribution->grade_d ?? 0, 'color' => 'bg-orange-500'],
                ['label' => 'F', 'range' => '<40', 'count' => $distribution->grade_f ?? 0, 'color' => 'bg-rose-500'],
            ];
            $maxCount = max(1, collect($grades)->max('count'));
        @endphp
        @foreach($grades as $grade)
            <div class="flex-1 flex flex-col items-center">
                <span class="text-xs font-bold text-gray-700 mb-1">{{ $grade['count'] }}</span>
                <div class="w-full {{ $grade['color'] }} rounded-t-md transition-all" style="height: {{ max(4, ($grade['count'] / $maxCount) * 72) }}px"></div>
                <div class="mt-2 text-center">
                    <span class="text-xs font-bold text-gray-600">{{ $grade['label'] }}</span>
                    <span class="block text-[10px] text-gray-400">{{ $grade['range'] }}</span>
                </div>
            </div>
        @endforeach
    </div>
</div>

{{-- Most Common Issues --}}
@if(!empty($summary['most_common']))
<div class="card p-5 mb-6">
    <h2 class="text-sm font-semibold text-gray-700 mb-3">Most Common Issues</h2>
    <div class="space-y-2.5">
        @foreach(array_slice($summary['most_common'], 0, 5) as $common)
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <span class="w-2 h-2 rounded-full flex-shrink-0 {{ $common['severity'] === 'critical' ? 'bg-rose-500' : ($common['severity'] === 'warning' ? 'bg-amber-500' : 'bg-blue-500') }}"></span>
                    <span class="text-sm text-gray-700">{{ $common['title'] }}</span>
                </div>
                <span class="text-xs font-semibold text-gray-500 tabular-nums">{{ $common['count'] }} pages</span>
            </div>
        @endforeach
    </div>
</div>
@endif

{{-- Filters --}}
<div class="card p-4 mb-5">
    <form method="GET" class="flex flex-wrap items-center gap-3">
        <input type="text" name="search" value="{{ request('search') }}" placeholder="Search URL..."
               class="form-input" style="width: 16rem">
        <label class="flex items-center gap-1.5 text-sm text-gray-600">
            <input type="checkbox" name="has_critical" value="1" {{ request('has_critical') ? 'checked' : '' }} class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
            <span>Critical issues only</span>
        </label>
        <select name="sort" class="form-select">
            <option value="seo_score" {{ request('sort') === 'seo_score' ? 'selected' : '' }}>Sort by Score</option>
            <option value="total_issues" {{ request('sort') === 'total_issues' ? 'selected' : '' }}>Sort by Issues</option>
            <option value="word_count" {{ request('sort') === 'word_count' ? 'selected' : '' }}>Sort by Word Count</option>
            <option value="response_time_ms" {{ request('sort') === 'response_time_ms' ? 'selected' : '' }}>Sort by Speed</option>
        </select>
        <select name="dir" class="form-select">
            <option value="asc" {{ request('dir', 'asc') === 'asc' ? 'selected' : '' }}>Ascending</option>
            <option value="desc" {{ request('dir') === 'desc' ? 'selected' : '' }}>Descending</option>
        </select>
        <button type="submit" class="btn btn-primary">Filter</button>
    </form>
</div>

{{-- Pages Table --}}
<div class="card overflow-hidden">
    <table class="w-full text-sm">
        <thead>
            <tr class="bg-gray-50/80 border-b border-gray-200/60">
                <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Page</th>
                <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Score</th>
                <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Issues</th>
                <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Words</th>
                <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Speed</th>
                <th class="px-4 py-3 text-right text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($audits as $audit)
            <tr class="table-row">
                <td class="px-4 py-3">
                    <div class="truncate max-w-md">
                        <span class="text-sm font-medium text-gray-900">{{ $audit->title ?? 'No title' }}</span>
                        <br>
                        <span class="text-[11px] text-gray-400">{{ Str::limit($audit->url, 80) }}</span>
                    </div>
                </td>
                <td class="px-4 py-3 text-center">
                    <span class="badge text-xs font-bold
                        {{ $audit->getGradeColor() === 'green' ? 'bg-emerald-100 text-emerald-700' :
                           ($audit->getGradeColor() === 'blue' ? 'bg-blue-100 text-blue-700' :
                           ($audit->getGradeColor() === 'yellow' ? 'bg-amber-100 text-amber-700' :
                           ($audit->getGradeColor() === 'orange' ? 'bg-orange-100 text-orange-700' : 'bg-rose-100 text-rose-700'))) }}">
                        {{ $audit->getSeoGrade() }} {{ number_format($audit->seo_score, 0) }}
                    </span>
                </td>
                <td class="px-4 py-3 text-center">
                    <div class="flex items-center justify-center gap-2">
                        @if($audit->critical_issues > 0)
                            <span class="text-xs font-semibold text-rose-600">{{ $audit->critical_issues }}</span>
                        @endif
                        @if($audit->warning_issues > 0)
                            <span class="text-xs font-semibold text-amber-600">{{ $audit->warning_issues }}</span>
                        @endif
                        @if($audit->info_issues > 0)
                            <span class="text-xs text-blue-500">{{ $audit->info_issues }}</span>
                        @endif
                    </div>
                </td>
                <td class="px-4 py-3 text-center text-sm text-gray-600 tabular-nums">{{ number_format($audit->word_count) }}</td>
                <td class="px-4 py-3 text-center">
                    <span class="text-sm tabular-nums {{ ($audit->response_time_ms ?? 0) > 2000 ? 'text-rose-600 font-semibold' : (($audit->response_time_ms ?? 0) > 1000 ? 'text-amber-600' : 'text-emerald-600') }}">
                        {{ $audit->response_time_ms }}ms
                    </span>
                </td>
                <td class="px-4 py-3 text-right">
                    <a href="{{ route('projects.audits.show', [$project, $audit]) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700 transition-colors">Details</a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="6">
                    <div class="empty-state">
                        <div class="empty-state-icon">
                            <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        </div>
                        <p class="empty-state-title">No audited pages yet</p>
                        <p class="empty-state-text">Run a crawl to start analyzing your site.</p>
                    </div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
    @if($audits->hasPages())
    <div class="px-4 py-3 border-t border-gray-100">{{ $audits->links() }}</div>
    @endif
</div>
@endsection
