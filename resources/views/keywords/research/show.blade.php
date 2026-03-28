@extends('layouts.app')

@section('title', 'Keyword Research — ' . $project->name)

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">AI Keyword Research</h1>
        <p class="page-subtitle">{{ $project->domain }} — AI-powered keyword analysis and opportunity scoring</p>
    </div>
    <div class="flex items-center gap-2">
        <form method="POST" action="{{ route('keyword-research.syncGsc', $project) }}" class="inline">
            @csrf
            <button type="submit" class="btn btn-secondary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                Sync GSC
            </button>
        </form>
        @if($aiConfigured)
        <form method="POST" action="{{ route('keyword-research.runAnalysis', $project) }}" class="inline">
            @csrf
            <button type="submit" class="btn btn-primary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19 14.5"/></svg>
                Run AI Analysis
            </button>
        </form>
        @endif
    </div>
</div>

{{-- Summary Cards --}}
<div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
    <div class="stat-card text-center">
        <div class="text-2xl font-bold text-gray-800 tabular-nums">{{ number_format($totalKeywords) }}</div>
        <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-1">Total Keywords</div>
    </div>
    <div class="stat-card text-center">
        <div class="text-2xl font-bold text-indigo-600 tabular-nums">{{ $avgPosition ?: '—' }}</div>
        <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-1">Avg Position</div>
    </div>
    <div class="stat-card text-center">
        <div class="text-2xl font-bold text-emerald-600 tabular-nums">{{ $opportunitySummary['quick_wins'] }}</div>
        <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-1">Quick Wins</div>
    </div>
    <div class="stat-card text-center">
        <div class="text-2xl font-bold text-amber-600 tabular-nums">{{ $opportunitySummary['strategic'] }}</div>
        <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-1">Strategic Targets</div>
    </div>
    <div class="stat-card text-center">
        <div class="text-2xl font-bold text-violet-600 tabular-nums">{{ $clusterCount }}</div>
        <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-1">Topic Clusters</div>
    </div>
</div>

{{-- Quick Actions --}}
<div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
    <a href="{{ route('keyword-research.discover', $project) }}" class="card p-5 hover:border-violet-300 hover:bg-violet-50/50 transition-all group">
        <div class="flex items-center gap-3 mb-2">
            <div class="flex items-center justify-center w-9 h-9 rounded-lg bg-violet-100 group-hover:bg-violet-200 transition-colors">
                <svg class="h-5 w-5 text-violet-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19 14.5"/></svg>
            </div>
            <h3 class="text-sm font-semibold text-gray-900">AI Discovery</h3>
        </div>
        <p class="text-xs text-gray-500">Generate keyword ideas using AI</p>
    </a>
    <a href="{{ route('keyword-research.opportunities', $project) }}" class="card p-5 hover:border-emerald-300 hover:bg-emerald-50/50 transition-all group">
        <div class="flex items-center gap-3 mb-2">
            <div class="flex items-center justify-center w-9 h-9 rounded-lg bg-emerald-100 group-hover:bg-emerald-200 transition-colors">
                <svg class="h-5 w-5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
            </div>
            <h3 class="text-sm font-semibold text-gray-900">Opportunities</h3>
        </div>
        <p class="text-xs text-gray-500">View scored keyword opportunities</p>
    </a>
    <a href="{{ route('keyword-research.clusters', $project) }}" class="card p-5 hover:border-blue-300 hover:bg-blue-50/50 transition-all group">
        <div class="flex items-center gap-3 mb-2">
            <div class="flex items-center justify-center w-9 h-9 rounded-lg bg-blue-100 group-hover:bg-blue-200 transition-colors">
                <svg class="h-5 w-5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
            </div>
            <h3 class="text-sm font-semibold text-gray-900">Topic Clusters</h3>
        </div>
        <p class="text-xs text-gray-500">Build AI-powered content clusters</p>
    </a>
    <a href="{{ route('keyword-research.forecast', $project) }}" class="card p-5 hover:border-amber-300 hover:bg-amber-50/50 transition-all group">
        <div class="flex items-center gap-3 mb-2">
            <div class="flex items-center justify-center w-9 h-9 rounded-lg bg-amber-100 group-hover:bg-amber-200 transition-colors">
                <svg class="h-5 w-5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
            </div>
            <h3 class="text-sm font-semibold text-gray-900">Traffic Forecast</h3>
        </div>
        <p class="text-xs text-gray-500">Project traffic gains by position</p>
    </a>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    {{-- Intent Distribution Chart --}}
    <div class="card p-5">
        <h2 class="text-sm font-semibold text-gray-900 mb-4">Intent Distribution</h2>
        @if(!empty($intentDistribution))
        <canvas id="intentChart" height="200"></canvas>
        @else
        <div class="text-center py-8">
            <p class="text-sm text-gray-500">Run AI Analysis to classify keyword intents</p>
        </div>
        @endif
    </div>

    {{-- Volume vs Difficulty Scatter --}}
    <div class="card p-5">
        <h2 class="text-sm font-semibold text-gray-900 mb-4">Volume vs Difficulty</h2>
        @if($scatterData->isNotEmpty())
        <canvas id="scatterChart" height="200"></canvas>
        @else
        <div class="text-center py-8">
            <p class="text-sm text-gray-500">Run AI Analysis to estimate keyword difficulty</p>
        </div>
        @endif
    </div>
