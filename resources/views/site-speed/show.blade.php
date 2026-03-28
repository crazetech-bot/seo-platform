@extends('layouts.app')

@section('title', 'Page Speed — ' . $url)

@section('content')
<div class="mb-6">
    <div class="flex items-center gap-2 text-sm text-gray-400 mb-2">
        <a href="{{ route('site-speed.pages', [$project, 'strategy' => $strategy]) }}" class="hover:text-indigo-600">Page Results</a>
        <span>/</span>
        <span class="text-gray-600 truncate max-w-[400px]">{{ str_replace(['https://', 'http://'], '', $url) }}</span>
    </div>
    <div class="flex items-center justify-between">
        <h1 class="page-title truncate max-w-[500px]" title="{{ $url }}">{{ str_replace(['https://', 'http://'], '', $url) }}</h1>
        <div class="flex items-center gap-3">
            <nav class="tab-nav">
                <a href="{{ route('site-speed.show', [$project, 'url' => urlencode($url), 'strategy' => 'mobile']) }}"
                   class="tab-link {{ $strategy === 'mobile' ? 'active' : '' }}">
                    Mobile
                </a>
                <a href="{{ route('site-speed.show', [$project, 'url' => urlencode($url), 'strategy' => 'desktop']) }}"
                   class="tab-link {{ $strategy === 'desktop' ? 'active' : '' }}">
                    Desktop
                </a>
            </nav>
            <form method="POST" action="{{ route('site-speed.test', $project) }}">
                @csrf
                <input type="hidden" name="url" value="{{ $url }}">
                <input type="hidden" name="strategy" value="{{ $strategy }}">
                <button type="submit" class="btn btn-secondary btn-sm">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Re-test
                </button>
            </form>
        </div>
    </div>
</div>

@if(!$currentResult)
    <div class="card empty-state">
        <p class="empty-state-title">No test results for this URL yet</p>
    </div>
@else

{{-- Score + CWV Row --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    {{-- Score --}}
    <div class="stat-card flex items-center justify-center">
        <div class="text-center">
            <div class="relative inline-flex items-center justify-center w-20 h-20 mb-2">
                <svg viewBox="0 0 36 36" class="w-20 h-20 transform -rotate-90">
                    <path d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"
                          fill="none" stroke="#e5e7eb" stroke-width="2.5"/>
                    <path d="M18 2.0845 a 15.9155 15.9155 0 0 1 0 31.831 a 15.9155 15.9155 0 0 1 0 -31.831"
                          fill="none" stroke="{{ $currentResult->getScoreRingColor() }}" stroke-width="2.5"
                          stroke-dasharray="{{ $currentResult->performance_score }}, 100"/>
                </svg>
                <span class="absolute text-2xl font-bold {{ $currentResult->getScoreColor() }}">{{ $currentResult->performance_score }}</span>
            </div>
            <p class="text-xs font-medium text-gray-500 uppercase">Performance</p>
        </div>
    </div>

    {{-- LCP --}}
    <div class="stat-card">
        <p class="text-xs font-medium text-gray-500 uppercase mb-2">Largest Contentful Paint</p>
        <p class="text-2xl font-bold text-gray-900 tabular-nums mb-1">{{ $currentResult->formatLcp() }}</p>
        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ \App\Models\SiteSpeedResult::ratingBadgeClass($currentResult->getLcpStatus()) }}">
            {{ \App\Models\SiteSpeedResult::ratingLabel($currentResult->getLcpStatus()) }}
        </span>
        <p class="text-[10px] text-gray-400 mt-2">Good: &lt; 2.5s</p>
    </div>

    {{-- INP --}}
    <div class="stat-card">
        <p class="text-xs font-medium text-gray-500 uppercase mb-2">Interaction to Next Paint</p>
        <p class="text-2xl font-bold text-gray-900 tabular-nums mb-1">{{ $currentResult->formatInp() }}</p>
        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ \App\Models\SiteSpeedResult::ratingBadgeClass($currentResult->getInpStatus()) }}">
            {{ \App\Models\SiteSpeedResult::ratingLabel($currentResult->getInpStatus()) }}
        </span>
        <p class="text-[10px] text-gray-400 mt-2">Good: &lt; 200ms</p>
    </div>

    {{-- CLS --}}
    <div class="stat-card">
        <p class="text-xs font-medium text-gray-500 uppercase mb-2">Cumulative Layout Shift</p>
        <p class="text-2xl font-bold text-gray-900 tabular-nums mb-1">{{ $currentResult->formatCls() }}</p>
        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium {{ \App\Models\SiteSpeedResult::ratingBadgeClass($currentResult->getClsStatus()) }}">
            {{ \App\Models\SiteSpeedResult::ratingLabel($currentResult->getClsStatus()) }}
        </span>
        <p class="text-[10px] text-gray-400 mt-2">Good: &lt; 0.1</p>
    </div>
</div>

