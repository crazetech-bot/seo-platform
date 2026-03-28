@extends('layouts.app')

@section('title', 'Backlink Overview — ' . $project->name)

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Backlink Overview</h1>
        <p class="page-subtitle">{{ $project->domain }} — backlink profile analysis</p>
    </div>
    <form method="POST" action="{{ route('backlinks.check', $project) }}">
        @csrf
        <button type="submit" class="btn btn-primary">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            Check Health
        </button>
    </form>
</div>

{{-- Summary Stats --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <div class="stat-card">
        <div class="flex items-center gap-3">
            <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-indigo-50">
                <svg class="h-5 w-5 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
            </div>
            <div>
                <p class="text-2xl font-bold text-gray-900 tabular-nums">{{ number_format($profile['total_links']) }}</p>
                <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider">Total Backlinks</p>
            </div>
        </div>
    </div>
    <div class="stat-card">
        <div class="flex items-center gap-3">
            <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-emerald-50">
                <svg class="h-5 w-5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
            </div>
            <div>
                <p class="text-2xl font-bold text-gray-900 tabular-nums">{{ number_format($profile['referring_domains']) }}</p>
                <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider">Referring Domains</p>
            </div>
        </div>
    </div>
    <div class="stat-card">
        <div class="flex items-center gap-3">
            <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-blue-50">
                <svg class="h-5 w-5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
            </div>
            <div>
                <p class="text-2xl font-bold text-gray-900 tabular-nums">{{ $profile['dofollow_ratio'] }}%</p>
                <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider">Dofollow Ratio</p>
            </div>
        </div>
    </div>
    <div class="stat-card">
        <div class="flex items-center gap-3">
            <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-amber-50">
                <svg class="h-5 w-5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
            </div>
            <div>
                <p class="text-2xl font-bold text-gray-900 tabular-nums">{{ $profile['avg_domain_authority'] ?? '—' }}</p>
                <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider">Avg. DA</p>
            </div>
        </div>
    </div>
</div>

{{-- Charts Row --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
    {{-- Growth Trend --}}
    <div class="card p-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-4">Backlink Growth Trend</h3>
        @if(count($growthTrend) > 1)
            <div style="position: relative; height: 220px;">
                <canvas id="growthTrendChart"></canvas>
            </div>
        @else
            <div class="flex items-center justify-center h-48 text-sm text-gray-400">
                Not enough snapshot data yet. Check back after a few days.
            </div>
        @endif
    </div>

    {{-- Link Type Distribution --}}
    <div class="card p-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-4">Link Type Distribution</h3>
        @if(count($linkTypes) > 0)
            <div style="position: relative; height: 220px;">
                <canvas id="linkTypesChart"></canvas>
            </div>
        @else
            <div class="flex items-center justify-center h-48 text-sm text-gray-400">
                No backlink data available.
            </div>
        @endif
    </div>
</div>

{{-- DA Distribution + Status --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
    {{-- DA Distribution --}}
    <div class="card p-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-4">Domain Authority Distribution</h3>
        @if(array_sum($daDistribution) > 0)
            <div style="position: relative; height: 220px;">
                <canvas id="daChart"></canvas>
            </div>
        @else
            <div class="flex items-center justify-center h-48 text-sm text-gray-400">
                No DA data available.
            </div>
        @endif
    </div>

    {{-- Status Distribution --}}
    <div class="card p-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-4">Link Status</h3>
        @if(count($statusDistribution) > 0)
            <div class="space-y-3 mt-2">
                @php $totalStatus = array_sum($statusDistribution); @endphp
                @foreach($statusDistribution as $status => $count)
                    @php
                        $pct = $totalStatus > 0 ? round(($count / $totalStatus) * 100, 1) : 0;
                        $color = match($status) {
                            'active' => 'bg-emerald-500',
                            'lost' => 'bg-rose-500',
                            'broken' => 'bg-amber-500',
                            default => 'bg-gray-400',
                        };
                    @endphp
                    <div>
                        <div class="flex justify-between text-sm mb-1">
                            <span class="font-medium text-gray-700 capitalize">{{ $status }}</span>
                            <span class="text-gray-500 tabular-nums">{{ number_format($count) }} ({{ $pct }}%)</span>
                        </div>
                        <div class="w-full bg-gray-100 rounded-full h-2">
                            <div class="{{ $color }} h-2 rounded-full transition-all duration-500" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="flex items-center justify-center h-48 text-sm text-gray-400">
                No backlink data available.
            </div>
        @endif
    </div>
</div>

{{-- Top Referring Domains --}}
<div class="card overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
        <div class="flex items-center gap-2">
            <svg class="h-[18px] w-[18px] text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9"/></svg>
            <h2 class="text-sm font-semibold text-gray-700">Top Referring Domains</h2>
        </div>
        <a href="{{ route('backlinks.domains', $project) }}" class="text-xs font-medium text-indigo-600 hover:text-indigo-700 transition-colors">View All</a>
    </div>
    @if(count($topDomains) > 0)
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50/80 border-b border-gray-200/60">
                    <th class="th text-left">Domain</th>
                    <th class="th text-center">Links</th>
                    <th class="th text-center">Active</th>
                    <th class="th text-center">Avg DA</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($topDomains as $domain)
                <tr class="table-row">
                    <td class="td font-medium text-gray-900">{{ $domain['source_domain'] }}</td>
                    <td class="td text-center text-gray-600 tabular-nums">{{ $domain['link_count'] }}</td>
                    <td class="td text-center text-gray-600 tabular-nums">{{ $domain['active_count'] }}</td>
                    <td class="td text-center">
                        @if($domain['avg_da'])
                            <span class="badge {{ $domain['avg_da'] >= 50 ? 'badge-success' : ($domain['avg_da'] >= 30 ? 'badge-warning' : 'badge-neutral') }}">
                                {{ number_format($domain['avg_da'], 0) }}
                            </span>
                        @else
                            <span class="text-gray-300">—</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @else
    <div class="empty-state">
        <div class="empty-state-icon">
            <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
        </div>
        <p class="empty-state-title">No backlinks tracked yet</p>
        <p class="empty-state-text">Import backlink data or run a health check to get started.</p>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Growth Trend Chart
    @if(count($growthTrend) > 1)
    new Chart(document.getElementById('growthTrendChart'), {
        type: 'line',
        data: {
            labels: {!! json_encode(array_column($growthTrend, 'date')) !!},
            datasets: [{
                label: 'Total Backlinks',
                data: {!! json_encode(array_column($growthTrend, 'total')) !!},
                borderColor: '#6366f1',
                backgroundColor: 'rgba(99, 102, 241, 0.1)',
                fill: true,
                tension: 0.4,
                pointRadius: 2,
            }, {
                label: 'Referring Domains',
                data: {!! json_encode(array_column($growthTrend, 'referring_domains')) !!},
                borderColor: '#10b981',
                backgroundColor: 'transparent',
                borderDash: [5, 5],
                tension: 0.4,
                pointRadius: 2,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 15, font: { size: 11 } } } },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f3f4f6' }, ticks: { font: { size: 11 } } },
                x: { grid: { display: false }, ticks: { font: { size: 10 }, maxTicksLimit: 10 } }
            }
        }
    });
    @endif

    // Link Types Doughnut
    @if(count($linkTypes) > 0)
    new Chart(document.getElementById('linkTypesChart'), {
        type: 'doughnut',
        data: {
            labels: {!! json_encode(array_map(fn($t) => ucfirst($t['type']), $linkTypes)) !!},
            datasets: [{
                data: {!! json_encode(array_column($linkTypes, 'count')) !!},
                backgroundColor: ['#6366f1', '#f59e0b', '#8b5cf6', '#ec4899'],
                borderWidth: 0,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '60%',
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 15, font: { size: 11 } } } }
        }
    });
    @endif

    // DA Distribution Bar Chart
    @if(array_sum($daDistribution) > 0)
    new Chart(document.getElementById('daChart'), {
        type: 'bar',
        data: {
            labels: {!! json_encode(array_keys($daDistribution)) !!},
            datasets: [{
                label: 'Backlinks',
                data: {!! json_encode(array_values($daDistribution)) !!},
                backgroundColor: '#6366f1',
                borderRadius: 4,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, grid: { color: '#f3f4f6' }, ticks: { font: { size: 11 } } },
                x: { grid: { display: false }, ticks: { font: { size: 10 } } }
            }
        }
    });
    @endif
});
</script>
@endpush