</div>

{{-- Quick Wins Preview --}}
@if($quickWins->isNotEmpty())
<div class="card overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
        <h2 class="text-sm font-semibold text-gray-900">Top Quick Wins</h2>
        <a href="{{ route('keyword-research.opportunities', $project) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700">View All &rarr;</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50/50">
                <tr>
                    <th class="th text-left">Keyword</th>
                    <th class="th text-center">Position</th>
                    <th class="th text-center">Volume</th>
                    <th class="th text-center">Intent</th>
                    <th class="th text-center">Score</th>
                    <th class="th text-center">Traffic Potential</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($quickWins as $opp)
                <tr class="table-row">
                    <td class="td font-medium text-gray-900">{{ $opp->keyword->keyword }}</td>
                    <td class="td text-center tabular-nums">{{ $opp->keyword->avg_position }}</td>
                    <td class="td text-center tabular-nums">{{ number_format($opp->keyword->search_volume ?? $opp->keyword->total_impressions ?? 0) }}</td>
                    <td class="td text-center">
                        @if($opp->keyword->intent_type)
                        <span class="badge {{ $opp->keyword->getIntentColor() }}">{{ $opp->keyword->intent_type }}</span>
                        @else
                        <span class="text-gray-400">—</span>
                        @endif
                    </td>
                    <td class="td text-center">
                        <span class="text-sm font-bold text-emerald-600 tabular-nums">{{ number_format($opp->opportunity_score, 0) }}</span>
                    </td>
                    <td class="td text-center tabular-nums text-emerald-600 font-medium">+{{ number_format($opp->traffic_potential) }}/mo</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

{{-- Export --}}
<div class="text-center mt-6">
    <a href="{{ route('keyword-research.export', $project) }}" class="btn btn-secondary">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        Export Keywords (CSV)
    </a>
</div>

@if($lastSync)
<p class="text-center text-xs text-gray-400 mt-3">Last GSC sync: {{ $lastSync->completed_at?->diffForHumans() ?? 'In progress...' }}</p>
@endif

@push('scripts')
<script>
@if(!empty($intentDistribution))
new Chart(document.getElementById('intentChart'), {
    type: 'bar',
    data: {
        labels: {!! json_encode(array_map('ucfirst', array_keys($intentDistribution))) !!},
        datasets: [{
            data: {!! json_encode(array_values($intentDistribution)) !!},
            backgroundColor: ['#3b82f6', '#9ca3af', '#f59e0b', '#10b981'],
            borderRadius: 6,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }
    }
});
@endif

@if($scatterData->isNotEmpty())
new Chart(document.getElementById('scatterChart'), {
    type: 'bubble',
    data: {
        datasets: [{
            label: 'Keywords',
            data: {!! json_encode($scatterData->map(fn($k) => [
                'x' => $k->difficulty_score ?? 50,
                'y' => $k->search_volume ?? 0,
                'r' => min(20, max(3, ($k->priority_score ?? 0) / 8)),
            ])->values()) !!},
            backgroundColor: 'rgba(139, 92, 246, 0.4)',
            borderColor: 'rgba(139, 92, 246, 0.8)',
            borderWidth: 1,
        }]
    },
    options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: {
            x: { title: { display: true, text: 'Difficulty' }, min: 0, max: 100 },
            y: { title: { display: true, text: 'Search Volume' }, beginAtZero: true }
        }
    }
});
@endif
</script>
@endpush
@endsection
