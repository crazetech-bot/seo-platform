@extends('layouts.app')

@section('title', 'Traffic Forecast — ' . $project->name)

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Traffic Forecast</h1>
        <p class="page-subtitle">{{ $project->domain }} — projected traffic gains by improving keyword positions</p>
    </div>
    <a href="{{ route('keyword-research.show', $project) }}" class="btn btn-secondary">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back
    </a>
</div>

{{-- Summary Cards --}}
<div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
    <div class="stat-card text-center">
        <div class="text-2xl font-bold text-gray-700 tabular-nums">{{ number_format($totalCurrentTraffic) }}</div>
        <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-1">Current Est. Traffic/mo</div>
    </div>
    <div class="stat-card text-center">
        <div class="text-2xl font-bold text-emerald-600 tabular-nums">{{ number_format($totalForecastedTraffic) }}</div>
        <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-1">Forecasted Traffic/mo</div>
    </div>
    <div class="stat-card text-center bg-gradient-to-r from-emerald-50 to-teal-50">
        <div class="text-2xl font-bold text-emerald-700 tabular-nums">+{{ number_format($totalForecastedTraffic - $totalCurrentTraffic) }}</div>
        <div class="text-[11px] font-medium text-emerald-600 uppercase tracking-wider mt-1">Total Traffic Gain</div>
    </div>
</div>

@if($forecasts->isNotEmpty())
{{-- Forecast Chart --}}
<div class="card p-5 mb-6">
    <h2 class="text-sm font-semibold text-gray-900 mb-4">Current vs Forecasted Traffic (Top 20 Keywords)</h2>
    <canvas id="forecastChart" height="100"></canvas>
</div>

{{-- Forecast Table --}}
<div class="card overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100">
        <h2 class="text-sm font-semibold text-gray-900">Keyword-by-Keyword Forecast</h2>
        <p class="text-xs text-gray-500 mt-0.5">Target: Position 3 — based on standard Google CTR curve</p>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50/50">
                <tr>
                    <th class="th text-left">Keyword</th>
                    <th class="th text-center">Volume</th>
                    <th class="th text-center">Current Pos</th>
                    <th class="th text-center">Target Pos</th>
                    <th class="th text-center">Current Traffic</th>
                    <th class="th text-center">Forecasted Traffic</th>
                    <th class="th text-center">Gain</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($forecasts->take(50) as $f)
                <tr class="table-row">
                    <td class="td font-medium text-gray-900 max-w-xs truncate">{{ $f['keyword'] }}</td>
                    <td class="td text-center tabular-nums">{{ number_format($f['search_volume']) }}</td>
                    <td class="td text-center tabular-nums">{{ $f['current_position'] ?? '—' }}</td>
                    <td class="td text-center tabular-nums font-medium text-indigo-600">{{ $f['target_position'] }}</td>
                    <td class="td text-center tabular-nums">{{ number_format($f['current_traffic']) }}</td>
                    <td class="td text-center tabular-nums font-medium text-emerald-600">{{ number_format($f['forecasted_traffic']) }}</td>
                    <td class="td text-center">
                        <span class="text-sm font-bold text-emerald-600 tabular-nums">+{{ number_format($f['traffic_gain']) }}</span>
                    </td>
                </tr>
                @endforeach
            </tbody>
            <tfoot class="bg-gray-50 font-semibold">
                <tr>
                    <td class="td text-gray-900">Total</td>
                    <td class="td text-center"></td>
                    <td class="td text-center"></td>
                    <td class="td text-center"></td>
                    <td class="td text-center tabular-nums">{{ number_format($totalCurrentTraffic) }}</td>
                    <td class="td text-center tabular-nums text-emerald-600">{{ number_format($totalForecastedTraffic) }}</td>
                    <td class="td text-center tabular-nums text-emerald-700">+{{ number_format($totalForecastedTraffic - $totalCurrentTraffic) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

@push('scripts')
<script>
const top20 = @json($forecasts->take(20)->values());
new Chart(document.getElementById('forecastChart'), {
    type: 'bar',
    data: {
        labels: top20.map(f => f.keyword.length > 25 ? f.keyword.substring(0, 25) + '...' : f.keyword),
        datasets: [
            {
                label: 'Current Traffic',
                data: top20.map(f => f.current_traffic),
                backgroundColor: '#d1d5db',
                borderRadius: 4,
            },
            {
                label: 'Forecasted Traffic',
                data: top20.map(f => f.forecasted_traffic),
                backgroundColor: '#10b981',
                borderRadius: 4,
            }
        ]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { position: 'top', labels: { boxWidth: 12, font: { size: 11 } } }
        },
        scales: {
            x: { ticks: { font: { size: 10 }, maxRotation: 45 } },
            y: { beginAtZero: true, ticks: { precision: 0 } }
        }
    }
});
</script>
@endpush

@else
<div class="empty-state">
    <div class="empty-state-icon bg-amber-100">
        <svg class="h-6 w-6 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
    </div>
    <p class="empty-state-title">No forecast data available</p>
    <p class="empty-state-text">Sync your GSC data first to generate traffic forecasts.</p>
</div>
@endif
@endsection
