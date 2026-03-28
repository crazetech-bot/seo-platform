@extends('layouts.app')

@section('title', 'Performance on Search results — ' . $project->name)

@push('styles')
<style>
    .gsc-card { background: white; border-radius: 8px; border: 1px solid #dadce0; }
    .gsc-header { color: #202124; font-size: 20px; font-weight: 400; font-family: 'Google Sans', 'Inter', sans-serif; }
    .gsc-period-btn { font-size: 13px; padding: 5px 14px; border: 1px solid #dadce0; font-weight: 500; transition: all 0.15s; background: white; color: #3c4043; border-radius: 4px; }
    .gsc-period-btn:hover { background: #f1f3f4; }
    .gsc-period-btn.active { background: #e8f0fe; color: #1a73e8; border-color: #1a73e8; }
    .gsc-metric-box { border-radius: 8px; padding: 14px 20px; cursor: pointer; transition: all 0.15s; }
    .gsc-metric-box.active { box-shadow: 0 1px 3px rgba(0,0,0,0.12); }
    .gsc-metric-label { font-size: 12px; font-weight: 500; display: flex; align-items: center; gap: 6px; }
    .gsc-metric-value { font-size: 32px; font-weight: 400; font-family: 'Google Sans', 'Inter', sans-serif; margin-top: 2px; }
    .gsc-metric-label .gsc-check { width: 14px; height: 14px; border-radius: 3px; border: 2px solid; display: inline-flex; align-items: center; justify-content: center; }
    .gsc-metric-label .gsc-check svg { display: none; }
    .gsc-metric-box.active .gsc-check svg { display: block; }
    .gsc-tab { font-size: 13px; font-weight: 600; padding: 12px 24px; text-transform: uppercase; letter-spacing: 0.5px; color: #5f6368; border-bottom: 3px solid transparent; transition: all 0.15s; }
    .gsc-tab:hover { color: #202124; background: #f8f9fa; }
    .gsc-tab.active { color: #1a73e8; border-bottom-color: #1a73e8; }
    .gsc-table th { font-size: 12px; font-weight: 400; color: #5f6368; padding: 10px 16px; border-bottom: 1px solid #dadce0; }
    .gsc-table td { font-size: 13px; color: #202124; padding: 12px 16px; border-bottom: 1px solid #e8eaed; }
    .gsc-table tr:hover { background: #f8f9fa; }
    .gsc-table tr:last-child td { border-bottom: none; }

    /* Metric colors */
    .gsc-clicks { background: #4285f4; }
    .gsc-clicks-bg { background: rgba(66, 133, 244, 0.08); }
    .gsc-impressions { background: #5e35b1; }
    .gsc-impressions-bg { background: rgba(94, 53, 177, 0.08); }
    .gsc-ctr-bg { background: rgba(1, 135, 95, 0.08); }
    .gsc-position-bg { background: rgba(232, 113, 10, 0.08); }
</style>
@endpush

@section('content')
<div class="mb-5">
    <div class="flex items-center justify-between">
        <h1 class="gsc-header">Performance on Search results</h1>
        <div class="flex items-center gap-2">
            @if($lastSync)
                <span class="text-xs text-gray-400">Last update: {{ $lastSync->completed_at->diffForHumans() }}</span>
            @endif
            {{-- Export placeholder --}}
            <form method="POST" action="{{ route('search-console.sync', $project) }}">
                @csrf
                <input type="hidden" name="days" value="{{ $days }}">
                <button type="submit" class="btn btn-secondary btn-sm">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Sync
                </button>
            </form>
        </div>
    </div>
</div>

{{-- Period selector --}}
<div class="flex items-center gap-2 mb-5">
    <a href="{{ route('search-console.performance', [$project, 'days' => 1, 'tab' => $tab]) }}" class="gsc-period-btn {{ $days === 1 ? 'active' : '' }}">24 hours</a>
    <a href="{{ route('search-console.performance', [$project, 'days' => 7, 'tab' => $tab]) }}" class="gsc-period-btn {{ $days === 7 ? 'active' : '' }}">7 days</a>
    <a href="{{ route('search-console.performance', [$project, 'days' => 28, 'tab' => $tab]) }}" class="gsc-period-btn {{ $days === 28 ? 'active' : '' }}">28 days</a>
    <a href="{{ route('search-console.performance', [$project, 'days' => 90, 'tab' => $tab]) }}" class="gsc-period-btn {{ $days === 90 ? 'active' : '' }}">3 months</a>
    <span class="mx-3 text-gray-300">|</span>
    <span class="text-xs text-gray-500">Search type: Web</span>
    <span class="mx-3 text-gray-300">|</span>
    <span class="text-xs text-gray-400">{{ \Carbon\Carbon::parse($startDate)->format('d/m/Y') }} — {{ \Carbon\Carbon::parse($endDate)->format('d/m/Y') }}</span>
</div>

@if(!$project->gsc_property)
    <div class="empty-state">
        <p class="empty-state-text">Connect your GSC property to view search performance data.</p>
        <p class="text-sm text-gray-400">Configure the GSC property in your project settings first.</p>
    </div>
@elseif(isset($error))
    <div class="empty-state">
        <p class="text-red-500 mb-2">{{ $error }}</p>
        <p class="empty-state-text">Try clicking "Sync" or reconnecting your Google account.</p>
    </div>
@elseif(!$summary || ($summary['clicks'] == 0 && $summary['impressions'] == 0))
    <div class="empty-state">
        <p class="empty-state-text">No search performance data yet. Click "Sync" to pull GSC data.</p>
    </div>
@else

{{-- Top metric boxes --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-5" x-data="gscMetrics()">
    {{-- Total clicks --}}
    <div class="gsc-card gsc-metric-box active gsc-clicks-bg" @click="toggle('clicks')" :class="{ 'active': metrics.clicks, 'gsc-clicks-bg': metrics.clicks, 'bg-white': !metrics.clicks }">
        <div class="gsc-metric-label" style="color: #4285f4;">
            <span class="gsc-check" style="border-color: #4285f4; background: #4285f4;">
                <svg class="w-2.5 h-2.5 text-white" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
            </span>
            Total clicks
        </div>
        <div class="gsc-metric-value" style="color: #4285f4;">
            {{ $summary['clicks'] >= 1000 ? number_format($summary['clicks'] / 1000, 2) . 'k' : number_format($summary['clicks']) }}
        </div>
    </div>

    {{-- Total impressions --}}
    <div class="gsc-card gsc-metric-box active gsc-impressions-bg" @click="toggle('impressions')" :class="{ 'active': metrics.impressions, 'gsc-impressions-bg': metrics.impressions, 'bg-white': !metrics.impressions }">
        <div class="gsc-metric-label" style="color: #5e35b1;">
            <span class="gsc-check" style="border-color: #5e35b1; background: #5e35b1;">
                <svg class="w-2.5 h-2.5 text-white" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
            </span>
            Total impressions
        </div>
        <div class="gsc-metric-value" style="color: #5e35b1;">
            {{ $summary['impressions'] >= 1000 ? number_format($summary['impressions'] / 1000, 1) . 'k' : number_format($summary['impressions']) }}
        </div>
    </div>

    {{-- Average CTR --}}
    <div class="gsc-card gsc-metric-box bg-white" @click="toggle('ctr')" :class="{ 'active': metrics.ctr, 'gsc-ctr-bg': metrics.ctr, 'bg-white': !metrics.ctr }">
        <div class="gsc-metric-label" style="color: #01875f;">
            <span class="gsc-check" style="border-color: #01875f;" :style="metrics.ctr ? 'background: #01875f' : ''">
                <svg class="w-2.5 h-2.5 text-white" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
            </span>
            Average CTR
        </div>
        <div class="gsc-metric-value" style="color: #01875f;">
            {{ number_format($summary['ctr'] * 100, 1) }}%
        </div>
    </div>

    {{-- Average position --}}
    <div class="gsc-card gsc-metric-box bg-white" @click="toggle('position')" :class="{ 'active': metrics.position, 'gsc-position-bg': metrics.position, 'bg-white': !metrics.position }">
        <div class="gsc-metric-label" style="color: #e8710a;">
            <span class="gsc-check" style="border-color: #e8710a;" :style="metrics.position ? 'background: #e8710a' : ''">
                <svg class="w-2.5 h-2.5 text-white" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
            </span>
            Average position
        </div>
        <div class="gsc-metric-value" style="color: #e8710a;">
            {{ number_format($summary['position'], 1) }}
        </div>
    </div>
</div>

{{-- Chart --}}
<div class="gsc-card p-5 mb-5">
    <div style="position: relative; height: 280px;">
        <canvas id="gscPerformanceChart"></canvas>
    </div>
</div>

{{-- Tabs --}}
<div class="gsc-card overflow-hidden">
    <div class="flex border-b border-gray-200 overflow-x-auto">
        @foreach(['queries' => 'QUERIES', 'pages' => 'PAGES', 'countries' => 'COUNTRIES', 'devices' => 'DEVICES', 'days' => 'DAYS'] as $tabKey => $tabLabel)
            <a href="{{ route('search-console.performance', [$project, 'days' => $days, 'tab' => $tabKey]) }}"
               class="gsc-tab whitespace-nowrap {{ $tab === $tabKey ? 'active' : '' }}">
                {{ $tabLabel }}
            </a>
        @endforeach
    </div>

    {{-- Table --}}
    <div class="overflow-x-auto" x-data="{ selectedQueries: [], selectAllQ: false }">
        @if($tab === 'queries')
        {{-- Add to Rank Tracking bar --}}
        <div x-show="selectedQueries.length > 0" x-transition class="px-4 py-3 bg-indigo-50/80 border-b border-indigo-200/60 flex items-center justify-between">
            <span class="text-sm font-medium text-indigo-700" x-text="selectedQueries.length + ' queries selected'"></span>
            <form method="POST" action="{{ route('rankings.addKeywords', $project) }}" class="flex gap-2 items-center">
                @csrf
                <input type="hidden" name="redirect_back" value="{{ request()->fullUrl() }}">
                <input type="hidden" name="keywords" :value="selectedQueries.join(',')">
                <button type="submit" class="btn btn-primary btn-sm">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
                    Add to Rank Tracking
                </button>
            </form>
        </div>
        @endif

        <table class="w-full gsc-table">
            <thead>
                <tr class="bg-gray-50/50">
                    @if($tab === 'queries')
                    <th class="w-8 pl-4">
                        <input type="checkbox" x-model="selectAllQ"
                               @change="selectAllQ ? selectedQueries = [...document.querySelectorAll('.query-cb')].map(el => el.value) : selectedQueries = []"
                               class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                    </th>
                    @endif
                    <th class="text-left">
                        @switch($tab)
                            @case('queries') Top queries @break
                            @case('pages') Top pages @break
                            @case('countries') Country @break
                            @case('devices') Device @break
                            @case('days') Date @break
                        @endswitch
                    </th>
                    <th class="text-right">
                        <span class="inline-flex items-center gap-1">
                            <svg class="w-3 h-3 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            Clicks
                        </span>
                    </th>
                    <th class="text-right">Impressions</th>
                    <th class="text-right">CTR</th>
                    <th class="text-right">Position</th>
                </tr>
            </thead>
            <tbody>
                @forelse($tabData as $row)
                @php $dim = is_array($row) ? $row['dimension'] : $row->dimension; @endphp
                <tr>
                    @if($tab === 'queries')
                    <td class="pl-4">
                        <input type="checkbox" class="query-cb rounded border-gray-300 text-indigo-600 focus:ring-indigo-500" value="{{ $dim }}" x-model="selectedQueries">
                    </td>
                    @endif
                    <td class="max-w-[400px]">
                        @if($tab === 'pages')
                            <span class="text-sm text-blue-700 truncate block" title="{{ $dim }}">{{ $dim }}</span>
                        @elseif($tab === 'days')
                            {{ \Carbon\Carbon::parse($dim)->format('d/m/Y') }}
                        @elseif($tab === 'devices')
                            {{ ucfirst($dim) }}
                        @elseif($tab === 'countries')
                            {{ strtoupper($dim) }}
                        @else
                            {{ $dim }}
                        @endif
                    </td>
                    @php
                        $clicks = is_array($row) ? $row['clicks'] : $row->clicks;
                        $impressions = is_array($row) ? $row['impressions'] : $row->impressions;
                        $ctr = is_array($row) ? $row['ctr'] : $row->ctr;
                        $position = is_array($row) ? $row['position'] : $row->position;
                    @endphp
                    <td class="text-right tabular-nums font-medium">{{ number_format($clicks) }}</td>
                    <td class="text-right tabular-nums">{{ number_format($impressions) }}</td>
                    <td class="text-right tabular-nums">{{ number_format($ctr * 100, 1) }}%</td>
                    <td class="text-right tabular-nums">{{ number_format($position, 1) }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="{{ $tab === 'queries' ? 6 : 5 }}" class="text-center text-gray-400 py-8">No data available for this period.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Pagination --}}
    @if($tabData instanceof \Illuminate\Pagination\LengthAwarePaginator && $tabData->hasPages())
    <div class="px-5 py-3 border-t border-gray-200 bg-gray-50/50">
        {{ $tabData->links() }}
    </div>
    @endif
</div>

@endif
@endsection

@push('scripts')
<script>
function gscMetrics() {
    return {
        metrics: { clicks: true, impressions: true, ctr: false, position: false },
        toggle(metric) {
            this.metrics[metric] = !this.metrics[metric];
            this.updateChart();
        },
        updateChart() {
            if (!window.gscChart) return;
            const datasets = window.gscChart.data.datasets;
            datasets[0].hidden = !this.metrics.clicks;
            datasets[1].hidden = !this.metrics.impressions;
            datasets[2].hidden = !this.metrics.ctr;
            datasets[3].hidden = !this.metrics.position;

            // Show/hide Y axes
            window.gscChart.options.scales.yClicks.display = this.metrics.clicks;
            window.gscChart.options.scales.yImpressions.display = this.metrics.impressions;
            window.gscChart.options.scales.yCtr.display = this.metrics.ctr;
            window.gscChart.options.scales.yPosition.display = this.metrics.position;

            window.gscChart.update();
        }
    };
}

document.addEventListener('DOMContentLoaded', function() {
    @if($project->gsc_property && $dailyTrend->count() > 0)

    const labels = {!! json_encode($dailyTrend->pluck('dimension')->map(fn($d) => \Carbon\Carbon::parse($d)->format('d/m/Y'))) !!};
    const clicksData = {!! json_encode($dailyTrend->pluck('clicks')->map(fn($v) => (int)$v)) !!};
    const impressionsData = {!! json_encode($dailyTrend->pluck('impressions')->map(fn($v) => (int)$v)) !!};

    window.gscChart = new Chart(document.getElementById('gscPerformanceChart'), {
        type: 'line',
        data: {
            labels: labels,
            datasets: [
                {
                    label: 'Clicks',
                    data: clicksData,
                    borderColor: '#4285f4',
                    backgroundColor: 'transparent',
                    borderWidth: 2,
                    tension: 0.3,
                    pointRadius: 0,
                    pointHoverRadius: 4,
                    yAxisID: 'yClicks',
                    hidden: false,
                },
                {
                    label: 'Impressions',
                    data: impressionsData,
                    borderColor: '#5e35b1',
                    backgroundColor: 'transparent',
                    borderWidth: 2,
                    tension: 0.3,
                    pointRadius: 0,
                    pointHoverRadius: 4,
                    yAxisID: 'yImpressions',
                    hidden: false,
                },
                {
                    label: 'CTR',
                    data: clicksData.map((c, i) => impressionsData[i] > 0 ? ((c / impressionsData[i]) * 100).toFixed(1) : 0),
                    borderColor: '#01875f',
                    backgroundColor: 'transparent',
                    borderWidth: 2,
                    tension: 0.3,
                    pointRadius: 0,
                    pointHoverRadius: 4,
                    yAxisID: 'yCtr',
                    hidden: true,
                },
                {
                    label: 'Position',
                    data: {!! json_encode($dailyTrend->pluck('position')->map(fn($v) => round((float)$v, 1))) !!},
                    borderColor: '#e8710a',
                    backgroundColor: 'transparent',
                    borderWidth: 2,
                    tension: 0.3,
                    pointRadius: 0,
                    pointHoverRadius: 4,
                    yAxisID: 'yPosition',
                    hidden: true,
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            let label = context.dataset.label || '';
                            let value = context.parsed.y;
                            if (label === 'CTR') return label + ': ' + value + '%';
                            if (label === 'Position') return label + ': ' + value;
                            return label + ': ' + new Intl.NumberFormat().format(value);
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: {
                        font: { size: 10 },
                        color: '#5f6368',
                        maxTicksLimit: 12,
                    }
                },
                yClicks: {
                    type: 'linear',
                    position: 'left',
                    display: true,
                    title: { display: true, text: 'Clicks', color: '#4285f4', font: { size: 11 } },
                    grid: { color: '#f1f3f4' },
                    ticks: { font: { size: 10 }, color: '#5f6368' },
                    beginAtZero: true,
                },
                yImpressions: {
                    type: 'linear',
                    position: 'right',
                    display: true,
                    title: { display: true, text: 'Impressions', color: '#5e35b1', font: { size: 11 } },
                    grid: { drawOnChartArea: false },
                    ticks: { font: { size: 10 }, color: '#5f6368' },
                    beginAtZero: true,
                },
                yCtr: {
                    type: 'linear',
                    position: 'left',
                    display: false,
                    grid: { drawOnChartArea: false },
                    ticks: { font: { size: 10 }, color: '#01875f', callback: v => v + '%' },
                    beginAtZero: true,
                },
                yPosition: {
                    type: 'linear',
                    position: 'right',
                    display: false,
                    reverse: true,
                    grid: { drawOnChartArea: false },
                    ticks: { font: { size: 10 }, color: '#e8710a' },
                    beginAtZero: true,
                }
            }
        }
    });

    @endif
});
</script>
@endpush
