@extends('layouts.app')

@section('title', $project->name . ' — Competitive Research')

@section('content')
<div class="mb-6">
    <a href="{{ route('competitors.index') }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600 transition-colors">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        All Projects
    </a>
    <div class="page-header mt-2">
        <div>
            <h1 class="page-title">{{ $project->name }}</h1>
            <p class="page-subtitle">{{ $project->my_domain }} vs {{ $competitors->count() }} competitors</p>
        </div>
        <form method="POST" action="{{ route('competitors.refresh', $project) }}">
            @csrf
            <button type="submit" class="btn btn-secondary">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                Refresh Analysis
            </button>
        </form>
    </div>
</div>

{{-- Summary Cards --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <div class="stat-card text-center">
        <p class="text-2xl font-bold text-indigo-600 tabular-nums">{{ $competitors->count() }}</p>
        <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Competitors</p>
    </div>
    <div class="stat-card text-center">
        <p class="text-2xl font-bold text-gray-700 tabular-nums">{{ number_format($totalKeywords) }}</p>
        <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Total Keywords</p>
    </div>
    <div class="stat-card text-center">
        <p class="text-2xl font-bold text-amber-600 tabular-nums">{{ $totalGaps }}</p>
        <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Keyword Gaps</p>
    </div>
    <div class="stat-card text-center">
        @php $biggestThreat = collect($competitorStats)->sortByDesc('keywords')->first(); @endphp
        <p class="text-lg font-bold text-rose-600 truncate">{{ $biggestThreat['domain'] ?? '—' }}</p>
        <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Biggest Threat</p>
    </div>
</div>

{{-- Navigation Tabs --}}
<nav class="tab-nav mb-6">
    <a href="{{ route('competitors.traffic', $project) }}" class="tab-link">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3v11.25A2.25 2.25 0 006 16.5h2.25M3.75 3h-1.5m1.5 0h16.5m0 0h1.5m-1.5 0v11.25A2.25 2.25 0 0118 16.5h-2.25m-7.5 0h7.5m-7.5 0l-1 3m8.5-3l1 3m0 0l.5 1.5m-.5-1.5h-9.5m0 0l-.5 1.5"/></svg>
        Traffic
    </a>
    <a href="{{ route('competitors.keywords', $project) }}" class="tab-link">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
        Keywords
    </a>
    <a href="{{ route('competitors.gaps', $project) }}" class="tab-link">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>
        Gaps
    </a>
    <a href="{{ route('competitors.serp', $project) }}" class="tab-link">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09z"/></svg>
        SERP Features
    </a>
    <a href="{{ route('competitors.ads', $project) }}" class="tab-link">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75M15 10.5a3 3 0 11-6 0 3 3 0 016 0zm3 0h.008v.008H18V10.5zm-12 0h.008v.008H6V10.5z"/></svg>
        Ads
    </a>
    <a href="{{ route('competitors.dynamics', $project) }}" class="tab-link">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941"/></svg>
        Dynamics
    </a>
</nav>

{{-- Competitor Comparison Table --}}
<div class="card overflow-hidden mb-6">
    <div class="px-5 py-4 border-b border-gray-100">
        <h2 class="text-sm font-semibold text-gray-700">Competitor Comparison</h2>
    </div>
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50/80 border-b border-gray-200/60">
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Domain</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Keywords</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Avg Position</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Est. Traffic</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">SERP Features</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @foreach($competitorStats as $stat)
                <tr class="table-row">
                    <td class="px-4 py-3">
                        <span class="text-sm font-medium text-gray-900">{{ $stat['domain'] }}</span>
                        @if($stat['label'] !== $stat['domain'])
                            <span class="text-xs text-gray-400 ml-1">({{ $stat['label'] }})</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center text-sm font-semibold text-gray-700 tabular-nums">{{ number_format($stat['keywords']) }}</td>
                    <td class="px-4 py-3 text-center">
                        @if($stat['avg_position'])
                            <span class="text-sm font-semibold {{ $stat['avg_position'] <= 10 ? 'text-emerald-600' : ($stat['avg_position'] <= 20 ? 'text-amber-600' : 'text-gray-600') }} tabular-nums">{{ $stat['avg_position'] }}</span>
                        @else
                            <span class="text-gray-300">—</span>
                        @endif
                    </td>
                    <td class="px-4 py-3 text-center text-sm text-gray-700 tabular-nums">{{ number_format($stat['traffic']) }}</td>
                    <td class="px-4 py-3 text-center text-sm text-gray-700 tabular-nums">{{ $stat['serp_features'] }}</td>
                    <td class="px-4 py-3 text-center">
                        <a href="{{ route('competitors.keywords', ['competitor' => $project, 'competitor_id' => $stat['id']]) }}" class="text-xs text-indigo-600 hover:text-indigo-500 font-medium">View Details</a>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

{{-- Quick Wins --}}
@if($quickWins->isNotEmpty())
<div class="card p-5">
    <h2 class="text-sm font-semibold text-gray-700 mb-4">Top Keyword Gaps (Quick Wins)</h2>
    <div class="space-y-3">
        @foreach($quickWins as $gap)
        <div class="flex items-center justify-between p-3 bg-emerald-50/50 rounded-lg border border-emerald-100">
            <div>
                <span class="text-sm font-medium text-gray-900">{{ $gap->keyword }}</span>
                <div class="flex items-center gap-3 mt-0.5">
                    <span class="text-xs text-gray-500">Vol: {{ number_format($gap->volume ?? 0) }}</span>
                    <span class="text-xs text-gray-500">Diff: {{ $gap->difficulty ?? 'N/A' }}</span>
                    <span class="text-xs {{ $gap->getGapColor() }}">
                        They rank #{{ $gap->they_rank ?? '?' }} — We rank {{ $gap->we_rank ? '#' . $gap->we_rank : 'not ranking' }}
                    </span>
                </div>
            </div>
            <span class="badge bg-emerald-100 text-emerald-700">{{ round($gap->opportunity_score) }}</span>
        </div>
        @endforeach
    </div>
</div>
@endif

{{-- Bar Chart: Keywords per Competitor --}}
@if(count($competitorStats) > 0)
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    // This chart would go in the overview if we had a canvas element
    // Keeping it available for future enhancement
});
</script>
@endpush
@endif
@endsection
