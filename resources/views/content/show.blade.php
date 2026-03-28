@extends('layouts.app')

@section('title', $project->name . ' — Content Optimization')

@section('content')
<div class="mb-6">
    <a href="{{ route('content.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600 transition-colors">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        All Projects
    </a>
    <h1 class="page-title mt-3">{{ $project->name }}</h1>
    <p class="page-subtitle">{{ $project->domain }} — content performance dashboard</p>
</div>

{{-- Score Overview Cards --}}
<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
    <div class="card p-4 text-center">
        <p class="text-2xl font-bold {{ $avgSeo && $avgSeo >= 70 ? 'text-emerald-600' : ($avgSeo && $avgSeo >= 50 ? 'text-amber-600' : 'text-gray-400') }} tabular-nums">{{ $avgSeo ?? '—' }}</p>
        <p class="text-[10px] font-medium text-gray-500 uppercase tracking-wider mt-1">Avg SEO</p>
    </div>
    <div class="card p-4 text-center">
        <p class="text-2xl font-bold {{ $avgReadability && $avgReadability >= 60 ? 'text-emerald-600' : ($avgReadability && $avgReadability >= 40 ? 'text-amber-600' : 'text-gray-400') }} tabular-nums">{{ $avgReadability ?? '—' }}</p>
        <p class="text-[10px] font-medium text-gray-500 uppercase tracking-wider mt-1">Avg Readability</p>
    </div>
    <div class="card p-4 text-center">
        <p class="text-2xl font-bold {{ $avgAi && $avgAi >= 70 ? 'text-emerald-600' : ($avgAi && $avgAi >= 50 ? 'text-amber-600' : 'text-gray-400') }} tabular-nums">{{ $avgAi ?? '—' }}</p>
        <p class="text-[10px] font-medium text-gray-500 uppercase tracking-wider mt-1">Avg AI Score</p>
    </div>
    <div class="card p-4 text-center">
        <p class="text-2xl font-bold text-gray-900 tabular-nums">{{ $pages->count() }}</p>
        <p class="text-[10px] font-medium text-gray-500 uppercase tracking-wider mt-1">Pages</p>
    </div>
    <div class="card p-4 text-center">
        <p class="text-2xl font-bold text-gray-900 tabular-nums">{{ $project->briefs->count() }}</p>
        <p class="text-[10px] font-medium text-gray-500 uppercase tracking-wider mt-1">Briefs</p>
    </div>
    <div class="card p-4 text-center">
        <p class="text-2xl font-bold text-gray-900 tabular-nums">{{ $project->gaps->count() }}</p>
        <p class="text-[10px] font-medium text-gray-500 uppercase tracking-wider mt-1">Gaps</p>
    </div>
</div>

{{-- Navigation Tabs --}}
<nav class="tab-nav mb-6">
    <a href="{{ route('content.pages', $project) }}" class="tab-link">Analyzed Pages</a>
    <a href="{{ route('content.briefs.index', $project) }}" class="tab-link">Content Briefs</a>
    <a href="{{ route('content.gaps', $project) }}" class="tab-link">Content Gaps</a>
    <a href="{{ route('content.briefs.create', $project) }}" class="btn btn-primary btn-sm">+ New Brief</a>
</nav>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    {{-- Score Distribution Chart --}}
    <div class="card p-5">
        <h2 class="text-sm font-semibold text-gray-700 mb-4">Score Distribution</h2>
        <div style="height: 220px; position: relative;">
            <canvas id="distributionChart"></canvas>
        </div>
    </div>

    {{-- Radar Chart --}}
    <div class="card p-5">
        <h2 class="text-sm font-semibold text-gray-700 mb-4">Content Quality Radar</h2>
        <div style="height: 220px; position: relative;">
            <canvas id="radarChart"></canvas>
        </div>
    </div>
</div>

{{-- Quick Actions --}}
<div class="card p-5 mb-6">
    <h2 class="text-sm font-semibold text-gray-700 mb-3">Quick Actions</h2>
    <form method="POST" action="{{ route('content.analyze', $project) }}" class="flex gap-2">
        @csrf
        <input type="url" name="url" required class="form-input flex-1" placeholder="Enter URL to analyze...">
        <button type="submit" class="btn btn-primary">Analyze URL</button>
    </form>
