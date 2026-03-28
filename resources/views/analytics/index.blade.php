@extends('layouts.app')

@section('title', 'Analytics — ' . $project->name)

@section('content')
<div class="mb-6">
    <div class="flex items-center justify-between">
        <div>
            <h1 class="page-title">Analytics Dashboard</h1>
            <p class="page-subtitle">{{ $project->domain }} — GA4 traffic data</p>
        </div>
        <div class="flex items-center gap-3">
            {{-- Period Selector --}}
            <div class="tab-nav">
                <a href="{{ route('analytics.index', [$project, 'days' => 7]) }}"
                   class="tab-link {{ $days === 7 ? 'active' : '' }}">7d</a>
                <a href="{{ route('analytics.index', [$project, 'days' => 30]) }}"
                   class="tab-link {{ $days === 30 ? 'active' : '' }}">30d</a>
                <a href="{{ route('analytics.index', [$project, 'days' => 90]) }}"
                   class="tab-link {{ $days === 90 ? 'active' : '' }}">90d</a>
            </div>

            {{-- Sync Button --}}
            <form method="POST" action="{{ route('analytics.sync', $project) }}">
                @csrf
                <button type="submit" class="btn btn-primary">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Sync GA4
                </button>
            </form>
        </div>
    </div>
    @if($lastSync)
        <p class="text-xs text-gray-400 mt-2">Last synced: {{ $lastSync->completed_at->diffForHumans() }} ({{ number_format($lastSync->rows_stored) }} rows)</p>
    @endif
</div>

@if(!$project->ga_property_id)
    {{-- Setup Prompt --}}
    <div class="empty-state">
        <svg class="empty-state-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
        </svg>
        <h3 class="empty-state-title">Connect Google Analytics 4</h3>
        <p class="empty-state-text">
            Link your GA4 property to view traffic data, top pages, and traffic sources directly in your SEO dashboard.
        </p>
        <a href="{{ route('analytics.settings', $project) }}" class="btn btn-primary">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.066c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.066-2.573c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            Configure GA4 Property
        </a>
    </div>
@elseif($trafficTrend->isEmpty())
    {{-- No Data Yet --}}
    <div class="empty-state">
        <svg class="empty-state-icon" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
            <path stroke-linecap="round" stroke-linejoin="round" d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"/>
        </svg>
        <h3 class="empty-state-title">No Analytics Data Yet</h3>
        <p class="empty-state-text">
            GA4 property <strong>{{ $project->ga_property_id }}</strong> is connected. Click "Sync GA4" to pull your traffic data.
        </p>
        <form method="POST" action="{{ route('analytics.sync', $project) }}">
            @csrf
            <button type="submit" class="btn btn-primary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                Sync GA4 Data Now
            </button>
        </form>
    </div>
