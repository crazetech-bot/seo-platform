@extends('layouts.app')

@section('title', 'Keyword Opportunities — ' . $project->name)

@section('content')
<div class="page-header">
    <div>
        <h1 class="page-title">Keyword Opportunities</h1>
        <p class="page-subtitle">{{ $project->domain }} — AI-scored keyword opportunities</p>
    </div>
    <a href="{{ route('keyword-research.show', $project) }}" class="btn btn-secondary">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
        Back
    </a>
</div>

{{-- Summary Stats --}}
<div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
    <div class="stat-card text-center">
        <div class="text-2xl font-bold text-emerald-600 tabular-nums">{{ $summary['quick_wins'] }}</div>
        <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-1">Quick Wins</div>
    </div>
    <div class="stat-card text-center">
        <div class="text-2xl font-bold text-amber-600 tabular-nums">{{ $summary['strategic'] }}</div>
        <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-1">Strategic</div>
    </div>
    <div class="stat-card text-center">
        <div class="text-2xl font-bold text-blue-600 tabular-nums">{{ $summary['long_term'] }}</div>
        <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-1">Long-term</div>
    </div>
    <div class="stat-card text-center">
        <div class="text-2xl font-bold text-violet-600 tabular-nums">+{{ number_format($summary['total_traffic_potential']) }}</div>
        <div class="text-[11px] font-medium text-gray-500 uppercase tracking-wider mt-1">Traffic Potential/mo</div>
    </div>
</div>