</div>

{{-- Pages Needing Attention --}}
@if($needsAttention->isNotEmpty())
<div class="card overflow-hidden mb-6">
    <div class="px-5 py-4 border-b border-gray-100">
        <h2 class="text-sm font-semibold text-gray-700">Pages Needing Attention</h2>
    </div>
    <div class="divide-y divide-gray-100">
        @foreach($needsAttention as $page)
        <a href="{{ route('content.page', [$project, $page]) }}" class="flex items-center justify-between px-5 py-3 hover:bg-gray-50 transition-colors">
            <div class="min-w-0 flex-1">
                <p class="text-sm font-medium text-gray-900 truncate">{{ $page->title ?? $page->url }}</p>
                <p class="text-xs text-gray-400 truncate">{{ $page->url }}</p>
            </div>
            <div class="flex items-center gap-3 ml-4">
                <span class="badge {{ $page->getScoreColor() }}">{{ $page->overall_score ? round($page->overall_score) : '—' }}</span>
                <span class="text-xs text-gray-400">{{ $page->word_count }} words</span>
            </div>
        </a>
        @endforeach
    </div>
</div>
@endif

{{-- Pending Suggestions --}}
@if($pendingSuggestions->isNotEmpty())
<div class="card overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100">
        <h2 class="text-sm font-semibold text-gray-700">Recent Suggestions</h2>
    </div>
    <div class="divide-y divide-gray-100">
        @foreach($pendingSuggestions as $suggestion)
        <div class="px-5 py-3">
            <div class="flex items-start justify-between">
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2 mb-1">
                        <span class="badge {{ $suggestion->getTypeColor() }}">{{ $suggestion->getTypeLabel() }}</span>
                        <span class="badge bg-amber-100 text-amber-700">Impact: {{ $suggestion->impact_score }}/10</span>
                    </div>
                    <p class="text-sm text-gray-600">{{ $suggestion->reason }}</p>
                </div>
                <div class="flex gap-1 ml-3">
                    <form method="POST" action="{{ route('content.suggestions.accept', $suggestion) }}">@csrf <button class="p-1 text-emerald-500 hover:text-emerald-700"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></button></form>
                    <form method="POST" action="{{ route('content.suggestions.reject', $suggestion) }}">@csrf <button class="p-1 text-red-400 hover:text-red-600"><svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button></form>
                </div>
            </div>
        </div>
        @endforeach
    </div>
</div>
@endif

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Score Distribution Bar Chart
    const distCtx = document.getElementById('distributionChart');
    if (distCtx) {
        new Chart(distCtx, {
            type: 'bar',
            data: {
                labels: {!! json_encode(array_keys($distribution)) !!},
                datasets: [{
                    data: {!! json_encode(array_values($distribution)) !!},
                    backgroundColor: ['#fca5a5', '#fdba74', '#fcd34d', '#86efac', '#6ee7b7'],
                    borderRadius: 6,
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, ticks: { stepSize: 1 } },
                    x: { grid: { display: false } }
                }
            }
        });
    }

    // Radar Chart
    const radarCtx = document.getElementById('radarChart');
    if (radarCtx) {
        new Chart(radarCtx, {
            type: 'radar',
            data: {
                labels: ['SEO', 'Readability', 'AI Visibility', 'Content Coverage'],
                datasets: [{
                    label: 'Your Scores',
                    data: [{{ $avgSeo ?? 0 }}, {{ $avgReadability ?? 0 }}, {{ $avgAi ?? 0 }}, {{ $project->gaps->where('status', 'addressed')->count() > 0 ? 70 : 40 }}],
                    borderColor: '#6366f1',
                    backgroundColor: 'rgba(99, 102, 241, 0.15)',
                    pointBackgroundColor: '#6366f1',
                }, {
                    label: 'Benchmark',
                    data: [70, 60, 65, 70],
                    borderColor: '#d1d5db',
                    backgroundColor: 'rgba(209, 213, 219, 0.1)',
                    borderDash: [5, 5],
                    pointBackgroundColor: '#d1d5db',
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { r: { beginAtZero: true, max: 100, ticks: { stepSize: 20 } } },
                plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, pointStyle: 'circle', padding: 15, font: { size: 11 } } } }
            }
        });
    }
});
</script>
@endsection
