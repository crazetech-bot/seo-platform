@extends('layouts.app')

@section('title', 'Competitive Dynamics — ' . $project->name)

@section('content')
<div class="mb-6">
    <a href="{{ route('competitors.show', $project) }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600 transition-colors">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back to Overview
    </a>
    <h1 class="page-title mt-3">Competitive Dynamics</h1>
    <p class="page-subtitle">{{ $project->my_domain }} — trend tracking over time</p>
</div>

{{-- Keyword Count Trend --}}
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
    <div class="card p-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-4">Keyword Count Over Time</h3>
        <div style="height: 280px; position: relative;">
            <canvas id="keywordCountChart"></canvas>
        </div>
    </div>
    <div class="card p-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-4">Average Position Over Time</h3>
        <div style="height: 280px; position: relative;">
            <canvas id="avgPositionChart"></canvas>
        </div>
    </div>
</div>

{{-- AI Dynamics Analysis --}}
@foreach($competitors as $comp)
@php $analysis = $dynamicsAnalysis[$comp->id] ?? []; @endphp
@if(!empty($analysis['trend_analysis']))
<div class="card p-5 mb-4">
    <div class="flex items-start gap-3">
        <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-violet-100 flex-shrink-0">
            <svg class="h-4 w-4 text-violet-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941"/></svg>
        </div>
        <div>
            <h3 class="text-sm font-semibold text-gray-900 mb-1">{{ $comp->getDisplayName() }} — Trend Analysis</h3>
            <p class="text-sm text-gray-600 mb-2">{{ $analysis['trend_analysis'] }}</p>

            @if(!empty($analysis['alerts']))
            <div class="space-y-1 mt-2">
                @foreach($analysis['alerts'] as $alert)
                <div class="flex items-center gap-2">
                    <span class="badge {{ ($alert['severity'] ?? '') === 'high' ? 'bg-rose-100 text-rose-700' : (($alert['severity'] ?? '') === 'medium' ? 'bg-amber-100 text-amber-700' : 'bg-blue-100 text-blue-700') }}">{{ $alert['type'] ?? '' }}</span>
                    <span class="text-xs text-gray-600">{{ $alert['message'] ?? '' }}</span>
                </div>
                @endforeach
            </div>
            @endif

            @if(!empty($analysis['recommendations']))
            <div class="mt-3 pt-3 border-t border-gray-100">
                <p class="text-xs font-medium text-gray-500 mb-1">Recommendations:</p>
                @foreach($analysis['recommendations'] as $rec)
                <div class="flex items-start gap-2 mt-1">
                    <span class="badge {{ ($rec['urgency'] ?? '') === 'immediate' ? 'bg-rose-100 text-rose-700' : (($rec['urgency'] ?? '') === 'soon' ? 'bg-amber-100 text-amber-700' : 'bg-gray-100 text-gray-600') }}">{{ $rec['urgency'] ?? '' }}</span>
                    <span class="text-xs text-gray-700">{{ $rec['action'] ?? '' }}</span>
                </div>
                @endforeach
            </div>
            @endif
        </div>
    </div>
</div>
@endif
@endforeach

{{-- Weekly Snapshot Table --}}
<div class="card overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100">
        <h2 class="text-sm font-semibold text-gray-700">Latest Snapshots</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50/80 border-b border-gray-200/60">
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Competitor</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Keywords</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Avg Position</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Est. Traffic</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($competitors as $comp)
                @php
                    $kwSnap = $comp->latestSnapshot('total_keywords');
                    $posSnap = $comp->latestSnapshot('avg_position');
                    $trafSnap = $comp->latestSnapshot('estimated_traffic');
                @endphp
                <tr class="table-row">
                    <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $comp->getDisplayName() }}</td>
                    <td class="px-4 py-3 text-center text-sm text-gray-700 tabular-nums">{{ $kwSnap ? number_format($kwSnap->value) : '—' }}</td>
                    <td class="px-4 py-3 text-center text-sm text-gray-700 tabular-nums">{{ $posSnap ? round($posSnap->value, 1) : '—' }}</td>
                    <td class="px-4 py-3 text-center text-sm text-gray-700 tabular-nums">{{ $trafSnap ? number_format($trafSnap->value) : '—' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const chartColors = ['#6366f1', '#f43f5e', '#f97316', '#22c55e', '#06b6d4', '#8b5cf6', '#ec4899'];
    const trends = @json($trends);

    // Keyword Count Chart
    const kwDatasets = [];
    let colorIdx = 0;
    for (const [id, data] of Object.entries(trends)) {
        const points = data.total_keywords || [];
        if (points.length > 0) {
            kwDatasets.push({
                label: data.label,
                data: points.map(p => p.value),
                borderColor: chartColors[colorIdx % chartColors.length],
                backgroundColor: 'transparent',
                tension: 0.3,
                pointRadius: 3,
            });
        }
        colorIdx++;
    }

    const firstTrend = Object.values(trends)[0];
    const labels = (firstTrend?.total_keywords || []).map(p => p.date);

    if (kwDatasets.length > 0) {
        new Chart(document.getElementById('keywordCountChart'), {
            type: 'line',
            data: { labels, datasets: kwDatasets },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { font: { size: 11 }, boxWidth: 12 } } },
                scales: {
                    y: { grid: { color: '#f3f4f6' }, ticks: { font: { size: 11 } } },
                    x: { grid: { display: false }, ticks: { font: { size: 10 }, maxTicksLimit: 10 } }
                }
            }
        });
    }

    // Avg Position Chart
    const posDatasets = [];
    colorIdx = 0;
    for (const [id, data] of Object.entries(trends)) {
        const points = data.avg_position || [];
        if (points.length > 0) {
            posDatasets.push({
                label: data.label,
                data: points.map(p => p.value),
                borderColor: chartColors[colorIdx % chartColors.length],
                backgroundColor: 'transparent',
                tension: 0.3,
                pointRadius: 3,
            });
        }
        colorIdx++;
    }

    if (posDatasets.length > 0) {
        new Chart(document.getElementById('avgPositionChart'), {
            type: 'line',
            data: { labels, datasets: posDatasets },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom', labels: { font: { size: 11 }, boxWidth: 12 } } },
                scales: {
                    y: { reverse: true, grid: { color: '#f3f4f6' }, ticks: { font: { size: 11 } }, title: { display: true, text: 'Position', font: { size: 11 } } },
                    x: { grid: { display: false }, ticks: { font: { size: 10 }, maxTicksLimit: 10 } }
                }
            }
        });
    }
});
</script>
@endpush
@endsection