{{-- Additional Metrics --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <div class="stat-card">
        <p class="text-[11px] font-medium text-gray-500 uppercase mb-1">First Contentful Paint</p>
        <p class="text-lg font-bold text-gray-900 tabular-nums">{{ $currentResult->formatFcp() }}</p>
    </div>
    <div class="stat-card">
        <p class="text-[11px] font-medium text-gray-500 uppercase mb-1">Speed Index</p>
        <p class="text-lg font-bold text-gray-900 tabular-nums">{{ $currentResult->formatSi() }}</p>
    </div>
    <div class="stat-card">
        <p class="text-[11px] font-medium text-gray-500 uppercase mb-1">Time to First Byte</p>
        <p class="text-lg font-bold text-gray-900 tabular-nums">{{ $currentResult->formatTtfb() }}</p>
    </div>
    <div class="stat-card">
        <p class="text-[11px] font-medium text-gray-500 uppercase mb-1">Total Blocking Time</p>
        <p class="text-lg font-bold text-gray-900 tabular-nums">{{ $currentResult->formatTbt() }}</p>
    </div>
</div>

{{-- Trend Chart --}}
@php
    $mobileHistory = $history->where('strategy', 'mobile')->values();
    $desktopHistory = $history->where('strategy', 'desktop')->values();
@endphp
@if($history->count() > 1)
<div class="card p-5 mb-6">
    <h3 class="text-sm font-semibold text-gray-700 mb-4">Score History</h3>
    <div style="position: relative; height: 200px;">
        <canvas id="pageHistoryChart"></canvas>
    </div>
</div>
@endif

{{-- Opportunities --}}
@if(!empty($currentResult->opportunities))
<div class="card overflow-hidden mb-6">
    <div class="px-5 py-4">
        <h3 class="text-sm font-semibold text-gray-700">Opportunities</h3>
        <p class="text-xs text-gray-400 mt-0.5">Improvements that could speed up page load</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-t border-gray-100 bg-gray-50/50">
                    <th class="th text-left">Opportunity</th>
                    <th class="th text-right">Est. Savings</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($currentResult->opportunities as $opp)
                <tr class="table-row">
                    <td class="td">
                        <p class="font-medium text-gray-900">{{ $opp['title'] ?? 'Unknown' }}</p>
                    </td>
                    <td class="td text-right tabular-nums text-gray-600">
                        @if(($opp['savings_ms'] ?? 0) > 0)
                            {{ $opp['savings_ms'] >= 1000 ? number_format($opp['savings_ms'] / 1000, 1) . ' s' : $opp['savings_ms'] . ' ms' }}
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

{{-- Diagnostics --}}
@if(!empty($currentResult->diagnostics))
<div class="card overflow-hidden mb-6">
    <div class="px-5 py-4">
        <h3 class="text-sm font-semibold text-gray-700">Diagnostics</h3>
    </div>
    <div class="divide-y divide-gray-100">
        @foreach($currentResult->diagnostics as $diag)
        <div class="px-5 py-3 hover:bg-gray-50/50">
            <p class="text-sm font-medium text-gray-900">{{ $diag['title'] ?? '' }}</p>
            @if(!empty($diag['displayValue']))
                <p class="text-xs text-gray-500 mt-0.5">{{ $diag['displayValue'] }}</p>
            @endif
        </div>
        @endforeach
    </div>
</div>
@endif

<p class="text-xs text-gray-400 mb-6">Tested {{ $currentResult->tested_at->format('M j, Y \a\t H:i') }} ({{ ucfirst($currentResult->strategy) }})</p>

@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    @if($history->count() > 1)
    @php
        $mobileData = $mobileHistory->map(fn($r) => ['x' => $r->tested_at->format('M j H:i'), 'y' => $r->performance_score]);
        $desktopData = $desktopHistory->map(fn($r) => ['x' => $r->tested_at->format('M j H:i'), 'y' => $r->performance_score]);
        $allLabels = $history->pluck('tested_at')->map(fn($d) => $d->format('M j H:i'))->unique()->values();
    @endphp

    new Chart(document.getElementById('pageHistoryChart'), {
        type: 'line',
        data: {
            labels: {!! json_encode($allLabels) !!},
            datasets: [
                @if($mobileHistory->count() > 0)
                {
                    label: 'Mobile',
                    data: {!! json_encode($mobileData) !!},
                    borderColor: '#6366f1',
                    backgroundColor: 'rgba(99, 102, 241, 0.08)',
                    fill: false,
                    tension: 0.3,
                    pointRadius: 3,
                    borderWidth: 2,
                },
                @endif
                @if($desktopHistory->count() > 0)
                {
                    label: 'Desktop',
                    data: {!! json_encode($desktopData) !!},
                    borderColor: '#10b981',
                    backgroundColor: 'rgba(16, 185, 129, 0.08)',
                    fill: false,
                    tension: 0.3,
                    pointRadius: 3,
                    borderWidth: 2,
                },
                @endif
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12, padding: 15 } } },
            scales: {
                y: { min: 0, max: 100, grid: { color: '#f3f4f6' }, ticks: { callback: v => v + '%' } },
                x: { grid: { display: false }, ticks: { maxTicksLimit: 8, font: { size: 10 } } }
            }
        }
    });
    @endif
});
</script>
@endpush