@else
    {{-- Summary Stats --}}
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
        <div class="stat-card">
            <p class="text-2xl font-bold text-gray-900 tabular-nums">{{ number_format($summary['sessions']) }}</p>
            <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Sessions</p>
        </div>
        <div class="stat-card">
            <p class="text-2xl font-bold text-gray-900 tabular-nums">{{ number_format($summary['users']) }}</p>
            <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Users</p>
        </div>
        <div class="stat-card">
            <p class="text-2xl font-bold text-gray-900 tabular-nums">{{ number_format($summary['page_views']) }}</p>
            <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Page Views</p>
        </div>
        <div class="stat-card">
            <p class="text-2xl font-bold text-gray-900 tabular-nums">{{ $summary['bounce_rate'] !== null ? number_format($summary['bounce_rate'], 1) . '%' : '—' }}</p>
            <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Bounce Rate</p>
        </div>
        <div class="stat-card">
            <p class="text-2xl font-bold text-gray-900 tabular-nums">
                @if($summary['avg_session_duration'] !== null)
                    {{ gmdate('i:s', (int) $summary['avg_session_duration']) }}
                @else
                    —
                @endif
            </p>
            <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Avg. Duration</p>
        </div>
        <div class="stat-card">
            <p class="text-2xl font-bold text-gray-900 tabular-nums">{{ number_format($summary['conversions']) }}</p>
            <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Conversions</p>
        </div>
    </div>

    {{-- Traffic Trend Chart --}}
    <div class="card p-5 mb-6">
        <h3 class="text-sm font-semibold text-gray-700 mb-4">Traffic Trend</h3>
        <div style="position: relative; height: 280px;">
            <canvas id="trafficTrendChart"></canvas>
        </div>
    </div>

    {{-- Two Column: Traffic Sources + Top Pages --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
        {{-- Traffic Sources --}}
        <div class="card p-5">
            <h3 class="text-sm font-semibold text-gray-700 mb-4">Traffic Sources</h3>
            @if($trafficSources->count() > 0)
                <div style="position: relative; height: 220px;">
                    <canvas id="trafficSourcesChart"></canvas>
                </div>
            @else
                <div class="flex items-center justify-center h-48 text-sm text-gray-400">No traffic source data available.</div>
            @endif
        </div>

        {{-- Top Pages --}}
        <div class="card overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100">
                <h3 class="text-sm font-semibold text-gray-700">Top Pages</h3>
            </div>
            @if($topPages->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50/80 border-b border-gray-200/60">
                            <th class="th text-left">Page</th>
                            <th class="th text-right">Sessions</th>
                            <th class="th text-right">Views</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($topPages as $page)
                        <tr class="table-row">
                            <td class="td">
                                <div class="truncate max-w-[280px] text-gray-900 font-medium" title="{{ $page->page_path }}">{{ $page->page_path }}</div>
                                @if($page->page_title)
                                    <div class="truncate max-w-[280px] text-xs text-gray-400">{{ $page->page_title }}</div>
                                @endif
                            </td>
                            <td class="td text-right text-gray-600 tabular-nums">{{ number_format($page->sessions) }}</td>
                            <td class="td text-right text-gray-600 tabular-nums">{{ number_format($page->page_views) }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
                <div class="p-8 text-center text-sm text-gray-400">No page data available.</div>
            @endif
        </div>
    </div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    @if($project->ga_property_id && $trafficTrend->count() > 0)
    // Traffic Trend Line Chart
    new Chart(document.getElementById('trafficTrendChart'), {
        type: 'line',
        data: {
            labels: {!! json_encode($trafficTrend->pluck('date')->map(fn($d) => $d->format('M j'))) !!},
            datasets: [{
                label: 'Sessions',
                data: {!! json_encode($trafficTrend->pluck('sessions')) !!},
                borderColor: '#6366f1',
                backgroundColor: 'rgba(99, 102, 241, 0.08)',
                fill: true,
                tension: 0.4,
                pointRadius: 2,
                borderWidth: 2,
            }, {
                label: 'Users',
                data: {!! json_encode($trafficTrend->pluck('users')) !!},
                borderColor: '#10b981',
                backgroundColor: 'transparent',
                borderDash: [5, 5],
                tension: 0.4,
                pointRadius: 2,
                borderWidth: 2,
            }, {
                label: 'Page Views',
                data: {!! json_encode($trafficTrend->pluck('page_views')) !!},
                borderColor: '#f59e0b',
                backgroundColor: 'transparent',
                borderDash: [2, 2],
                tension: 0.4,
                pointRadius: 1,
                borderWidth: 1.5,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 15, font: { size: 11 } } } },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f3f4f6' }, ticks: { font: { size: 11 } } },
                x: { grid: { display: false }, ticks: { font: { size: 10 }, maxTicksLimit: 15 } }
            }
        }
    });

    @if($trafficSources->count() > 0)
    // Traffic Sources Doughnut
    new Chart(document.getElementById('trafficSourcesChart'), {
        type: 'doughnut',
        data: {
            labels: {!! json_encode($trafficSources->map(fn($s) => $s->source . ' / ' . $s->medium)) !!},
            datasets: [{
                data: {!! json_encode($trafficSources->pluck('sessions')) !!},
                backgroundColor: ['#6366f1', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6', '#ec4899', '#14b8a6', '#f97316', '#64748b', '#06b6d4'],
                borderWidth: 0,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '60%',
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 10, padding: 10, font: { size: 10 } } } }
        }
    });
    @endif
    @endif
});
</script>
@endpush
