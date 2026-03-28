@extends('layouts.app')

@section('title', 'Topic Clusters — ' . $project->name)

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Topic Clusters</h1>
        <p class="page-subtitle">{{ $project->domain }} — AI-generated content clusters for topical authority</p>
    </div>
    <a href="{{ route('keyword-research.show', $project) }}" class="btn btn-secondary">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back
    </a>
</div>

{{-- Build New Cluster --}}
@if($aiConfigured)
<div class="card p-5 mb-6">
    <form method="POST" action="{{ route('keyword-research.buildCluster', $project) }}" class="flex items-end gap-4">
        @csrf
        <div class="form-group flex-1">
            <label class="form-label">Pillar Topic</label>
            <input type="text" name="pillar_topic" required
                placeholder="e.g., site audit, keyword research, link building"
                class="form-input">
        </div>
        <button type="submit" class="btn btn-primary">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M14.25 3.104v5.714c0 .597.237 1.17.659 1.591L19 14.5"/></svg>
            Build Cluster
        </button>
    </form>
</div>
@endif

{{-- Existing Clusters --}}
@if($clusters->isNotEmpty())
<div class="space-y-5">
    @foreach($clusters as $cluster)
    <div class="card overflow-hidden" x-data="{ open: false }">
        <button @click="open = !open" class="w-full px-5 py-4 flex items-center justify-between hover:bg-gray-50/50 transition-colors">
            <div class="flex items-center gap-3">
                <div class="flex items-center justify-center w-9 h-9 rounded-lg bg-blue-100">
                    <svg class="h-5 w-5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
                </div>
                <div class="text-left">
                    <h3 class="text-sm font-semibold text-gray-900">{{ $cluster->name }}</h3>
                    <p class="text-xs text-gray-500">Pillar: {{ $cluster->pillar_keyword }} &middot; {{ $cluster->getClusterSize() }} cluster pages</p>
                </div>
            </div>
            <div class="flex items-center gap-4">
                <div class="text-right">
                    <div class="text-sm font-bold text-gray-700 tabular-nums">{{ number_format($cluster->total_volume) }}</div>
                    <div class="text-[10px] text-gray-500 uppercase">Total Volume</div>
                </div>
                <div class="text-right">
                    <div class="text-sm font-bold {{ $cluster->getDifficultyColor() }} tabular-nums">{{ $cluster->avg_difficulty }}</div>
                    <div class="text-[10px] text-gray-500 uppercase">Avg Difficulty</div>
                </div>
                <div class="text-right">
                    <div class="text-sm font-bold text-emerald-600 tabular-nums">+{{ number_format($cluster->traffic_forecast) }}/mo</div>
                    <div class="text-[10px] text-gray-500 uppercase">Traffic Forecast</div>
                </div>
                <svg class="h-4 w-4 text-gray-400 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
            </div>
        </button>

        <div x-show="open" x-transition class="border-t border-gray-100">
            {{-- Cluster Keywords Table --}}
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50/50">
                        <tr>
                            <th class="th text-left">Keyword</th>
                            <th class="th text-center">Volume</th>
                            <th class="th text-center">Difficulty</th>
                            <th class="th text-center">Content Type</th>
                            <th class="th text-center">Intent</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        {{-- Pillar Row --}}
                        @php $pillar = $cluster->ai_response['pillar'] ?? []; @endphp
                        @if(!empty($pillar))
                        <tr class="bg-blue-50/50">
                            <td class="td font-semibold text-blue-700">
                                <span class="badge badge-info mr-1.5">Pillar</span>
                                {{ $pillar['keyword'] ?? $cluster->pillar_keyword }}
                            </td>
                            <td class="td text-center tabular-nums">{{ number_format($pillar['estimated_volume'] ?? 0) }}</td>
                            <td class="td text-center tabular-nums">{{ $pillar['difficulty'] ?? '—' }}</td>
                            <td class="td text-center"><span class="badge badge-neutral">{{ $pillar['content_type'] ?? '—' }}</span></td>
                            <td class="td text-center"><span class="badge badge-info">{{ $pillar['intent'] ?? '—' }}</span></td>
                        </tr>
                        @endif

                        {{-- Cluster Keywords --}}
                        @foreach($cluster->cluster_keywords ?? [] as $ckw)
                        <tr class="table-row">
                            <td class="td text-gray-900">{{ $ckw['keyword'] ?? '' }}</td>
                            <td class="td text-center tabular-nums">{{ number_format($ckw['estimated_volume'] ?? 0) }}</td>
                            <td class="td text-center tabular-nums">{{ $ckw['difficulty'] ?? '—' }}</td>
                            <td class="td text-center"><span class="badge badge-neutral">{{ str_replace('_', ' ', $ckw['content_type'] ?? '—') }}</span></td>
                            <td class="td text-center">
                                @php
                                    $intent = $ckw['intent'] ?? '';
                                    $intentColor = match($intent) {
                                        'informational' => 'bg-blue-100 text-blue-700',
                                        'commercial' => 'bg-amber-100 text-amber-700',
                                        'transactional' => 'bg-emerald-100 text-emerald-700',
                                        default => 'bg-gray-100 text-gray-600',
                                    };
                                @endphp
                                <span class="badge {{ $intentColor }}">{{ $intent ?: '—' }}</span>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Volume Distribution Chart --}}
            @if(!empty($cluster->cluster_keywords))
            <div class="p-5 border-t border-gray-100">
                <h4 class="text-xs font-semibold text-gray-500 uppercase mb-3">Volume Distribution</h4>
                <canvas id="cluster-chart-{{ $cluster->id }}" height="120"></canvas>
            </div>
            @endif
        </div>
    </div>
    @endforeach
</div>
@else
<div class="empty-state">
    <div class="empty-state-icon bg-blue-100">
        <svg class="h-6 w-6 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>
    </div>
    <p class="empty-state-title">No topic clusters yet</p>
    <p class="empty-state-text">Enter a pillar topic above to build your first content cluster with AI.</p>
</div>
@endif

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    @foreach($clusters as $cluster)
    @if(!empty($cluster->cluster_keywords))
    (function() {
        const canvas = document.getElementById('cluster-chart-{{ $cluster->id }}');
        if (!canvas) return;

        const keywords = @json(collect($cluster->cluster_keywords)->pluck('keyword'));
        const volumes = @json(collect($cluster->cluster_keywords)->pluck('estimated_volume'));

        new Chart(canvas, {
            type: 'doughnut',
            data: {
                labels: keywords,
                datasets: [{
                    data: volumes,
                    backgroundColor: [
                        '#818cf8', '#6366f1', '#4f46e5', '#4338ca', '#3730a3',
                        '#a78bfa', '#8b5cf6', '#7c3aed', '#6d28d9', '#5b21b6',
                        '#c4b5fd', '#ddd6fe'
                    ],
                    borderWidth: 0,
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: { position: 'right', labels: { boxWidth: 10, font: { size: 11 } } }
                }
            }
        });
    })();
    @endif
    @endforeach
});
</script>
@endpush
@endsection
