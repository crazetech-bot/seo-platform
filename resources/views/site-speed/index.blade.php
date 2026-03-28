@extends('layouts.app')

@section('title', 'Site Speed — ' . $project->name)

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Site Speed & Core Web Vitals</h1>
        <p class="page-subtitle">{{ $project->domain }}</p>
        @if($lastSync)
            <p class="text-xs text-gray-400 mt-1">Last tested {{ $lastSync->completed_at->diffForHumans() }}</p>
        @endif
    </div>
    <div class="flex items-center gap-3">
        {{-- Strategy toggle --}}
        <nav class="tab-nav">
            <a href="{{ route('site-speed.index', [$project, 'strategy' => 'mobile']) }}"
               class="tab-link {{ $strategy === 'mobile' ? 'active' : '' }}">
                <svg class="inline h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                Mobile
            </a>
            <a href="{{ route('site-speed.index', [$project, 'strategy' => 'desktop']) }}"
               class="tab-link {{ $strategy === 'desktop' ? 'active' : '' }}">
                <svg class="inline h-4 w-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                Desktop
            </a>
        </nav>
        {{-- Test All --}}
        @if($pageCount > 0)
        <form method="POST" action="{{ route('site-speed.testAll', $project) }}">
            @csrf
            <button type="submit" class="btn btn-primary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z"/></svg>
                Test All Pages
            </button>
        </form>
        @endif
    </div>
</div>

{{-- Quick Test URL --}}
<div class="card p-4 mb-6">
    <form method="POST" action="{{ route('site-speed.test', $project) }}" class="flex items-center gap-3">
        @csrf
        <input type="hidden" name="strategy" value="{{ $strategy }}">
        <div class="flex-1">
            <input type="url" name="url" placeholder="Enter URL to test (e.g., https://{{ $project->domain }}/)" value="{{ old('url') }}"
                   class="form-input" required>
        </div>
        <button type="submit" class="btn btn-secondary">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
            Run Test
        </button>
    </form>
</div>

@if($stats['total_pages'] === 0)
    <div class="card empty-state">
        <div class="empty-state-icon">
            <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 13.5l10.5-11.25L12 10.5h8.25L9.75 21.75 12 13.5H3.75z"/></svg>
        </div>
        <p class="empty-state-title">No speed test results yet</p>
        <p class="empty-state-text mb-4">Test a URL above or add pages to monitor.</p>
        <a href="{{ route('site-speed.manage', $project) }}" class="btn btn-primary">
            Manage Pages
        </a>
    </div>
@else

