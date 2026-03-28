@extends('layouts.app')

@section('title', 'Keyword Gaps — ' . $project->name)

@section('content')
<div class="mb-6">
    <a href="{{ route('competitors.show', $project) }}" class="inline-flex items-center gap-1 text-sm text-gray-400 hover:text-gray-600 transition-colors">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back to Overview
    </a>
    <h1 class="page-title mt-3">Keyword Gap Analysis</h1>
    <p class="page-subtitle">{{ $project->my_domain }} — keywords your competitors rank for</p>
</div>

{{-- Summary Cards --}}
<div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
    <div class="stat-card text-center">
        <p class="text-2xl font-bold text-gray-700 tabular-nums">{{ number_format($summary['total']) }}</p>
        <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Total Gaps</p>
    </div>
    <div class="stat-card text-center">
        <p class="text-2xl font-bold text-emerald-600 tabular-nums">{{ $summary['quick_wins'] }}</p>
        <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Quick Wins</p>
    </div>
    <div class="stat-card text-center">
        <p class="text-2xl font-bold text-amber-600 tabular-nums">{{ $summary['strategic'] }}</p>
        <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Strategic</p>
    </div>
    <div class="stat-card text-center">
        <p class="text-2xl font-bold text-blue-600 tabular-nums">{{ $summary['long_term'] }}</p>
        <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Long-term</p>
    </div>
    <div class="stat-card text-center">
        <p class="text-2xl font-bold text-rose-600 tabular-nums">{{ $summary['missing'] }}</p>
        <p class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-0.5">Not Ranking</p>
    </div>
</div>

{{-- AI Analysis --}}
@if($aiAnalysis && !empty($aiAnalysis['summary']))
<div class="card p-5 mb-6 bg-violet-50/50 border-violet-200">
    <div class="flex items-start gap-3">
        <div class="flex items-center justify-center w-8 h-8 rounded-lg bg-violet-100 flex-shrink-0">
            <svg class="h-4 w-4 text-violet-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M9.75 3.104c-.251.023-.501.05-.75.082m.75-.082a24.301 24.301 0 014.5 0m0 0v5.714c0 .597.237 1.17.659 1.591L19 14.5"/></svg>
        </div>
        <div>
            <h3 class="text-sm font-semibold text-violet-900 mb-1">AI Gap Analysis</h3>
            <p class="text-sm text-violet-700">{{ $aiAnalysis['summary'] }}</p>
        </div>
    </div>
</div>
@endif

{{-- Tier Filter --}}
<div class="flex items-center gap-2 mb-4">
    <a href="{{ route('competitors.gaps', $project) }}" class="px-3 py-1.5 rounded-lg text-sm font-medium {{ !$currentTier ? 'bg-indigo-600 text-white' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }} transition-all">All</a>
    <a href="{{ route('competitors.gaps', ['competitor' => $project, 'tier' => 'quick_win']) }}" class="px-3 py-1.5 rounded-lg text-sm font-medium {{ $currentTier === 'quick_win' ? 'bg-emerald-600 text-white' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }} transition-all">Quick Wins</a>
    <a href="{{ route('competitors.gaps', ['competitor' => $project, 'tier' => 'strategic']) }}" class="px-3 py-1.5 rounded-lg text-sm font-medium {{ $currentTier === 'strategic' ? 'bg-amber-600 text-white' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }} transition-all">Strategic</a>
    <a href="{{ route('competitors.gaps', ['competitor' => $project, 'tier' => 'long_term']) }}" class="px-3 py-1.5 rounded-lg text-sm font-medium {{ $currentTier === 'long_term' ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 border border-gray-200 hover:bg-gray-50' }} transition-all">Long-term</a>
    <div class="flex-1"></div>
    <a href="{{ route('competitors.export.keywords', $project) }}" class="text-xs text-indigo-600 hover:text-indigo-500 font-medium">Export CSV</a>
</div>

{{-- Gaps Table --}}
<div class="card overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead>
                <tr class="bg-gray-50/80 border-b border-gray-200/60">
                    <th class="px-4 py-3 text-left text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Keyword</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">They Rank</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">We Rank</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Volume</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Difficulty</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Opportunity</th>
                    <th class="px-4 py-3 text-center text-[11px] font-semibold text-gray-500 uppercase tracking-wider">Type</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse($gaps as $gap)
                @php
                    $tier = $gap->getTier();
                    $tierBadge = match($tier) {
                        'quick_win' => ['bg-emerald-100 text-emerald-700', 'Quick Win'],
                        'strategic' => ['bg-amber-100 text-amber-700', 'Strategic'],
                        'long_term' => ['bg-blue-100 text-blue-700', 'Long-term'],
                    };
                @endphp
                <tr class="table-row">
                    <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $gap->keyword }}</td>
                    <td class="px-4 py-3 text-center text-sm font-bold text-rose-600 tabular-nums">{{ $gap->they_rank ?? '—' }}</td>
                    <td class="px-4 py-3 text-center text-sm font-bold {{ $gap->getGapColor() }} tabular-nums">{{ $gap->we_rank ?? 'N/R' }}</td>
                    <td class="px-4 py-3 text-center text-sm text-gray-700 tabular-nums">{{ $gap->volume ? number_format($gap->volume) : '—' }}</td>
                    <td class="px-4 py-3 text-center text-sm text-gray-700 tabular-nums">{{ $gap->difficulty ?? '—' }}</td>
                    <td class="px-4 py-3 text-center">
                        <div class="flex items-center justify-center gap-2">
                            <div class="w-16 bg-gray-100 rounded-full h-1.5">
                                <div class="h-1.5 rounded-full {{ $gap->opportunity_score >= 70 ? 'bg-emerald-500' : ($gap->opportunity_score >= 40 ? 'bg-amber-500' : 'bg-blue-500') }}" style="width: {{ min(100, $gap->opportunity_score) }}%"></div>
                            </div>
                            <span class="text-xs font-semibold text-gray-700 tabular-nums">{{ round($gap->opportunity_score) }}</span>
                        </div>
                    </td>
                    <td class="px-4 py-3 text-center"><span class="badge {{ $tierBadge[0] }}">{{ $tierBadge[1] }}</span></td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="px-4 py-12 text-center text-sm text-gray-400">No keyword gaps found. Run an analysis to identify gaps.</td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if(method_exists($gaps, 'links'))
<div class="mt-4">{{ $gaps->withQueryString()->links() }}</div>
@endif
@endsection
