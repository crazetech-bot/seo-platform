@extends('layouts.app')

@section('title', 'Rank Tracking — ' . $project->name)

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Rank Tracking</h1>
        <p class="page-subtitle">{{ $project->domain }} — {{ $configCount }} keywords tracked</p>
    </div>
    <div class="flex items-center gap-2">
        <a href="{{ route('rankings.manage', $project) }}" class="btn btn-secondary">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            Manage
        </a>
        <form method="POST" action="{{ route('rankings.track', $project) }}">
            @csrf
            <button type="submit" class="btn btn-primary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                Track Now
            </button>
        </form>
    </div>
</div>

{{-- Summary Stats --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <div class="stat-card">
        <div class="flex items-center gap-3">
            <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-indigo-50">
                <svg class="h-5 w-5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
            </div>
            <div>
                <p class="text-2xl font-bold text-gray-900 tabular-nums">{{ number_format($visibilityScore) }}</p>
                <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider">Visibility Score</p>
            </div>
        </div>
    </div>
    <div class="stat-card">
        <div class="flex items-center gap-3">
            <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-emerald-50">
                <svg class="h-5 w-5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18"/></svg>
            </div>
            <div>
                <p class="text-2xl font-bold text-emerald-600 tabular-nums">{{ $summary['improved'] }}</p>
                <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider">Improved</p>
            </div>
        </div>
    </div>
    <div class="stat-card">
        <div class="flex items-center gap-3">
            <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-rose-50">
                <svg class="h-5 w-5 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>
            </div>
            <div>
                <p class="text-2xl font-bold text-rose-600 tabular-nums">{{ $summary['declined'] }}</p>
                <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider">Declined</p>
            </div>
        </div>
    </div>
    <div class="stat-card">
        <div class="flex items-center gap-3">
            <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-blue-50">
                <svg class="h-5 w-5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            </div>
            <div>
                <p class="text-2xl font-bold text-blue-600 tabular-nums">{{ $summary['top10'] }}</p>
                <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider">Top 10</p>
            </div>
        </div>
    </div>
</div>

{{-- Charts Row --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
    {{-- Visibility Trend --}}
    <div class="card p-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-4">Visibility Score Trend</h3>
        @if(collect($visibilityTrend)->sum('score') > 0)
            <div style="position: relative; height: 220px;">
                <canvas id="visibilityChart"></canvas>
            </div>
        @else
            <div class="flex items-center justify-center h-48 text-sm text-gray-400">
                Track keywords to see visibility trends.
            </div>
        @endif
    </div>

    {{-- Position Distribution --}}
    <div class="card p-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-4">Position Distribution</h3>
        @if(array_sum($distribution['current']) > 0)
            <div style="position: relative; height: 220px;">
                <canvas id="distributionChart"></canvas>
            </div>
        @else
            <div class="flex items-center justify-center h-48 text-sm text-gray-400">
                No ranking data available yet.
            </div>
        @endif
    </div>
</div>

{{-- Top Movers --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
    {{-- Gainers --}}
    <div class="card overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center gap-2">
            <svg class="h-[18px] w-[18px] text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18"/></svg>
            <h2 class="text-sm font-semibold text-gray-700">Top Gainers</h2>
        </div>
        @if($movers['gainers']->isNotEmpty())
        <div class="divide-y divide-gray-100">
            @foreach($movers['gainers'] as $gainer)
            <div class="px-5 py-3 flex items-center justify-between table-row">
                <div class="flex-1 min-w-0">
                    <a href="{{ route('rankings.keyword', [$project, urlencode($gainer->keyword_text)]) }}" class="text-sm font-medium text-gray-900 hover:text-indigo-600 transition-colors">{{ $gainer->keyword_text }}</a>
                </div>
                <div class="flex items-center gap-4 ml-4">
                    <span class="text-sm tabular-nums {{ $gainer->getPositionColor() }} font-bold">{{ $gainer->position ?? '—' }}</span>
                    <span class="inline-flex items-center gap-0.5 text-sm font-semibold text-emerald-600">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18"/></svg>
                        +{{ $gainer->position_change }}
                    </span>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <div class="p-6 text-center text-sm text-gray-400">No gainers today.</div>
        @endif
    </div>

    {{-- Losers --}}
    <div class="card overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center gap-2">
            <svg class="h-[18px] w-[18px] text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>
            <h2 class="text-sm font-semibold text-gray-700">Top Losers</h2>
        </div>
        @if($movers['losers']->isNotEmpty())
        <div class="divide-y divide-gray-100">
            @foreach($movers['losers'] as $loser)
            <div class="px-5 py-3 flex items-center justify-between table-row">
                <div class="flex-1 min-w-0">
                    <a href="{{ route('rankings.keyword', [$project, urlencode($loser->keyword_text)]) }}" class="text-sm font-medium text-gray-900 hover:text-indigo-600 transition-colors">{{ $loser->keyword_text }}</a>
                </div>
                <div class="flex items-center gap-4 ml-4">
                    <span class="text-sm tabular-nums {{ $loser->getPositionColor() }} font-bold">{{ $loser->position ?? '—' }}</span>
                    <span class="inline-flex items-center gap-0.5 text-sm font-semibold text-rose-600">
                        <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3"/></svg>
                        {{ $loser->position_change }}
                    </span>
                </div>
            </div>
            @endforeach
        </div>
        @else
        <div class="p-6 text-center text-sm text-gray-400">No losers today.</div>
        @endif
    </div>
</div>

@if($configCount === 0)
<div class="card empty-state">
    <div class="empty-state-icon">
        <svg class="h-6 w-6 text-indigo-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
    </div>
    <p class="empty-state-title">No keywords being tracked</p>
    <p class="empty-state-text mb-4">Add keywords to start monitoring their positions.</p>
    <a href="{{ route('rankings.manage', $project) }}" class="btn btn-primary">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
        Add Keywords
    </a>
</div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    @if(collect($visibilityTrend)->sum('score') > 0)
    new Chart(document.getElementById('visibilityChart'), {
        type: 'line',
        data: {
            labels: {!! json_encode(array_column($visibilityTrend, 'date')) !!},
            datasets: [{
                label: 'Visibility Score',
                data: {!! json_encode(array_column($visibilityTrend, 'score')) !!},
                borderColor: '#6366f1',
                backgroundColor: 'rgba(99, 102, 241, 0.1)',
                fill: true,
                tension: 0.4,
                pointRadius: 2,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f3f4f6' }, ticks: { font: { size: 11 } } },
                x: { grid: { display: false }, ticks: { font: { size: 10 }, maxTicksLimit: 10 } }
            }
        }
    });
    @endif

    @if(array_sum($distribution['current']) > 0)
    new Chart(document.getElementById('distributionChart'), {
        type: 'bar',
        data: {
            labels: {!! json_encode($distribution['labels']) !!},
            datasets: [{
                label: 'Current',
                data: {!! json_encode(array_values($distribution['current'])) !!},
                backgroundColor: '#6366f1',
                borderRadius: 4,
            }, {
                label: 'Previous',
                data: {!! json_encode(array_values($distribution['previous'])) !!},
                backgroundColor: '#d1d5db',
                borderRadius: 4,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 15, font: { size: 11 } } } },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f3f4f6' }, ticks: { stepSize: 1, font: { size: 11 } } },
                x: { grid: { display: false }, ticks: { font: { size: 11 } } }
            }
        }
    });
    @endif
});
</script>
@endpush
