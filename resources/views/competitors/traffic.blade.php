@extends('layouts.app')

@section('title', 'Traffic Distribution — ' . $project->name)

@section('content')
<div class="mb-6">
    <a href="{{ route('competitors.show', $project) }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600 transition-colors">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back to Overview
    </a>
    <h1 class="page-title mt-3">Traffic Distribution</h1>
    <p class="page-subtitle">{{ $project->my_domain }} — Geographic traffic analysis</p>
</div>

<div x-data="{ selectedCompetitor: '{{ $competitors->first()?->id }}' }">
    {{-- Competitor Switcher --}}
    @if($competitors->count() > 1)
    <div class="mb-6">
        <div class="flex items-center gap-2 flex-wrap">
            @foreach($competitors as $comp)
            <button @click="selectedCompetitor = '{{ $comp->id }}'"
                :class="selectedCompetitor === '{{ $comp->id }}' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-gray-700 border-gray-200 hover:border-gray-300'"
                class="px-3 py-1.5 rounded-lg text-sm font-medium border transition-all">
                {{ $comp->getDisplayName() }}
            </button>
            @endforeach
        </div>
    </div>
    @endif

    @foreach($trafficData as $compId => $data)
    <div x-show="selectedCompetitor === '{{ $compId }}'" x-cloak>
        {{-- Continent Breakdown --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <div class="card p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-4">Continent Breakdown — {{ $data['label'] }}</h3>
                @if(!empty($data['continents']))
                <div style="height: 250px; position: relative;">
                    <canvas id="continentChart-{{ $compId }}"></canvas>
                </div>
                @else
                <div class="flex items-center justify-center h-48 text-sm text-gray-400">No traffic data available.</div>
                @endif
            </div>
            <div class="card p-5">
                <h3 class="text-sm font-semibold text-gray-700 mb-4">Top Countries — {{ $data['label'] }}</h3>
                @if($data['countries']->isNotEmpty())
                <div style="height: 250px; position: relative;">
                    <canvas id="countryChart-{{ $compId }}"></canvas>
                </div>
                @else
                <div class="flex items-center justify-center h-48 text-sm text-gray-400">No country data available.</div>
                @endif
            </div>
        </div>

        {{-- Country Table --}}
        @if($data['countries']->isNotEmpty())
        <div class="card overflow-hidden">
            <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-gray-700">Traffic by Country — {{ $data['label'] }}</h2>
                <a href="{{ route('competitors.export.traffic', $project) }}" class="text-xs text-indigo-600 hover:text-indigo-500 font-medium">Export CSV</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50/80 border-b border-gray-200/60">
                            <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Country</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Continent</th>
                            <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Traffic Share</th>
                            <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Est. Visits</th>
                            <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Distribution</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($data['countries'] as $country)
                        <tr class="table-row">
                            <td class="px-4 py-3">
                                <span class="text-sm font-medium text-gray-900">{{ $country->country_name }}</span>
                                <span class="text-xs text-gray-400 ml-1">({{ $country->country_code }})</span>
                            </td>
                            <td class="px-4 py-3 text-sm text-gray-500">{{ $country->continent ?? '—' }}</td>
                            <td class="px-4 py-3 text-center text-sm font-semibold text-gray-700 tabular-nums">{{ round($country->traffic_share * 100, 1) }}%</td>
                            <td class="px-4 py-3 text-center text-sm text-gray-700 tabular-nums">{{ number_format($country->estimated_visits) }}</td>
                            <td class="px-4 py-3 w-40">
                                <div class="w-full bg-gray-100 rounded-full h-2">
                                    <div class="bg-indigo-500 h-2 rounded-full" style="width: {{ min(100, $country->traffic_share * 100) }}%"></div>
                                </div>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>
    @endforeach
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const colors = ['#6366f1', '#8b5cf6', '#a855f7', '#ec4899', '#f43f5e', '#f97316', '#eab308', '#22c55e'];

    @foreach($trafficData as $compId => $data)
    @if(!empty($data['continents']))
    new Chart(document.getElementById('continentChart-{{ $compId }}'), {
        type: 'doughnut',
        data: {
            labels: {!! json_encode(array_keys($data['continents'])) !!},
            datasets: [{
                data: {!! json_encode(array_column($data['continents'], 'traffic_share')) !!},
                backgroundColor: colors.slice(0, {{ count($data['continents']) }}),
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'right', labels: { font: { size: 11 }, boxWidth: 12 } } }
        }
    });
    @endif

    @if($data['countries']->isNotEmpty())
    new Chart(document.getElementById('countryChart-{{ $compId }}'), {
        type: 'bar',
        data: {
            labels: {!! json_encode($data['countries']->pluck('country_name')->toArray()) !!},
            datasets: [{
                label: 'Traffic Share %',
                data: {!! json_encode($data['countries']->pluck('traffic_share')->map(fn($v) => round($v * 100, 1))->toArray()) !!},
                backgroundColor: '#6366f1',
                borderRadius: 4,
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { grid: { color: '#f3f4f6' }, ticks: { font: { size: 11 }, callback: v => v + '%' } },
                x: { grid: { display: false }, ticks: { font: { size: 10 }, maxRotation: 45 } }
            }
        }
    });
    @endif
    @endforeach
});
</script>
@endpush
@endsection