{{-- Summary Stats --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    {{-- Performance Score --}}
    <div class="stat-card">
        <div class="flex items-center gap-3">
            <div class="relative flex items-center justify-center w-14 h-14">
                <svg viewBox="0 0 36 36" class="w-14 h-14 transform -rotate-90">
                    <path d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"
                          fill="none" stroke="#e5e7eb" stroke-width="3"/>
                    <path d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"
                          fill="none"
                          stroke="{{ $stats['avg_score'] >= 90 ? '#059669' : ($stats['avg_score'] >= 50 ? '#d97706' : '#e11d48') }}"
                          stroke-width="3"
                          stroke-dasharray="{{ $stats['avg_score'] }}, 100"/>
                </svg>
                <span class="absolute text-lg font-bold {{ $stats['avg_score'] >= 90 ? 'text-emerald-600' : ($stats['avg_score'] >= 50 ? 'text-amber-600' : 'text-rose-600') }}">
                    {{ $stats['avg_score'] }}
                </span>
            </div>
            <div>
                <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider">Performance</p>
                <p class="text-xs text-gray-400">{{ $stats['total_pages'] }} pages</p>
            </div>
        </div>
    </div>

    {{-- LCP --}}
    <div class="stat-card">
        <div class="flex items-center gap-3">
            @php $lcpStatus = $stats['avg_lcp'] !== null ? ($stats['avg_lcp'] <= 2500 ? 'good' : ($stats['avg_lcp'] <= 4000 ? 'needs-improvement' : 'poor')) : 'unknown'; @endphp
            <div class="flex items-center justify-center w-10 h-10 rounded-xl {{ \App\Models\SiteSpeedResult::ratingBadgeClass($lcpStatus) }}">
                <span class="text-sm font-bold">L</span>
            </div>
            <div>
                <p class="text-xl font-bold text-gray-900 tabular-nums">
                    {{ $stats['avg_lcp'] !== null ? ($stats['avg_lcp'] >= 1000 ? number_format($stats['avg_lcp'] / 1000, 1) . 's' : round($stats['avg_lcp']) . 'ms') : '—' }}
                </p>
                <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider">LCP</p>
            </div>
        </div>
    </div>

    {{-- INP --}}
    <div class="stat-card">
        <div class="flex items-center gap-3">
            @php $inpStatus = $stats['avg_inp'] !== null ? ($stats['avg_inp'] <= 200 ? 'good' : ($stats['avg_inp'] <= 500 ? 'needs-improvement' : 'poor')) : 'unknown'; @endphp
            <div class="flex items-center justify-center w-10 h-10 rounded-xl {{ \App\Models\SiteSpeedResult::ratingBadgeClass($inpStatus) }}">
                <span class="text-sm font-bold">I</span>
            </div>
            <div>
                <p class="text-xl font-bold text-gray-900 tabular-nums">
                    {{ $stats['avg_inp'] !== null ? round($stats['avg_inp']) . 'ms' : '—' }}
                </p>
                <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider">INP</p>
            </div>
        </div>
    </div>

    {{-- CLS --}}
    <div class="stat-card">
        <div class="flex items-center gap-3">
            @php $clsStatus = $stats['avg_cls'] !== null ? ($stats['avg_cls'] <= 0.1 ? 'good' : ($stats['avg_cls'] <= 0.25 ? 'needs-improvement' : 'poor')) : 'unknown'; @endphp
            <div class="flex items-center justify-center w-10 h-10 rounded-xl {{ \App\Models\SiteSpeedResult::ratingBadgeClass($clsStatus) }}">
                <span class="text-sm font-bold">C</span>
            </div>
            <div>
                <p class="text-xl font-bold text-gray-900 tabular-nums">
                    {{ $stats['avg_cls'] !== null ? number_format($stats['avg_cls'], 3) : '—' }}
                </p>
                <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider">CLS</p>
            </div>
        </div>
    </div>
</div>

{{-- Charts Row --}}
<div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
    {{-- Score Trend --}}
    <div class="card p-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-4">Performance Score Trend</h3>
        @if(count($scoreTrend) > 1)
            <div style="position: relative; height: 220px;">
                <canvas id="scoreTrendChart"></canvas>
            </div>
        @else
            <div class="flex items-center justify-center h-48 text-sm text-gray-400">Run more tests to see trends.</div>
        @endif
    </div>

    {{-- CWV Distribution --}}
    <div class="card p-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-4">Core Web Vitals Assessment</h3>
        @php $total = $stats['total_pages']; @endphp
        @if($total > 0)
        <div class="space-y-5 mt-2">
            @foreach(['lcp' => 'LCP', 'inp' => 'INP', 'cls' => 'CLS'] as $key => $label)
            @php
                $good = $cwvDistribution[$key]['good'] ?? 0;
                $mid = $cwvDistribution[$key]['needs-improvement'] ?? 0;
                $poor = $cwvDistribution[$key]['poor'] ?? 0;
                $sum = $good + $mid + $poor;
            @endphp
            <div>
                <div class="flex justify-between text-xs mb-1.5">
                    <span class="font-medium text-gray-700">{{ $label }}</span>
                    <span class="text-gray-400">{{ $good }}/{{ $sum }} good</span>
                </div>
                @if($sum > 0)
                <div class="flex rounded-full overflow-hidden h-3 bg-gray-100">
                    @if($good > 0)<div class="bg-emerald-500" style="width: {{ ($good / $sum) * 100 }}%"></div>@endif
                    @if($mid > 0)<div class="bg-amber-400" style="width: {{ ($mid / $sum) * 100 }}%"></div>@endif
                    @if($poor > 0)<div class="bg-rose-500" style="width: {{ ($poor / $sum) * 100 }}%"></div>@endif
                </div>
                @endif
            </div>
            @endforeach
            <div class="flex items-center gap-4 text-[10px] text-gray-500 pt-1">
                <span><span class="inline-block w-2 h-2 rounded-full bg-emerald-500 mr-1"></span>Good</span>
                <span><span class="inline-block w-2 h-2 rounded-full bg-amber-400 mr-1"></span>Needs Improvement</span>
                <span><span class="inline-block w-2 h-2 rounded-full bg-rose-500 mr-1"></span>Poor</span>
            </div>
        </div>
        @else
            <div class="flex items-center justify-center h-48 text-sm text-gray-400">No data yet.</div>
        @endif
    </div>
</div>

{{-- Recent Results --}}
<div class="card overflow-hidden mb-6">
    <div class="px-5 py-4 flex items-center justify-between">
        <h3 class="text-sm font-semibold text-gray-700">Page Results ({{ ucfirst($strategy) }})</h3>
        <a href="{{ route('site-speed.pages', [$project, 'strategy' => $strategy]) }}" class="text-xs text-indigo-600 hover:text-indigo-700 font-medium">View all &rarr;</a>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-t border-gray-100 bg-gray-50/50">
                    <th class="th text-left">URL</th>
                    <th class="th text-center">Score</th>
                    <th class="th text-right">LCP</th>
                    <th class="th text-right">INP</th>
                    <th class="th text-right">CLS</th>
                    <th class="th text-right">Tested</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($latestResults->take(10) as $result)
                <tr class="table-row">
                    <td class="td">
                        <a href="{{ route('site-speed.show', [$project, 'url' => urlencode($result->url), 'strategy' => $strategy]) }}"
                           class="text-indigo-600 hover:text-indigo-700 font-medium truncate block max-w-[300px]" title="{{ $result->url }}">
                            {{ str_replace(['https://', 'http://'], '', $result->url) }}
                        </a>
                    </td>
                    <td class="td text-center">
                        <span class="inline-flex items-center justify-center w-10 h-10 rounded-full text-sm font-bold {{ $result->getScoreBgColor() }} {{ $result->getScoreColor() }} border">
                            {{ $result->performance_score }}
                        </span>
                    </td>
                    <td class="td text-right tabular-nums">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full {{ str_replace(['bg-emerald-100 text-emerald-700', 'bg-amber-100 text-amber-700', 'bg-rose-100 text-rose-700', 'bg-gray-100 text-gray-500'], ['bg-emerald-500', 'bg-amber-400', 'bg-rose-500', 'bg-gray-300'], \App\Models\SiteSpeedResult::ratingBadgeClass($result->getLcpStatus())) }}"></span>
                            {{ $result->formatLcp() }}
                        </span>
                    </td>
                    <td class="td text-right tabular-nums">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full {{ str_replace(['bg-emerald-100 text-emerald-700', 'bg-amber-100 text-amber-700', 'bg-rose-100 text-rose-700', 'bg-gray-100 text-gray-500'], ['bg-emerald-500', 'bg-amber-400', 'bg-rose-500', 'bg-gray-300'], \App\Models\SiteSpeedResult::ratingBadgeClass($result->getInpStatus())) }}"></span>
                            {{ $result->formatInp() }}
                        </span>
                    </td>
                    <td class="td text-right tabular-nums">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full {{ str_replace(['bg-emerald-100 text-emerald-700', 'bg-amber-100 text-amber-700', 'bg-rose-100 text-rose-700', 'bg-gray-100 text-gray-500'], ['bg-emerald-500', 'bg-amber-400', 'bg-rose-500', 'bg-gray-300'], \App\Models\SiteSpeedResult::ratingBadgeClass($result->getClsStatus())) }}"></span>
                            {{ $result->formatCls() }}
                        </span>
                    </td>
                    <td class="td text-right text-gray-400 text-xs">{{ $result->tested_at->diffForHumans() }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Top Opportunities --}}
@if(count($opportunities) > 0)
<div class="card overflow-hidden mb-6">
    <div class="px-5 py-4">
        <h3 class="text-sm font-semibold text-gray-700">Top Optimization Opportunities</h3>
        <p class="text-xs text-gray-400 mt-0.5">Most common issues across all tested pages</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-t border-gray-100 bg-gray-50/50">
                    <th class="th text-left">Opportunity</th>
                    <th class="th text-right">Pages Affected</th>
                    <th class="th text-right">Avg Savings</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach(array_slice($opportunities, 0, 8) as $opp)
                <tr class="table-row">
                    <td class="td font-medium text-gray-900">{{ $opp['title'] }}</td>
                    <td class="td text-right tabular-nums text-gray-600">{{ $opp['count'] }}</td>
                    <td class="td text-right tabular-nums text-gray-600">
                        @if($opp['count'] > 0)
                            {{ number_format($opp['total_savings_ms'] / $opp['count']) }} ms
                        @else
                            —
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    @if(count($scoreTrend) > 1)
    new Chart(document.getElementById('scoreTrendChart'), {
        type: 'line',
        data: {
            labels: {!! json_encode(array_map(fn($r) => \Carbon\Carbon::parse($r['date'])->format('M j'), $scoreTrend)) !!},
            datasets: [{
                label: 'Performance Score',
                data: {!! json_encode(array_column($scoreTrend, 'score')) !!},
                borderColor: '#6366f1',
                backgroundColor: 'rgba(99, 102, 241, 0.08)',
                fill: true,
                tension: 0.3,
                pointRadius: 3,
                pointHoverRadius: 5,
                borderWidth: 2,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    min: 0, max: 100,
                    grid: { color: '#f3f4f6' },
                    ticks: { font: { size: 11 }, color: '#9ca3af', callback: v => v + '%' }
                },
                x: { grid: { display: false }, ticks: { font: { size: 10 }, color: '#9ca3af' } }
            }
        }
    });
    @endif
});
</script>
@endpush
