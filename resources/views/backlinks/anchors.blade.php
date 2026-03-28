@extends('layouts.app')

@section('title', 'Anchor Texts — ' . $project->name)

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Anchor Text Analysis</h1>
        <p class="page-subtitle">{{ $project->domain }} — {{ number_format($totalAnchors) }} anchor texts analyzed</p>
    </div>
    <a href="{{ route('backlinks.index', $project) }}" class="btn btn-secondary">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Overview
    </a>
</div>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
    {{-- Anchor Distribution Chart --}}
    <div class="card p-5">
        <h3 class="text-sm font-semibold text-gray-700 mb-4">Top Anchors Distribution</h3>
        @if(count($anchors) > 0)
            <canvas id="anchorChart" height="300"></canvas>
        @else
            <div class="flex items-center justify-center h-48 text-sm text-gray-400">
                No anchor text data available.
            </div>
        @endif
    </div>

    {{-- Anchor Table --}}
    <div class="md:col-span-2 card overflow-hidden">
        <div class="px-5 py-4 border-b border-gray-100 flex items-center gap-2">
            <svg class="h-[18px] w-[18px] text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
            <h2 class="text-sm font-semibold text-gray-700">All Anchor Texts</h2>
        </div>
        @if(count($anchors) > 0)
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50/80 border-b border-gray-200/60">
                        <th class="th text-left">Anchor Text</th>
                        <th class="th text-center">Count</th>
                        <th class="th text-right">Percentage</th>
                        <th class="th text-left">Distribution</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($anchors as $anchor)
                    <tr class="table-row">
                        <td class="td">
                            <span class="text-sm font-medium text-gray-900">{{ Str::limit($anchor['anchor_text'], 60) }}</span>
                        </td>
                        <td class="td text-center text-sm font-semibold text-gray-700 tabular-nums">
                            {{ number_format($anchor['count']) }}
                        </td>
                        <td class="td text-right text-sm text-gray-600 tabular-nums">
                            {{ $anchor['percentage'] }}%
                        </td>
                        <td class="td">
                            <div class="w-full bg-gray-100 rounded-full h-1.5">
                                <div class="bg-indigo-500 h-1.5 rounded-full" style="width: {{ min($anchor['percentage'], 100) }}%"></div>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @else
        <div class="empty-state">
            <div class="empty-state-icon">
                <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 12h4m1 8l-4-4H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-3l-4 4z"/></svg>
            </div>
            <p class="empty-state-title">No anchor text data yet</p>
            <p class="empty-state-text">Import backlink data to analyze anchor text distribution.</p>
        </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    @if(count($anchors) > 0)
    const topAnchors = {!! json_encode(array_slice($anchors, 0, 10)) !!};
    new Chart(document.getElementById('anchorChart'), {
        type: 'doughnut',
        data: {
            labels: topAnchors.map(a => a.anchor_text.length > 25 ? a.anchor_text.substring(0, 25) + '...' : a.anchor_text),
            datasets: [{
                data: topAnchors.map(a => a.count),
                backgroundColor: [
                    '#6366f1', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6',
                    '#06b6d4', '#ec4899', '#14b8a6', '#f97316', '#64748b'
                ],
                borderWidth: 0,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '55%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { boxWidth: 10, padding: 8, font: { size: 10 } }
                }
            }
        }
    });
    @endif
});
</script>
@endpush