<div x-data="opportunityBoard()" class="space-y-6">
    {{-- Filters --}}
    <div class="card p-4">
        <div class="flex flex-wrap items-center gap-3">
            <span class="text-xs font-semibold text-gray-500 uppercase">Filter:</span>
            <select x-model="filterIntent" class="form-select">
                <option value="">All Intents</option>
                <option value="informational">Informational</option>
                <option value="commercial">Commercial</option>
                <option value="transactional">Transactional</option>
                <option value="navigational">Navigational</option>
            </select>
            <select x-model="sortBy" class="form-select">
                <option value="score">Sort: Score</option>
                <option value="volume">Sort: Volume</option>
                <option value="difficulty">Sort: Difficulty</option>
                <option value="traffic">Sort: Traffic Potential</option>
            </select>
        </div>
    </div>

    {{-- Opportunity Sections --}}
    @foreach(['quick_win' => ['Quick Wins', 'emerald', 'High opportunity, low effort — act now'], 'strategic' => ['Strategic Targets', 'amber', 'High opportunity, requires more effort'], 'long_term' => ['Long-term Plays', 'blue', 'Builds authority over time']] as $tier => [$label, $color, $desc])
        @if(($tiered[$tier] ?? collect())->isNotEmpty())
        <div class="card overflow-hidden" x-data="{ open: {{ $tier === 'quick_win' ? 'true' : 'false' }} }">
            <button @click="open = !open" class="w-full px-5 py-4 flex items-center justify-between bg-{{ $color }}-50 border-b border-{{ $color }}-200 hover:opacity-90 transition-opacity">
                <div class="flex items-center gap-2.5">
                    <span class="w-3 h-3 rounded-full bg-{{ $color }}-500"></span>
                    <h2 class="text-sm font-semibold text-{{ $color }}-700">{{ $label }}</h2>
                    <span class="badge bg-{{ $color }}-100 text-{{ $color }}-700">{{ $tiered[$tier]->count() }}</span>
                </div>
                <svg class="h-4 w-4 text-gray-400 transition-transform" :class="open ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
            </button>

            <div x-show="open" x-transition>
                <div class="px-5 py-2 text-xs text-gray-500 bg-{{ $color }}-50/50">{{ $desc }}</div>
                <div class="divide-y divide-gray-100">
                    @foreach($tiered[$tier] as $opp)
                    @php $kw = $opp->keyword; @endphp
                    <div class="px-5 py-4 hover:bg-gray-50/50 transition-colors"
                         x-show="(!filterIntent || '{{ $kw->intent_type }}' === filterIntent)"
                         x-data="{ showRec: false, rec: null, loadingRec: false }">
                        <div class="flex items-center justify-between mb-2">
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-medium text-gray-900">{{ $kw->keyword }}</h3>
                                @if($kw->intent_type)
                                <span class="badge {{ $kw->getIntentColor() }}">{{ $kw->intent_type }}</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-3">
                                <span class="text-lg font-bold tabular-nums {{ $opp->opportunity_score >= 60 ? 'text-emerald-600' : ($opp->opportunity_score >= 30 ? 'text-amber-600' : 'text-gray-500') }}">{{ number_format($opp->opportunity_score, 0) }}</span>
                            </div>
                        </div>

                        <div class="flex items-center gap-6 text-xs text-gray-500">
                            <span>Pos: <strong class="text-gray-700">{{ $kw->avg_position ?: '—' }}</strong></span>
                            <span>Vol: <strong class="text-gray-700">{{ number_format($kw->search_volume ?? $kw->total_impressions ?? 0) }}</strong></span>
                            <span>Difficulty: <strong class="text-gray-700">{{ $kw->difficulty_score ?? '—' }}</strong></span>
                            <span>Traffic: <strong class="text-emerald-600">+{{ number_format($opp->traffic_potential) }}/mo</strong></span>
                            @if($kw->serp_features && count($kw->serp_features) > 0)
                            <span class="badge bg-violet-100 text-violet-700">{{ implode(', ', array_map(fn($f) => str_replace('_', ' ', $f), $kw->serp_features)) }}</span>
                            @endif
                        </div>

                        {{-- AI Recommendation Toggle --}}
                        <div class="mt-3">
                            <button @click="if(!rec){loadingRec=true;fetch('{{ route('keyword-research.recommendation', [$project, $kw]) }}').then(r=>r.json()).then(d=>{rec=d;loadingRec=false})}showRec=!showRec"
                                class="text-xs font-medium text-violet-600 hover:text-violet-700 flex items-center gap-1">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9.75 3.104v5.714a2.25 2.25 0 01-.659 1.591L5 14.5M14.25 3.104v5.714c0 .597.237 1.17.659 1.591L19 14.5"/></svg>
                                <span x-text="showRec ? 'Hide AI Recommendation' : 'Get AI Recommendation'"></span>
                            </button>
                            <div x-show="showRec" x-transition class="mt-2 p-3 bg-violet-50/70 rounded-lg border border-violet-100">
                                <template x-if="loadingRec">
                                    <p class="text-xs text-violet-600 animate-pulse">Analyzing...</p>
                                </template>
                                <template x-if="rec && !loadingRec">
                                    <div class="space-y-1.5">
                                        <p class="text-xs text-gray-700" x-text="rec.action"></p>
                                        <div class="flex items-center gap-3 text-[11px] text-gray-500">
                                            <span>Impact: <strong x-text="rec.impact" class="text-gray-700"></strong></span>
                                            <span>Effort: <strong x-text="rec.effort" class="text-gray-700"></strong></span>
                                            <span>Content: <strong x-text="rec.content_type" class="text-gray-700"></strong></span>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
        @endif
    @endforeach

    @if(collect($tiered)->flatten()->isEmpty())
    <div class="empty-state">
        <div class="empty-state-icon">
            <svg class="h-6 w-6 text-gray-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
        </div>
        <p class="empty-state-title">No opportunities scored yet</p>
        <p class="empty-state-text">Sync your GSC data and run AI analysis to discover opportunities.</p>
    </div>
    @endif
</div>

@push('scripts')
<script>
function opportunityBoard() {
    return {
        filterIntent: '',
        sortBy: 'score',
    }
}
</script>
@endpush
@endsection
