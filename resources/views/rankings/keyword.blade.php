@extends('layouts.app')

@section('title', $keyword . ' — Rank Tracking')

@section('content')
<div class="mb-6">
    <a href="{{ route('rankings.history', $project) }}" class="btn btn-ghost btn-sm">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back to Rankings
    </a>
    <h1 class="page-title mt-3">{{ $keyword }}</h1>
    <p class="page-subtitle">Position history for {{ $project->domain }}</p>
</div>

{{-- Current Stats --}}
@if($latest)
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <div class="stat-card text-center">
        <p class="text-2xl font-bold {{ $latest->getPositionColor() }} tabular-nums">{{ $latest->position ?? '—' }}</p>
        <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Current Position</p>
    </div>
    <div class="stat-card text-center">
        <p class="text-2xl font-bold text-gray-400 tabular-nums">{{ $latest->previous_position ?? '—' }}</p>
        <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Previous</p>
    </div>
    <div class="stat-card text-center">
        @php $change = $latest->getChangeIndicator(); @endphp
        <p class="text-2xl font-bold {{ $change['color'] }} tabular-nums">{{ $change['icon'] }} {{ $change['label'] }}</p>
        <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Change</p>
    </div>
    <div class="stat-card text-center">
        <p class="text-2xl font-bold text-gray-700 tabular-nums">{{ $latest->tracked_at->format('M d') }}</p>
        <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Last Tracked</p>
    </div>
</div>
@endif

{{-- Position Chart --}}
<div class="card p-5 mb-6">
    <h3 class="text-sm font-semibold text-gray-700 mb-4">Position History (Last 60 Days)</h3>
    @if(count($history) > 0)
        <div style="height: 280px; position: relative;">
            <canvas id="positionChart"></canvas>
        </div>
    @else
        <div class="flex items-center justify-center h-48 text-sm text-gray-400">
            No position history available for this keyword.
        </div>
    @endif
</div>

{{-- History Table --}}
@if(count($history) > 0)
<div class="card overflow-hidden">
    <div class="px-5 py-4 border-b border-gray-100 flex items-center gap-2">
        <svg class="h-[18px] w-[18px] text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        <h2 class="text-sm font-semibold text-gray-700">Daily Positions</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50/80 border-b border-gray-200/60">
                    <th class="th text-left">Date</th>
                    <th class="th text-center">Position</th>
                    <th class="th text-left">URL</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach(array_reverse($history) as $entry)
                <tr class="table-row">
                    <td class="td text-sm text-gray-700">{{ $entry['date'] }}</td>
                    <td class="td text-center">
                        @if($entry['position'])
                            @php
                                $posColor = match(true) {
                                    $entry['position'] <= 3 => 'text-emerald-600',
                                    $entry['position'] <= 10 => 'text-blue-600',
                                    $entry['position'] <= 20 => 'text-amber-600',
                                    default => 'text-gray-600',
                                };
                            @endphp
                            <span class="text-sm font-bold {{ $posColor }} tabular-nums">{{ $entry['position'] }}</span>
                        @else
                            <span class="text-gray-300">—</span>
                        @endif
                    </td>
                    <td class="td text-[11px] text-gray-400 truncate max-w-[300px]">{{ $entry['url'] ?? '—' }}</td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    @if(count($history) > 0)
    new Chart(document.getElementById('positionChart'), {
        type: 'line',
        data: {
            labels: {!! json_encode(array_column($history, 'date')) !!},
            datasets: [{
                label: 'Position',
                data: {!! json_encode(array_column($history, 'position')) !!},
                borderColor: '#6366f1',
                backgroundColor: 'rgba(99, 102, 241, 0.1)',
                fill: true,
                tension: 0.3,
                pointRadius: 3,
                pointBackgroundColor: '#6366f1',
            }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: {
                    reverse: true,
                    min: 1,
                    max: Math.min(100, Math.max(10, ...{!! json_encode(array_column($history, 'position')) !!}.filter(p => p !== null)) + 5),
                    grid: { color: '#f3f4f6' },
                    ticks: { font: { size: 11 }, precision: 0 },
                    title: { display: true, text: 'Position', font: { size: 11 } }
                },
                x: { grid: { display: false }, ticks: { font: { size: 10 }, maxTicksLimit: 12 } }
            }
        }
    });
    @endif
});
</script>
@endpush
