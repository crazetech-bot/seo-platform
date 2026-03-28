@extends('layouts.app')
@section('content')
<div x-data="linkDashboard()" x-init="initPolling()">
    {{-- Header --}}
    <div class="page-header">
        <div>
            <a href="{{ route('internal-links.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; All projects</a>
            <h1 class="page-title">{{ $project->name }}</h1>
            <p class="page-subtitle">{{ $project->domain }}</p>
        </div>
        <div class="flex items-center gap-3">
            @php
                $statusColors = [
                    'pending' => 'badge-neutral',
                    'crawling' => 'badge-info',
                    'analyzing' => 'badge-warning',
                    'complete' => 'badge-success',
                    'failed' => 'badge-danger',
                ];
            @endphp
            <span class="badge {{ $statusColors[$project->status] ?? '' }}" x-text="statusLabel">{{ ucfirst($project->status) }}</span>
            <form method="POST" action="{{ route('internal-links.refresh', $project) }}">
                @csrf
                <button type="submit" class="btn btn-secondary">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Re-crawl
                </button>
            </form>
        </div>
    </div>

    {{-- Progress bar (shown during crawl/analysis) --}}
    <template x-if="isRunning">
        <div class="card p-5 mb-6 animate-in">
            <div class="flex items-center justify-between mb-2">
                <span class="text-sm font-medium text-gray-700" x-text="statusLabel + '...'">Crawling...</span>
                <span class="text-sm text-gray-500"><span x-text="pagesCrawled">0</span> pages / <span x-text="linksFound">0</span> links</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-2">
                <div class="bg-indigo-600 h-2 rounded-full transition-all duration-500" :style="'width:' + Math.min(100, (pagesCrawled / {{ $project->max_pages }}) * 100) + '%'"></div>
            </div>
        </div>
    </template>

    @if($project->status === 'complete')
    {{-- Stat cards --}}
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-gray-900">{{ number_format($project->pages_count) }}</p>
            <p class="text-xs text-gray-500 mt-1">Pages Crawled</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-gray-900">{{ number_format($project->links_count) }}</p>
            <p class="text-xs text-gray-500 mt-1">Internal Links</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold {{ $brokenCount > 0 ? 'text-red-600' : 'text-emerald-600' }}">{{ $brokenCount }}</p>
            <p class="text-xs text-gray-500 mt-1">Broken Links</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold {{ $orphanCount > 0 ? 'text-red-600' : 'text-emerald-600' }}">{{ $orphanCount }}</p>
            <p class="text-xs text-gray-500 mt-1">Orphan Pages</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold {{ $sinkCount > 0 ? 'text-amber-600' : 'text-emerald-600' }}">{{ $sinkCount }}</p>
            <p class="text-xs text-gray-500 mt-1">Sink Pages</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-gray-900">{{ $avgDepth }}</p>
            <p class="text-xs text-gray-500 mt-1">Avg Depth</p>
        </div>
    </div>

    {{-- Charts row --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        {{-- Health Score --}}
        <div class="card p-5 flex flex-col items-center justify-center" style="min-height: 280px;">
            <h3 class="text-sm font-semibold text-gray-700 mb-4">Link Health Score</h3>
            <div class="relative" style="width: 180px; height: 180px;">
                <canvas id="healthChart" width="180" height="180"></canvas>
                <div class="absolute inset-0 flex flex-col items-center justify-center">
                    <span class="text-3xl font-bold {{ $linkScore >= 80 ? 'text-emerald-600' : ($linkScore >= 50 ? 'text-amber-600' : 'text-red-600') }}">{{ round($linkScore) }}</span>
                    <span class="text-xs text-gray-500">/ 100</span>
                </div>
            </div>
        </div>

        {{-- Issue Breakdown --}}
        <div class="card p-5" style="min-height: 280px;">
            <h3 class="text-sm font-semibold text-gray-700 mb-4">Issue Breakdown</h3>
            <div style="height: 220px;">
                <canvas id="issueChart"></canvas>
            </div>
        </div>

        {{-- Depth Distribution --}}
        <div class="card p-5" style="min-height: 280px;">
            <h3 class="text-sm font-semibold text-gray-700 mb-4">Depth Distribution</h3>
            <div style="height: 220px;">
                <canvas id="depthChart"></canvas>
            </div>
        </div>
    </div>

    {{-- Quick nav --}}
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-8 gap-3 mb-6">
        <a href="{{ route('internal-links.pages', $project) }}" class="card p-3 text-center hover:bg-indigo-50 transition-colors">
            <svg class="h-5 w-5 text-indigo-500 mx-auto mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/></svg>
            <p class="text-xs font-medium text-gray-700">Pages</p>
        </a>
        <a href="{{ route('internal-links.links', $project) }}" class="card p-3 text-center hover:bg-indigo-50 transition-colors">
            <svg class="h-5 w-5 text-indigo-500 mx-auto mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
            <p class="text-xs font-medium text-gray-700">Links</p>
        </a>
        <a href="{{ route('internal-links.issues', $project) }}" class="card p-3 text-center hover:bg-indigo-50 transition-colors">
            <svg class="h-5 w-5 text-red-500 mx-auto mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <p class="text-xs font-medium text-gray-700">Issues</p>
        </a>
        <a href="{{ route('internal-links.opportunities', $project) }}" class="card p-3 text-center hover:bg-indigo-50 transition-colors">
            <svg class="h-5 w-5 text-emerald-500 mx-auto mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            <p class="text-xs font-medium text-gray-700">Opportunities</p>
        </a>
        <a href="{{ route('internal-links.graph', $project) }}" class="card p-3 text-center hover:bg-indigo-50 transition-colors">
            <svg class="h-5 w-5 text-purple-500 mx-auto mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/></svg>
            <p class="text-xs font-medium text-gray-700">Graph</p>
        </a>
        <a href="{{ route('internal-links.orphans', $project) }}" class="card p-3 text-center hover:bg-indigo-50 transition-colors">
            <svg class="h-5 w-5 text-amber-500 mx-auto mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/></svg>
            <p class="text-xs font-medium text-gray-700">Orphans</p>
        </a>
        <a href="{{ route('internal-links.anchors', $project) }}" class="card p-3 text-center hover:bg-indigo-50 transition-colors">
            <svg class="h-5 w-5 text-teal-500 mx-auto mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
            <p class="text-xs font-medium text-gray-700">Anchors</p>
        </a>
        <a href="{{ route('internal-links.exportLinks', $project) }}" class="card p-3 text-center hover:bg-indigo-50 transition-colors">
            <svg class="h-5 w-5 text-gray-500 mx-auto mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
            <p class="text-xs font-medium text-gray-700">Export</p>
        </a>
    </div>

    {{-- Bottom row: Issues + Opportunities --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Recent issues --}}
        <div class="card p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-semibold text-gray-700">Recent Issues</h3>
                <a href="{{ route('internal-links.issues', $project) }}" class="text-xs text-indigo-600 hover:text-indigo-800">View all &rarr;</a>
            </div>
            @forelse($recentIssues as $issue)
                <div class="flex items-start gap-3 py-2.5 border-b border-gray-100 last:border-0">
                    @php
                        $sevColors = ['critical' => 'badge-danger', 'warning' => 'badge-warning', 'info' => 'badge-info'];
                    @endphp
                    <span class="badge {{ $sevColors[$issue->severity] ?? '' }} mt-0.5">{{ ucfirst($issue->severity) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm text-gray-700 truncate">{{ $issue->description }}</p>
                        <p class="text-xs text-gray-400 mt-0.5">{{ str_replace('_', ' ', ucfirst($issue->issue_type)) }}</p>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-400 text-center py-4">No open issues</p>
            @endforelse
        </div>

        {{-- Top opportunities --}}
        <div class="card p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-semibold text-gray-700">Top Opportunities</h3>
                <a href="{{ route('internal-links.opportunities', $project) }}" class="text-xs text-indigo-600 hover:text-indigo-800">View all &rarr;</a>
            </div>
            @forelse($topOpportunities as $opp)
                <div class="py-2.5 border-b border-gray-100 last:border-0">
                    <div class="flex items-center gap-2 text-sm">
                        <span class="text-gray-600 truncate max-w-[150px]" title="{{ $opp->source_url }}">{{ parse_url($opp->source_url, PHP_URL_PATH) ?: '/' }}</span>
                        <svg class="h-3 w-3 text-gray-400 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
                        <span class="text-indigo-600 truncate max-w-[150px]" title="{{ $opp->target_url }}">{{ parse_url($opp->target_url, PHP_URL_PATH) ?: '/' }}</span>
                        <span class="ml-auto badge {{ $opp->relevance_score >= 80 ? 'badge-success' : ($opp->relevance_score >= 50 ? 'badge-warning' : 'badge-neutral') }}">{{ $opp->relevance_score }}%</span>
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Anchor: "{{ $opp->suggested_anchor }}"</p>
                </div>
            @empty
                <p class="text-sm text-gray-400 text-center py-4">No opportunities yet</p>
            @endforelse
        </div>
    </div>
    @endif
</div>

@push('scripts')
<script>
function linkDashboard() {
    return {
        status: '{{ $project->status }}',
        pagesCrawled: {{ $project->pages_crawled }},
        linksFound: {{ $project->links_found }},
        pollInterval: null,
        get isRunning() { return ['pending', 'crawling', 'analyzing'].includes(this.status); },
        get statusLabel() { return this.status.charAt(0).toUpperCase() + this.status.slice(1); },
        initPolling() {
            if (this.isRunning) {
                this.pollInterval = setInterval(() => this.checkStatus(), 3000);
            }
        },
        async checkStatus() {
            try {
                const res = await fetch('{{ route("internal-links.status", $project) }}');
                const data = await res.json();
                this.status = data.status;
                this.pagesCrawled = data.pages_crawled;
                this.linksFound = data.links_found;
                if (!this.isRunning) {
                    clearInterval(this.pollInterval);
                    if (this.status === 'complete') location.reload();
                }
            } catch (e) {}
        }
    }
}

@if($project->status === 'complete')
document.addEventListener('DOMContentLoaded', function() {
    // Health score doughnut
    new Chart(document.getElementById('healthChart'), {
        type: 'doughnut',
        data: {
            datasets: [{
                data: [{{ $linkScore }}, {{ 100 - $linkScore }}],
                backgroundColor: ['{{ $linkScore >= 80 ? "#10b981" : ($linkScore >= 50 ? "#f59e0b" : "#ef4444") }}', '#f1f5f9'],
                borderWidth: 0,
            }]
        },
        options: {
            cutout: '75%',
            plugins: { legend: { display: false }, tooltip: { enabled: false } },
            responsive: true,
            maintainAspectRatio: true,
        }
    });

    // Issue breakdown
    @php
        $issueTypes = $issueBreakdown->groupBy('issue_type')->map(fn($g) => $g->sum('count'));
        $issueLabels = $issueTypes->keys()->map(fn($k) => str_replace('_', ' ', ucfirst($k)));
        $issueSeverities = $issueBreakdown->groupBy('issue_type')->map(fn($g) => $g->first()->severity);
    @endphp
    new Chart(document.getElementById('issueChart'), {
        type: 'bar',
        data: {
            labels: {!! json_encode($issueLabels->values()) !!},
            datasets: [{
                data: {!! json_encode($issueTypes->values()) !!},
                backgroundColor: {!! json_encode($issueSeverities->values()->map(fn($s) => $s === 'critical' ? '#ef4444' : ($s === 'warning' ? '#f59e0b' : '#3b82f6'))->values()) !!},
                borderRadius: 4,
            }]
        },
        options: {
            indexAxis: 'y',
            plugins: { legend: { display: false } },
            scales: { x: { beginAtZero: true, ticks: { stepSize: 1 } } },
            responsive: true,
            maintainAspectRatio: false,
        }
    });

    // Depth distribution
    @php
        $depthLabels = [];
        $depthValues = [];
        $depthColors = [];
        for ($d = 0; $d <= 6; $d++) {
            $label = $d === 6 ? '6+' : (string)$d;
            $depthLabels[] = $label;
            $depthValues[] = $depthDist[$d] ?? 0;
            $depthColors[] = $d <= 3 ? '#10b981' : ($d <= 4 ? '#f59e0b' : '#ef4444');
        }
    @endphp
    new Chart(document.getElementById('depthChart'), {
        type: 'bar',
        data: {
            labels: {!! json_encode($depthLabels) !!},
            datasets: [{
                label: 'Pages',
                data: {!! json_encode($depthValues) !!},
                backgroundColor: {!! json_encode($depthColors) !!},
                borderRadius: 4,
            }]
        },
        options: {
            plugins: { legend: { display: false } },
            scales: {
                x: { title: { display: true, text: 'Depth from homepage' } },
                y: { beginAtZero: true, ticks: { stepSize: 1 } }
            },
            responsive: true,
            maintainAspectRatio: false,
        }
    });
});
@endif
</script>
@endpush
@endsection
