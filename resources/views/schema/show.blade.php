@extends('layouts.app')
@section('content')
<div x-data="schemaDashboard()" x-init="initPolling()">
    {{-- Header --}}
    <div class="flex items-center justify-between mb-6">
        <div>
            <a href="{{ route('schema.index') }}" class="text-sm text-gray-500 hover:text-gray-700">&larr; All projects</a>
            <h1 class="page-title mt-1">{{ $project->name }}</h1>
            <p class="text-sm text-gray-500">{{ $project->domain }}</p>
        </div>
        <div class="flex items-center gap-3">
            @php
                $statusColors = [
                    'pending' => 'bg-gray-100 text-gray-600',
                    'scanning' => 'bg-blue-100 text-blue-700',
                    'complete' => 'bg-emerald-100 text-emerald-700',
                    'failed' => 'bg-red-100 text-red-700',
                ];
            @endphp
            <span class="badge {{ $statusColors[$project->status] ?? '' }}" x-text="statusLabel">{{ ucfirst($project->status) }}</span>
            <form method="POST" action="{{ route('schema.scan', $project) }}">
                @csrf
                <button type="submit" class="btn btn-secondary">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Re-scan
                </button>
            </form>
        </div>
    </div>

    {{-- Progress bar (shown during pending/scanning) --}}
    <template x-if="isRunning">
        <div class="card p-5 mb-6 animate-in">
            <div class="flex items-center justify-between mb-2">
                <span class="text-sm font-medium text-gray-700" x-text="statusLabel + '...'">Scanning...</span>
                <span class="text-sm text-gray-500"><span x-text="pagesScanned">0</span> pages scanned</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-2">
                <div class="bg-indigo-600 h-2 rounded-full transition-all duration-500" :style="'width:' + Math.min(100, progress) + '%'"></div>
            </div>
        </div>
    </template>

    @if($project->status === 'complete')
    {{-- Stat cards --}}
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-gray-900">{{ number_format($project->pages_scanned) }}</p>
            <p class="text-xs text-gray-500 mt-1">Pages Scanned</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-gray-900">{{ number_format($project->schemas_found) }}</p>
            <p class="text-xs text-gray-500 mt-1">Schemas Found</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-emerald-600">{{ number_format($validCount) }}</p>
            <p class="text-xs text-gray-500 mt-1">Valid</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold {{ $invalidCount > 0 ? 'text-red-600' : 'text-gray-900' }}">{{ number_format($invalidCount) }}</p>
            <p class="text-xs text-gray-500 mt-1">Invalid</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold text-indigo-600">{{ number_format($eligibleCount) }}</p>
            <p class="text-xs text-gray-500 mt-1">Rich Results Eligible</p>
        </div>
        <div class="stat-card text-center">
            <p class="text-2xl font-bold {{ $criticalIssues > 0 ? 'text-red-600' : 'text-gray-900' }}">{{ number_format($criticalIssues) }}</p>
            <p class="text-xs text-gray-500 mt-1">Critical Issues</p>
        </div>
    </div>

    {{-- Charts row --}}
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        {{-- Schema Type Distribution --}}
        <div class="card p-5 flex flex-col items-center justify-center" style="min-height: 280px;">
            <h3 class="text-sm font-semibold text-gray-700 mb-4">Schema Type Distribution</h3>
            <div style="width: 200px; height: 200px;">
                <canvas id="typeDistChart" width="200" height="200"></canvas>
            </div>
        </div>

        {{-- Issue Breakdown --}}
        <div class="card p-5" style="min-height: 280px;">
            <h3 class="text-sm font-semibold text-gray-700 mb-4">Issue Breakdown</h3>
            <div style="height: 220px;">
                <canvas id="issueChart"></canvas>
            </div>
        </div>

        {{-- Rich Result Eligibility --}}
        <div class="card p-5" style="min-height: 280px;">
            <h3 class="text-sm font-semibold text-gray-700 mb-4">Rich Result Eligibility</h3>
            <div class="space-y-3 overflow-y-auto" style="max-height: 230px;">
                @forelse($richResultTypes as $result)
                    <div class="flex items-center justify-between p-2.5 bg-slate-50 rounded-lg">
                        <div>
                            <p class="text-sm font-medium text-gray-700">{{ $result->rich_result_type }}</p>
                            <p class="text-xs text-gray-400 mt-0.5">{{ $result->eligible }} of {{ $result->total }} eligible</p>
                        </div>
                        @php
                            $pct = $result->total > 0 ? round(($result->eligible / $result->total) * 100) : 0;
                            $badgeColor = $pct >= 80 ? 'bg-emerald-100 text-emerald-700' : ($pct >= 50 ? 'bg-amber-100 text-amber-700' : 'bg-red-100 text-red-700');
                        @endphp
                        <span class="badge {{ $badgeColor }}">{{ $pct }}%</span>
                    </div>
                @empty
                    <p class="text-sm text-gray-400 text-center py-4">No rich results detected</p>
                @endforelse
            </div>
        </div>
    </div>

    {{-- Quick nav tiles --}}
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-3 mb-6">
        <a href="{{ route('schema.pages', $project) }}" class="card p-3 text-center hover:bg-indigo-50 transition-colors">
            <svg class="h-5 w-5 text-indigo-500 mx-auto mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/></svg>
            <p class="text-xs font-medium text-gray-700">Pages</p>
        </a>
        <a href="{{ route('schema.issues', $project) }}" class="card p-3 text-center hover:bg-indigo-50 transition-colors">
            <svg class="h-5 w-5 text-red-500 mx-auto mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
            <p class="text-xs font-medium text-gray-700">Issues</p>
        </a>
        <a href="{{ route('schema.generate', $project) }}" class="card p-3 text-center hover:bg-indigo-50 transition-colors">
            <svg class="h-5 w-5 text-emerald-500 mx-auto mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            <p class="text-xs font-medium text-gray-700">Generate</p>
        </a>
        <a href="{{ route('schema.generated', $project) }}" class="card p-3 text-center hover:bg-indigo-50 transition-colors">
            <svg class="h-5 w-5 text-purple-500 mx-auto mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M17.25 6.75L22.5 12l-5.25 5.25m-10.5 0L1.5 12l5.25-5.25m7.5-3l-4.5 16.5"/></svg>
            <p class="text-xs font-medium text-gray-700">Generated</p>
        </a>
        <a href="{{ route('schema.templates', $project) }}" class="card p-3 text-center hover:bg-indigo-50 transition-colors">
            <svg class="h-5 w-5 text-teal-500 mx-auto mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5a1 1 0 011-1h14a1 1 0 011 1v2a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm0 8a1 1 0 011-1h6a1 1 0 011 1v6a1 1 0 01-1 1H5a1 1 0 01-1-1v-6zm10 0a1 1 0 011-1h4a1 1 0 011 1v6a1 1 0 01-1 1h-4a1 1 0 01-1-1v-6z"/></svg>
            <p class="text-xs font-medium text-gray-700">Templates</p>
        </a>
        <a href="{{ route('schema.export', $project) }}" class="card p-3 text-center hover:bg-indigo-50 transition-colors">
            <svg class="h-5 w-5 text-gray-500 mx-auto mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
            <p class="text-xs font-medium text-gray-700">Export CSV</p>
        </a>
    </div>

    {{-- Bottom row: Recent Issues + Generated Schemas --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        {{-- Recent Issues --}}
        <div class="card p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-semibold text-gray-700">Recent Issues</h3>
                <a href="{{ route('schema.issues', $project) }}" class="text-xs text-indigo-600 hover:text-indigo-800">View all &rarr;</a>
            </div>
            @forelse($recentIssues as $issue)
                <div class="flex items-start gap-3 py-2.5 border-b border-gray-100 last:border-0">
                    @php
                        $sevColors = ['critical' => 'bg-red-100 text-red-700', 'warning' => 'bg-amber-100 text-amber-700', 'info' => 'bg-blue-100 text-blue-700'];
                    @endphp
                    <span class="badge {{ $sevColors[$issue->severity] ?? 'bg-gray-100 text-gray-600' }} mt-0.5">{{ ucfirst($issue->severity) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-sm text-gray-700 truncate">{{ $issue->description }}</p>
                        <p class="text-xs text-gray-400 mt-0.5">{{ $issue->page_url ?? str_replace('_', ' ', ucfirst($issue->issue_type)) }}</p>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-400 text-center py-4">No issues found</p>
            @endforelse
        </div>

        {{-- Generated Schemas preview --}}
        <div class="card p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-sm font-semibold text-gray-700">Generated Schemas</h3>
                <a href="{{ route('schema.generated', $project) }}" class="text-xs text-indigo-600 hover:text-indigo-800">View all &rarr;</a>
            </div>
            @forelse($recentGenerated as $schema)
                <div class="py-2.5 border-b border-gray-100 last:border-0">
                    <div class="flex items-center justify-between">
                        <div class="min-w-0 flex-1">
                            <p class="text-sm text-gray-700 truncate">{{ $schema->page_url ?? $schema->name }}</p>
                            <p class="text-xs text-gray-400 mt-0.5">{{ $schema->schema_type }} &middot; {{ $schema->created_at->diffForHumans() }}</p>
                        </div>
                        <span class="badge bg-purple-100 text-purple-700">{{ $schema->schema_type }}</span>
                    </div>
                </div>
            @empty
                <p class="text-sm text-gray-400 text-center py-4">No schemas generated yet</p>
            @endforelse
        </div>
    </div>
    @endif
</div>

@push('scripts')
<script>
function schemaDashboard() {
    return {
        status: '{{ $project->status }}',
        pagesScanned: {{ $project->pages_scanned ?? 0 }},
        progress: 0,
        pollInterval: null,
        get isRunning() { return ['pending', 'scanning'].includes(this.status); },
        get statusLabel() { return this.status.charAt(0).toUpperCase() + this.status.slice(1); },
        initPolling() {
            if (this.isRunning) {
                this.pollInterval = setInterval(() => this.checkStatus(), 3000);
            }
        },
        async checkStatus() {
            try {
                const res = await fetch('{{ route("schema.status", $project) }}');
                const data = await res.json();
                this.status = data.status;
                this.pagesScanned = data.pages_scanned ?? 0;
                this.progress = data.progress ?? 0;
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
    // Schema Type Distribution - Doughnut
    @php
        $typeLabels = array_keys($typeDistribution);
        $typeValues = array_values($typeDistribution);
        $chartColors = ['#a855f7', '#14b8a6', '#3b82f6', '#f59e0b', '#f87171', '#6366f1', '#10b981', '#fb7185'];
    @endphp
    new Chart(document.getElementById('typeDistChart'), {
        type: 'doughnut',
        data: {
            labels: {!! json_encode($typeLabels) !!},
            datasets: [{
                data: {!! json_encode($typeValues) !!},
                backgroundColor: {!! json_encode(array_slice($chartColors, 0, count($typeLabels))) !!},
                borderWidth: 0,
            }]
        },
        options: {
            cutout: '55%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { boxWidth: 10, padding: 8, font: { size: 11 } }
                }
            },
            responsive: true,
            maintainAspectRatio: true,
        }
    });

    // Issue Breakdown - Horizontal Bar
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
});
@endif
</script>
@endpush
@endsection
